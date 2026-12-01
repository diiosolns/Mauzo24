# Phase 8 — UI, Languages and Themes

Branch: `phase-08-ui-localization` (from `main` at 240946d). Pushed and merged to `main`.

Mauzo24 now runs in **Swahili (default) and English**, remembers each user's language, theme, time zone,
date format and number format, and gains a modernised top navigation (language switcher, global search,
business switcher for every multi-business user, preferences, breadcrumbs, toasts, loading states,
searchable selects) on top of the existing DashLite design. Nothing was removed; English behaviour is
unchanged (every earlier test still passes in English).

---

## 1. Languages

**How it works**

- Laravel translation files, keyed by the English text: `__('Save changes')`.
  - `lang/sw.json` holds **3,074 entries** (2,973 translated; the rest are names, codes and brand words that stay as they are).
  - `lang/sw/{validation,auth,passwords,pagination}.php` mirror Laravel's English files. Validation also has a Swahili **field-name map** (`attributes`), e.g. *"Sehemu ya namba ya simu inahitajika."*
  - English needs no file: the key is the English text.
- `ApplyUserPreferences` middleware (web group) chooses the language per request:
  saved user preference → session (guests) → `APP_LOCALE` (default `sw`). It also sets the Carbon locale (month names: *"31 Des 2026"*).
- **Switchers:** a language menu (SW/EN) in the top bar of the business app, the platform console and the public site, and a floating SW | EN pill on the login, registration and password pages.
  - Switching POSTs to `language.switch`. For signed-in users it is saved on the account (same language on every device); for guests it is kept in the session.

**What is translated**

- Menus, dashboards, KPI cards and hints, forms, placeholders, buttons, table headers, filters, empty states, confirmation dialogs, toasts and flash messages.
- Service and validation errors (exceptions, `abort()` messages, JSON API messages), notifications, report titles, columns, KPI labels, chart labels and P&L rows.
- Export file headings (XLSX / PDF / CSV in the requester's language, including queued exports), report e-mails, error pages (404 / 419 / 504 plus Laravel's default pages), subscription and payment messages.
- On screens, the document type names (invoice, receipt, …) use the existing Phase 6 per-language document labels.
- **Printed documents (PDF invoices, receipts) keep the document's own language**, so a PDF never changes depending on who opens it.

**How the code was converted (repeatable tools)**

- Blade text, attributes and `@section` titles were wrapped with a tokenizer-based script. 164 views were converted.
- PHP flash messages and exceptions were wrapped with `scripts/i18n/wrap-php-messages.php` (committed). Concatenations become placeholders: `__('Quantity for :v1 must be greater than zero.', ['v1' => $name])`.
- JavaScript strings inside views use `@json(__('…'))`.
- Mixed attribute text, such as `data-confirm="Delete {{ $x }}?"`, became a single translated sentence with placeholders.
- Configuration label lists (payment methods, periods, statuses, plan features, …) are translated per request by `App\Support\TranslatedConfig`.
  - English originals are restored before every request or job, so a queue worker that runs Swahili and English jobs never mixes them.
  - RBAC permission labels are translated only on screen, because they are synced to the database.
- Values stored as data and shown on screens are translated when they are system words: product type *Item / Service*, transaction type, status, role, category, the system-created expense reason *Electricity*, and system role names and descriptions.
  - Names typed by a business (customers, products, custom roles) are shown exactly as typed.

## 2. Themes

- Light, dark and system modes. The existing theme (Fix release) was extended:
  - the choice is now **saved on the account** (`POST preferences.theme`) and applied in `<head>` before first paint, so there is no flicker;
  - guests keep the choice in the browser;
  - System mode follows the device and updates live.
- Charts, tables, dropdowns, modals, toasts, Select2 and the search panel use the theme tokens, so contrast holds in dark mode.
- PDFs are rendered on the server with fixed print styles, so they are readable whatever the screen theme.

## 3. User preferences (`/preferences`, also in the profile menu and the language menu)

| Preference | Options | Default |
|---|---|---|
| Language | Kiswahili, English | Kiswahili (`APP_LOCALE`) |
| Theme | System, Light, Dark | System |
| Time zone | searchable list; common East-African zones first | `Africa/Dar_es_Salaam` (`MAUZO_USER_TIMEZONE`) |
| Date format | 31 Dec 2026 · 31/12/2026 · 2026-12-31 · 12/31/2026 | 31 Dec 2026 |
| Number format | 1,234.56 · 1 234.56 · 1.234,56 | 1,234.56 |
| Notifications | link to the existing per-event preferences (Phase 2) | — |

- **Dates:** `Prefs::date()` / `Prefs::datetime()` are used in 43 views (111 places).
  - Real timestamps (`created_at`, `paid_at`, …), which are stored in UTC, are shown in the user's time zone.
  - Values typed in local time (`transdate`) are not shifted.
- **Numbers:** screen amounts (`Money` helper and 167 `number_format` calls in 45 views) use the user's separators.
  - Form `value=` attributes, scripts, PDFs and exports keep machine-readable numbers.
- **Currency:** stays the business currency (default TZS) and is never changed by a user preference.

## 4. Interface modernisation (DashLite kept)

| Feature | Where | Notes |
|---|---|---|
| Global search | top bar (`/` shortcut), `/search` results page | Products (name, barcode), customers and suppliers (name, phone, e-mail), sales (number, customer), documents (number, reference). **Active business only**; each record type appears only if the user's role may open it (same permission and plan-feature rules as the target page). ↑ / ↓ / Enter / Esc keyboard support; debounced; throttled 120/min |
| Business switcher | top bar | Now shown to **every user with more than one accessible business** (previously owners only). Switching uses POST with CSRF; membership is still verified and audited |
| Language menu | top bar, guest pages | see §1 |
| Profile menu | top bar | + Preferences |
| Breadcrumbs and consistent headers | every page using `layouts.business` | `@section('breadcrumbs')` adds middle levels |
| Toasts | all signed-in layouts | Success / info flashes appear as accessible toasts (`role=status`), skipped when the page already shows the same alert |
| Loading state | all POST forms | Submit button disabled with a spinner (prevents double submits); restored on back navigation; opt out with `data-no-loading` |
| Searchable selects | `<select data-searchable>` | Select2, theme-aware; native `change` events still fire. Enabled on the time zone, supplier (purchase order), product and material (recipes, production) selects. Opt-in, so legacy pages with their own scripts are untouched |
| Empty states | `partials/empty-state` (icon, title, text, optional action) | Used by search; existing empty states translated |
| Confirmation modals | existing `data-confirm` modal | Texts translated; confirmed submits now trigger the loading state |
| Skip link and focus | all layouts | "Skip to main content" link; visible `:focus-visible` outline |
| Self-hosted libraries | `public/backend/vendor/{jquery,select2}` | jQuery 3.6.0 and Select2 4.0.13 (same versions as before, MIT licences included) instead of CDNs, so cPanel installs do not depend on third-party CDNs |
| Footer | legacy layout | Dummy "About / Support / Blog" `#` links replaced by Preferences, Notifications and Support (e-mail from platform settings) |
| 404 for unknown URLs | `Route::fallback` | Shown in the visitor's language and theme |

## 5. Accessibility and mobile

- `<html lang>` follows the language on every layout and error page. Icon buttons have translated `aria-label`s. Search uses combobox/listbox roles, and toasts use `role=status`.
- Validation errors keep the typed input (`old()`), and the error messages are in the user's language.
- **Browser sweep** (Playwright on the demo database, owner account, demo server with jQuery and Select2 loaded):
  - Covered: **36 pages × 3 devices** (iPhone 13, iPad, 1440 px desktop) × **3 combinations** (sw + dark, en + light, sw + system).
  - Found: no HTTP errors, no JavaScript errors and no horizontal overflow. No content goes under the fixed header. The language and theme were applied on every page.
  - Interactive checks: `/` opens search; arrow + Enter opens the result. Select2 is active on the time zone. Saving preferences shows the Swahili confirmation. The language menu switches to English. The guest SW → EN switch works on a phone with no overflow. The platform console works in Swahili and dark.
  - The only English left on Swahili pages was demo **data** (a customer named "Walk-in customer").

## 6. Database (additive) — `2027_02_01_000001_create_user_preferences_table`

- New table `user_preferences`: `user_id` (unique), `locale`, `theme`, `timezone`, `date_format`, `number_format` and timestamps; utf8mb4 on MySQL/MariaDB.
- No existing table or column is changed. `down()` drops only the new table.
- **Migration proof:** a copy of the Phase 7 verification database (89 tables) was migrated with `scripts/verify-nondestructive-migration.sh`. Result: **PASS**. Data in every pre-existing column is unchanged, and every legacy table definition is preserved.

## 7. Tests (2026-12-01)

| Suite | Result |
|---|---|
| SQLite (all) | **469 passed, 1 skipped** (MariaDB-only analytics test) |
| MariaDB (all) | **469 passed** |
| Phase 8 suites `tests/Feature/Ui` | 49 tests, 305 assertions (2 new files) |

New tests cover:

- **Translation coverage:**
  - `sw.json` is valid and every placeholder is preserved;
  - every `__()` / `trans_choice()` key in the code has a Swahili entry;
  - every runtime config label list is translated;
  - the Swahili validation, auth, passwords and pagination files mirror Laravel's.
- **Language behaviour:**
  - default Swahili for guests; guest switching via the session;
  - user switching saved on the account and surviving a new session;
  - validation messages with Swahili field names; form input kept after errors;
  - service messages, `abort()` messages and JSON messages translated;
  - config labels not leaking between requests;
  - 404 pages (in-app and unknown URLs) in the visitor's language;
  - 15 main business screens rendered in Swahili with the dark theme;
  - every business report rendered in Swahili; the platform console in Swahili.
- **Preferences:**
  - the table is additive;
  - defaults are correct;
  - all preferences are saved and are personal per user;
  - the theme endpoint validates input, requires sign-in, and the theme is applied in `<head>` before `<body>`;
  - date, time-zone and number formatting works, including the Swahili month names and explicit separators for form values.
- **Navigation and UI:**
  - language, theme, search, notifications, preferences, skip link and toasts are present on all layouts and on guest pages;
  - breadcrumbs appear; toasts appear and forms get a loading state;
  - global search: business isolation, all four record types, permission filtering, minimum length, the results page, and sign-in required;
  - business switcher: shown for employees of two businesses, refused for a foreign business.
- **Existing test fixed:** a time-of-day-dependent asset-depreciation test (failed when the suite ran late in the day). It now pins the clock; asset logic is unchanged.

## 8. Outstanding / limitations

- **Translation quality:** the Swahili text was written by the developer for the whole interface. Business terms (e.g. *madeni ya kupokea*, *uchakavu*, *floti*) should be reviewed by a native-speaking accountant or user (AP-37).
- **English-only system data:** stored English values that are not system words (legacy free-text reasons, demo data) are shown as stored. Audit-log and history texts written before Phase 8 stay in English.
- **Template pages:** unused DashLite demo pages (e.g. `backend/index`, `frontend/index`) were not translated.
- **Choices.js button text:** the theme's Choices.js "Remove item" text is translated in the browser, because the library does not offer an option for it.
- **Platform selects:** Select2 also loads on the platform console, but only fields marked `data-searchable` use it.
- **No new languages:** adding a third language only needs `lang/xx.json`, `lang/xx/*.php` and an entry in `config/preferences.php`.

## 9. Recommended next steps

- Native-speaker review of `lang/sw.json` (AP-37). Optionally let platform staff edit translations in the console later.
- Decide on time-zone handling for `transdate`-style local times (AP-36).
- Mark more long selects as `data-searchable` once each legacy page's script has been checked.
- Phase 9 candidates: offline-tolerant POS, saved report views, a VAT worksheet.
