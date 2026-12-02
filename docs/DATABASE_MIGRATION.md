# Database migration guide

## Principles (all phases)

1. **Additive only.** Migrations create tables, add nullable or defaulted columns, and add indexes. They never drop, rename or retype an existing legacy table or column, and never rewrite existing rows. Exceptions need an approval item (`APPROVALS_REQUIRED.md`: AP-04 money types, AP-05 charsets, AP-06 keys, AP-07 historic values, AP-08 archiving). None of them is applied.
2. **Idempotent.** Every migration checks `hasTable` or `hasColumn` and the index name first, so it runs safely on a database that was partly migrated by hand.
3. **Legacy-safe.** Legacy tables carry zero-date defaults, and MySQL strict mode rejects *any* `ALTER` on them. Migrations that touch such tables relax `NO_ZERO_DATE` and `NO_ZERO_IN_DATE` for their own session only (`withLegacyDateMode`) and change no column definition.
4. **No destructive rollbacks in production.** `migrate:rollback`, `migrate:reset`, `migrate:refresh`, `migrate:fresh` and `db:wipe` are blocked unless `MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true`, because production runs with `APP_ENV=local`.

## What the migrations add

The 43 migrations take the supplied 39-table schema to 94 tables. No legacy column is changed.

| Phase | Adds |
|---|---|
| 0 (legacy) | `0000_00_00_*`, `0001_01_01_*` and `2024_10_18_*` build the supplied legacy schema and Laravel's `cache` / `jobs` / `sessions` on an **empty** database; on an existing database they find the tables and do nothing |
| 1 | `audit_logs`, `business_user` (memberships), `users.remember_token`, tenant indexes on legacy tables |
| 2 | subscription plans, prices and features; business subscriptions, invoices, payments, refunds, events; platform roles, settings and announcements; notifications |
| 3 | `permissions`, `roles`, `permission_role`, `business_role_assignments`, `permission_changes`, `rbac_managed_users` |
| 4 | analytics indexes on `transactions`, `trans_detail` and `expenses` |
| 5 | stock ledger, locations, batches, counts; payments and allocations; accounts ledger; purchase orders, goods receipts, returns; recurring expenses; income entries; attachments; business settings; plus nullable columns on legacy tables (e.g. `expenses.account_id`) |
| 6 | documents, document lines, numbering, templates, deliveries, public tokens |
| 7 | report exports, report schedules |
| 8 | `user_preferences` |
| 9 | `personal_access_tokens`, `api_devices`, `api_idempotency_records`, `sync_tombstones`, sync indexes on 9 tables |
| 10 | none (no schema change) |

`docs/DATABASE_COMPATIBILITY.md` maps every legacy table, type and value. It also describes the compatibility services that read legacy values such as `Clpsed`, `Sales` and `Income`.

## Upgrade procedure for an existing database

1. **Back up:** `php artisan mauzo:backup --with-files`, and copy the files off the server. Also take a cPanel backup of the database.
2. **Prove it on a copy first.** On a test machine or a scratch database:
   ```bash
   php artisan mauzo:backup:restore <backup-id> --database=mauzo_verify      # restore + VERIFIED
   DB_HOST=127.0.0.1 DB_USERNAME=... DB_PASSWORD=... scripts/verify-nondestructive-migration.sh mauzo_verify
   ```
   The script snapshots every legacy table definition, plus a CRC32 fingerprint of every pre-existing column's data. It then runs the migrations and compares. Both lines must say `OK`:
   ```
   OK: data in every pre-existing column of every legacy table is unchanged (row count + CRC32 sum/xor per table)
   OK: every legacy table definition preserved; changes above are additions only.
   ```
   It refuses database names that contain `prod` and the production database name.
3. **Migrate production:** `php artisan down`, then `php artisan migrate --force`, `php artisan mauzo:platform-setup`, `php artisan mauzo:rbac-sync`, `php artisan optimize`, `php artisan up`.
4. **Check:**
   - `php artisan mauzo:deploy-check` should show "Migrations … none pending".
   - `php artisan mauzo:audit-data` gives a read-only report of legacy data problems.
   - Owners confirm that their sales, stock and balances look the same as before.

## Verification done for this release (Phase 10)

| Database | Result |
|---|---|
| Supplied reference schema, 39 tables (restored from a Mauzo24 backup) | 43 migrations applied; both `OK` lines |
| Production copy, 41 tables, 48 rows (restored from a Mauzo24 backup) | 43 migrations applied; both `OK` lines |
| Demo database, 60,001 sales | Dashboard and report totals equal raw SQL sums to the cent (454 / 10,812,000 and 60,001 / 1,350,815,100 sales; expenses 7,630,000 and 7,652,000) |
| Test suites | Full suite on SQLite and on MariaDB 10.11 (see TEST_RESULTS.md) |

## Indexes and performance

Phases 4, 5, 7 and 9 add composite indexes. Examples are `(businessid, transdate)` and `(businessid, updated_at, id)` on the synchronised tables, plus ledger indexes. Indexes are created with `withLegacyDateMode` where needed. Adding them to a large `transactions` table takes seconds to minutes and locks writes on that table on MySQL 5.7, so migrate during a quiet hour.

## Later, with approval

The structural improvements below need data clean-up and a decision first. They are listed in `APPROVALS_REQUIRED.md`:

- `DECIMAL` money columns (AP-04);
- one charset and collation (AP-05);
- foreign keys and unique business ids (AP-06);
- normalising historic status values (AP-07);
- archiving `users_laravel` (AP-08).
