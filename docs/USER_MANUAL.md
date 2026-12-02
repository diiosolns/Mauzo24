# Mauzo24 user manual (shop owners and staff)

Mauzo24 runs in a web browser on a phone, tablet or computer. Menus and messages are in **Kiswahili** by default. Switch to English with the **SW / EN** button in the top bar; the choice is saved on your account.

## 1. Getting started

- **Register** at `/register` with your name, phone number and a password. Mauzo24 creates your business and starts a free trial.
- **Sign in** with your phone number and password. After 5 wrong attempts sign-in pauses for a minute.
- **Forgot your password?** Use *Forgot password* on the sign-in page. A reset link is sent by e-mail if your account has one; otherwise ask the business owner or Mauzo24 support.
- **Several businesses:** the name in the middle of the top bar switches between them. Every screen then shows only that business's data.
- **Theme:** the moon or sun button cycles through *system → light → dark*.
- **Your preferences** (profile menu → *Preferences*): language, theme, time zone, date format and number format. They are personal; other users are not affected.
- **Search:** the magnifier, or <kbd>/</kbd>, searches products, customers, suppliers, sales and documents.

## 2. Dashboard

It shows sales, cash received, other income, purchases, expenses, gross and net profit, receivables, payables, stock value and low stock for the period you choose. Use *This month*, *Filters* or *Export*. Figures come straight from your records, and returns and cancelled sales are excluded. The page needs the *View analytics* permission.

## 3. Products and stock

- **Products** (*Bidhaa na Huduma*): add products and services with a buying price and a selling price. The opening quantity is recorded as an *opening* stock movement.
- **Stock** (*Stoo*): receive, adjust (damaged, expired, lost, found, correction, each with a reason), transfer between locations, and view a product's stock card with every movement.
- **Stock counts:** start a count, enter what you counted, then post it. The differences are adjusted and recorded.
- **Valuation and alerts:** stock value at cost, low-stock and expiry alerts. Set the alert levels in *Operations settings*.

## 4. Selling

- **POS** (*Mauzo mapya*): scan a barcode or type a name, adjust quantities and discounts, choose the customer, then take the payment. Split payments, cash, mobile money, bank and credit are all allowed. Then press *Complete sale*. A slow network never creates a sale twice.
- **Credit sales** need a customer, and they respect the customer's credit limit. Sales above the discount limit, or all credit sales if the setting is on, wait for a manager's **approval**.
- **After the sale:** print the receipt (A4 or thermal 58/80 mm), take later payments, **return** items (refund or credit, and choose whether stock goes back), **exchange**, or **cancel** with a reason. Every action is kept in the history.
- **Customers** (*Wateja*): profile, credit terms, statement, and payments. A payment is allocated to the oldest invoices first unless you choose.

## 5. Buying

- **Suppliers:** contact person, payment terms, TIN, and the balance you owe.
- **Purchase orders:** draft, then submit, then receive in parts.
- **Goods receipt (GRN):** received quantities and costs update stock and the supplier bill. You can pay part now, then pay the bill later from *Payables*. Supplier returns go back as a refund or a credit.

## 6. Money

- **Expenses** (*Gharama*): category, amount, date and the account paid from. Attach a receipt photo or PDF. Recurring expenses (rent, salaries) are posted automatically. Expenses recorded by staff without the *approve expenses* permission wait as *Pending* until a manager approves them. A wrong expense is **reversed** (it stays visible), never deleted.
- **Other income:** interest, commissions and similar, by category.
- **Accounts** (*Benki*): cash, bank and mobile-money accounts with opening balances, deposits and withdrawals, transfers, reconciliation against a statement, and cash flow.
- **Wakala** (mobile-money agency): floats, deposits and withdrawals, commission, and daily balances.
- **Assets:** register equipment, depreciate it, revalue it, and dispose of it with proceeds.

## 7. Documents (*Nyaraka*)

Quotations, proforma invoices, invoices, receipts, credit notes, delivery notes, customer statements and purchase orders.

1. Create the document. It is saved as a **draft**, which you can edit and preview.
2. **Issue** it. It gets its number (for example INV-2026-0001) and can no longer be edited. Issuing an invoice records the sale and the stock.
3. **Convert** documents: quotation → invoice, invoice → delivery note or credit note.
4. **Take payment** on an invoice. This creates a receipt.
5. **Share:** download the PDF, e-mail it, or send it on WhatsApp. The QR code lets your customer check that the document is genuine.

Documents say clearly that they are **not TRA fiscal receipts** (AP-30).

## 8. Reports (*Ripoti*)

Sales, purchases and inventory, financial (profit and loss, cash flow, receivables and payables ageing), and other reports. Each report has filters. Download it as **Excel, PDF or CSV**. Large files are prepared in the background and appear in *Export history* (kept 7 days). You can also **schedule** a report to be e-mailed daily, weekly or monthly.

## 9. Staff and roles (owners)

- **Employees** (*Wafanyakazi*): add staff with a phone number and password.
- **Roles** (*Majukumu*): use the built-in roles (manager, cashier, inventory officer, accountant, purchasing officer, read-only…) or copy one and choose its permissions. Assign roles on the employee's *Access* page. Nobody can give permissions they do not have themselves, and every change is recorded.
- Pages and buttons a user may not use are hidden, and the server refuses the action as well.

## 10. Subscription (owners)

*Billing* shows the plan, the invoices and the payments. Choose a plan, pay by mobile money or bank, and enter the transaction reference. Mauzo24 confirms the payment and activates the plan; you get a notification. When the subscription expires you can still sign in and read your data, but new records are blocked until you renew.

## 11. Notifications

The bell lists payment confirmations, approval requests, low stock, subscription reminders and announcements. In *Notification settings* you choose which ones you also receive by e-mail.

## 12. Mobile app / API

Phones can use the same data through the REST API (`/api/v1`). Each phone signs in once and gets its own token, which expires after 30 days, or 60 days unused. A lost phone's token is revoked through the API (`DELETE /api/v1/auth/devices/{id}`) or by changing the password. Developers: see `docs/api/README.md`.

## Help

Problems or wrong figures: contact your Mauzo24 administrator with the screen, the business and the time. Errors from the mobile app carry a reference number; quote it.
