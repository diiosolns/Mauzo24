<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackup;
use Illuminate\Console\Command;

/** Phase 10 — scheduled nightly (routes/console.php); also run by hand before upgrades. */
class BackupDatabase extends Command
{
    protected $signature = 'mauzo:backup
        {--with-files : Also zip uploaded files from storage/app (attachments, logos, document files)}
        {--keep= : Backup sets to keep (default MAUZO_BACKUP_KEEP, 14); older sets are deleted}
        {--list : List existing backup sets instead of making one}';

    protected $description = 'Back up the database (and optionally uploaded files) to storage/app/backups, with a verification manifest';

    public function handle(): int
    {
        if ($this->option('list')) {
            $rows = array_map(fn ($s) => [$s['id'], $s['created_at'] ?? '?', number_format($s['bytes'] / 1048576, 2).' MB', $s['files'] ? 'yes' : 'no', $s['sql'] ? 'ok' : 'MISSING'],
                DatabaseBackup::sets());
            $this->table(['Backup', 'Created (UTC)', 'Size', 'Files', 'SQL'], $rows);
            $this->line('Folder: '.DatabaseBackup::directory());

            return self::SUCCESS;
        }

        @set_time_limit(0);
        $started = microtime(true);
        try {
            $r = (new DatabaseBackup)->run((bool) $this->option('with-files'));
        } catch (\Throwable $e) {
            report($e);
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }
        $this->info(sprintf('Backup written: %d tables, %d rows, %s MB in %.1fs', $r['tables'], $r['rows'], number_format($r['bytes'] / 1048576, 2), microtime(true) - $started));
        $this->line('  '.$r['sql']);
        $this->line('  '.$r['manifest']);
        if ($r['files']) {
            $this->line('  '.$r['files']);
        }
        $keep = $this->option('keep') !== null ? (int) $this->option('keep') : (int) config('mauzo.backup.keep', 14);
        $removed = DatabaseBackup::prune($keep);
        if ($removed) {
            $this->line("Removed {$removed} old backup set(s); keeping {$keep}.");
        }
        $this->warn('Copy backups OFF the server regularly (cPanel → File Manager / Backup Wizard): a server failure loses local copies.');

        return self::SUCCESS;
    }
}
