<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackup;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 10 — production readiness check for cPanel / shared hosting.
 * Run after every deployment:  php artisan mauzo:deploy-check
 * Exit code 1 when any check FAILS (warnings do not fail the run). Read-only.
 */
class DeployCheck extends Command
{
    public const HEARTBEAT_KEY = 'm24:scheduler:heartbeat';

    protected $signature = 'mauzo:deploy-check {--json : Machine-readable output}';

    protected $description = 'Check that this server is ready to run Mauzo24 in production (PHP, config, database, cron, queue, backups, web root)';

    /** @var list<array{0: string, 1: string, 2: string}> [status, check, detail] */
    private array $rows = [];

    public function handle(): int
    {
        $this->php();
        $this->config();
        $this->database();
        $this->filesystem();
        $this->scheduler();
        $this->webRoot();

        $fails = count(array_filter($this->rows, fn ($r) => $r[0] === 'FAIL'));
        $warns = count(array_filter($this->rows, fn ($r) => $r[0] === 'WARN'));
        if ($this->option('json')) {
            $this->line(json_encode(['fail' => $fails, 'warn' => $warns, 'checks' => array_map(fn ($r) => ['status' => $r[0], 'check' => $r[1], 'detail' => $r[2]], $this->rows)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(['', 'Check', 'Detail'], array_map(fn ($r) => [$this->badge($r[0]), $r[1], $r[2]], $this->rows));
            $fails ? $this->error("{$fails} check(s) FAILED, {$warns} warning(s). Fix the failures before going live (docs/DEPLOYMENT.md).")
                : $this->info("No failures; {$warns} warning(s). See docs/DEPLOYMENT.md for each item.");
        }

        return $fails ? self::FAILURE : self::SUCCESS;
    }

    private function add(string $status, string $check, string $detail = ''): void
    {
        $this->rows[] = [$status, $check, $detail];
    }

    private function badge(string $s): string
    {
        return match ($s) {
            'OK' => '<fg=green>OK</>', 'WARN' => '<fg=yellow>WARN</>', default => '<fg=red>FAIL</>'
        };
    }

    private function php(): void
    {
        $this->add(version_compare(PHP_VERSION, '8.2.0', '>=') ? 'OK' : 'FAIL', 'PHP version', PHP_VERSION.' (8.2 or newer; 8.3 tested)');
        $required = ['pdo_mysql' => 'database', 'mbstring' => 'text', 'openssl' => 'encryption', 'tokenizer' => 'framework', 'ctype' => 'framework',
            'xml' => 'Excel export', 'dom' => 'PDF', 'fileinfo' => 'uploads', 'gd' => 'PDF images, QR codes', 'zip' => 'Excel export, file backups', 'zlib' => 'backups', 'iconv' => 'PDF'];
        $missing = array_keys(array_filter($required, fn ($why, $ext) => ! extension_loaded($ext), ARRAY_FILTER_USE_BOTH));
        $this->add($missing ? 'FAIL' : 'OK', 'PHP extensions', $missing
            ? 'missing: '.implode(', ', array_map(fn ($e) => "{$e} ({$required[$e]})", $missing)).' — enable in cPanel → Select PHP Version'
            : count($required).' required extensions loaded');
        $memory = $this->bytes((string) ini_get('memory_limit'));
        $this->add($memory === -1 || $memory >= 256 * 1048576 ? 'OK' : 'WARN', 'PHP memory_limit', ini_get('memory_limit').' (256M or more recommended; PDF exports raise it to '.config('reports.exports.pdf_memory', '512M').')');
    }

    private function config(): void
    {
        $this->add(config('app.key') ? 'OK' : 'FAIL', 'APP_KEY', config('app.key') ? 'set' : 'missing — run php artisan key:generate --force (first install only)');
        $this->add(config('app.debug') ? 'FAIL' : 'OK', 'APP_DEBUG', config('app.debug') ? 'true — shows code and secrets on errors; set APP_DEBUG=false' : 'false');
        $env = (string) config('app.env');
        $this->add($env === 'production' ? 'OK' : 'WARN', 'APP_ENV', $env.($env === 'production' ? '' : ' — production is recommended (HSTS, safer error pages)'));
        $url = (string) config('app.url');
        $this->add(str_starts_with($url, 'https://') ? 'OK' : 'WARN', 'APP_URL', $url.(str_starts_with($url, 'https://') ? '' : ' — use https:// (AutoSSL) so links in e-mails and PDFs are secure'));
        $this->add(config('session.secure') || ! str_starts_with($url, 'https://') ? 'OK' : 'WARN', 'SESSION_SECURE_COOKIE', config('session.secure') ? 'true' : 'false — set true when the site uses https');
        foreach (['cache.default' => 'CACHE_STORE', 'queue.default' => 'QUEUE_CONNECTION', 'session.driver' => 'SESSION_DRIVER'] as $key => $env2) {
            $v = (string) config($key);
            $this->add(in_array($v, ['redis', 'memcached', 'sqs', 'beanstalkd', 'dynamodb'], true) ? 'FAIL' : ($v === 'sync' || $v === 'array' ? 'WARN' : 'OK'),
                $env2, $v.(in_array($v, ['redis', 'memcached'], true) ? ' — not available on shared hosting; use database' : ($v === 'sync' ? ' — large exports will run inside the web request; use database' : '')));
        }
        $log = (string) config('logging.default');
        $this->add(in_array($log, ['daily', 'stack'], true) ? 'OK' : 'WARN', 'LOG_CHANNEL', $log.' (daily keeps '.config('logging.channels.daily.days', 14).' days)');
        $this->add(config('mauzo.allow_destructive_db_commands') ? 'WARN' : 'OK', 'Destructive DB commands', config('mauzo.allow_destructive_db_commands') ? 'ALLOWED — set MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=false' : 'blocked');
        $mailer = (string) config('mail.default');
        $this->add(in_array($mailer, ['log', 'array'], true) ? 'WARN' : 'OK', 'Mail', $mailer.(in_array($mailer, ['log', 'array'], true) ? ' — e-mails (documents, reports, password resets) are not sent' : ''));
    }

    private function database(): void
    {
        try {
            $db = DB::connection();
            $db->getPdo();
        } catch (\Throwable $e) {
            $this->add('FAIL', 'Database connection', $e->getMessage());

            return;
        }
        $driver = $db->getDriverName();
        if ($driver === 'sqlite') {
            $this->add('WARN', 'Database', 'SQLite — production uses MySQL / MariaDB');
        } else {
            $version = (string) $db->selectOne('SELECT VERSION() AS v')->v;
            $maria = stripos($version, 'mariadb') !== false;
            $ok = $maria ? version_compare($version, '10.3', '>=') : version_compare($version, '5.7', '>=');
            $this->add($ok ? 'OK' : 'FAIL', 'Database server', $version.($maria ? ' (MariaDB 10.3+ supported)' : ' (MySQL 5.7+ supported)'));
        }
        try {
            $ran = Schema::hasTable('migrations') ? DB::table('migrations')->pluck('migration')->all() : [];
            $files = array_map(fn ($f) => basename($f, '.php'), glob(database_path('migrations/*.php')) ?: []);
            $pending = array_values(array_diff($files, $ran));
            $this->add($pending ? 'FAIL' : 'OK', 'Migrations', $pending ? count($pending).' pending — back up, then run php artisan migrate --force (first: '.$pending[0].')' : count($ran).' applied, none pending');
        } catch (\Throwable $e) {
            $this->add('FAIL', 'Migrations', $e->getMessage());
        }
        foreach (['jobs' => 'QUEUE_CONNECTION=database', 'cache' => 'CACHE_STORE=database', 'sessions' => 'SESSION_DRIVER=database'] as $table => $why) {
            if (! Schema::hasTable($table)) {
                $this->add('FAIL', "Table {$table}", "missing (needed for {$why}) — run php artisan migrate --force");
            }
        }
        if (Schema::hasTable('failed_jobs')) {
            $failed = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDays(7))->count();
            $this->add($failed ? 'WARN' : 'OK', 'Failed queue jobs (7 days)', $failed ? "{$failed} — see php artisan queue:failed" : 'none');
        }
        if (Schema::hasTable('jobs')) {
            $stale = DB::table('jobs')->where('created_at', '<', now()->subMinutes(15)->getTimestamp())->count();
            $this->add($stale ? 'WARN' : 'OK', 'Queue backlog', $stale ? "{$stale} job(s) waiting > 15 minutes — is the cron job running?" : 'no stale jobs');
        }
    }

    private function filesystem(): void
    {
        $bad = 0;
        foreach (['storage/framework/cache', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'storage/app', 'bootstrap/cache'] as $dir) {
            $path = base_path($dir);
            if (! is_dir($path) || ! is_writable($path)) {
                $bad++;
                $this->add('FAIL', 'Writable: '.$dir, is_dir($path) ? 'not writable — set permissions to 755 (folders) for the cPanel user' : 'missing');
            }
        }
        if (! $bad) {
            $this->add('OK', 'Writable folders', 'storage/* and bootstrap/cache');
        }
        // No feature stores files on the "public" disk: uploads are private and served through permission checks.
        $this->add('OK', 'storage:link', 'not needed (uploads are private)');

        try {
            $sets = array_values(array_filter(DatabaseBackup::sets(), fn ($s) => $s['sql']));
            $latest = $sets[0]['created_at'] ?? null;
            $age = $latest ? now()->diffInHours(Carbon::parse($latest), true) : null;
            $this->add($latest && $age <= 26 ? 'OK' : 'WARN', 'Backups', $latest ? 'latest '.$latest.' ('.round($age).' h ago), '.count($sets).' kept in storage/app/backups — copy them off the server' : 'none yet — run php artisan mauzo:backup (nightly via cron)');
        } catch (\Throwable $e) {
            $this->add('WARN', 'Backups', $e->getMessage());
        }
    }

    private function scheduler(): void
    {
        $beat = null;
        try {
            $beat = Cache::get(self::HEARTBEAT_KEY);
        } catch (\Throwable) {
        }
        if ($beat === null) {
            $this->add('WARN', 'Cron (scheduler)', 'no heartbeat yet — add the cron job: * * * * * cd '.base_path().' && php artisan schedule:run >> /dev/null 2>&1');
        } else {
            $mins = now()->diffInMinutes(Carbon::parse($beat), true);
            $this->add($mins <= 5 ? 'OK' : 'FAIL', 'Cron (scheduler)', 'last run '.$beat.' ('.round($mins).' min ago)'.($mins > 5 ? ' — the cron job has stopped' : ''));
        }
    }

    private function webRoot(): void
    {
        // The document root must be public/ so .env, storage and vendor are never served.
        $exposed = array_values(array_filter(['.env', 'composer.json', 'artisan'], fn ($f) => is_file(public_path($f))));
        $this->add($exposed ? 'FAIL' : 'OK', 'Web root', $exposed ? 'files that must stay private are inside public/: '.implode(', ', $exposed) : 'public/ holds only web files; point the domain document root at it');
        $ht = is_file(public_path('.htaccess')) ? (string) file_get_contents(public_path('.htaccess')) : '';
        $this->add(str_contains($ht, 'FilesMatch') && str_contains($ht, '-Indexes') ? 'OK' : 'FAIL', 'public/.htaccess', $ht === '' ? 'missing' : (str_contains($ht, 'FilesMatch') ? 'blocks logs, dumps and dotfiles; no directory listing' : 'outdated — deploy the Phase 10 version'));
        foreach (['ssl-manager.php' => 'unauthenticated SSL installer (AP-02) — delete it or protect it with a password', 'error_log' => 'PHP error log inside the web root — delete it (it is blocked by .htaccess)'] as $f => $why) {
            if (is_file(public_path($f))) {
                $this->add('WARN', 'public/'.$f, $why);
            }
        }
        $missing = array_values(array_filter(['backend/images/avatar/aa.jpg', 'backend/assets/images/mask/c.png'], fn ($f) => ! is_file(public_path($f))));
        if ($missing) {
            $this->add('WARN', 'Legacy template images', 'not in the repository: '.implode(', ', $missing).' (decorative; copy from the original template if wanted)');
        }
    }

    private function bytes(string $v): int
    {
        if ($v === '-1') {
            return -1;
        }
        $n = (int) $v;

        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n
        };
    }
}
