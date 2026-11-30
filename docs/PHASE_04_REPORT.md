# Mauzo24 — Phase 4 Report: Business Dashboard and Analytics

Branch: `phase-04-business-analytics` (from `main` @ `a6cb156`). **Committed locally, not pushed or merged.**

## 1. Accounting rules (how every number is calculated)

Reviewed before building: `DashboardController`, the owner, worker and worker2 dashboards, `TransactionController`, `PurchaseController`, `TransactionDetailController`, `StockService`, and the legacy `transactions`, `trans_detail`, `product`, `expenses` and `customer` tables.

| Measure | Definition | Source |
|---|---|---|
| **Total sales** | Product sale lines in the period, plus legacy sale invoices with no lines ("unitemised") | `trans_detail.total_amount` |
| **Other income** | Service lines (income that is not product sales) | service lines (`type = Income` on an `Invoice` header) |
| **Total revenue** | Sales + other income | |
| **Cost of goods sold** | `material_cost` captured at the moment of sale = qty × weighted-average stock cost | `trans_detail.material_cost` |
| **Gross profit** | Revenue − cost of goods sold − direct service costs | |
| **Est. operating profit** | Gross profit − operating expenses | |
| **Purchases** | Stock bought in the period. **Not deducted from profit**: purchases become inventory and only reach profit through cost of goods sold | `transactions` (Purchase) |
| **Operating expenses** | Expenses in the period, excluding *Rejected*; amounts pending approval are shown separately | `expenses` |
| **Cash received** | Amount paid on the period's sale invoices, capped at each invoice total | `transactions.amountpaid` |
| **Owed by customers / suppliers** | Unpaid balance (total − paid) on all invoices / bills up to the end of the period | |
| **Inventory value** | Current stock at average cost (not selling price); a snapshot, since the legacy schema keeps no stock history | `product.totalprice` |
| **Low-stock products** | Quantity ≤ `product.reorder_level` (new), or the default `MAUZO_LOW_STOCK_THRESHOLD` (5) | |
| **Customers** | Active customers; new in period; customers who bought in period | `customer` |
| **Average transaction value** | Total revenue ÷ number of sale invoices | |
| **Sales growth** | Total revenue vs the previous period of the same length (no value shown when the previous period had none) | |

Further rules:
- **Cancelled and reversed transactions.** Header or line statuses in `config('analytics.void_statuses')` (Cancelled, Reversed, Void, Deleted…) are excluded. Deleting an invoice line also reduces its header (existing behaviour), and both cases are tested.
- **No double counting.**
  - Money from lines and money from headers is never added together.
  - Line queries join each line to exactly one header.
  - Unitemised sales (headers with no lines) are added only once.
- **Scan-to-sell lines.** They are stored with type `Income`, the same as services. They are recognised as product sales because their header's category is not `Invoice`.
- **Category filter.** Invoice-level amounts (cash, balances, bills, payment methods, customer totals, aging) are allocated to the category by its share of each invoice. For example, "Drinks" never shows the cash paid for bread on the same invoice.
- **Business isolation.** Every query is restricted to one `businessid`.
- **Access.**
  - The analysed business must be one where the user holds `analytics.view` (`AnalyticsFilter::canView`).
  - Platform staff get nothing.

## 2. Delivered

### 2.1 Services (`app/Services/Analytics`)
- **`AnalyticsFilter`** — validated filters:
  - period presets (today, yesterday, last 7 / 30 / 90 days, this week / month / quarter / year, last month / year), and a custom range (validated and capped at 10 years);
  - business, product category, customer/supplier, transaction type (all / product sales / service income / purchases / expenses), payment status (paid / partial / unpaid);
  - automatic granularity: daily, weekly or monthly.
  - It also provides the previous period, used for growth.
- **`BusinessAnalytics`** — KPIs; trend series (daily/weekly/monthly); top products; top customers; sales by category; payment methods; inventory movement; receivables aging; business comparison; recent transactions.
  - All of it is grouped SQL that works on both MariaDB and SQLite (`DateBucket` gained ISO-week buckets).
  - Scans are memoised inside one dashboard payload, so KPI totals are literally the sum of the chart buckets (a tested invariant).
- **`BusinessInsights`** — low-stock alerts, overdue invoices, unusual expense increases, declining sales, slow-moving inventory, recent business activity and upcoming financial obligations.
  - Expense increases are per category vs the previous period (≥ 1.5× and ≥ 5 % of spend).
  - Declining sales means a drop of ≥ 10 % vs the previous period, or 3 consecutive weekly declines.
  - Slow-moving inventory means in stock with no sale in 60 days.
  - Recent activity comes from the audit log, with security events filtered out.
  - Upcoming obligations are supplier bills and Mauzo24 subscription invoices due within 14 days or already overdue.
- **`DashboardData`** — one payload builder used by the page, its JSON endpoints and the API.
  - It applies the viewer's permissions and the plan feature `module.analytics`.
  - It caches results per filter set and **data version**: row counts plus the latest change of every analytics table. Any recorded change produces fresh figures.
- **`DataVersion`** and **`App\Support\Money`** (currency formatting).

### 2.2 Permissions per section (on top of `analytics.view`)
- Sales, profit, receivables, customers and payment methods require `sales.view`.
- Operating profit requires `sales.view` plus `expenses.view`; expenses require `expenses.view`.
- Purchases and payables require `purchases.view`.
- Inventory value, low-stock, slow-moving and movement require `inventory.view`.
- The subscription obligation requires `subscriptions.view`.
- Quick actions follow the create permissions.
- Users with `dashboard.view` but **without** `analytics.view` (e.g. Sales Officer / Cashier) keep their existing role dashboard.

### 2.3 UI (`resources/views/backend/analytics`)
- **KPI cards.** 13 cards in three groups:
  - Revenue & cash
  - Costs & profit
  - Balances, stock & customers

  Each card has an icon, a growth badge, a context line and a tooltip with its definition. Cards for streams excluded by the filters show "Not part of the selected filters".
- **Charts** (Chart.js from the theme bundle, with a CDN fallback; theme-aware colours; tooltips in currency):
  - trend, with views for sales trend, sales vs expenses, revenue vs gross profit, and income & expenditure, plus a daily/weekly/monthly toggle fetched from `/dashboard/trend`;
  - sales by category and payment methods (doughnuts);
  - receivables aging;
  - top products (revenue and gross profit);
  - top customers (table);
  - inventory movement (units in vs out);
  - business comparison, shown when the user has more than one business.
- **Insights panel** with eight insight cards.
- **Recent transactions** table with status and payment method.
- **Filters.** A quick period selector, plus an advanced filters modal with custom dates, business, category, customer (select2 search scoped to the business) and transaction type. Removable filter chips; URLs can be bookmarked.
- **States.** Skeleton loading, a loading overlay while filters apply, and empty states for every chart and list. When the plan lacks analytics, a lock card is shown and KPIs remain.
- **Light / dark / auto theme toggle.** Remembered per browser; follows the OS setting in auto.
- **Responsive.** No horizontal overflow on an iPhone 13; KPI values wrap instead of being clipped.

### 2.4 Data capture added
- **`transactions.payment_method`**, with "Payment method" on the sale, purchase, scan-to-sell and edit forms (cash, mobile money, bank transfer, card, cheque, on credit; validated). Older rows show as "Not recorded".
- **`product.reorder_level`**, on the product add/edit forms; drives the low-stock alerts.

### 2.5 Endpoints
- `GET /dashboard` — analytics dashboard for users with `analytics.view`; role dashboards otherwise.
- `GET /dashboard/data?sections=kpis,charts,insights,recent`, `GET /dashboard/trend?granularity=`, `GET /dashboard/customers?q=`.
- `GET /api/v1/analytics` — same payload, filters and permissions (JSON 401/403).

## 3. Migration

`2026_12_20_000001_add_business_analytics_support.php`:
- **Additive, idempotent and reversible.**
  - Adds two nullable columns: `transactions.payment_method` and `product.reorder_level`.
  - Adds six indexes: `trans_detail(businessid, type, transdate)`, `transactions(businessid, customerid)`, `transactions(businessid, type, duedate)`, `product(businessid, type)`, `expenses(businessid, category)`, `audit_logs(businessid, created_at)`.
- **Zero-date compatibility.** The production `expenses.created_at` has the legacy default `'0000-00-00 00:00:00'`, which makes any `ALTER` fail under strict mode. The migration relaxes the zero-date checks for its own session only, as the Phase 1 index migration does.

## 4. Test results (2026-11-30)

| Suite | Result |
|---|---|
| SQLite | **347 passed, 1 skipped** (1529 assertions) |
| MariaDB 10.11 | **348 passed** (1530 assertions) |
| Phase 4 tests (`tests/Feature/Analytics`, 4 files) | **26 passed** (288 assertions) on both databases |
| Production-schema proof (fresh restore of the dump + sample rows, including a zero-date expense) | **PASS**: 38 migrations applied; every pre-existing column's data unchanged; changes are additions only |
| `route:cache` / `config:cache` / `view:cache` | OK (245 routes) |
| Browser (Chromium) | All 6 charts render (Chart.js 3.9.1 from the bundle). Granularity toggle, filters modal, chips and the category + paid filter work; figures reconcile. Dark theme and mobile (no overflow, no clipped values) OK. No JS errors |

**KPI calculation tests** (`KpiCalculationTest`) use a hand-computed scenario: itemised, unitemised, scan-to-sell, cancelled, previous-period and other-business sales; a partly paid credit sale with a service line; a purchase; accepted, rejected and previous-period expenses. They assert every KPI to the shilling, plus:
- that the chart series sum to the KPIs;
- that every filter changes all measures consistently;
- category allocation;
- line and invoice deletion;
- empty businesses.

**Performance.** A business with 60,000 sales and 126,000 lines on this container's MariaDB:

| Load | Time |
|---|---|
| Cold, this month | ~2.1 s |
| Cold, last year | ~1.2 s |
| Cold, a full year with all charts (worst case) | ~3.3–3.7 s |
| Cached (any filter seen within 10 minutes, unchanged data) | 150–270 ms |

The main remaining cost is that `transactions.transid` is latin1 while `trans_detail.transid` is utf8mb4, so every line↔header join converts per row. See AP-21.

**Defects found and fixed during the phase:**
- Line queries were not filtered by a constant header business id, which forced full scans of `transactions`.
- The slow-moving query was correlated per product.
- Category-filtered cash and purchases were counted per whole invoice.
- MariaDB's strict GROUP BY rejected expression grouping.
- The migration failed on the legacy zero-date default.
- The MariaDB DDL implicit commit leaked rows from migration tests; they are now isolated, including a hardened Phase 3 test.

## 5. Remaining issues

- **AP-21:** convert legacy `transactions` (latin1) to utf8mb4. This is the AP-05 charset unification, and it is the biggest performance gain for very large histories. It needs approval and a maintenance window.
- **AP-22:** inventory is a current snapshot; there is no historical stock valuation. A daily stock snapshot table would enable an inventory-value trend.
- **AP-23:** payment methods are not recorded for older sales or for quick sales (store_easy). Older rows show "Not recorded".
- Expense categories rely on legacy `dropdown` "Reason" ids. Expenses whose category id no longer exists show as "Category #id".
- The JSON API remains session-based (AP-20).

## 6. Recommended next steps

1. Review and merge `phase-04-business-analytics`, then run `php artisan migrate` (runs in seconds; adds two nullable columns and indexes).
2. Optionally set `MAUZO_LOW_STOCK_THRESHOLD` and `MAUZO_ANALYTICS_CACHE_MINUTES` in `.env`.
3. Plan the charset unification (AP-21) for large tenants.
4. Next phase: reports module (P&L, stock valuation, aging statements with PDF/Excel export) built on the same analytics services.
