# Mauzo24 — Issues Requiring Approval

Items below were **deliberately not changed** in Phase 1 because they alter existing data, reported figures, user-visible behaviour, column definitions, or production infrastructure. Each has a recommendation and the exact action proposed.

| ID | Priority | Topic | Why approval is needed |
|---|---|---|---|
| AP-01 | High | Enforce `access_rights` | Will restrict employees who work today |
| AP-02 | **Urgent** | Secrets & production hardening | Infrastructure / credentials |
| AP-03 | High | Restore stock when sales/purchases/lines are deleted | Changes inventory figures |
| AP-04 | High | Money column types | Alters column definitions |
| AP-05 | Medium | Charset/collation unification | Alters column definitions, table rebuild |
| AP-06 | Medium | Unique keys & foreign keys | Requires data clean-up |
| AP-07 | Low | Normalise historic `Clpsed` / `Sales` values | Updates existing rows |
| AP-08 | Low | Archive `users_laravel` and unused tables | Removes tables |
| AP-09 | Low | Sales index "paid" totals | Changes reported figures |
| AP-10 | Low | Make business switching POST-only | UI change in header |
| AP-11 | Medium | Review users flagged by `mauzo:sync-memberships` | Account access decisions |
| AP-12 | Medium | Subscription expiry enforcement | Could lock out paying users |

---

### AP-01 — Enforce access rights
**Now:** `module:*` middleware runs in audit mode; would-be denials logged as `authz.module_would_deny`.
**Problem:** every employee was created with level 1 ("View only") for all modules although the app ignored it. Turning enforcement on immediately would stop workers from recording sales.
**Proposal:** (1) build the access-rights editor (Phase 2); (2) owners review rights, using the audit log to see what each worker actually does; (3) set `MAUZO_ENFORCE_ACCESS_RIGHTS=true`.

### AP-02 — Secrets & production hardening (urgent, ops)
1. **Rotate the production DB password** — the delivered archive contained the live `.env`. Consider rotating `APP_KEY` (invalidates sessions/remember cookies; no encrypted columns exist in the schema).
2. Production `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `APP_URL=https://…`.
3. Remove or password-protect `public/ssl-manager.php` (hosting provider's Auto-SSL installer; unauthenticated, can download & execute a binary) and the copy in the project root; block `public/error_log`.
4. Deploy step `npm ci && npm run build` (Breeze pages need `public/build/manifest.json`).

### AP-03 — Stock on delete
`transaction.destroy`, `purchases.destroy` and `transactionitem.destroy` remove rows without reversing stock (`product.qnty/totalprice`). Deleting a line also sets `amountpaid = amounttotal`.
**Proposal:** reverse stock with `StockService` inside the same transaction (sale: add back `qnty` and `qnty × unitprice`; purchase: subtract `qnty` and line total, floored at 0); keep `amountpaid` unless it exceeds the new total. Historic deletes cannot be reconstructed (only audit-logged from Phase 1 on).
**Status: implemented.** Whole sales and purchases: by AP-24 (Delete cancels the document and reverses its stock and payments). Single lines (`transactionitem.destroy`): by `App\Services\Operations\DocumentLineRemoval`. In one database transaction, a sale line's stock comes back at the cost it left with (`material_cost`). A purchase line's stock goes out at the line cost, floored at zero stock unless negative stock is allowed. The total and tax drop by that line only. `amountpaid` is kept unless it exceeds the new total, and the excess is refunded through the payment ledger, so cash and bank balances stay right. Refused: the last line of a document, lines already partly returned, and lines of cancelled or rejected documents or returns.

### AP-04 — Money column types
Change to `DECIMAL(15,2)`: `bank_info.balance`, `wakala_info.balance` (FLOAT), `trans_detail.material_cost`, `trans_detail.profit_bex` (`DECIMAL(10,0)` truncates cents), `asset.buying_price`, `asset.current_value`, `electricity_expense.amount` (varchar), and the `double` amount columns. Requires `mauzo:audit-data` to show 0 unparseable values first, a backup, and a maintenance window.

### AP-05 — Charset unification
Convert latin1 tables (`users`, `transactions`, `product`, `expenses`, `inventory`, `production`, `sysconfig`) to `utf8mb4_general_ci`. Fixes collation-mix errors, Swahili/emoji text, and is a prerequisite for FKs on `businessid`. Table rebuild; schedule off-hours.

### AP-06 — Constraints
After clean-up reported by `mauzo:audit-data`: `UNIQUE(business.businessid)`, `UNIQUE(transactions.businessid, transid)`, `UNIQUE(access_rights.businessid, userid)`, `UNIQUE(users.phone)`; then FKs (`trans_detail.transid`, `bank_trans.accid`, `wakala_trans.agentid`, `business.userid`, …). Change `units.businessid` from `int` to `varchar(100)` (table unused).

### AP-07 — Normalise historic vocabulary
`UPDATE expenses SET status='Closed' WHERE status='Clpsed'`; `UPDATE transactions SET type='Income' WHERE type='Sales'` (rows created via the edit form, invisible on dashboards). Readers already accept both.

### AP-08 — Archive unused tables
`users_laravel` (unused skeleton table with typo column), plus confirm whether `sysconfig`, `record_id` are still needed. Rename to `_archived_*` rather than drop.

### AP-09 — Sales index totals
`TransactionController@index` sums header `type = 'Sale'` (never stored), so "Sales paid" is always 0. Confirm intended meaning before changing the figure.

### AP-10 — POST-only switching
GET switching is kept for the existing header links. Changing the links to small forms and removing GET removes the (now low-impact) CSRF vector.

### AP-11 — Untrusted business pointers
Run `php artisan mauzo:sync-memberships` on production after deploying. Each listed user pointed at a business they neither own nor have rights in — possibly via the old open switch. They are moved back automatically; owners/admin should confirm whether any of them legitimately worked for that business (then add a membership) and review that business's data for tampering.

### AP-12 — Subscription expiry *(implemented in Phase 2 — decision now = which mode)*
Implemented as `subscriptions.enforcement` (Platform → Settings): `off`, `warn` (default) or `enforce` (read-only until renewed). Recommended rollout: run `mauzo:platform-setup` (grandfathers every existing business on the Legacy plan, no expiry), migrate customers to paid plans, then choose `enforce`.

Original note:
`business.expdate` / `users.expdate` are set (registration: +30 days) but never checked. Enforcing them is a commercial decision (grace period, read-only mode, payment flow via `subscription_payment`).

---

## Phase 2 additions

| ID | Priority | Topic | Why approval is needed |
|---|---|---|---|
| AP-13 | High | Default plan prices (TZS) | Seeded prices (Basic 15k/42k/150k, Standard 30k/85k/300k, Premium 60k/170k/600k per month/quarter/year) are placeholders — confirm commercial pricing in Platform → Plans |
| AP-14 | Medium | Who receives the first platform-owner role | `php artisan mauzo:platform-owner <phone>` must be run once on the server; legacy `users.role = admin` accounts already have it |
| AP-15 | Medium | Mobile-money gateway integration | Requires provider contracts/API keys (M-Pesa, Airtel, or an aggregator) and a signed webhook endpoint |
| AP-16 | Low | Restore theme images | `public/backend/images/*` and theme avatar/mask images are missing from the repository (404s); copy them from the server |
| AP-17 | Low | Outbound e-mail | Configure cPanel SMTP (`MAIL_MAILER=smtp`); delivered `.env` uses the `log` mailer |

---

## Phase 3 additions

| ID | Priority | Topic | Why approval is needed |
|---|---|---|---|
| AP-18 | High | Switch legacy employees to enforced RBAC | Run `php artisan mauzo:rbac-convert-legacy --dry-run`, have owners review it, convert, then set `MAUZO_ENFORCE_ACCESS_RIGHTS=true`. Converted users are enforced immediately; employees not yet converted stay in audit mode |
| AP-19 | Low | Production module screens | `production.view/manage` permissions are reserved, but the module has no screens yet. This is a scope decision for Phase 4 |
| AP-20 | Medium | API tokens for mobile clients | `/api/v1` is session-based (same-origin). Token auth needs Laravel Sanctum, a new dependency, and a token table |

---

## Phase 4 additions

| ID | Priority | Topic | Why approval is needed |
|---|---|---|---|
| AP-21 | Medium | Convert `transactions` (latin1) to utf8mb4 (part of AP-05) | Line↔header joins convert `transid` per row. With 60,000 sales a cold dashboard load takes 1–4 s, compared with ~0.2 s cached. Converting the table rewrites it, so it needs a maintenance window and a backup |
| AP-22 | Low | Daily stock snapshots | The legacy schema keeps only current stock. An inventory-value trend needs a new snapshot table and a scheduled job (cron on cPanel) |
| AP-23 | Low | Payment method for quick sales and older sales | Quick sales (store_easy) and pre-Phase 4 sales have no payment method ("Not recorded"). Options: default quick sales to cash, or leave them unknown |

---

## Phase 5 additions

| ID | Priority | Topic | Why approval is needed |
|---|---|---|---|
| AP-24 | High | "Delete" now cancels or reverses financial documents | Sales, bills, expenses, bank entries and wakala entries are kept with status `Cancelled`/`Reversed`, and their stock and money effects are reversed. They are no longer removed. This resolves AP-03 but changes what users see: cancelled records stay in history. Confirm before deploying |
| AP-25 | Medium | Default business settings | Defaults: tax off, negative stock **not allowed**, cashier discount limit 100 %, credit-limit action "hold for approval". Businesses that today sell below zero stock will see "Not enough stock" until an owner enables negative stock. Confirm the defaults or switch to allowing negative stock |
| AP-26 | Low | Scheduler cron on cPanel | Recurring expenses post through `php artisan schedule:run` (one cron line per minute). Without it, owners must press *Run now* |
| AP-27 | Low | Loyalty programme | Optional in the brief and not built. It needs rules (points per amount, redemption value, expiry) from the business owners |

AP-03 (stock on delete) is **implemented**: whole documents by AP-24, single lines by `DocumentLineRemoval`. AP-19 (production screens) is **implemented** in Phase 5.

---

## Phase 6 additions

| ID | Priority | Topic | Why approval is needed |
|---|---|---|---|
| AP-28 | High | SMTP for document emails | Production needs `MAIL_MAILER=smtp` and host / user / password in `.env` (cPanel mail or a provider). Until then emails go to the log and nothing is delivered |
| AP-29 | Medium | New Composer dependencies | `dompdf/dompdf` (PDF) and `chillerlan/php-qrcode` (QR codes). Both are pure PHP and need the `dom`, `mbstring` and `gd` extensions, which are standard on cPanel. Deploy with `composer install --no-dev` and keep `storage/fonts` writable |
| AP-30 | Medium | TRA fiscalization (EFD / VFD) | Only the integration interface exists, and documents state they are not fiscal receipts. A real driver needs an authorised VFD provider (contract, API credentials) or a connected EFD. This is a business and legal decision |
| AP-31 | Low | Currencies other than TZS | Documents can be issued in USD and other currencies, but the dashboard and receivables add amounts without conversion. Either restrict documents to TZS or add exchange rates in a later phase |

---

## Phase 7 additions

| ID | Priority | Topic | Why approval is needed |
|---|---|---|---|
| AP-32 | Medium | New Composer dependency `openspout/openspout` ^4.33 | Streaming XLSX writer (pure PHP; needs the `zip`, `xmlwriter` and `zlib` extensions, which are standard on cPanel). Chosen over Laravel Excel / PhpSpreadsheet because those hold the whole workbook in memory: OpenSpout exported 60,000 rows with a 30 MB peak |
| AP-33 | Medium | Queue worker started by the scheduler | Large exports and scheduled reports use the `database` queue. On cPanel the scheduler starts `queue:work --stop-when-empty --max-time=55` every minute, which needs the scheduler cron (AP-26). On a VPS a supervised worker is better; set `MAUZO_REPORTS_QUEUE` and run a permanent worker instead |
| AP-34 | Low | Export retention and PDF limit | Export files are deleted after 7 days (`MAUZO_REPORTS_KEEP_DAYS`). PDFs show at most 500 rows (`MAUZO_REPORTS_PDF_MAX_ROWS`; dompdf needs about 0.2 MB per row). Confirm the values, or raise them on hosts with more memory |

AP-21 (convert `transactions` to utf8mb4) now also speeds up full-year reports on very large businesses (for example, sales profitability over 60,000 invoices takes about 7 s).

---

## Phase 8 additions

| ID | Priority | Topic | Why approval is needed |
|---|---|---|---|
| AP-35 | Medium | Swahili as the default language for everyone | The phase requires Swahili by default (`APP_LOCALE=sw`). Existing users who have never chosen a language will see Swahili after deployment until they switch (one click in the top bar; the choice is saved). Set `APP_LOCALE=en` in `.env` to keep English as the default instead. Tests always run in English |
| AP-36 | Low | Time zone of locally typed times | Timestamps recorded by the system (`created_at`, `paid_at`, …) are stored in UTC and shown in each user's time zone (default Africa/Dar_es_Salaam). Sale and expense dates typed by users (`transdate`, `expdate`) were stored as typed and are shown unchanged. Converting them would change how historic records display, so it was not done. Decide whether to keep storage in UTC (`APP_TIMEZONE=UTC`) or move the app to Africa/Dar_es_Salaam. Changing the setting needs a one-off data review |
| AP-37 | Medium | Review of the Swahili translations | `lang/sw.json` (about 3,000 strings) was written by the developer. Accounting and stock terms should be checked by a native-speaking user or accountant before go-live. Corrections only need edits to `lang/sw.json` (no code change) |
| AP-38 | Low | Self-hosted jQuery and Select2 | jQuery 3.6.0 and Select2 4.0.13 (MIT) are now served from `public/backend/vendor` instead of `code.jquery.com` / `cdnjs`. The versions are the same; this removes the runtime dependency on third-party CDNs |

---

## Phase 9 additions

| ID | Priority | Topic | Why approval is needed |
|---|---|---|---|
| AP-39 | Medium | New Composer dependency `laravel/sanctum` ^4.4, and the API token policy | Sanctum is pure PHP and cPanel-compatible; it was installed alone, with no other package changed in `composer.lock`. Confirm the defaults: tokens last 30 days (`MAUZO_API_TOKEN_TTL_DAYS`), idle tokens are revoked after 60 days, at most 10 tokens per user, and rate limits of 120 requests a minute (60 writes) per token. Run the nightly `mauzo:api-prune` through the scheduler cron (AP-26) |
| AP-40 | Low | Push notifications for the mobile app | Approval requests, low stock and subscription reminders could be pushed to phones through Firebase Cloud Messaging. This needs a Firebase project and its server key (credentials), and the users' consent. Until then the app polls `GET /notifications` |
| AP-41 | Low | Browser access to the API with the session | First-party pages can call `/api/v1` with the session cookie (CSRF-protected) when the site's domain is listed in `SANCTUM_STATEFUL_DOMAINS` (default: localhost and `APP_URL`). Set `APP_URL` correctly in production. Mobile apps use tokens and are not affected |


---

## Phase 10 additions

| ID | Priority | Topic | Why approval is needed |
|---|---|---|---|
| AP-42 | **High** | Upgrade to Laravel 12 | Laravel 11 is past its security-support window. Phase 10 updated every package within the existing constraints (Laravel 11.28 → 11.57.2), which closed the critical and high dependency advisories. Five Laravel advisories remain that are fixed only in 12.x/13.x; they are mitigated (see `KNOWN_LIMITATIONS.md` L1). The upgrade changes `composer.json` constraints (Laravel 12, Sanctum 4.x is compatible) and needs the full suite on both databases plus a browser pass. Proposed as the first task after go-live |
| AP-43 | **Urgent** | Production `.env` values | The delivered production `.env` has `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug`, `MAIL_MAILER=log` and `APP_URL=http://localhost`. With debug on, any error page shows code, SQL and configuration. Set the values from `.env.production.example` (`APP_DEBUG=false`, `APP_ENV=production`, `APP_URL=https://…`, SMTP, `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`) on the server, then run `php artisan config:cache` and `php artisan mauzo:deploy-check`. Only the server owner can do this; credentials were not touched |
| AP-44 | Low | Pre-computed daily summaries for very large businesses | The first dashboard load after data changes takes about 3 s at 60,000 sales (then about 0.2 s from the cache). Daily summary tables would make it constant, but they add a second source of truth that must be rebuilt after corrections. Not needed at current data sizes |
| AP-45 | Medium | Off-server backup destination | `mauzo:backup` keeps 14 nightly sets on the same server. Choose where copies go (cPanel remote backup, a download routine, or object storage, which needs credentials) and how often |

AP-02 reminder: `ssl-manager.php` (an unauthenticated AutoSSL installer) and `public/error_log` are no longer tracked in git, but they still exist on the server. Delete them there; `mauzo:deploy-check` warns until they are gone.
