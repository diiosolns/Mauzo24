# Phase 5 — Business Operations

Branch: `phase-05-business-operations` (from `main` at 5090542) — committed locally, **not pushed, not merged**.

Phase 5 completes the day-to-day operating modules on top of the legacy schema. It does not replace them. All existing screens keep working. Legacy "delete" actions on financial documents now **reverse** them (the record is kept with a status), so that stock, account balances and the audit trail stay consistent.

---

## 1. Design principles

| Rule | How it is applied |
|---|---|
| Preserve data, never drop or rename | One additive migration. New tables plus nullable columns on legacy tables. `down()` removes only what it added. Proven on a restored production schema (§4) |
| Real database calculations | Balances, stock on hand, valuation, receivables, payables and cash flow are all computed from rows. Nothing is hard-coded or cached as truth |
| Atomic, safe postings | Every posting runs inside a DB transaction with `lockForUpdate` on the product or account row |
| No duplicate postings | POS, purchase orders, receipts and payments carry an `idempotency_key` (`idempotency_keys` table). A double-click or retry returns the first result |
| Safe reversals | Stock movements and account entries are **immutable**: the model throws on update/delete. A reversal writes opposite entries and marks the original. Reversals are idempotent |
| Responsible user and audit | Every movement or entry stores `user_id`. Every document action writes `audit_logs` (`sale.created`, `sale.cancelled`, `expense.reversed`, …) |
| No negative stock unless configured | `stock.allow_negative` business setting (default off). An issue that would go negative raises `InsufficientStock`, shown as a friendly error |
| Business isolation | Every query is scoped by `businessid` from `BusinessContext`. Cross-business ids return 404 (tested). Attachments live on the private disk and are downloaded through a permission-checked route |
| Role-based permissions | 12 new permissions in `config/rbac.php`. Every one of the 95 `ops.*` routes carries `permission:` middleware, with plan-feature gates as in Phase 3 |
| cPanel compatible | No new PHP extensions, queues or daemons. Recurring expenses use the Laravel scheduler (one cron line) and can also be run with the **Run now** button |

## 2. Completed workflows

### 2.1 Sales (`/ops/pos`, `/ops/sales/*`)
- **POS:** barcode scan (Enter or camera), live product search, cart with qty, price and line discount, plus an invoice discount.
  - Business tax: inclusive or exclusive, per-product tax exemption.
  - Walk-in or registered customer; sell-from location.
  - Split payments (cash, mobile money, bank transfer, card, cheque), each optionally posted to a cash/bank/mobile-money account. Shows change due and the credit balance.
- **Cash, credit and partial sales:** the unpaid balance becomes a receivable. Payments are recorded per document (`transaction_payments`), and the legacy `amountpaid`/`payment` columns are kept in sync.
- **Approval when configured:**
  - A credit sale above the customer's credit limit can be **blocked** or **held for approval** (setting `sales.credit_limit_action`); all credit sales can also be held.
  - A discount above `sales.max_discount_percent` is held as well.
  - Held sales are `Pending` and move no stock and no money until approved. Approving needs `sales.approve`; rejecting keeps the record.
- **Cancellation:** stock is put back at its original cost, payments are reversed out of their accounts, and the status becomes `Cancelled` with a reason. The legacy *Delete* button now cancels.
- **Returns:**
  - A partial or full return creates a credit note (category `Return`, negative amounts, linked by `reference_transid`).
  - Refund in cash or to an account, or keep the value as customer credit.
  - Optional restock; damaged goods are not restocked.
  - Returned quantities are tracked per line, so you cannot return more than was sold.
- **Exchanges:** a return plus a new sale paid by the credit note.
- **Receipt:** printable (80 mm-friendly), with an optional footer from settings.
- **History:** the legacy sales lists remain; the new sale page shows lines, payments, returns and the audit history.

### 2.2 Customers and receivables (`/ops/receivables`, `/ops/customers/{id}/statement`)
- Balances per customer: open invoices minus credit notes minus payments.
- Credit limit, default discount rate and payment terms (days).
- Customer payments are allocated to the oldest open invoices.
- Statement with running balance and closing balance; printable.
- **Not implemented (optional):** loyalty points (§5).

### 2.3 Purchases and suppliers (`/ops/suppliers`, `/ops/purchase-orders`, `/ops/goods-receipts`, `/ops/bills/*`)
- **Supplier profiles:** contact person, TIN, payment terms, notes. History of orders, bills and payments; payables ageing.
- **Purchase orders:** draft → ordered (optional approval: `purchases.approve_orders`) → partially received → received, or closed or cancelled.
- **Goods receiving (GRN):**
  - Against a purchase order or direct; partial deliveries supported.
  - Supplier invoice number, batch and expiry per line, location.
  - Creates the supplier bill (legacy `transactions` type `Purchase`) and receives stock at cost, updating the weighted-average cost.
- **Supplier payments:** per bill, or allocated across a supplier's open bills, from an account.
- **Purchase returns:** stock out at cost; settled by cash refund or supplier credit.
- **Bill cancellation:** reverses stock and payments; refused if the stock has already been sold and negative stock is off.

### 2.4 Inventory (`/ops/stock/*`)
- **Immutable movement ledger** (`stock_movements`): opening, purchase, sale, sale return, purchase return, adjustments (in/out), damaged, expired, transfer, count, production in/out, and reversals. Each movement stores quantity, unit cost, value, running qty/value, reference, user and note.
- **Opening balances:** the migration writes an `opening` movement for every product that has stock. Products added later through the product form get one too.
- **Weighted-average costing.** The valuation report works by category or location.
- **Adjustments:** receive, issue, damaged, expired, set-to-count, each with a mandatory reason.
- **Multiple locations:** a default "Main store" is created per business. Transfers move stock between locations, and a location still holding stock cannot be deactivated.
- **Batch and expiry tracking** (optional per product): FEFO consumption on sale, expiry alerts.
- **Stock counts (reconciliation):** snapshot → enter counted quantities → post differences as `count` movements, or cancel.
- **Alerts:** out of stock, below reorder level, expired, and expiring within N days (setting).
- **Product fields:** barcodes (printable labels), selling price, unit, variant (parent plus label), track batches, tax exempt.

### 2.5 Expenses and other income (`/expense`, `/ops/expenses/recurring`, `/ops/income`)
- **Expenses:** an expense can be paid from an account (the balance moves). Receipt attachments (PDF/images, 5 MB, private storage).
- **Reversal:** the legacy *Delete* is relabelled **Reverse**. It keeps the record and returns the money to the account.
- **Recurring expenses:**
  - Weekly, monthly, quarterly or yearly, with an optional end date.
  - Posted daily by `mauzo:post-recurring-expenses`, which catches up missed periods and never posts the same period twice.
- **Other income:** income categories, entries posted into an account, reversal with a reason. Other income counts in dashboard revenue as *Other income*.

### 2.6 Banking and cash (`/ops/accounts/*`)
- **Account types:** cash, bank and mobile-money accounts, with opening balance and date.
- **Postings:** cash in/out with categories, and transfers between accounts (two linked entries).
- **Reconciliation:** enter the statement balance; the difference is posted as an adjustment and the entries are marked reconciled.
- **Account statement:** running balance; **cash-flow report** by category and account.
- Business money is fully separate from platform subscription payments (Phase 2 tables).

### 2.7 Specialised modules
- **Assets** (`/ops/assets/{id}`):
  - Category, serial number, location, useful life and salvage value.
  - Straight-line depreciation with book value.
  - Revaluation, plus disposal with proceeds into an account. Gain or loss is shown and an event history is kept.
- **Production** (`/ops/production`):
  - Recipes (bill of materials) on the legacy `ratios` table.
  - A production run consumes materials at average cost and receives the finished goods at the rolled-up unit cost.
  - Runs can be cancelled with a full reversal.
- **Electricity** (`/ops/electricity`):
  - Meters; token purchases with units recorded, posted as an *Electricity* expense and, optionally, from an account.
  - Monthly summary per meter; reversal.
- **Wakala:**
  - Deposit/withdraw validation and the float balance per agent are unchanged.
  - New: commission and reference, a summary report by service, and reversal (the legacy delete marks the entry `Reversed`, keeping the agent balance correct).

### 2.8 Settings (`/ops/settings`, owner or `settings.manage`)
Per-business settings, with defaults in `config/operations.php`:
- tax: enabled, name, rate, prices include tax
- negative stock: allowed or not
- expiry alert window (days)
- maximum cashier discount
- credit-limit action
- approve all credit sales
- approve purchase orders
- receipt footer

### 2.9 Consistency with older screens and analytics
- A `countable()` scope on `Transaction`, `Expense`, `BankTrans` and `WakalaTrans` excludes `Cancelled`, `Rejected`, `Pending` and `Reversed` rows. It is applied to every legacy list and total, the exports and the API.
- **Dashboard:**
  - Credit notes reduce revenue, COGS, cash received and receivables; pending sales are excluded.
  - Other income entries are included. The sales count does not count credit notes.

## 3. Database migration — `2026_12_25_000001_create_business_operations_tables`

**New tables:**
- `business_settings`
- `stock_locations`, `stock_batches`, `stock_movements`, `stock_counts`, `stock_count_lines`
- `transaction_payments`
- `purchase_orders`, `purchase_order_lines`, `goods_receipts`, `goods_receipt_lines`
- `income_entries`, `recurring_expenses`
- `attachments`
- `account_reconciliations`
- `idempotency_keys`
- `asset_events`

**Nullable columns added:**
- `transactions`: payment method, discount, reference, approval/cancellation fields, location
- `trans_detail`: unit price, discount, tax, returned qty, reference line
- `product`: reorder level, selling price, unit, variant, track batches, tax exempt
- `customer`: credit limit, discount, TIN, contact, terms, notes
- `expenses`: account, recurring, reversal, approved by
- `bank_info`: kind, opening balance and date
- `bank_trans`: category, reference, transfer group, reconciliation, balance after, reversal
- `wakala_trans`: commission, reference, reversal
- `asset`: category, serial, location, life, salvage, disposal
- `production`: location, unit cost, posted/cancelled
- `electricity_expense`: expense link, token, date, account

**Indexes:** `m24_*`.

**Data seeded:**
- One default location per business.
- One `opening` movement per product with stock.
- The permission catalog is synced.

**Safety:**
- Every step is guarded with `hasTable`/`hasColumn`, so the migration is idempotent.
- Runs under the legacy zero-date mode.
- `down()` drops only the new objects.

## 4. Test results (2026-12-01)

| Run | Result |
|---|---|
| Pest, SQLite in-memory | **397 passed, 1 skipped** (1973 assertions) |
| Pest, MariaDB 10.11 (`mauzo_test`) | **398 passed** (1974 assertions) |
| Phase 5 suite `tests/Feature/Operations5` (5 files) | 44 tests: ledger foundation, sales, purchasing, services, HTTP workflows and permissions — all pass on both databases |
| Non-destructive migration proof (`scripts/verify-nondestructive-migration.sh` on the production schema dump plus sample rows in every affected legacy table) | **PASS**: data in every pre-existing column of every legacy table unchanged; every legacy table definition preserved (additions only) |
| Migration on the Phase 4 demo copy (60,489 sales) | 0.78 s; 3 locations and 24 opening movements created; re-run → "Nothing to migrate" |
| `route:cache`, `config:cache`, `view:cache` | OK (95 `ops.*` routes) |
| Browser check (Chromium, demo copy) | Three POS sales end-to-end (search → cart → cash → completed → sale page): stock moved correctly. All 30 Phase 5 pages return 200, with no header overlap and no horizontal scroll at 1440 px or on an iPhone 13. Dark mode verified. A worker without the permission gets 403 on settings |

**What the tests cover:**
- Weighted-average cost and immutable movements.
- Negative-stock setting, FEFO batches, transfers and counts.
- Idempotent POS.
- Tax inclusive and exclusive; line and invoice discounts.
- Credit-limit hold, approval, rejection, cancellation, returns with refund or credit, exchange.
- Customer payment allocation and statement.
- PO → partial GRN → bill payment → purchase return → bill cancellation.
- Account transfer and reconciliation; expense reversal and recurring catch-up; other income.
- Asset depreciation and disposal; production with reversal; electricity tokens.
- Attachment isolation; cross-business 404s; role 403s.
- Dashboard figures with returns, pending sales and other income.
- Legacy delete → reversal behaviour.

**Defects found and fixed during testing:**
- A controller helper rejected closure redirects (500 on four actions).
- Date-only columns compared as strings on SQLite (recurring expenses, income, expiry alerts).
- The default-location balance ignored stock entered through the legacy product form; products now get an opening movement.
- The attachment id rule rejected numeric ids.
- A wakala reversal of another business's entry redirected instead of returning 404.

## 5. Outstanding optional features and limitations

| Item | Status |
|---|---|
| Loyalty points | Not implemented (optional in the brief). Customer discount rate and credit terms are implemented |
| Quick sale (`store_easy`) payment method | Still recorded without a method (AP-23) |
| Older sales before Phase 5 | Have no `transaction_payments` rows; their legacy `amountpaid` is still honoured everywhere |
| Multi-location sale or purchase of the same product from several locations in one document | One location per document |
| Money column types | Still legacy (`DECIMAL(10,0)` COGS etc., AP-04). New columns use `double` for compatibility |
| Variants | Modelled as parent product plus label (each variant is its own stock item). There is no matrix generator |
| Stock snapshots / inventory-value trend | Not added (AP-22) |
| Receipt printers | Browser print (80 mm CSS). No ESC/POS driver |

## 6. Recommended next steps
1. Review and approve AP-24 to AP-27 (`APPROVALS_REQUIRED.md`).
2. On cPanel, add the scheduler cron line (`* * * * * php artisan schedule:run`) so recurring expenses post automatically.
3. Before deployment, run `php artisan migrate` on a backup restore (same proof as §4), then in production.
4. Train staff: *Delete* on sales, bills, expenses and bank entries now means *Cancel/Reverse*. Cancelled records stay visible with their status.
5. Next phase candidates:
   - reporting (VAT return, stock ageing, supplier/customer ageing exports)
   - loyalty
   - ESC/POS printing
   - the money column conversion (AP-04)
