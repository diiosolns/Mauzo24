# Mauzo24 — Database Compatibility Report

Reference: `nizyxhmy_mauzo24` phpMyAdmin dump (MariaDB 11.4.13, structure only, 39 tables, generated 2026-11-29).
Verified on MariaDB 10.11 and SQLite (tests).

## 1. Laravel migrations vs. the real schema

| Migration set | Before Phase 1 | Risk | Now |
|---|---|---|---|
| `0001_01_01_000000/1/2` (skeleton) | Create Laravel `users`(email login), `sessions`, `cache`, `jobs`…; `down()` drops them | Production `users` is the legacy table; rollback = **all accounts deleted** | No-op (kept for history) |
| `2024_10_18_*` (25 files) | Each creates `<plural>(id, timestamps)`; `down()` drops it | 6 names collide with live tables (`access_rights`, `bank_trans`, `cache_locks`, `expenses`, `transactions`, `wakala_trans`) → rollback = **data loss**; `up()` fails on prod | No-op (kept) |
| none | — | No migration described the real schema; fresh environments impossible | `0000_00_00_000000_create_legacy_mauzo24_schema.php` reproduces the dump (create-if-missing, irreversible by design) |

### Fidelity of the legacy-schema migration (fresh MariaDB vs. dump)

Compared via `information_schema.COLUMNS` (397 columns: name, type, nullability, default, collation) and table collations:

* **All columns and table collations identical**, except:
  * `expenses.created_at` default: dump `'0000-00-00 00:00:00'` → fresh `current_timestamp()` (strict SQL modes reject zero dates on new tables). Production is untouched.
  * Redundant duplicate indexes on `id` (`UNIQUE KEY id` on `inventory`, `product`, `transactions`, `users`, `ratios`; `KEY id_2` on `ratios`) are not recreated — they duplicate the primary key.
* `business.expdate DEFAULT current_timestamp()` on a varchar is MariaDB-only; on MySQL/SQLite it is created with an empty-string default.

### Phase 1 migrations (all additive)

| Migration | Change | Reversible |
|---|---|---|
| `2026_11_30_000001_add_remember_token_to_users_table` | `users.remember_token varchar(100) NULL` | drops that column only |
| `2026_11_30_000002_create_business_user_table` | new table + backfill (inserts only) | drops the new table |
| `2026_11_30_000003_create_audit_logs_table` | new table | drops the new table |
| `2026_11_30_000004_add_tenant_indexes_to_legacy_tables` | 30 non-unique `m24_*` indexes on 22 tables | drops only `m24_*` indexes |

Verified on a copy of production (`scripts/verify-nondestructive-migration.sh`): `CHECKSUM TABLE` identical on all 37 legacy tables before/after; every line of every legacy `SHOW CREATE TABLE` preserved; the only differences are the indexes and `remember_token` listed above.

## 2. Investigation results

### 2.1 `businessid` types and collations

| Table(s) | Type | Collation |
|---|---|---|
| most tenant tables | `varchar(100)` | `utf8mb4_general_ci` |
| `production` | `varchar(200)` | **latin1_swedish_ci** |
| `transactions`, `product`, `expenses`, `inventory`, `users` | `varchar(100)` | **latin1_swedish_ci** |
| `units` | **`int(11)`** | utf8mb4 |

Consequences: joins on `businessid` between latin1 and utf8mb4 tables cannot use indexes efficiently and can raise *Illegal mix of collations* for non-ASCII values; foreign keys between them are impossible without conversion; `units` cannot hold `MB25…` identifiers at all (the table is unused by the code).
**Compatibility approach:** the app only compares `businessid` to PHP values (never column-to-column across charsets). New tables use `utf8mb4_general_ci` to match `business`. Conversion is **AP-05**.

Defaults `'SPS0001'` on `inventory/product/production.businessid` are leftovers from an earlier single-tenant product; the app always supplies the value.

### 2.2 String dates

| Column | Type | Written as |
|---|---|---|
| `asset.acquired_date`, `bank_trans.transdate`, `wakala_trans.transdate` | varchar(30) | HTML date input `Y-m-d` |
| `business.expdate` | varchar(30) DEFAULT current_timestamp() | Carbon `Y-m-d H:i:s` |
| `users.expdate` | varchar(30) DEFAULT '2022-11-11' | Carbon / form date |
| `payment.paycreated_at`, `production.productioncreated_at`, `subscription_payment.expcreated_at`, `sysconfig.excreated_at` (int!) | varchar/int | unused by current code |

Note the `*created_at` names: an earlier global search-and-replace turned `date` into `created_at` (`paydate → paycreated_at`, `updated_at → upcreated_atd_at` in `users_laravel`). They are real column names and must not be renamed without approval.
**Compatibility:** `App\Support\Legacy\LegacyDate::parse()` reads all observed formats (incl. zero dates → null). Writes keep the legacy format. `mauzo:audit-data` counts unparseable values.

### 2.3 Monetary values

| Column | Type | Issue |
|---|---|---|
| `asset.buying_price`, `asset.current_value`, `electricity_expense.amount` | varchar(100) | sums done in PHP; "1,000" would sum as 1 |
| `bank_info.balance`, `wakala_info.balance` | **FLOAT** (single precision) | ~7 significant digits: 12,345,678.90 cannot be represented exactly |
| `trans_detail.material_cost`, `trans_detail.profit_bex` | **decimal(10,0)** | cents are truncated on every line |
| `subscription_payment.amount` | int | — |
| everything else | double | binary floating point |

**Compatibility:** `LegacyMoney::parse/round/sum`; balances are rounded to 2 dp on write. Type changes to `DECIMAL(15,2)` are **AP-04**.

### 2.4 `users` vs `users_laravel`

* `users` (latin1) is the real account table: phone login, `role`, `businessid` pointer, `expdate`, legacy `password varchar(100)`. Authentication (`config/auth.php` → `App\Models\User`) uses it.
* `users_laravel` is the renamed Laravel skeleton table (e-mail login) — **unused by code**; contains the typo column `upcreated_atd_at`. Recommend archiving after confirming it is empty (**AP-08**).
* `users` lacks `remember_token` (added) and `email_verified_at` (e-mail verification not supported).
* `users.phone` is not unique in the DB (the app validates uniqueness); `username` is unique and equals the phone.
* `role` default `'user'` is not used by the app; values in code: `admin`, `Owner`, `Worker`, `Worker2`.

### 2.5 Transaction types

| Column | Values written by code | Read by |
|---|---|---|
| `transactions.type` | `Income` (sale), `Purchase`; `Sales` via the edit form (now normalised); free text via scan (now `Income`/`Purchase` only) | dashboards count `Income` and `Purchase` only; lists use `Sales`+`Income` |
| `transactions.category` | `Invoice`, `Bill`, or = type (scan) | — |
| `transactions.transname` | `Sales`, `Purchases`, or type | display |
| `trans_detail.type` | `Sale` (product), `Income` (service from `dropdown`), `Purchase` | list totals |
| `bank_trans.type` | `Deposite` (sic), `Withdraw` | |
| `wakala_trans.type` | `Cash-In`, `Cash-Out` | |

`trans_detail.itemid` is polymorphic: product id for `Sale`/`Purchase`, dropdown id for `Income` lines.
**Compatibility:** `App\Support\Legacy\TransactionTypes` (constants + `normalise()`); writers keep the legacy literals.

### 2.6 Status and approval values

| Table | Values in code | Note |
|---|---|---|
| `product.status` | `Closed` = **active/listed** (lists filter `status='Closed'`), default `Open` | counter-intuitive but load-bearing |
| `transactions.status` | `Closed`, default `Open` | |
| `expenses.status` | `Clpsed` (typo, historic), now `Closed`; default `Open` | `LegacyStatus::isClosed()` accepts both |
| `approval` (all) | `Accepted`, default `Pending` | no approval workflow exists |
| others | `Active` | |

### 2.7 `access_rights`

One row per (business, user) with ten integer module columns (0–3). Created with all `1` for every new employee; previously never read. Now read by `AccessRights` (audit mode). No unique key on (businessid, userid) — duplicates possible (`m24_access_rights_biz_user` index added, uniqueness = **AP-06**).

### 2.8 Referential integrity

The dump has **no foreign keys and no secondary indexes**. Relationships are implicit:

```
business.businessid ─< users.businessid, product, transactions, trans_detail, customer, expenses, …
business.userid     >─ users.id
transactions.transid ─< trans_detail.transid   (string, not unique-constrained)
trans_detail.itemid  >─ product.id | dropdown.id
transactions.customerid >─ customer.id
bank_trans.accid >─ bank_info.id ;  wakala_trans.agentid >─ wakala_info.id
access_rights.(businessid,userid)
```

Adding FKs requires: charset alignment (latin1 ↔ utf8mb4), orphan clean-up, signed/unsigned alignment and a unique key on `business.businessid`. `php artisan mauzo:audit-data` reports the blocking data (orphans, cross-tenant references, duplicate `businessid`/`transid`). Proposal: **AP-06**.

## 3. Compatibility services (code)

| Class | Purpose |
|---|---|
| `Support\Legacy\LegacyMoney` | parse/round/sum string & float money |
| `Support\Legacy\LegacyDate` | parse varchar dates in all observed formats |
| `Support\Legacy\TransactionTypes` | canonical type literals + alias normalisation |
| `Support\Legacy\LegacyStatus` | status vocabulary incl. typo |
| `Services\Auth\LegacyPasswordService` | md5/sha1 → bcrypt upgrade at login |
| `Services\Tenancy\BusinessIdGenerator` | `MB25` + id, collision-safe |
| `Services\Finance\TransactionNumber` | `24` + 6-digit id document numbers |
| `Console\Commands\AuditLegacyData` | read-only data-quality report |
