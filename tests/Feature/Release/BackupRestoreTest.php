<?php

/*
 * Phase 10 — backup and restore (php artisan mauzo:backup / mauzo:backup:restore).
 * Runs on SQLite and on MariaDB (phpunit.mariadb.xml): restores go into a SEPARATE database.
 */

use App\Models\Customer;
use App\Services\Backup\DatabaseBackup;
use App\Services\Backup\DatabaseRestore;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/m24-backup-test-'.bin2hex(random_bytes(4));
    config(['mauzo.backup.path' => $this->dir, 'mauzo.allow_destructive_db_commands' => false]);
    [$this->owner, $this->biz] = ownerWithBusiness();

    // The restore target: a separate SQLite file, or a separate MariaDB database.
    if (DB::getDriverName() === 'sqlite') {
        $this->target = $this->dir.'/restored.sqlite';
    } else {
        $this->target = DB::getDatabaseName().'_restore';
        DB::statement("DROP DATABASE IF EXISTS `{$this->target}`");
        DB::statement("CREATE DATABASE `{$this->target}`");
    }
});

afterEach(function () {
    DB::purge(DatabaseRestore::TARGET);
    if (DB::getDriverName() !== 'sqlite') {
        DB::statement("DROP DATABASE IF EXISTS `{$this->target}`");
    }
    if (is_dir($this->dir)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
            $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
        }
        rmdir($this->dir);
    }
});

/** Text that breaks naive dumpers: quotes, backslashes, newlines, ; at line end, unicode, template syntax. */
const AWKWARD = "O'Brien \"quoted\" back\\slash;\nline two;\r\n\ttab \${x} `tick` — Dar es Salaam ✓ 😀 -- not a comment";

test('backup then restore into a separate database brings every row back unchanged (verified by fingerprints)', function () {
    $c = customerFor($this->biz);
    $c->forceFill(['name' => AWKWARD, 'phone' => ''])->save();
    $p = productFor($this->biz, ['name' => 'Widget', 'unitprice' => 1234.5]);
    $nullCustomer = customerFor($this->biz);
    $nullCustomer->forceFill(['phone' => null])->save();

    $this->artisan('mauzo:backup')->assertSuccessful();
    $sets = DatabaseBackup::sets();
    expect($sets)->toHaveCount(1)
        ->and(is_file($sets[0]['sql']))->toBeTrue()
        ->and(gzdecode(file_get_contents($sets[0]['sql'])))->toStartWith('-- '.DatabaseBackup::FORMAT);
    $manifest = json_decode(file_get_contents($sets[0]['manifest']), true);
    expect($manifest['tables']['customer']['rows'])->toBe(Customer::count())
        ->and($manifest['sql_sha256'])->toBe(hash_file('sha256', $sets[0]['sql']));

    $this->artisan('mauzo:backup:restore', ['--database' => $this->target])
        ->expectsOutputToContain('VERIFIED')->assertSuccessful();

    $restored = DB::connection(DatabaseRestore::reconnect($this->target));
    expect($restored->table('customer')->where('id', $c->id)->value('name'))->toBe(AWKWARD)
        ->and($restored->table('customer')->where('id', $c->id)->value('phone'))->toBe('')
        ->and($restored->table('customer')->where('id', $nullCustomer->id)->value('phone'))->toBeNull()
        ->and((float) $restored->table('product')->where('id', $p->id)->value('unitprice'))->toBe(1234.5)
        ->and($restored->table('users')->count())->toBe(DB::table('users')->count())
        ->and($restored->table('business')->where('businessid', $this->biz->businessid)->exists())->toBeTrue();
    // Same totals as the source (real database sums, not a copy of the manifest).
    expect((float) $restored->table('product')->sum('unitprice'))->toBe((float) DB::table('product')->sum('unitprice'));
});

test('verification detects any changed, missing or extra row', function () {
    customerFor($this->biz);
    $this->artisan('mauzo:backup')->assertSuccessful();
    $this->artisan('mauzo:backup:restore', ['--database' => $this->target])->assertSuccessful();

    $restored = DB::connection(DatabaseRestore::reconnect($this->target));
    $restored->table('customer')->update(['name' => 'tampered']);
    $this->artisan('mauzo:backup:restore', ['--verify-only' => true, '--database' => $this->target])
        ->expectsOutputToContain('customer: row contents differ')->assertFailed();

    $restored = DB::connection(DatabaseRestore::reconnect($this->target));
    $restored->table('customer')->delete();
    $this->artisan('mauzo:backup:restore', ['--verify-only' => true, '--database' => $this->target])
        ->expectsOutputToContain('customer: 0 rows')->assertFailed();
});

test('restore refuses the live database, a non-empty target, a damaged file and foreign files', function () {
    $this->artisan('mauzo:backup')->assertSuccessful();
    $file = DatabaseBackup::sets()[0]['sql'];

    // Live database: refused unless MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true.
    $this->artisan('mauzo:backup:restore')->expectsOutputToContain('Refusing to overwrite the live application database')->assertFailed();
    expect(DB::table('users')->count())->toBeGreaterThan(0);

    // Non-empty target without --force.
    $this->artisan('mauzo:backup:restore', ['--database' => $this->target])->assertSuccessful();
    $this->artisan('mauzo:backup:restore', ['--database' => $this->target])->expectsOutputToContain('already has')->assertFailed();
    $this->artisan('mauzo:backup:restore', ['--database' => $this->target, '--force' => true])->expectsOutputToContain('VERIFIED')->assertSuccessful();

    // Damaged file: checksum no longer matches the manifest.
    $copy = $this->dir.'/mauzo24-copy-20000101-000000.sql.gz';
    copy($file, $copy);
    copy(preg_replace('/sql\.gz$/', 'manifest.json', $file), $this->dir.'/mauzo24-copy-20000101-000000.manifest.json');
    $gz = gzopen($copy, 'ab');
    gzwrite($gz, "DROP TABLE users;\n");
    gzclose($gz);
    $this->artisan('mauzo:backup:restore', ['backup' => $copy, '--database' => $this->target, '--force' => true])
        ->expectsOutputToContain('damaged or was changed')->assertFailed();

    // Not a Mauzo24 backup.
    $foreign = $this->dir.'/other.sql.gz';
    file_put_contents($foreign, gzencode("DROP TABLE users;\n"));
    $this->artisan('mauzo:backup:restore', ['backup' => $foreign, '--database' => $this->target, '--force' => true])
        ->expectsOutputToContain('not a Mauzo24 backup')->assertFailed();
    expect(DB::connection(DatabaseRestore::reconnect($this->target))->table('users')->count())->toBeGreaterThan(0);
});

test('old backup sets are pruned and --list shows the rest', function () {
    foreach (['20260101-010101', '20260102-010101', '20260103-010101'] as $i => $stamp) {
        DatabaseBackup::directory();
        file_put_contents("{$this->dir}/mauzo24-x-{$stamp}.sql.gz", gzencode('-- '.DatabaseBackup::FORMAT."\n"));
        file_put_contents("{$this->dir}/mauzo24-x-{$stamp}.manifest.json", json_encode(['format' => DatabaseBackup::FORMAT, 'created_at' => "2026-01-0{$i}T00:00:00Z", 'tables' => []]));
    }
    $this->artisan('mauzo:backup', ['--keep' => 2])->assertSuccessful();   // makes a 4th set, keeps the newest 2
    $ids = array_column(DatabaseBackup::sets(), 'id');
    expect($ids)->toHaveCount(2)->and($ids[1])->toBe('mauzo24-x-20260103-010101')
        ->and(is_file("{$this->dir}/mauzo24-x-20260101-010101.sql.gz"))->toBeFalse();
    $this->artisan('mauzo:backup', ['--list' => true])->expectsOutputToContain('mauzo24-x-20260103-010101')->assertSuccessful();
    // The folder is closed to the web even if it is ever moved under public/.
    expect(file_get_contents($this->dir.'/.htaccess'))->toContain('Require all denied');
});

test('--with-files zips uploaded files and restores them; archive paths cannot escape storage/app', function () {
    $rel = 'private/attachments/m24-backup-test/'.bin2hex(random_bytes(3)).'.txt';
    $abs = storage_path('app/'.$rel);
    @mkdir(dirname($abs), 0755, true);
    file_put_contents($abs, 'receipt scan');
    try {
        $this->artisan('mauzo:backup', ['--with-files' => true])->assertSuccessful();
        $set = DatabaseBackup::sets()[0];
        $zip = new ZipArchive;
        $zip->open($set['files']);
        expect($zip->locateName($rel))->not->toBeFalse()
            ->and(collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i))->filter(fn ($n) => str_starts_with($n, 'backups/')))->toBeEmpty();
        $zip->close();

        unlink($abs);
        $this->artisan('mauzo:backup:restore', ['--database' => $this->target, '--with-files' => true])->assertSuccessful();
        expect(file_get_contents($abs))->toBe('receipt scan');

        // Zip-slip: an entry like ../../evil.php is skipped.
        $evil = $this->dir.'/evil.zip';
        $z = new ZipArchive;
        $z->open($evil, ZipArchive::CREATE);
        $z->addFromString('../../m24-evil.php', '<?php echo 1;');
        $z->addFromString('private/attachments/m24-backup-test/ok.txt', 'ok');
        $z->close();
        expect((new DatabaseRestore)->restoreFiles($evil))->toBe(1)
            ->and(file_exists(base_path('m24-evil.php')))->toBeFalse()
            ->and(file_exists(dirname(storage_path()).'/m24-evil.php'))->toBeFalse();
    } finally {
        @array_map('unlink', glob(storage_path('app/private/attachments/m24-backup-test/*')) ?: []);
        @rmdir(storage_path('app/private/attachments/m24-backup-test'));
    }
});

test('backups are scheduled nightly (database) and weekly (with files)', function () {
    $events = collect(app(Schedule::class)->events())->map(fn ($e) => $e->command.' @ '.$e->expression);
    expect($events->first(fn ($c) => str_contains($c, 'mauzo:backup') && ! str_contains($c, '--with-files')))->toContain('40 2 * * *')
        ->and($events->first(fn ($c) => str_contains($c, 'mauzo:backup --with-files')))->toContain('10 3 * * 0');
});
