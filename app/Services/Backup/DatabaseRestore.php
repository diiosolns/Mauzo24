<?php

namespace App\Services\Backup;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

/**
 * Phase 10 — restores a backup written by DatabaseBackup, then proves it: every table's row
 * count and SHA-256 fingerprint must match the manifest written at backup time.
 *
 * Recommended (non-destructive) recovery: restore into a NEW, EMPTY database created in
 * cPanel → MySQL Databases, check the report, then point DB_DATABASE in .env at it.
 * Restoring over the live database is refused unless MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true.
 */
final class DatabaseRestore
{
    public const TARGET = 'mauzo_backup_restore';

    /** @var list<string> */
    public array $log = [];

    /**
     * @param  string|null  $database  target database (MySQL name or SQLite path); null = the application database
     * @return array{tables: int, statements: int, verified: bool, mismatches: list<string>, target: string}
     */
    public function restore(string $sqlFile, ?string $database = null, bool $force = false): array
    {
        $manifest = $this->manifestFor($sqlFile);
        $this->checkFile($sqlFile, $manifest);

        [$db, $isLive] = $this->target($database);
        $family = $db->getDriverName() === 'sqlite' ? 'sqlite' : 'mysql';
        if ($manifest && ($manifest['driver'] ?? $family) !== $family) {
            throw new RuntimeException("This backup was made from {$manifest['driver']}; it cannot be restored into {$family}.");
        }
        if ($isLive && ! config('mauzo.allow_destructive_db_commands')) {
            throw new RuntimeException('Refusing to overwrite the live application database. Restore into a new empty database with '
                .'--database=<name> (recommended), or set MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true for this one run.');
        }
        $existing = DatabaseBackup::tableList($db);
        if ($existing && ! $force) {
            throw new RuntimeException('The target database already has '.count($existing).' tables. Use an empty database, or add --force '
                .'to replace the tables contained in the backup.');
        }

        $statements = $this->execute($db, $sqlFile);
        $result = ['tables' => 0, 'statements' => $statements, 'verified' => false, 'mismatches' => [], 'target' => $db->getDatabaseName()];
        if ($manifest) {
            $check = self::verify($db, $manifest);
            $result = array_merge($result, $check, ['statements' => $statements, 'target' => $db->getDatabaseName()]);
        } else {
            $this->log[] = 'No manifest next to the backup: data restored but not verified.';
            $result['tables'] = count(DatabaseBackup::tableList($db));
        }
        if (! $isLive) {
            DB::purge(self::TARGET);
        }

        return $result;
    }

    /**
     * Compare a database with a manifest (row counts + fingerprints of every table with data).
     *
     * @return array{tables: int, verified: bool, mismatches: list<string>}
     */
    public static function verify(Connection $db, array $manifest): array
    {
        $mismatches = [];
        $present = array_flip(DatabaseBackup::tableList($db));
        $mode = self::relax($db);
        try {
            foreach ($manifest['tables'] ?? [] as $table => $expected) {
                if (! isset($present[$table])) {
                    $mismatches[] = "{$table}: missing";

                    continue;
                }
                if (! ($expected['data'] ?? true)) {
                    continue;
                }
                $actual = DatabaseBackup::fingerprint($db, $table);
                if ($actual['rows'] !== $expected['rows']) {
                    $mismatches[] = "{$table}: {$actual['rows']} rows, expected {$expected['rows']}";
                } elseif ($actual['sha256'] !== $expected['sha256']) {
                    $mismatches[] = "{$table}: row contents differ";
                }
            }
        } finally {
            self::unrelax($db, $mode);
        }

        return ['tables' => count($manifest['tables'] ?? []), 'verified' => $mismatches === [], 'mismatches' => $mismatches];
    }

    /** Extract a .files.zip into storage/app (overwrites files with the same name, never deletes). */
    public function restoreFiles(string $zipFile): int
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is required to restore files.');
        }
        $zip = new ZipArchive;
        if ($zip->open($zipFile) !== true) {
            throw new RuntimeException("Cannot open {$zipFile}.");
        }
        $root = storage_path('app');
        $n = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            // Zip-slip guard: only relative paths inside storage/app.
            if ($name === '' || str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, ':') || str_ends_with($name, '/')) {
                continue;
            }
            $dest = $root.'/'.$name;
            if (! is_dir(dirname($dest))) {
                mkdir(dirname($dest), 0755, true);
            }
            $stream = $zip->getStream($name);
            if ($stream === false) {
                continue;
            }
            file_put_contents($dest, $stream);
            fclose($stream);
            $n++;
        }
        $zip->close();

        return $n;
    }

    public function manifestFor(string $sqlFile): ?array
    {
        $path = preg_replace('/\.sql\.gz$/', '.manifest.json', $sqlFile);
        if ($path === $sqlFile || ! is_file($path)) {
            return null;
        }
        $m = json_decode((string) file_get_contents($path), true);
        if (! is_array($m) || ($m['format'] ?? null) !== DatabaseBackup::FORMAT) {
            throw new RuntimeException('The manifest next to the backup is not a Mauzo24 backup manifest.');
        }

        return $m;
    }

    // ── internals ────────────────────────────────────────────────────────────────

    private function checkFile(string $sqlFile, ?array $manifest): void
    {
        if (! is_file($sqlFile) || ! is_readable($sqlFile)) {
            throw new RuntimeException("Backup file not found: {$sqlFile}");
        }
        $gz = gzopen($sqlFile, 'rb');
        $first = $gz ? rtrim((string) gzgets($gz, 200)) : '';
        if ($gz) {
            gzclose($gz);
        }
        if ($first !== '-- '.DatabaseBackup::FORMAT) {
            throw new RuntimeException('This is not a Mauzo24 backup (made by php artisan mauzo:backup). Restore other dumps with cPanel → phpMyAdmin.');
        }
        if ($manifest && isset($manifest['sql_sha256']) && hash_file('sha256', $sqlFile) !== $manifest['sql_sha256']) {
            throw new RuntimeException('The backup file is damaged or was changed: its checksum does not match the manifest.');
        }
    }

    /** @return array{0: Connection, 1: bool} */
    private function target(?string $database): array
    {
        if ($database === null || $database === '') {
            return [DB::connection(), true];
        }
        $live = (string) config('database.connections.'.config('database.default').'.database');
        $db = DB::connection(self::reconnect($database));
        try {
            $db->getPdo();
        } catch (\Throwable $e) {
            throw new RuntimeException("Cannot connect to the target database '{$database}'. Create it first (cPanel → MySQL Databases) "
                .'and give the application user ALL PRIVILEGES on it. '.$e->getMessage());
        }

        return [$db, $database === $live && $database !== ':memory:'];
    }

    /**
     * Point the TARGET connection at another database on the same server (same driver,
     * host and credentials as the application). Returns the connection name.
     */
    public static function reconnect(string $database): string
    {
        $config = config('database.connections.'.config('database.default'));
        $config['database'] = $database;
        if (($config['driver'] ?? null) === 'sqlite' && $database !== ':memory:' && ! is_file($database)) {
            if (! is_dir(dirname($database))) {
                mkdir(dirname($database), 0750, true);
            }
            touch($database);
        }
        config(['database.connections.'.self::TARGET => $config]);
        DB::purge(self::TARGET);

        return self::TARGET;
    }

    private function execute(Connection $db, string $sqlFile): int
    {
        $pdo = $db->getPdo();
        $isSqlite = $db->getDriverName() === 'sqlite';
        $mode = self::relax($db);
        $gz = gzopen($sqlFile, 'rb');
        $buffer = '';
        $count = 0;
        try {
            if ($isSqlite) {
                $pdo->exec('PRAGMA foreign_keys=OFF');   // has no effect once a transaction is open
                $pdo->exec('BEGIN');
            } else {
                $pdo->exec('SET autocommit=0');
            }
            while (($line = gzgets($gz)) !== false) {
                if ($buffer === '' && (str_starts_with($line, '--') || trim($line) === '')) {
                    continue;
                }
                $buffer .= $line;
                if (str_ends_with(rtrim($line, "\r\n"), ';')) {
                    $pdo->exec($buffer);
                    $buffer = '';
                    if (++$count % 200 === 0 && ! $isSqlite) {
                        $pdo->exec('COMMIT');
                    }
                }
            }
            if (trim($buffer) !== '') {
                throw new RuntimeException('The backup file ends in the middle of a statement (truncated?).');
            }
            $pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            try {
                $pdo->exec($isSqlite ? 'ROLLBACK' : 'COMMIT');
            } catch (\Throwable) {
            }
            throw new RuntimeException('Restore stopped at statement '.($count + 1).': '.$e->getMessage(), 0, $e);
        } finally {
            gzclose($gz);
            if (! $isSqlite) {
                $pdo->exec('SET autocommit=1');
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            } else {
                $pdo->exec('PRAGMA foreign_keys=ON');
            }
            self::unrelax($db, $mode);
        }

        return $count;
    }

    private static function relax(Connection $db): ?string
    {
        if ($db->getDriverName() === 'sqlite') {
            return null;
        }
        $s = $db->selectOne('SELECT @@SESSION.sql_mode AS m, @@SESSION.time_zone AS tz');
        $db->statement('SET SESSION sql_mode = ?', [implode(',', array_diff(explode(',', (string) $s->m), ['NO_BACKSLASH_ESCAPES', 'NO_ZERO_DATE', 'NO_ZERO_IN_DATE']))]);
        $db->statement("SET SESSION time_zone = '+00:00'");   // same as the backup session

        return json_encode([(string) $s->m, (string) $s->tz]);
    }

    private static function unrelax(Connection $db, ?string $mode): void
    {
        if ($mode !== null) {
            [$sqlMode, $tz] = json_decode($mode, true);
            $db->statement('SET SESSION sql_mode = ?', [$sqlMode]);
            $db->statement('SET SESSION time_zone = ?', [$tz]);
        }
    }
}
