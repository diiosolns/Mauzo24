# Known limitations (release 1.0.0)

These are limitations of the current release. None of them loses or corrupts data. Items marked **AP-xx** need a decision; see [APPROVALS_REQUIRED.md](APPROVALS_REQUIRED.md).

## Platform and security

| # | Limitation | Impact | Way forward |
|---|---|---|---|
| L1 | **Laravel 11 is past its security-support window.** After the Phase 10 update (11.28 → 11.57.2), five advisories remain that are fixed only in Laravel 12/13: e-mail validation CRLF (high; mitigated because Symfony Mime rejects CRLF in addresses), temporary signed-URL path confusion (medium; used for PDF download links, which also need the document's secret token), debug-page XSS (low; only with `APP_DEBUG=true`), `Concurrency` output injection (low; not used), and one more CRLF case | Low while the mitigations hold | Upgrade to Laravel 12 (**AP-42**) |
| L2 | **No script Content-Security-Policy.** The legacy DashLite theme and many legacy pages use inline scripts and inline event handlers, so only `frame-ancestors`, `base-uri`, `form-action` and `object-src` are restricted. Output escaping is the XSS defence (reviewed and tested in Phase 10) | Defence in depth only | Move inline scripts to files, then add `script-src 'self'` with nonces |
| L3 | Production `.env` as delivered runs with `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug`, `MAIL_MAILER=log` and `APP_URL=http://localhost` | Errors would show code and configuration, and e-mails are not sent | Change before go-live (**AP-43**); `mauzo:deploy-check` fails until `APP_DEBUG=false` |
| L4 | `ssl-manager.php` (an unauthenticated AutoSSL installer) and `public/error_log` still exist on the server | `ssl-manager.php` can be run by anyone | Delete on the server (**AP-02**); no longer tracked in git |
| L5 | Mobile-money gateways are not integrated; payments are verified by finance staff | Manual step | **AP-15** |
| L6 | No two-factor sign-in | Phone + password only (with throttling and lockout) | Future phase |

## Data model (legacy schema kept as it is)

| # | Limitation | Way forward |
|---|---|---|
| L7 | Money is stored in legacy `VARCHAR` or `DOUBLE` columns, and calculations round to 2 decimals in SQL | **AP-04** (`DECIMAL` columns) |
| L8 | Mixed charsets (latin1 and utf8mb4) on legacy tables. Emoji in legacy text columns may be replaced by `?` | **AP-05** |
| L9 | No foreign keys or unique keys on legacy tables. Integrity is enforced by the application, and `mauzo:audit-data` reports orphans | **AP-06** |
| L10 | Legacy date columns typed by users (`transdate`, `expdate`) are stored as typed, without a time zone | **AP-36** |
| L11 | Documents in currencies other than TZS are added to TZS figures without conversion | **AP-31** |

## Functional

| # | Limitation | Way forward |
|---|---|---|
| L12 | Documents are not TRA fiscal receipts (EFD/VFD); only the integration interface exists | **AP-30** |
| L13 | Loyalty programme not built | **AP-27** |
| L14 | Push notifications to phones are not sent; the app polls `/api/v1/notifications` | **AP-40** |
| L15 | Employees on legacy access levels keep them until converted to roles | **AP-18** (`mauzo:rbac-convert-legacy`) |
| L16 | Swahili translations were written by the developer and need review by a native speaker or accountant | **AP-37** |

## Performance

| # | Limitation | Way forward |
|---|---|---|
| L17 | **The first dashboard load after data changes** takes about 3 s for a business with 60,000 sales; later loads come from the cache (about 0.2 s, for 10 minutes or until data changes). The report pages take about 0.5–1 s for a year of such data | Acceptable for the current data sizes. For much larger businesses, pre-compute daily summaries (**AP-44**) |
| L18 | Large PDF reports are limited to 500 rows (dompdf memory); larger exports should use Excel or CSV | **AP-34** |
| L19 | On shared hosting the queue worker is started by cron every minute, so a background export can wait up to a minute | A permanent worker on a VPS (**AP-33**) |

## Operations

| # | Limitation | Way forward |
|---|---|---|
| L20 | Backups are stored on the same server until someone copies them off it | Choose an off-site destination (**AP-45**) |
| L21 | Decorative template images (`backend/images/avatar/*.jpg`, `assets/images/mask/c.png`) are not in the repository, which causes 404s in the browser console | **AP-16**; `mauzo:deploy-check` lists them |
| L22 | The test suite runs on PHP 8.3 only; PHP 8.2 is allowed by `composer.json` but was not run in this environment | Run the suite once on the server's PHP version |
