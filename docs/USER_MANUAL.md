# Mauzo24 user manual (shop owners and staff)

Mauzo24 runs in a web browser on a phone, tablet or computer. Menus and messages are in **Kiswahili** by default. Switch to English with the **SW / EN** button in the top bar; the choice is saved on your account.

## 1. Getting started

- **Register** at `/register` with your business or brand name, phone number and a password. Mauzo24 creates your business and starts a free trial.
- **Sign in** with your phone number and password. After 5 wrong attempts sign-in pauses for a minute.
- **Forgot your password?** Use *Forgot password* on the sign-in page. A reset link is sent by e-mail if your account has one; otherwise ask the business owner or Mauzo24 support.
- **Several businesses:** the name in the middle of the top bar switches between them. Every screen then shows only that business's data.
- **Theme:** the moon or sun button cycles through *system → light → dark*.
- **Your preferences** (profile menu → *Preferences*): language, theme, time zone, date format and number format. They are personal; other users are not affected.
- **Search:** the magnifier, or <kbd>/</kbd>, searches products, customers, suppliers, sales and documents.

## 1a. Getting started guide (new businesses)

A new business sees a **Welcome! Let's set up your business** checklist on the dashboard:

- business details;
- product categories;
- products and opening stock;
- income sources;
- expense reasons;
- cash, bank and mobile money accounts;
- employees (optional);
- the first sale.

Each step links to the right page and ticks itself when it is done. *Hide guide* removes it; *My account → Getting started* brings it back.

## 1b. Importing from CSV (Excel)

Products, sales and purchases can be added in bulk:

- *Products → Import CSV*;
- *Sales → Import sales (CSV)*;
- *Purchases → Import purchases (CSV)*;
- the *Import from CSV* button on each Add form.

How it works:

1. **Download the template,** fill it in with Excel, Google Sheets or LibreOffice, and save it as CSV.
2. **Choose *Check file*** to test it without saving anything.
3. **Choose *Import* to save.**

Rules:

- Every row is checked first. If any row has a problem, nothing is saved and every problem is listed with its line number.
- Rows starting with `#` are ignored.
- In the sales and purchase files, rows with the same reference (`sale_ref`, `purchase_ref`) become one sale or one purchase with several lines.
- Imported sales and purchases follow the same rules as the screens: stock, payments, credit limits and approvals.

## 2. Dashboard

It shows sales, cash received, other income, purchases, expenses, gross and net profit, receivables, payables, stock value and low stock for the period you choose. Use *This month*, *Filters* or *Export*. Figures come straight from your records, and returns and cancelled sales are excluded. The page needs the *View analytics* permission.

## 3. Products and stock

- **Product categories** (*Inventory → Product categories*): add, rename (the products move with the category) or delete an empty category.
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

*Billing* shows the plan, the invoices and the payments. **Before your plan ends** (7 days by default) a yellow banner on every page tells you how many days are left and which invoice to pay. It turns blue once your payment is waiting for verification. Free trials show the days left during their last week. You also get a reminder in the bell and by e-mail. Choose a plan, pay by mobile money or bank, and enter the transaction reference. Mauzo24 confirms the payment and activates the plan; you get a notification. When the subscription expires you can still sign in and read your data. If your provider blocks expired accounts, new records are refused until you renew — but you can always choose a plan and submit your payment from *Billing*.

## 11. Notifications

The bell lists payment confirmations, approval requests, low stock, subscription reminders and announcements. In *Notification settings* you choose which ones you also receive by e-mail.

## 12. Mobile app / API

Phones can use the same data through the REST API (`/api/v1`). Each phone signs in once and gets its own token, which expires after 30 days, or 60 days unused. A lost phone's token is revoked through the API (`DELETE /api/v1/auth/devices/{id}`) or by changing the password. Developers: see `docs/api/README.md`.

## Help

Problems or wrong figures: contact your Mauzo24 administrator with the screen, the business and the time. Errors from the mobile app carry a reference number; quote it.
