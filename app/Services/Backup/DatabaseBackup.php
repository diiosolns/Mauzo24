<?php

namespace App\Services\Backup;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use ZipArchive;

/**
 * Phase 10 — database (and optional file) backups written in PHP: no exec(), no mysqldump,
 * so they work on cPanel shared hosting.
 *
 * A backup set is three files in storage/app/backups (outside the web root):
 *   mauzo24-<db>-<YYYYmmdd-His>.sql.gz         schema + data, one statement per line
 *   mauzo24-<db>-<YYYYmmdd-His>.manifest.json  per-table row count + SHA-256 fingerprint, file checksum
 *   mauzo24-<db>-<YYYYmmdd-His>.files.zip      (optional) uploaded files from storage/app
 *
 * The dump is read inside one transaction (InnoDB consistent snapshot), table by table in
 * primary-key order. The same pass computes each table's fingerprint, so a restore can prove
 * that every row came back unchanged (see DatabaseRestore::verify()).
 */
final class DatabaseBackup
{
    public const FORMAT = 'mauzo24-backup-v1';

    private const CHUNK = 1000;

    private const MAX_INSERT_BYTES = 512 * 1024;

    public function __construct(private ?string $connection = null) {}

    /**
     * @return array{sql: string, manifest: string, files: ?string, tables: int, rows: int, bytes: int}
     */
    public function run(bool $withFiles = false): array
    {
        $db = $this->db();
        $driver = $db->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException("Backups support MySQL / MariaDB / SQLite, not {$driver}.");
        }

        $dir = self::directory();
        $name = self::safeName($db->getDatabaseName());
        $base = $dir.'/mauzo24-'.$name.'-'.now()->utc()->format('Ymd-His');
        $sqlPath = $base.'.sql.gz';
        $partial = $sqlPath.'.partial';

        $skipData = (array) config('mauzo.backup.skip_data', []);
        $tables = $this->tables($db);
        $manifest = [
            'format' => self::FORMAT, 'driver' => $this->family($driver), 'database' => $db->getDatabaseName(),
            'created_at' => now()->utc()->toIso8601String(), 'app_version' => config('app.version', '1.0.0'),
            'migration' => Schema::connection($db->getName())->hasTable('migrations')
                ? $db->table('migrations')->max('migration') : null,
            'tables' => [],
        ];

        $gz = gzopen($partial, 'wb6');
        if ($gz === false) {
            throw new RuntimeException("Cannot write {$partial}.");
        }
        $rowsTotal = 0;
        $originalMode = $this->prepareSession($db);
        try {
            $this->write($gz, $this->header($db, $manifest));
            $db->beginTransaction();   // one snapshot for every table (InnoDB REPEATABLE READ / SQLite read txn)
            try {
                foreach ($tables as $table) {
                    $this->write($gz, "\n-- Table {$table}\n");
                    foreach ($this->createStatements($db, $table) as $stmt) {
                        $this->write($gz, $stmt."\n");
                    }
                    $info = in_array($table, $skipData, true)
                        ? ['rows' => 0, 'sha256' => hash('sha256', ''), 'data' => false]
                        : $this->dumpRows($db, $gz, $table) + ['data' => true];
                    $manifest['tables'][$table] = $info;
                    $rowsTotal += $info['rows'];
                }
            } finally {
                $db->commit();
            }
            $this->write($gz, $this->footer($db));
        } catch (\Throwable $e) {
            gzclose($gz);
            @unlink($partial);
            throw $e;
        } finally {
            $this->restoreSession($db, $originalMode);
        }
        gzclose($gz);
        rename($partial, $sqlPath);

        $manifest['sql_file'] = basename($sqlPath);
        $manifest['sql_sha256'] = hash_file('sha256', $sqlPath);
        $manifest['sql_bytes'] = filesize($sqlPath);

        $filesPath = null;
        if ($withFiles) {
            $filesPath = $base.'.files.zip';
            $manifest['files'] = $this->zipFiles($filesPath);
            $manifest['files']['sha256'] = hash_file('sha256', $filesPath);
        }

        $manifestPath = $base.'.manifest.json';
        file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return ['sql' => $sqlPath, 'manifest' => $manifestPath, 'files' => $filesPath,
            'tables' => count($manifest['tables']), 'rows' => $rowsTotal, 'bytes' => (int) $manifest['sql_bytes']];
    }

    /** Delete the oldest backup sets so that only $keep remain. Returns the number of sets removed. */
    public static function prune(int $keep): int
    {
        if ($keep < 1) {
            return 0;
        }
        $sets = self::sets();
        $removed = 0;
        foreach (array_slice($sets, $keep) as $set) {
            foreach (['sql', 'manifest', 'files'] as $k) {
                if ($set[$k] && is_file($set[$k])) {
                    unlink($set[$k]);
                }
            }
            $removed++;
        }

        return $removed;
    }

    /**
     * Backup sets, newest first.
     *
     * @return list<array{id: string, sql: ?string, manifest: ?string, files: ?string, created_at: ?string, bytes: int}>
     */
    public static function sets(): array
    {
        $dir = self::directory();
        $sets = [];
        foreach (glob($dir.'/mauzo24-*.manifest.json') ?: [] as $m) {
            $id = substr(basename($m), 0, -strlen('.manifest.json'));
            $meta = json_decode((string) file_get_contents($m), true) ?: [];
            $sql = $dir.'/'.$id.'.sql.gz';
            $files = $dir.'/'.$id.'.files.zip';
            $sets[] = ['id' => $id, 'sql' => is_file($sql) ? $sql : null, 'manifest' => $m, 'files' => is_file($files) ? $files : null,
                'created_at' => $meta['created_at'] ?? null, 'bytes' => (is_file($sql) ? filesize($sql) : 0) + (is_file($files) ? filesize($files) : 0)];
        }
        usort($sets, fn ($a, $b) => strcmp((string) $b['created_at'].$b['id'], (string) $a['created_at'].$a['id']));

        return $sets;
    }

    public static function directory(): string
    {
        $dir = (string) config('mauzo.backup.path', storage_path('app/backups'));
        if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) {
            throw new RuntimeException("Cannot create the backup directory {$dir}.");
        }
        // Defence in depth if someone ever points the path inside public/.
        if (! is_file($dir.'/.htaccess')) {
            @file_put_contents($dir.'/.htaccess', "Require all denied\nDeny from all\n");
        }

        return $dir;
    }

    /**
     * Fingerprint of one table: row count + SHA-256 over every row in primary-key order.
     * Used by the backup (while dumping) and by restore verification (on the restored copy).
     *
     * @return array{rows: int, sha256: string}
     */
    public static function fingerprint(Connection $db, string $table): array
    {
        $ctx = hash_init('sha256');
        $rows = 0;
        foreach (self::chunks($db, $table) as $chunk) {
            foreach ($chunk as $row) {
                hash_update($ctx, self::rowDigestInput($row));
                $rows++;
            }
        }

        return ['rows' => $rows, 'sha256' => hash_final($ctx)];
    }

    /** @return list<string> base tables, sorted */
    public static function tableList(Connection $db): array
    {
        $names = array_map(fn ($t) => $t['name'], Schema::connection($db->getName())->getTables());
        $names = array_values(array_filter($names, fn ($n) => ! str_starts_with($n, 'sqlite_')));
        sort($names);

        return $names;
    }

    // ── internals ────────────────────────────────────────────────────────────────

    private function db(): Connection
    {
        return DB::connection($this->connection);
    }

    private function tables(Connection $db): array
    {
        return self::tableList($db);
    }

    private function family(string $driver): string
    {
        return $driver === 'sqlite' ? 'sqlite' : 'mysql';
    }

    private static function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/\.(sqlite|db)$/i', '', $name);

        return trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '_', $name), '_') ?: 'db';
    }

    /** MySQL: plain backslash escaping and zero dates allowed while dumping. */
    private function prepareSession(Connection $db): ?string
    {
        if ($db->getDriverName() === 'sqlite') {
            return null;
        }
        $s = $db->selectOne('SELECT @@SESSION.sql_mode AS m, @@SESSION.time_zone AS tz');
        $relaxed = array_diff(explode(',', (string) $s->m), ['NO_BACKSLASH_ESCAPES', 'NO_ZERO_DATE', 'NO_ZERO_IN_DATE']);
        $db->statement('SET SESSION sql_mode = ?', [implode(',', $relaxed)]);
        // TIMESTAMP columns are read in UTC, matching the "SET time_zone='+00:00'" in the dump header.
        $db->statement("SET SESSION time_zone = '+00:00'");

        return json_encode([(string) $s->m, (string) $s->tz]);
    }

    private function restoreSession(Connection $db, ?string $mode): void
    {
        if ($mode !== null) {
            [$sqlMode, $tz] = json_decode($mode, true);
            $db->statement('SET SESSION sql_mode = ?', [$sqlMode]);
            $db->statement('SET SESSION time_zone = ?', [$tz]);
        }
    }

    private function header(Connection $db, array $manifest): string
    {
        $lines = [
            '-- '.self::FORMAT,
            '-- Mauzo24 database backup. Restore with: php artisan mauzo:backup:restore <this file>',
            '-- driver: '.$manifest['driver'].'  database: '.$manifest['database'].'  created: '.$manifest['created_at'],
            '-- One SQL statement per line (CREATE TABLE statements may span lines and end with ";").',
        ];
        if ($db->getDriverName() === 'sqlite') {
            $lines[] = 'PRAGMA foreign_keys=OFF;';
        } else {
            $lines[] = 'SET NAMES utf8mb4;';
            $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
            $lines[] = 'SET UNIQUE_CHECKS=0;';
            $lines[] = "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';";
            $lines[] = "SET time_zone='+00:00';";
        }

        return implode("\n", $lines)."\n";
    }

    private function footer(Connection $db): string
    {
        return "\n".($db->getDriverName() === 'sqlite' ? 'PRAGMA foreign_keys=ON;' : "SET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;")."\n-- end of backup\n";
    }

    /** @return list<string> */
    private function createStatements(Connection $db, string $table): array
    {
        $q = $this->quoteIdent($db, $table);
        if ($db->getDriverName() === 'sqlite') {
            $create = $db->selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table])->sql;
            $out = ["DROP TABLE IF EXISTS {$q};", rtrim($create, "; \n").';'];
            foreach ($db->select("SELECT sql FROM sqlite_master WHERE type = 'index' AND tbl_name = ? AND sql IS NOT NULL", [$table]) as $ix) {
                $out[] = rtrim($ix->sql, "; \n").';';
            }

            return $out;
        }
        $row = (array) $db->selectOne("SHOW CREATE TABLE {$q}");
        $create = (string) ($row['Create Table'] ?? array_values($row)[1]);

        return ["DROP TABLE IF EXISTS {$q};", $create.';'];
    }

    /** @param resource $gz */
    private function dumpRows(Connection $db, $gz, string $table): array
    {
        $ctx = hash_init('sha256');
        $rows = 0;
        $q = $this->quoteIdent($db, $table);
        $pdo = $db->getPdo();
        $isSqlite = $db->getDriverName() === 'sqlite';
        $columns = null;
        $values = [];
        $bytes = 0;
        $flush = function () use ($gz, $q, &$columns, &$values, &$bytes) {
            if ($values) {
                $this->write($gz, "INSERT INTO {$q} ({$columns}) VALUES ".implode(',', $values).";\n");
            }
            $values = [];
            $bytes = 0;
        };

        foreach (self::chunks($db, $table) as $chunk) {
            foreach ($chunk as $row) {
                $row = (array) $row;
                if ($columns === null) {
                    $columns = implode(',', array_map(fn ($c) => $this->quoteIdent($db, $c), array_keys($row)));
                }
                hash_update($ctx, self::rowDigestInput($row));
                $tuple = '('.implode(',', array_map(fn ($v) => $this->literal($pdo, $v, $isSqlite), array_values($row))).')';
                $values[] = $tuple;
                $bytes += strlen($tuple);
                $rows++;
                if ($bytes >= self::MAX_INSERT_BYTES || count($values) >= 500) {
                    $flush();
                }
            }
        }
        $flush();

        return ['rows' => $rows, 'sha256' => hash_final($ctx)];
    }

    /**
     * Rows in primary-key order, CHUNK at a time (keyset paging for single-column keys).
     *
     * @return \Generator<int, list<object>>
     */
    private static function chunks(Connection $db, string $table): \Generator
    {
        $pk = self::primaryKey($db, $table);
        $grammar = $db->getQueryGrammar();
        if (count($pk) === 1) {
            $key = $pk[0];
            $last = null;
            while (true) {
                $query = $db->table($table)->orderBy($key)->limit(self::CHUNK);
                if ($last !== null) {
                    $query->where($key, '>', $last);
                }
                $chunk = $query->get()->all();
                if (! $chunk) {
                    return;
                }
                yield $chunk;
                $last = ((array) end($chunk))[$key];
                if (count($chunk) < self::CHUNK) {
                    return;
                }
            }
        }
        $order = $pk ?: array_map(fn ($c) => $c['name'], Schema::connection($db->getName())->getColumns($table));
        for ($offset = 0; ; $offset += self::CHUNK) {
            $query = $db->table($table)->offset($offset)->limit(self::CHUNK);
            foreach ($order as $col) {
                $query->orderBy($col);
            }
            $chunk = $query->get()->all();
            if (! $chunk) {
                return;
            }
            yield $chunk;
            if (count($chunk) < self::CHUNK) {
                return;
            }
        }
    }

    /** @return list<string> */
    private static function primaryKey(Connection $db, string $table): array
    {
        foreach (Schema::connection($db->getName())->getIndexes($table) as $ix) {
            if ($ix['primary'] ?? false) {
                return array_values($ix['columns']);
            }
        }

        return [];
    }

    /** Driver-independent text of a row for the fingerprint (byte-exact, NULL distinct from ''). */
    private static function rowDigestInput(object|array $row): string
    {
        $out = '';
        foreach ((array) $row as $v) {
            $out .= $v === null ? "\0N" : "\0S".(is_float($v) ? json_encode($v) : (string) $v);
        }

        return $out."\n";
    }

    private function literal(\PDO $pdo, mixed $v, bool $isSqlite): string
    {
        if ($v === null) {
            return 'NULL';
        }
        if (is_int($v)) {
            return (string) $v;
        }
        if (is_float($v)) {
            return json_encode($v);
        }
        if (is_bool($v)) {
            return $v ? '1' : '0';
        }
        $s = (string) $v;
        if (! mb_check_encoding($s, 'UTF-8')) {
            // Binary: hex literal (keeps every byte).
            return $isSqlite ? "X'".bin2hex($s)."'" : '0x'.bin2hex($s);
        }
        if ($isSqlite && (str_contains($s, "\n") || str_contains($s, "\r"))) {
            // SQLite quoting keeps newlines raw; hex keeps the statement on one line.
            return "CAST(X'".bin2hex($s)."' AS TEXT)";
        }

        return $pdo->quote($s);   // MySQL: \n, \r, \0, quotes and backslashes are escaped
    }

    private function quoteIdent(Connection $db, string $name): string
    {
        return $db->getDriverName() === 'sqlite'
            ? '"'.str_replace('"', '""', $name).'"'
            : '`'.str_replace('`', '``', $name).'`';
    }

    /** @param resource $gz */
    private function write($gz, string $text): void
    {
        if (gzwrite($gz, $text) === false) {
            throw new RuntimeException('Writing the backup failed (disk full?).');
        }
    }

    /** Zip storage/app (uploads, document files), except backups and regenerable report exports. */
    private function zipFiles(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is required for --with-files (enable it in cPanel → Select PHP Version).');
        }
        $root = storage_path('app');
        $exclude = array_map(fn ($e) => trim($e, '/').'/', (array) config('mauzo.backup.files_exclude', []));
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Cannot create {$path}.");
        }
        $count = 0;
        $bytes = 0;
        if (is_dir($root)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                foreach ($exclude as $ex) {
                    if (str_starts_with($rel.'/', $ex) || str_starts_with($rel, $ex)) {
                        continue 2;
                    }
                }
                if ($rel === '.gitignore' || str_ends_with($rel, '/.gitignore')) {
                    continue;
                }
                $zip->addFile($file->getPathname(), $rel);
                $count++;
                $bytes += $file->getSize();
            }
        }
        $zip->close();
        if (! is_file($path)) {   // ZipArchive writes nothing for an empty archive
            file_put_contents($path, "PK\x05\x06".str_repeat("\0", 18));
        }

        return ['file' => basename($path), 'count' => $count, 'bytes' => $bytes];
    }
}
