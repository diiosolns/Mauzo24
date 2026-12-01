# Phase 7 — Reporting and Exports

Branch: `phase-07-reporting` (from `main` at 639c551) — committed locally, **not pushed, not merged**.

Phase 7 adds a central reporting module with **41 business reports** and **9 platform reports**. They are built on one shared query framework, with on-screen filters, KPI cards, charts, sortable and paginated tables, XLSX / PDF / CSV exports (immediate or through the database queue), a protected export history, automatic clean-up and scheduled e-mailed reports.

---

## 1. How it works

```
Report class  ──►  ReportContext (period, filters, search, sort, business)
     │                         │
     ▼                         ▼
ReportRunner  ── page() for the screen ──── each() streamed in 1,000-row chunks for exports
     │          totals() / count() over the WHOLE filtered result (one aggregate query, memoised)
     ▼
Screen (reports/show) · XlsxExporter · PdfExporter · CsvExporter · scheduled e-mail
```

- **One definition per report** (`app/Reports/**`): columns with types (money / qty / int / percent / date), the query or computed rows, KPI cards, chart, filter options, notes, subtotal key and orientation.
- **Same logic everywhere.** The screen, every export format and scheduled e-mails all run through `ReportRunner` with the same `ReportContext`. An export stores the exact filters it used; its dates are frozen at request time, so a queued export matches what was on screen.
- **Shared accounting rules.** Sales, cost and returns come from the Phase 4 `BusinessAnalytics` queries (`saleHeaders`, `saleLines`, `expenses`, `trend`, `salesTotals`, the paid and balance expressions). Report totals therefore equal the dashboard (tested).
- **Two execution modes:**
  - Detail reports: SQL with pagination plus one aggregate query for count and totals.
  - Small dimension reports (per product, customer, employee, supplier, material): one grouped query, then paged, sorted and totalled in memory.
- **Sorting on a column alias** is done on a derived table. That is unambiguous on every database and avoids injection, because sort keys are whitelisted against the column list.

## 2. Report catalogue

| Group | Reports |
|---|---|
| **Sales** (`sales.view`) | Sales by period (daily / weekly / monthly / **annual**) · by product · by customer · by employee · by category · cash versus credit · returns & credit notes · discounts and taxes · outstanding invoices (aging) · sales profitability |
| **Purchases & inventory** (`purchases.view` / `inventory.view`) | Purchases by supplier · purchase trends · outstanding supplier payments · stock balances · inventory valuation (subtotals by category, location filter) · stock movement · low and out of stock (with 30-day sales) · fast and slow moving · stock adjustments · stock reconciliation (count results + ledger check) |
| **Financial** | Profit and loss (management, vs previous period) · income and expense summary · expenses by category · expense register (subtotals) · cash flow summary · cash and bank balances · customer receivables (aging) · supplier payables (aging) · payment collections · tax summary · gross and net profit trends |
| **Other** | Customer statement · customer transaction history · employee activity (`users.manage`) · assets register · production performance · material consumption · wakala transactions · wakala balances · electricity expenses · business audit log (`reports.audit`) |
| **Platform** (platform `reports.view`) | Registered businesses · subscription collections (revenue) · payment collections · active & expired subscriptions · **subscription renewals** · **expired subscriptions (renewed or lost)** · **payment reconciliation** (`payments.view`) · user growth · platform audit (`audit.view`) |

The six Phase 2 platform reports are wrapped without changing their figures; their URLs and the CSV route are kept, and all 63 existing platform and RBAC tests pass. Bold = new.

**Honest labelling** (the brief requires it):
- Profit and loss, profit trends, income/expense and tax summary are labelled **simplified management reports**.
- Cost of sales is the cost recorded on each sale; **purchases are never treated as cost of goods sold**. A test asserts that purchases of 2,800 are not in cost of sales.
- No balance sheet is produced.
- The tax summary says it is not a TRA VAT return.
- Cash flow says it covers recorded account movements only.
- Payment collections says older sales without payment records are not included.
- Cash versus credit explains its definition: "paid on the day of the sale".

## 3. Interface (`/reports`)
- **Directory:** grouped cards (only reports the user may run), instant search, recent exports, links to history and schedules.
- **Report page:**
  - Filters: predefined periods (today … last year) plus a custom range; grouping (daily / weekly / monthly / annual); category, status, customer, supplier, employee, account, method, type or location (per report); search.
  - A **business selector** for users with several businesses (only those they may report on).
  - KPI cards, a Chart.js chart (bar / line / doughnut, stacked, horizontal, dark-mode aware).
  - Sortable columns, pagination with 25 / 50 / 100 rows, totals footer over all rows.
  - Applied-filter line, a management note where relevant, and Excel / PDF / CSV / Schedule buttons.
- **Export history** (`/reports/history`): status (queued / generating / ready / failed / expired), rows, size, expiry, download. Owners and admins can view everyone's exports. The page auto-refreshes while an export is pending.
- **Scheduled reports** (`/reports/schedules`): report, relative period, format, daily / weekly / monthly at a time, recipients. Send now, pause or resume, delete.
- **Platform:** the same pages under `/platform/reports` and `/platform/reports-history`.
- **Navigation:** sidebar Reporting → All reports, Export history, Scheduled reports, plus the existing pages.

## 4. Excel and PDF

**XLSX** (OpenSpout 4 — streaming, constant memory, pure PHP):
- *Summary* sheet: organisation, address and TIN, report title, every applied filter, currency, generated date and user, management note, KPIs as real number cells.
- *Detail* sheet:
  - Bold header with frozen row and autofilter.
  - **Typed cells**: numbers with `#,##0.00`, percentages as `0.0%`, real dates `dd/mm/yyyy`.
  - Subtotal rows where the report defines them; a bold **Total** row equal to the on-screen totals (tested).
- Printed page header and footer with organisation, title and **page X of Y**.
- Text is always written as a string cell, so `=HYPERLINK(...)` never becomes a formula (tested).
- Validated by reading it back with OpenSpout and by opening it in LibreOffice.
- Logos: OpenSpout cannot embed images; the organisation name and details are printed instead.

**PDF** (dompdf):
- Header with logo, organisation, address and TIN, title, period and all filters, currency.
- KPI strip, management note, the table with section rows, subtotals and totals.
- "Generated … by …" on every page and **Page X of Y**.
- Portrait or landscape per report.
- dompdf needs about 0.2 MB per table row. PDFs therefore show the first **500** rows (configurable) with a visible notice, while Excel and CSV always contain every row. Tables are split every 100 rows (repeated header) and the job raises its memory limit to 512 MB where the host allows.

**CSV:** UTF-8 with BOM, raw numbers, ISO dates, totals row, formula neutralising.

## 5. Performance and security
- **Exports:**
  - Up to 3,000 rows are generated immediately; larger ones go to the **database queue** (`reports` queue, `GenerateReportExport`).
  - On cPanel the scheduler starts a short-lived worker every minute (`queue:work database --stop-when-empty --max-time=55`), so no supervisor is needed.
  - Exports stream rows with `lazy(1000)`.
- **Measured on the demo copy (60,019 sales, MariaDB):**

| Measure | Result |
|---|---|
| XLSX, 60,000 rows | 2.4 MB in 31 s, **30 MB peak memory** |
| CSV, 60,000 rows | 22 s, 30 MB peak memory |
| PDF, 500 rows | 3.8 s, 150 MB peak memory |
| Report pages, one month (~15k sales) | all under 1 s |
| Sales by product, a full year | 4.8 s → 0.74 s after optimisation |
| Sales profitability, a full year | about 7 s |

  The remaining cost on large ranges is the latin1 ↔ utf8mb4 join between `transactions` and `trans_detail` (approval **AP-21**).
- **Protected files:** private disk (`storage/app/private/reports/<business>/<Y>/<m>/<uuid>.<ext>`), served only through an authenticated controller. Only the requester can download, plus owners and admins (business) or `audit.view` holders (platform); other businesses get 404.
- **Expiry and clean-up:** files expire after **7 days** (410 Gone) and `mauzo:prune-report-exports` deletes them nightly. History rows are kept, and exports stuck in the queue for over 24 hours are marked failed.
- **Permissions:**
  - `reports.view` to view; `reports.export` to export; `reports.schedule` (new) to schedule; `reports.audit` (new) for the audit log.
  - Each report also needs its module permission (e.g. stock reports need `inventory.view`, P&L needs `sales.view` and `expenses.view`).
  - Every export and schedule run re-checks permissions; a schedule whose owner lost access is switched off.
- **Audit:** every export is logged (`report.exported`); schedule changes are logged.

## 6. Scheduled reports
- `mauzo:run-report-schedules` (every 5 minutes) queues due schedules.
- The relative period (e.g. *last month*) is evaluated at run time.
- The file is e-mailed when ready, with KPIs in the body and the file attached up to 8 MB; larger files point to the history page.
- `next_run_at` is computed for daily, weekly (weekday) or monthly (day 1–28) runs at a chosen time.
- The schedule runs with the permissions of the user who created it.

## 7. Database (additive) — `2027_01_20_000001_create_reporting_tables`
- `report_exports`: uuid, scope, business, user, report, format, filters JSON, status, rows, file path and size, error, schedule, downloads, timestamps, expiry; indexes.
- `report_schedules`: business, user, report, filters JSON, format, frequency, weekday or day of month, time, recipients, active, next and last run, last status and error; indexes.
- Syncs the permission catalog (new `reports.schedule`, `reports.audit`).
- No legacy table changed; production-schema proof passes. The `jobs` / `failed_jobs` tables already existed.

**Small supporting changes:**
- `DateBucket` gains a **year** grain.
- `BusinessAnalytics` exposes its paid/balance SQL and `notVoid()` (made public for reuse; behaviour unchanged).
- Goods receipts store a full timestamp in `transdate` (like sales), so date ranges behave the same on every database.

## 8. Tests (2026-12-01)

| Run | Result |
|---|---|
| Pest, SQLite | **425 passed, 1 skipped** (2552 assertions) |
| Pest, MariaDB 10.11 | **426 passed** (2553 assertions) |
| Phase 7 suite `tests/Feature/Reports7` | 14 tests |
| Migration proof (production schema + sample data + Phase 5/6 tables) | **PASS** |
| Browser (Chromium, demo copy) | Directory (41 reports, search) · 10 report pages (200, charts, no overlap, no horizontal scroll) · sort, custom period · Excel export → history → download · PDF download · schedules page · dark mode · iPhone 13 · 5 platform report pages · **0 JS or HTTP errors** |

**The Phase 7 tests cover:**
- Every report through screen, totals, KPIs, chart, streaming, every sortable column in both directions, and every grouping, on SQLite and MariaDB.
- Figures checked against hand-computed transactions and against the dashboard KPIs.
- Filters, search and sorting.
- XLSX structure, typed cells, totals equal to the screen, subtotals and formula safety; PDF text (header, filters, page numbers, note); CSV neutralising.
- Queued exports, file protection, expiry (410) and pruning.
- Permissions by role and business isolation, including the business selector.
- Schedules: validation, next run, e-mail with attachment, auto-disable.
- Platform reports and their XLSX export.

**Fixes during the phase:**
- OpenSpout does not escape header/footer text, which produced an invalid workbook; now escaped.
- Ambiguous ORDER BY aliases on SQLite; now sorted on a derived table.
- MariaDB strict GROUP BY rejected grouping by an expression.
- A schedule status was overwritten after a synchronous send.
- PDF memory: chunked tables and a row cap.

## 9. Outstanding / limitations
- **AP-21 (charset):** large date ranges on very large businesses are slow (seconds) until `transactions` is converted to utf8mb4.
- **Excel logo:** the logo is not embedded in XLSX (library limitation); the organisation name and details are printed.
- **PDF size:** PDF is capped at 500 rows; full data is in Excel and CSV.
- **Balance sheet:** not produced, by design (no ledger of assets, liabilities or equity in the legacy data).
- **Inventory history:** stock reports are "as of now"; there are no historical snapshots (AP-22).
- **Scheduled reports cron:** need the cPanel cron `* * * * * php artisan schedule:run` (AP-26) and SMTP (AP-28).

## 10. Recommended next steps
1. Approve AP-32 (OpenSpout dependency) and AP-21 (charset conversion) — see `APPROVALS_REQUIRED.md`.
2. On cPanel, make sure the scheduler cron is active: it now also runs the report queue worker and nightly clean-up.
3. Grant `reports.export` and `reports.schedule` to the right roles (owners and managers have them by default).
4. Next phase candidates:
   - Historical stock snapshots for inventory value trends.
   - A VAT return worksheet once an EFD/VFD provider is chosen.
   - Saved report views (favourite filters per user).
