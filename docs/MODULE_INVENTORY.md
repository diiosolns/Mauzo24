# Mauzo24 — Module Inventory & Missing-Feature Matrix

Legend: ✅ works · 🔧 fixed in Phase 1 · ⚠️ partial / behaviour caveat · ❌ missing · ➖ not applicable

## 1. Module inventory

| Module | Routes (prefix) | Controller | Tables | Views | Phase 1 state |
|---|---|---|---|---|---|
| Public site | `/`, `/aboutus`, `/pricing`, … | `FrontendController` | — | `frontend/*` | ✅ static pages |
| Auth (phone) | `/login`, `/register`, `/logout` | `Auth\*` | `users`, `business`, `business_user` | `auth/*` | 🔧 throttling, legacy hashes, atomic registration |
| Password reset (e-mail) | `/forgot-password`, `/reset-password` | Breeze | `password_reset_tokens` | `auth/*` (Vite) | ⚠️ needs `npm run build` on deploy; most users have no e-mail |
| Profile | `/profile` | `ProfileController` | `users` | `profile/*` (Vite) | 🔧 page crashed; owner self-delete blocked |
| Dashboard (Owner/Worker/Worker2/admin) | `/dashboard`, `/dash2`, `/analytics` | `DashboardController` | transactions, expenses, wakala_trans | `backend/{owner,worker,worker2,admin}` | 🔧 role per business; blank page fixed |
| Business switching | `/dashboard/{id}/switch` | `DashboardController@switch_business` | `business`, `business_user` | header | 🔧 **membership enforced** |
| Businesses | `/business` | `BusinessController` | `business` | `backend/business` | 🔧 owner-only edit/delete |
| Employees | `/employee` | `EmployeeController` | `users`, `access_rights`, `business_user` | `backend/employee` | 🔧 Owner-only, role allow-list |
| Access rights | `/access-rights/*` | `AccessRightController` | `access_rights` | (none) | ⚠️ data stored, audit-mode check; **no editing UI** |
| Sales | `/sales` | `TransactionController` | `transactions`, `trans_detail`, `product`, `dropdown` | `backend/sales` | 🔧 tenant-scoped, locked, validated |
| Purchases | `/purchases` | `PurchaseController` | same | `backend/purchase` | 🔧 show/edit/update/delete implemented |
| Transactions ledger & scan | `/transaction`, `/transaction/scan` | `TransactionController` | same | `backend/transaction` | 🔧 scan cart query fixed; type restricted |
| Line items | `/transactionitem/*` | `TransactionDetailController` | `trans_detail` | — | 🔧 delete atomic; show/edit redirect to parent |
| Products | `/product` | `ProductController` | `product`, `item_family` | `backend/product` | 🔧 category bug, barcode print ✅ |
| Item families | `/itemfamily` | `ItemFamilyController` | `item_family` | (modal in product pages) | 🔧 index/create redirect; delete scoped |
| Services / dropdowns | `/service`, `/dropdown` | `DropdownController` | `dropdown` | `backend/dropdown` | 🔧 validation; edit not implemented |
| Customers & suppliers | `/customer` | `CustomerController` | `customer` | `backend/customer` | 🔧 scoped |
| Expenses | `/expense` | `ExpenseController` | `expenses` | `backend/expense` | 🔧 filter, status typo, show |
| Banking | `/banking`, `/banking-info` | `BankTransController`, `BankInfoController` | `bank_info`, `bank_trans` | `backend/banking` | 🔧 scoped, atomic, delete fixed |
| Wakala | `/wakala`, `/wakala-info` | `WakalaTransController`, `WakalaInfoController` | `wakala_info`, `wakala_trans` | `backend/wakala` | 🔧 scoped, atomic |
| Assets | `/asset` | `AssetController` | `asset` | `backend/asset` | 🔧 scoped delete; edit missing |
| Platform admin | `/admin/*` | `Admin\UserController`, `DashboardController` | `users` | `backend/admin/*` | 🔧 middleware + read-only user directory |
| Audit trail | — | `AuditLogger` | `audit_logs` | (none) | 🔧 new; no viewer UI yet |

## 2. Missing-feature matrix

| Capability | Sales | Purch. | Products | Expenses | Banking | Wakala | Assets | Customers | Employees | Business |
|---|---|---|---|---|---|---|---|---|---|---|
| List / filter | ✅ | ✅ | ✅ | 🔧 | 🔧 | ✅ | ✅ | ✅ | ✅ | ✅ |
| Create | 🔧 | 🔧 | ✅ | 🔧 | 🔧 | 🔧 | ✅ | 🔧 | 🔧 | 🔧 |
| View detail | ✅ | 🔧 | ⚠️ by type | 🔧→edit | ❌ | ❌ | ❌ | 🔧 | ✅ | ❌ |
| Edit | ⚠️ header only | 🔧 shared | 🔧 | ✅ | 🔧 account | 🔧 agent | ❌ | 🔧 | 🔧 | 🔧 |
| Delete | ⚠️ no stock restore | ⚠️ no stock restore | ✅ | ✅ | 🔧 reversal | 🔧 reversal | 🔧 | 🔧 | 🔧 | 🔧 |
| Tenant isolation | 🔧 | 🔧 | 🔧 | 🔧 | 🔧 | 🔧 | 🔧 | 🔧 | 🔧 | 🔧 |
| Module permission | audit | audit | audit | audit | audit | audit | audit | audit | Owner-only | owner policy |
| Audit log | 🔧 | 🔧 | 🔧 | 🔧 | 🔧 | 🔧 | 🔧 del | 🔧 del | 🔧 | 🔧 |
| Partial payment / receivables | ❌ (always `Paid`) | ❌ | ➖ | ➖ | ➖ | ➖ | ➖ | ⚠️ totals only | ➖ | ➖ |
| Export / print | ❌ | ❌ | ✅ barcodes | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| API | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |

## 3. Features with tables but no application code

| Feature | Tables | Notes |
|---|---|---|
| Inventory of raw materials | `inventory` | default `businessid 'SPS0001'` (single-tenant era) |
| Production / bill of materials | `production`, `prod_detail`, `ratios` | ratios material↔product |
| Units of measure | `units` | `businessid` is `int` — incompatible with `MB25…` ids |
| Electricity (LUKU) meters & tokens | `electricity`, `electricity_expense` | models exist, controllers were empty stubs (removed) |
| Supplier/customer payments (payables/receivables) | `payment` | `transactions.payment` is always written `Paid` |
| Subscription billing | `subscription_payment`, `business.expdate`, `users.expdate` | expiry is stored but **never enforced** |
| Business categories / types | `business_type`, `business_cat`, `country` | read for the business form only |
| Documentation / help | `doc` | no UI |
| ID sequences | `record_id` | unused |
| Licensing | `sysconfig` | unused |

## 4. Other missing platform capabilities

* Access-rights editor UI (data model and middleware ready).
* Audit-log viewer for owners/admins.
* Subscription expiry enforcement and payment reconciliation.
* Platform admin tools (user edit, business support access with explicit, audited impersonation).
* REST/JSON API (Sanctum) — BusinessContext and `business` middleware are guard-agnostic.
* Reporting service to replace ~1,000 duplicated lines in `DashboardController`.
* CI pipeline (tests on SQLite + MariaDB) and deployment script (`composer install --no-dev`, `npm run build`, `php artisan migrate --force`, `route:cache`, `config:cache`).
