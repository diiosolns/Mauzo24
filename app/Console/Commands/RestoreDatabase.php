<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackup;
use App\Services\Backup\DatabaseRestore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Phase 10 — restore + verify. Safe default: restore into a NEW empty database (--database=...),
 * check the report, then switch DB_DATABASE in .env. See docs/BACKUP_AND_RECOVERY.md.
 */
class RestoreDatabase extends Command
{
    protected $signature = 'mauzo:backup:restore
        {backup? : Backup id or path to a .sql.gz file (default: the newest backup)}
        {--database= : Restore into this (empty) database instead of the live one — recommended}
        {--force : Replace tables in a database that is not empty}
        {--with-files : Also extract the matching .files.zip into storage/app}
        {--verify-only : Do not restore; check the --database (or live) database against the backup manifest}';

    protected $description = 'Restore a Mauzo24 backup and verify every table against its manifest (row counts + SHA-256)';

    public function handle(): int
    {
        @set_time_limit(0);
        $file = $this->resolve((string) $this->argument('backup'));
        if ($file === null) {
            $this->error('Backup not found. List them with: php artisan mauzo:backup --list');

            return self::FAILURE;
        }
        $restore = new DatabaseRestore;
        $database = $this->option('database') ?: null;

        try {
            if ($this->option('verify-only')) {
                $manifest = $restore->manifestFor($file) ?? throw new \RuntimeException('No manifest next to this backup: nothing to verify against.');
                $db = DB::connection($database ? DatabaseRestore::reconnect($database) : null);
                $r = DatabaseRestore::verify($db, $manifest);

                return $this->report($r, $db->getDatabaseName());
            }
            $this->line('Restoring '.basename($file).' into '.($database ?? 'the LIVE application database').' …');
            $r = $restore->restore($file, $database, (bool) $this->option('force'));
            foreach ($restore->log as $line) {
                $this->warn($line);
            }
            $this->line("{$r['statements']} statements executed.");
            if ($this->option('with-files')) {
                $zip = preg_replace('/\.sql\.gz$/', '.files.zip', $file);
                if (! is_file($zip)) {
                    $this->warn('No .files.zip in this backup set: files not restored.');
                } else {
                    $this->line($restore->restoreFiles($zip).' files restored into storage/app.');
                }
            }

            return $this->report($r, $r['target']);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function report(array $r, string $target): int
    {
        if ($r['verified']) {
            $this->info("VERIFIED: all {$r['tables']} tables in '{$target}' match the backup (row counts and SHA-256 fingerprints).");

            return self::SUCCESS;
        }
        if (! $r['mismatches']) {
            $this->warn('Restored, but not verified (no manifest).');

            return self::SUCCESS;
        }
        $this->error('VERIFICATION FAILED in '.$target.':');
        foreach ($r['mismatches'] as $m) {
            $this->line('  - '.$m);
        }

        return self::FAILURE;
    }

    private function resolve(string $arg): ?string
    {
        if ($arg === '') {
            $sets = array_values(array_filter(DatabaseBackup::sets(), fn ($s) => $s['sql']));

            return $sets[0]['sql'] ?? null;
        }
        if (is_file($arg)) {
            return realpath($arg) ?: $arg;
        }
        $candidate = DatabaseBackup::directory().'/'.basename(preg_replace('/\.(sql\.gz|manifest\.json|files\.zip)$/', '', $arg)).'.sql.gz';

        return is_file($candidate) ? $candidate : null;
    }
}
