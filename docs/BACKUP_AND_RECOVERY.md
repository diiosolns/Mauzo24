# Backup and recovery

Mauzo24 makes its own backups in PHP, with no `exec()` and no `mysqldump`, so they work on cPanel shared hosting. Every backup carries a manifest that proves a restore is complete. The manifest holds each table's row count and a SHA-256 fingerprint of all its rows.

| Command | What it does |
|---|---|
| `php artisan mauzo:backup` | Backs up the database to `storage/app/backups` and deletes sets beyond `MAUZO_BACKUP_KEEP` (14) |
| `php artisan mauzo:backup --with-files` | Same, plus a zip of uploaded files (`storage/app`: attachments, logos, document files) |
| `php artisan mauzo:backup --list` | Lists the backup sets, newest first |
| `php artisan mauzo:backup:restore --database=NEW_DB` | Restores the newest backup into an **empty** database and verifies every table |
| `php artisan mauzo:backup:restore <id or file> --database=NEW_DB` | Restores a specific backup |
| `php artisan mauzo:backup:restore --verify-only --database=DB` | Compares a database with a backup's manifest without changing anything |
| `php artisan mauzo:backup:restore … --with-files` | Also extracts the files zip into `storage/app` (never deletes existing files) |

## What a backup set contains

```
storage/app/backups/
  mauzo24-<database>-20261202-024000.sql.gz          schema + data (gzip), one statement per line
  mauzo24-<database>-20261202-024000.manifest.json   tables, row counts, SHA-256 per table, file checksum
  mauzo24-<database>-20261202-024000.files.zip       only with --with-files
```

- **Consistent:** all tables are read inside one transaction (an InnoDB consistent snapshot), so a sale and its lines are never half-copied.
- **Complete:** all tables are included, the legacy and new ones, with the `migrations` table. Only the rows of `sessions`, `cache`, `cache_locks`, `jobs`, `failed_jobs` and `job_batches` are skipped; their structure is kept (`config/mauzo.php` → `backup.skip_data`).
- **Exact:** text with quotes, backslashes, new lines, emoji and binary data comes back byte for byte. Dates are handled in UTC, so TIMESTAMP values do not shift.
- **Private:** the folder is outside the web root and also contains an `.htaccess` with `Require all denied`. Backups hold customer data, so treat them like the database itself.

## Schedule

The scheduler cron (`* * * * * cd /home/<account>/<app> && php artisan schedule:run >> /dev/null 2>&1`) runs:

- the **database** backup every night at 02:40;
- the backup **with files** every Sunday at 03:10.

Set `MAUZO_BACKUP_SCHEDULE=false` to switch both off, for example when the host's own backups are used instead.

**Copy backups off the server.** A disk failure or a compromised account loses everything stored on the same server. Use cPanel → File Manager (download), cPanel → Backup Wizard, or the host's remote backup, at least weekly. `php artisan mauzo:deploy-check` warns when the newest backup is older than 26 hours.

## Recovery procedure

The safe way never overwrites the live database. You restore into a new database, check it, then switch to it.

1. **Stop changes:** `php artisan down` (optional, but avoids sales recorded during the switch being lost).
2. **Create an empty database** in cPanel → MySQL Databases (for example `account_mauzo_restore`), and add the application's MySQL user to it with **ALL PRIVILEGES**.
3. **Restore and verify:**
   ```bash
   php artisan mauzo:backup --list
   php artisan mauzo:backup:restore mauzo24-account_mauzo-20261202-024000 --database=account_mauzo_restore
   ```
   The command stops if the backup file was damaged or changed (its checksum no longer matches the manifest), or if it is not a Mauzo24 backup. It must end with:
   `VERIFIED: all N tables in 'account_mauzo_restore' match the backup (row counts and SHA-256 fingerprints).`
4. **Switch:** set `DB_DATABASE=account_mauzo_restore` in `.env`, then run `php artisan config:cache` and `php artisan migrate --force` (this applies nothing if the backup was made with the same version).
5. **Files (if needed):** `php artisan mauzo:backup:restore <id> --database=account_mauzo_restore --with-files --force`. Or unzip the `.files.zip` into `storage/app` with File Manager.
6. `php artisan up`, then `php artisan mauzo:deploy-check`.
7. Keep the old database until owners confirm that the figures are right.

### Restoring over the live database (not recommended)

This is refused unless `MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true`. Set the flag for one run only, then set it back to `false`:

```bash
php artisan mauzo:backup:restore <id> --force
```

### Backups made by other tools

`mauzo:backup:restore` only accepts its own format. Restore a cPanel or phpMyAdmin dump with phpMyAdmin → Import, or with `mysql` on a VPS. Then run `php artisan migrate --force`; migrations are additive, see [DATABASE_MIGRATION.md](DATABASE_MIGRATION.md).

## Restore drill (done for this release)

| Source | Rows | Backup | Restore + verify | Independent check |
|---|---|---|---|---|
| Demo database, 60,001 sales (94 tables) | 188,276 | 3.6 s, 3.1 MB | 4.5 s, VERIFIED | `CHECKSUM TABLE` and `SHOW CREATE TABLE` identical for all tables except `cache` and `sessions` (rows skipped by design); sales total 1,371,306,300 in both |
| Supplied reference schema (39 tables) | — | VERIFIED | VERIFIED | then passed `scripts/verify-nondestructive-migration.sh` |
| Production copy (41 tables) | 48 | VERIFIED | VERIFIED | then passed `scripts/verify-nondestructive-migration.sh` |

Repeat the drill every quarter: restore the newest backup into a scratch database with `--database=` and keep the VERIFIED line.

## Automated tests

`tests/Feature/Release/BackupRestoreTest.php` runs on SQLite and MariaDB. It covers:

- a full round trip with awkward text and NULL versus empty values;
- detection of changed and deleted rows;
- refusal of the live database, of non-empty targets, of damaged files and of foreign files;
- retention and listing;
- the files zip, including zip-slip protection;
- the schedule.
