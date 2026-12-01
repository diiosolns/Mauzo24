# Phase 6 — Business Documents

Branch: `phase-06-documents` (from `main` at 5459473) — committed locally, **not pushed, not merged**.

Phase 6 adds a document module covering quotations, proforma invoices, invoices, sales receipts, payment receipts, credit notes, delivery notes, customer statements and supplier purchase orders. It has a full lifecycle, A4 and thermal PDF layouts, QR verification, secure links, email and WhatsApp sharing.

It is built on top of the existing records, without replacing them:
- An **invoice is a sale** in `transactions` / `trans_detail`, posted through the Phase 5 `SaleService`, so stock, receivables, payments and the dashboard stay consistent.
- **Receipts point to** `transaction_payments`.
- **Credit notes are** Phase 5 Return documents.
- **Purchase orders reuse** `purchase_orders`.

---

## 1. Supported documents

| Document | How it is created | Number | What issuing does |
|---|---|---|---|
| Quotation | Typed in (draft) | `QT-2026-00001` | Freezes the content; valid-until date; can be converted |
| Proforma invoice | Typed in, or converted from a quotation | `PI-…` | Freezes the content; can be converted to an invoice |
| Invoice | Typed in, converted from a quotation or proforma, or generated for an existing sale | `INV-…` (title becomes **Tax Invoice** with a VRN and tax) | Posts a credit sale (stock out, receivable). The total must equal the posted sale or nothing is saved |
| Sales receipt | Generated for a paid sale (POS / quick sale) | `SR-…` | Thermal 80 / 58 mm by default |
| Payment receipt | Issued when a payment is recorded on an invoice, or for any existing payment | `RCT-…` | `payment_allocations` link the receipt → payments → invoices |
| Credit note | From an issued invoice or sale: **price adjustment** (amounts) or **goods return** (quantities, optional restock) | `CN-…` | Needs `sales.refund`. Creates a Return; the credit is applied to the invoice balance first, the rest stays as customer credit |
| Delivery note | From an invoice or sale; partial deliveries supported | `DN-…` | No prices. Quantities are capped at what was sold (minus returns and earlier notes). "Mark delivered" records who received the goods |
| Customer statement | From Documents or the receivables statement page (customer + period) | `ST-…` | Opening balance, transactions, running and closing balance, frozen at the time of issue |
| Supplier purchase order | From a submitted Phase 5 purchase order | The PO number (`PO-000012`) | Supplier, lines, expected date |

## 2. Lifecycle

**Workflow:**
- **Create and edit:** create, save as draft, preview (live HTML in the page, any template), edit the draft, duplicate.
- **Issue / approve:** issuing assigns the number and freezes the document.
- **Output:** download the PDF, print (browser print of the exact layout), email, WhatsApp, secure link.
- **Cancel or void:**
  - A draft is cancelled.
  - Voiding an issued invoice or sales receipt cancels the sale through `SaleService`: stock returns, payments are reversed, and the receipts for those payments are voided too.
  - Voiding a payment receipt reverses its payments.
  - Voiding a credit note withdraws the credit, reverses the stock and frees the returned quantities.
- **Convert:**
  - quotation → proforma → invoice, or quotation → invoice.
  - `document_relations` keeps the chain.
  - The source shows "Converted"; if the converted draft is cancelled, the source goes back to "Issued".
  - A second conversion to the same type is refused.
- **Payments:** record a payment on an invoice (amount, method, account, reference, date). It is posted to the account and a receipt is issued. Overpayment is refused.
- **Credit notes:** issued for approved adjustments only (the `sales.refund` permission).

**Statuses:**
- Stored: `draft` · `issued` · `converted` · `delivered` · `void` · `cancelled`.
- Derived live from the linked transaction (never stored twice): payment state (unpaid / partly paid / paid / overdue), awaiting approval, and credit available / applied.
- Quotations past their valid-until date show as expired.

**Issued documents are never silently overwritten:**
1. Issuing stores the full content as a JSON **snapshot** with a **SHA-256 content hash**. Issued documents always render from the snapshot, so later changes to the business profile, logo, customer or products do not change them. Old logo files are kept for this reason.
2. Editing an issued document is refused. Corrections go through void + duplicate, or a credit note.
3. If the linked sale is cancelled or rejected elsewhere (legacy screens, approvals), the document is synced to `void` when it is next opened.
4. The public verification page recomputes the hash; a mismatch is reported as "does not match its fingerprint" (tested).
5. Every change is recorded in an append-only `document_events` history (the model refuses update and delete) and in `audit_logs`.

## 3. Database (additive) — `2027_01_05_000001_create_business_documents_tables`

| Table | Purpose |
|---|---|
| `document_sequences` | Number sequence per business and type: prefix with `{YYYY}`/`{YY}`, padding, next number, yearly reset. Row-locked while a number is issued, so issued numbers have no gaps |
| `document_templates` | System templates (Classic A4, Modern A4, Thermal 80 mm, Thermal 58 mm) plus per-business variants (colour, logo/signature/QR toggles, note) |
| `documents` | Header: type, number (unique per business and type), status, party, dates, currency, language, template, totals, tax snapshot, linked `transid`, source, meta, frozen snapshot + hash, public token, fiscal fields, delivery, issue/cancel audit |
| `document_lines` | Lines: product, description, unit, qty, unit price, line discount, invoice-discount share, tax, net, total |
| `document_relations` | Converted, duplicated, credit note, receipt, delivery note |
| `document_events` | Issuance and status history (who, when, from → to, reason, IP) |
| `payment_allocations` | Payment receipt ↔ `transaction_payments` ↔ invoice (one receipt per payment) |
| `document_deliveries` | Email, WhatsApp, link, download and print history, with link expiry |

- No legacy table or column is changed. The production-schema proof confirms it (§6).
- **Settings:** `business_settings` gets `documents.*` keys: name, address, phone, email, TIN, VRN, bank and mobile-money details, currency, payment terms, quote validity, terms, footer, language, default templates, signatory, logo and signature paths, link expiry.
- **Permissions:** `documents.view` / `create` / `issue` / `send` / `void` / `settings`, mapped onto the system roles and the legacy access levels.

## 4. Calculations
- Server-side only: `SalePricing` (Phase 5) computes every amount on save and again on issue. Browser totals are a preview; posted values are ignored (tested).
- Multiple lines, quantity × unit price, line discounts and an invoice discount spread over the lines.
- Configurable tax (inclusive or exclusive, per-product exemption); subtotal, discount, tax and total.
- Partial payments, outstanding balance, due dates (customer terms or the business default) and payment status.
- Validation: quantity > 0, no negative prices or discounts, a discount no larger than its line, an invoice discount no larger than the total, products of this business only, credits no larger than what is still creditable, deliveries no larger than what remains.

## 5. Tanzania, printing and sharing
- **Defaults:** TZS; also USD, KES, UGX, EUR, GBP. English or **Kiswahili** labels per business or per document.
- **Tax details:** TIN and VRN fields; the invoice is titled *Tax Invoice* when a VRN is set and tax is enabled.
- **Not a fiscal receipt:** invoices and receipts print **"This document is not a TRA fiscal receipt."** No generated PDF is claimed to be a fiscal receipt.
- **Fiscalization interface:**
  - `App\Contracts\Documents\Fiscalizer` (`supports()`, `fiscalize()` → `FiscalResult`).
  - The default driver is `NullFiscalizer`. An authorised EFD / VFD integration is registered in `config/documents.php` and selected with `MAUZO_FISCAL_DRIVER`.
  - Its status and reference are stored and printed.
- **PDF (dompdf):**
  - A4 (classic / modern, business colour, logo, signature).
  - **Thermal 80 mm and 58 mm**, sized to the exact content height (measured during layout).
  - Pure PHP, so it works on cPanel.
- **QR code** (chillerlan, GD) on every issued document → `/d/{token}`, a public verification page:
  - Shows genuine / void / tampered, number, date, customer, total and payment status, but no line items.
  - `noindex`, rate-limited.
- **Secure links:** `/d/{token}/pdf` requires a **time-limited signed URL** (default 14 days, configurable). Unsigned or expired links return 403 (tested). Drafts are never public.
- **Email:** PDF attachment + secure link, sent synchronously (no queue worker needed on cPanel). Failures are logged and shown.
- **WhatsApp:** a `wa.me` link to the customer's number (Tanzanian `07…` → `2557…`) with a message and the secure link.
- **Access control:**
  - Every internal route checks a permission and the business.
  - Document types also need their module permission (e.g. purchase orders need `purchases.view`).
  - Another business's document returns 404.

## 6. Test results (2026-12-01)

| Run | Result |
|---|---|
| Pest, SQLite | **411 passed, 1 skipped** (2220 assertions) |
| Pest, MariaDB 10.11 | **412 passed** (2221 assertions) |
| Phase 6 suite `tests/Feature/Documents6` | 14 tests, 246 assertions |
| Non-destructive migration proof (production schema + sample data + Phase 5 tables) | **PASS**: every pre-existing table's data and definition unchanged; only new tables added |
| Demo database (60k sales) | Migration 0.3 s |
| Browser (Chromium, demo copy) | Quotation typed in (preview 72,000 = server total) → issued → converted → invoice issued → partial payment → receipt. PDF (42 KB) and verification page work. Pages: 200, no header overlap, no horizontal scroll (desktop and iPhone 13), dark mode checked, no JS errors |

**Phase 6 tests cover:**
- Numbering uniqueness and sequence, prefix changes and isolation between businesses.
- Calculations and validation.
- The conversion chain.
- Partial payments, receipts and overpayment.
- Credit notes (adjustment and return), their voiding and the permission they need.
- Invoice voiding and the frozen snapshot.
- Delivery limits.
- Documents generated from sales, payments, statements and purchase orders.
- HTTP workflows and PDF rendering (A4, thermal 58).
- Swahili output.
- Email (attachment and link), WhatsApp, signed and expired links, verification, tamper detection, drafts never public.
- Permissions and isolation.
- Settings: branding, logo upload, numbering validation and template management.

**Fixes made during the phase:**
- Thermal PDF height measurement (dompdf discards the frame tree after rendering; heights are now measured during layout).
- A status badge leaking the parent page's payment state.
- An `AuditLogger` call made with a `null` old value.
- A stale route cache.

## 7. New dependencies (approval: AP-29)
- `dompdf/dompdf` ^3.1 — PDF rendering. Pure PHP; needs `dom`, `mbstring` and `gd`.
- `chillerlan/php-qrcode` ^5.0 — QR codes (GD PNG).

Both were added with `composer require`. No existing package versions changed. Font cache: `storage/fonts` (git-ignored).

## 8. Outstanding / optional
- **TRA fiscalization:** only the interface exists. A real EFD / VFD driver needs an authorised provider and credentials (AP-30).
- **Email transport:** production needs SMTP settings in `.env` (AP-28). In development mail goes to the log.
- **Statements** are frozen snapshots. There is no scheduled monthly statement run yet.
- **Credit note approval** is permission-based (`sales.refund`); there is no separate request/approve queue.
- **Multi-currency:** documents can be in other currencies, but analytics and receivables do not convert (no FX rates). Using TZS is recommended (AP-31).
- **Free-text lines:** quotation and invoice lines must reference a product or service of the business (keeps stock and analytics correct). The description can be edited.
- **Supplier email** of purchase orders uses the same email flow; there is no supplier portal.

## 9. Recommended next steps
1. Approve AP-28 to AP-31.
2. Configure SMTP on cPanel.
3. Upload the logo, signature, TIN/VRN and payment details in *Document settings*; choose the default templates.
4. Before deploying, run `composer install --no-dev` and `php artisan migrate`. Make sure `storage/fonts` is writable.
5. Next phase candidates:
   - Reporting: VAT return, debtor ageing, scheduled statements.
   - The fiscal driver with an authorised VFD provider.
