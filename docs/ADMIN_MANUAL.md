# Mauzo24 administrator manual

There are two kinds of administrator:

- the **platform** team, who run Mauzo24 for all businesses at `/platform`;
- each **business owner**, who manages their own staff, roles and settings.

Server operations are in [DEPLOYMENT.md](DEPLOYMENT.md) and [BACKUP_AND_RECOVERY.md](BACKUP_AND_RECOVERY.md).

## Part A — Platform administration (`/platform`)

### Platform roles

| Role | Can |
|---|---|
| Platform owner (`super_admin`) | everything, including platform roles and settings |
| Platform administrator (`admin`) | businesses, users, subscriptions, plans, announcements, reports |
| Finance officer (`finance`) | invoices, payments (record, verify, reject, refund, reconcile), finance reports |
| Support agent (`support`) | look up businesses and users, reset access, read-only billing |

Grant the first owner on the server with `php artisan mauzo:platform-owner <phone> [--role=super_admin]`. After that, use *Platform → Users*. Platform users have no access to a business's data unless they are a member of that business.

### Daily work

- **Dashboard:** active, trial and suspended businesses; revenue; payments waiting for verification; subscriptions expiring soon.
- **Businesses:** search; view the owner, plan and usage; *suspend* or *reactivate* (with a reason, recorded in the status history); *transfer ownership*. A suspended business can sign in and read its data, but cannot record anything.
- **Users:** search, suspend or reactivate (suspension also revokes API tokens), reset access (a one-time reset link), and grant or revoke platform roles.
- **Subscriptions:**
  - start a trial;
  - change plan (upgrade now, or downgrade at renewal);
  - extend, cancel, reactivate;
  - approve plan requests that owners make from *Billing*.
- **Payments:**
  - Owners submit a mobile-money or bank reference, and it waits as *pending*. **Verify** it after checking the statement; this marks the invoice paid and activates the subscription. Otherwise **reject** it with a reason, and the owner is notified.
  - Duplicate references are refused.
  - Refunds can be partial.
  - *Reconcile* attaches a payment received without an invoice.
  - The *manual* gateway never confirms a payment by itself (AP-15 covers automatic gateways).
  - **Statements** (*Payments → Statements*): upload the M-Pesa, mobile money or bank statement as CSV (a template is provided; common headings such as *Receipt No.*, *Completion Time* and *Paid In* are recognised, title lines and withdrawals are skipped). Each incoming line is matched to a recorded payment by its transaction reference (case and spaces ignored) and the amounts are compared:
    - *Matched*, *Amount differs*, *No payment recorded*, *Already in an earlier statement* (the same reference never counts twice), or *Ignored*.
    - Unmatched lines can be linked by hand (PAY-… number or provider reference), recorded as a new payment with the details filled in, or ignored with a reason. *Match again* re-checks after payments are recorded.
    - The page also lists pending payments from that provider in the statement period that are **not** on the statement — check those before verifying.
    - **Confirm statement** verifies every matched pending payment (invoice paid, subscription activated or renewed, owner notified) and applies verified payments that have no invoice to the business's oldest unpaid invoice. Amount differences are left for you to resolve. A confirmed statement is closed. Upload and confirm need `payments.verify`; viewing needs `payments.view`.
- **Plans:** prices per month, quarter and year; limits (businesses, users, products, documents…); and modules. Prices are in TZS (AP-13).
- **Website contact details:** the support e-mail, phone, WhatsApp number and address under *Platform → Settings → Support contacts*, and the platform name, appear on the public website: the footer, the Contact, About and Support pages, and the floating WhatsApp button. The support e-mail also receives contact-form messages. Leave a field blank to use the default.
- **Payment details:** *Platform → Payment details* lists the Lipa Namba, mobile money numbers and bank accounts where businesses pay their subscription. For each one you can set the provider, the number, the account name, a branch and SWIFT code (banks), instructions and the display order, and show or hide it. Active details appear on every business's Billing page, with copy buttons, and on unpaid subscription invoices. Permission: `payment_details.manage` (platform owner, admin, finance).
- **Website messages:** messages from the contact form on the public website, at `/contactus`. Read them, reply on WhatsApp or by e-mail with one click, add internal notes and mark them handled. This needs the `messages.manage` permission (super admin, admin, support).
- **Announcements:** messages to all businesses or chosen ones, shown in the bell and optionally e-mailed.
- **Reports:** revenue, subscriptions, ageing and growth, exported to Excel, PDF or CSV.

### Settings (*Platform → Settings*)

| Group | Main settings |
|---|---|
| Branding | name, colours |
| Support | e-mail, phone, WhatsApp, payment instructions shown on *Billing* |
| Subscriptions | trial days (14) and plan, grace days (7), invoice lead time, **enforcement** (`off`, `warn`, `enforce`; AP-12) |

**Subscription enforcement.** Trials end on their end date; paid periods move to the grace period and then to *expired*. This happens on the next page a business opens, so it does not depend on the scheduler (the daily job also does it, and sends the notifications). With `enforce`, an expired or suspended business is **read-only**: pages open, but anything that saves is refused and the owner is sent to *Billing* — choosing a plan and submitting a payment always stay possible, so the business can renew. With `warn` (the default) only a banner is shown; the platform dashboard then warns how many expired or suspended businesses can still record sales. Businesses on the Legacy plan never expire.
| Notifications | e-mail on/off, admin address, renewal reminder days |
| Feature flags | registration open, trial on registration, owner billing portal, owner payment submission, announcements |

Every change is recorded in the audit log.

### Audit log

Logins, failed logins, permission changes, financial reversals, platform actions and settings changes are written to `audit_logs`. The log is **append-only**: the application refuses to edit or delete entries. Read it with the *Audit log* report or in the platform reports.

## Part B — Business administration (owners)

### Staff, roles and permissions

- **Employees:** add staff (phone and password). The number of users is limited by the plan.
- **Roles:**
  - 8 built-in roles: business owner, business admin, manager, cashier, inventory officer, accountant, purchasing officer and read-only;
  - copy one to make a custom role, picking from 64 permissions grouped by module;
  - a role cannot be given more permissions than the person creating it has;
  - each change is recorded (*Roles → History*).
- **Assignment:** *Employees → Access*. A person can hold several roles. The owner always has full access.
- **Legacy access levels:** businesses that used the old access levels keep working; they are read as roles. To move to roles fully, run `php artisan mauzo:rbac-convert-legacy --dry-run`, review the result with the owners, then run it without `--dry-run` (AP-18).

### Operations settings (*Settings → Operations*)

- Taxes: VAT name and rate, prices including or excluding tax.
- Negative stock: allowed or blocked.
- Expiry alert days.
- Maximum discount without approval.
- Credit-limit action: warn or block.
- Approve all credit sales.
- Default stock location.
- Document numbering per type (prefix and next number).
- Document templates (A4, thermal 58 and 80 mm).
- Default terms and notes.
- The logo used on documents.

### Data you cannot delete

Sales, purchases, payments and expenses are cancelled or **reversed**, never deleted, so that totals and the audit trail stay right. Stock always changes through movements (sale, purchase, return, adjustment, count, transfer), and each movement has a reason and a user.

## Part C — Maintenance commands

| Command | When |
|---|---|
| `php artisan mauzo:deploy-check` | after every deployment, and weekly |
| `php artisan mauzo:backup [--with-files]` | before every upgrade (nightly runs automatically) |
| `php artisan mauzo:backup:restore … --database=…` | recovery and quarterly restore drills |
| `php artisan mauzo:audit-data [--json]` | before data clean-ups (orphans, duplicates, cross-tenant references) |
| `php artisan mauzo:sync-memberships` | after importing legacy users |
| `php artisan mauzo:subscriptions:process` | runs nightly; by hand to apply expiry immediately |
| `php artisan mauzo:post-recurring-expenses` | runs nightly |
| `php artisan mauzo:run-report-schedules` | runs every 5 minutes |
| `php artisan mauzo:prune-report-exports`, `mauzo:api-prune` | run nightly |
| `php artisan queue:failed` / `queue:retry all` | when `deploy-check` reports failed jobs |
| `php artisan mauzo:api-docs` | after changing the API |
