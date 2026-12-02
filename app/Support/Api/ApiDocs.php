<?php

namespace App\Support\Api;

/**
 * Phase 9 — documentation metadata for every /api/v1 route (by route name).
 * `php artisan mauzo:api-docs` combines it with the live route table (methods, URIs, permissions,
 * plan features, idempotency, authentication) to write docs/api/openapi.json, the Postman
 * collection and docs/api/ENDPOINTS.md. A test fails when a route has no entry here.
 *
 * Entry: [tag, summary, request body example | null, query parameters [name => description] | [], response example | null]
 */
final class ApiDocs
{
    public const LIST_QUERY = [
        'q' => 'Search text', 'sort' => 'Sort field, minus for descending (e.g. -updated_at)', 'filter[field]' => 'Exact filter; comma = any of',
        'updated_since' => 'ISO-8601: only records changed after this time', 'per_page' => '1–100 (default 25)', 'page' => 'Page number', 'cursor' => 'Cursor pagination (send empty to start)',
    ];

    public static function all(): array
    {
        $L = self::LIST_QUERY;
        $period = ['period' => 'today | yesterday | last7 | this_month | last_month | this_year | custom', 'from' => 'YYYY-MM-DD (custom)', 'to' => 'YYYY-MM-DD (custom)'];
        $pay = ['amount' => 25000, 'method' => 'mobile_money', 'account_id' => 3, 'reference' => 'QK12AB34CD'];

        return [
            // Public
            'api.ping' => ['Meta', 'Connectivity check and server time', null, [], ['data' => ['status' => 'ok', 'api_version' => 'v1', 'server_time' => '2026-12-01T09:00:00Z', 'min_supported_app_version' => null]]],
            'api.auth.login' => ['Authentication', 'Sign in with phone and password; returns a Bearer token bound to the device',
                ['phone' => '0712345678', 'password' => '••••••••', 'device_id' => '6f1c2e9a-0b7d-4b8e-9d55-1d2f3a4b5c6d', 'device_name' => 'Tecno Spark 10', 'platform' => 'android', 'app_version' => '1.0.0', 'os_version' => 'Android 13', 'businessid' => null], [],
                ['data' => ['token' => '12|Xb3…', 'token_type' => 'Bearer', 'expires_at' => '2026-12-31T09:00:00Z', 'device' => ['id' => 4, 'device_id' => '6f1c2e9a-…', 'platform' => 'android'],
                    'user' => ['id' => 2, 'name' => 'Mama Duka', 'phone' => '0712345678'], 'preferences' => ['locale' => 'sw', 'theme' => 'auto'], 'business' => ['businessid' => 'MB123456', 'name' => 'Duka la Mama', 'currency' => 'TZS'],
                    'role' => 'Owner', 'roles' => [], 'permissions' => ['sales.view', 'sales.create', '…'], 'businesses' => [['businessid' => 'MB123456', 'name' => 'Duka la Mama', 'role' => 'Owner', 'is_active' => true]]]]],
            'api.auth.password.forgot' => ['Authentication', 'Request a password-reset e-mail (same answer whether or not the e-mail exists)', ['email' => 'owner@example.com'], [], null],
            'api.auth.password.reset' => ['Authentication', 'Reset the password with the e-mailed token; revokes all tokens', ['email' => 'owner@example.com', 'token' => '…', 'password' => 'new-password', 'password_confirmation' => 'new-password'], [], null],

            // Signed in
            'api.auth.me' => ['Authentication', 'Current user, preferences, active business, roles, permissions, token and businesses', null, [], null],
            'api.auth.me.update' => ['Authentication', 'Update name / e-mail', ['name' => 'Mama Duka', 'email' => 'mama@example.com'], [], null],
            'api.auth.preferences' => ['Authentication', 'Update language, theme, time zone, date and number format', ['locale' => 'sw', 'theme' => 'dark', 'timezone' => 'Africa/Dar_es_Salaam', 'date_format' => 'dmy', 'number_format' => 'comma_dot'], [], null],
            'api.auth.password.change' => ['Authentication', 'Change password (signs out other devices unless logout_other_devices=false)', ['current_password' => '…', 'password' => 'new-password', 'password_confirmation' => 'new-password', 'logout_other_devices' => true], [], null],
            'api.auth.logout' => ['Authentication', 'Revoke the token used for this request', null, [], null],
            'api.auth.logout-all' => ['Authentication', 'Revoke every token of the user (all devices)', null, [], null],
            'api.auth.token.refresh' => ['Authentication', 'Rotate the token: returns a new token, the current one is revoked', null, [], ['data' => ['token' => '13|Qa9…', 'token_type' => 'Bearer', 'expires_at' => '2027-01-01T09:00:00Z']]],
            'api.auth.tokens' => ['Devices & sessions', 'List the user\'s active tokens', null, [], null],
            'api.auth.tokens.revoke' => ['Devices & sessions', 'Revoke one token', null, [], null],
            'api.auth.devices' => ['Devices & sessions', 'List devices (name, platform, app version, last seen, last sync)', null, [], null],
            'api.auth.devices.revoke' => ['Devices & sessions', 'Sign a device out (revokes its tokens)', null, [], null],
            'api.businesses.index' => ['Business', 'Businesses the user belongs to, with the role in each', null, [], null],
            'api.auth.business' => ['Business', 'Select the business used by this token (membership verified)', ['businessid' => 'MB123456'], [], null],

            // Original endpoints (Phases 3–4)
            'api.me' => ['Compatibility', 'Original endpoint: user, business, roles and permissions (top-level keys)', null, [], ['user' => ['id' => 2, 'name' => 'Mama Duka', 'phone' => '0712345678'], 'business' => ['businessid' => 'MB123456', 'name' => 'Duka la Mama'], 'access_source' => 'owner', 'roles' => [], 'permissions' => ['…']]],
            'api.analytics' => ['Dashboard', 'Original endpoint: analytics dashboard data (same as /dashboard)', null, ['sections' => 'kpis,charts,insights,recent', 'period' => 'this_month | last_month | …'], null],

            // Business
            'api.business.show' => ['Business', 'Active business profile', null, [], null],
            'api.business.update' => ['Business', 'Update the business profile', ['name' => 'Duka la Mama', 'phone' => '0712345678', 'city' => 'Dar es Salaam', 'currency' => 'TZS', 'expected_updated_at' => '2026-12-01T08:00:00Z'], [], null],
            'api.dashboard' => ['Dashboard', 'Dashboard KPIs, charts, insights and recent activity', null, ['sections' => 'kpis,charts,insights,recent', 'period' => 'today | this_month | last_month | this_year | custom', 'from' => 'YYYY-MM-DD', 'to' => 'YYYY-MM-DD'], null],
            'api.dashboard.kpis' => ['Dashboard', 'Dashboard KPIs only (fast)', null, ['period' => 'this_month | …'], null],
            'api.users.index' => ['People & roles', 'Members of the business with their roles', null, $L, null],
            'api.users.show' => ['People & roles', 'One member with effective permissions', null, [], null],
            'api.roles.index' => ['People & roles', 'Roles available in the business', null, [], null],
            'api.roles.show' => ['People & roles', 'One role with its permissions', null, [], null],
            'api.permissions' => ['People & roles', 'Permission catalogue and the current user\'s permissions', null, [], null],

            // Parties
            'api.customers.index' => ['Customers & suppliers', 'Customers', null, $L, null],
            'api.customers.store' => ['Customers & suppliers', 'Create a customer or supplier (original endpoint; returns the record at top level)', ['name' => 'Juma Traders', 'type' => 'Customer', 'phone' => '0754000000', 'email' => null, 'location' => 'Kariakoo'], [], ['id' => 41, 'name' => 'Juma Traders', 'type' => 'Customer', 'phone' => '0754000000', 'email' => null, 'location' => 'Kariakoo']],
            'api.customers.show' => ['Customers & suppliers', 'One customer with balance owed', null, [], null],
            'api.customers.update' => ['Customers & suppliers', 'Update a customer or supplier (conflict-checked)', ['phone' => '0754111111', 'credit_limit' => 500000, 'payment_terms_days' => 30, 'expected_updated_at' => '2026-12-01T08:00:00Z'], [], null],
            'api.customers.destroy' => ['Customers & suppliers', 'Delete a customer or supplier without transactions', null, [], null],
            'api.customers.statement' => ['Customers & suppliers', 'Customer statement for a date range', null, ['from' => 'YYYY-MM-DD', 'to' => 'YYYY-MM-DD'], null],
            'api.customers.payments' => ['Customers & suppliers', 'Receive a customer payment (applied to the oldest invoices)', $pay + ['invoice_transids' => null], [], null],
            'api.suppliers.index' => ['Customers & suppliers', 'Suppliers', null, $L, null],
            'api.suppliers.store' => ['Customers & suppliers', 'Create a supplier', ['name' => 'Bakhresa Distributors', 'phone' => '0222000000', 'tin' => '123-456-789', 'payment_terms_days' => 14], [], null],
            'api.suppliers.show' => ['Customers & suppliers', 'One supplier with the balance owed to them', null, [], null],
            'api.suppliers.payments' => ['Customers & suppliers', 'Pay a supplier (applied to the oldest bills)', $pay, [], null],

            // Catalogue & inventory
            'api.products.index' => ['Products & inventory', 'Products and services (active only unless include_inactive=1)', null, $L + ['low_stock' => '1 = at or below reorder level', 'include_inactive' => '1'], null],
            'api.products.store' => ['Products & inventory', 'Create a product or service (qnty = opening stock)', ['name' => 'Sukari 1kg', 'cat' => 'Item', 'type' => 'Vyakula', 'unit' => 'kg', 'qnty' => 50, 'unitprice' => 2600, 'selling_price' => 3000, 'reorder_level' => 10], [], null],
            'api.products.show' => ['Products & inventory', 'One product', null, [], null],
            'api.products.update' => ['Products & inventory', 'Update product details (not quantities; conflict-checked)', ['selling_price' => 3200, 'expected_updated_at' => '2026-12-01T08:00:00Z'], [], null],
            'api.products.destroy' => ['Products & inventory', 'Delete a product that has no stock movements or sales', null, [], null],
            'api.categories.index' => ['Products & inventory', 'Categories: product families, expense reasons, income services, other-income categories', null, ['kind' => 'product | expense | service | income'], null],
            'api.categories.store' => ['Products & inventory', 'Create a category', ['kind' => 'product', 'name' => 'Vinywaji', 'applies_to' => 'Item'], [], null],
            'api.inventory.index' => ['Products & inventory', 'Stock on hand and value at average cost', null, ['location_id' => 'Location', 'category' => 'Product family'], null],
            'api.inventory.valuation' => ['Products & inventory', 'Stock value by category', null, ['location_id' => 'Location'], null],
            'api.inventory.alerts' => ['Products & inventory', 'Out of stock, low stock, expired and expiring batches', null, [], null],
            'api.inventory.locations' => ['Products & inventory', 'Stock locations (branches, stores)', null, [], null],
            'api.inventory.adjust' => ['Products & inventory', 'Stock adjustment (receive, issue, damaged, expired, adjustment in/out)', ['product_id' => 7, 'type' => 'damaged', 'qty' => 2, 'reason' => 'Torn bags', 'location_id' => null], [], null],
            'api.inventory.transfer' => ['Products & inventory', 'Transfer stock between locations', ['product_id' => 7, 'qty' => 10, 'from_location_id' => 1, 'to_location_id' => 2, 'note' => 'To branch'], [], null],
            'api.stock-movements.index' => ['Products & inventory', 'Stock movement ledger', null, $L + ['from' => 'YYYY-MM-DD', 'to' => 'YYYY-MM-DD'], null],

            // Sales & purchases
            'api.sales.index' => ['Sales', 'Sales (original fields kept)', null, $L + $period, null],
            'api.sales.store' => ['Sales', 'Record a sale (POS rules: prices, discounts, tax, stock, credit limit, approval)',
                ['customer_id' => null, 'items' => [['product_id' => 7, 'qty' => 2, 'unit_price' => 3000, 'discount' => 0]], 'payments' => [['method' => 'cash', 'amount' => 6000, 'account_id' => 3]],
                    'invoice_discount' => 0, 'remarks' => null, 'client_reference' => 'APP-2026-000154', 'client_created_at' => '2026-12-01T08:59:10+03:00'], [],
                ['data' => ['id' => 9012, 'transid' => '24060494', 'transdate' => '2026-12-01T06:00:03Z', 'status' => 'Closed', 'amounttotal' => 6000, 'amountpaid' => 6000, 'balance' => 0, 'source' => 'api',
                    'lines' => [['id' => 55, 'product_id' => 7, 'name' => 'Sukari 1kg', 'qty' => 2, 'unit_price' => 3000, 'total' => 6000]], 'payments' => [['receipt_no' => 'RC-000812', 'method' => 'cash', 'amount' => 6000]]],
                    'meta' => ['held_for_approval' => false, 'receipt_url' => 'https://…/ops/sales/24060494/receipt']]],
            'api.sales.show' => ['Sales', 'One sale with lines and payments', null, [], null],
            'api.sales.payments' => ['Sales', 'Record a payment on a sale', $pay, [], null],
            'api.sales.cancel' => ['Sales', 'Cancel a sale (stock back, payments reversed)', ['reason' => 'Customer changed mind'], [], null],
            'api.sales.returns' => ['Sales', 'Return items (refund or customer credit)', ['lines' => [['line_id' => 55, 'qty' => 1]], 'reason' => 'Damaged', 'settlement' => 'refund', 'refund_method' => 'cash', 'refund_account_id' => 3, 'restock' => true], [], null],
            'api.purchases.index' => ['Purchases', 'Supplier invoices (bills)', null, $L + $period, null],
            'api.purchases.store' => ['Purchases', 'Receive goods from a supplier (creates the bill; optional payment)',
                ['supplier_id' => 12, 'supplier_invoice_no' => 'INV-889', 'lines' => [['product_id' => 7, 'qty' => 50, 'unit_cost' => 2600]], 'payment' => ['amount' => 50000, 'method' => 'bank_transfer', 'account_id' => 4]], [], null],
            'api.purchases.show' => ['Purchases', 'One supplier invoice', null, [], null],
            'api.purchases.payments' => ['Purchases', 'Pay a supplier invoice', $pay, [], null],

            // Expenses, income, banking
            'api.expenses.index' => ['Expenses & income', 'Expenses (original fields kept; 50 per page by default)', null, $L + $period + ['include_reversed' => '1'], null],
            'api.expenses.store' => ['Expenses & income', 'Record an expense (posted to the account when given)', ['expensename' => 'Kodi ya pango', 'amount' => 300000, 'date' => '2026-12-01', 'category' => 1, 'account_id' => 3, 'remarks' => 'December'], [], null],
            'api.expenses.show' => ['Expenses & income', 'One expense', null, [], null],
            'api.expenses.approve' => ['Expenses & income', 'Approve an expense recorded by someone else', null, [], null],
            'api.expenses.reverse' => ['Expenses & income', 'Reverse an expense (kept for audit)', ['reason' => 'Entered twice'], [], null],
            'api.expenses.attachments' => ['Expenses & income', 'Attach a receipt photo / PDF (multipart, field "file", jpg/png/pdf, ≤ 5 MB)', null, [], null],
            'api.income.index' => ['Expenses & income', 'Other income', null, $L, null],
            'api.income.store' => ['Expenses & income', 'Record other income', ['description' => 'Rent received', 'amount' => 150000, 'account_id' => 3, 'received_date' => '2026-12-01'], [], null],
            'api.income.reverse' => ['Expenses & income', 'Reverse an income entry', ['reason' => 'Wrong amount'], [], null],
            'api.accounts.index' => ['Banking & cash', 'Cash tills, bank accounts and mobile-money wallets', null, $L, null],
            'api.accounts.show' => ['Banking & cash', 'One account', null, [], null],
            'api.accounts.transactions' => ['Banking & cash', 'Account ledger', null, $L, null],
            'api.accounts.post' => ['Banking & cash', 'Cash in / cash out with a category', ['direction' => 'in', 'amount' => 100000, 'category' => 'capital', 'remarks' => 'Owner capital'], [], null],
            'api.accounts.transfer' => ['Banking & cash', 'Transfer between accounts', ['from_account_id' => 3, 'to_account_id' => 4, 'amount' => 200000, 'remarks' => 'Banking the day\'s takings'], [], null],

            // Documents
            'api.documents.index' => ['Documents', 'All business documents the user may see', null, $L + ['from' => 'YYYY-MM-DD', 'to' => 'YYYY-MM-DD'], null],
            'api.invoices.index' => ['Documents', 'Invoices', null, $L, null],
            'api.quotations.index' => ['Documents', 'Quotations', null, $L, null],
            'api.proforma-invoices.index' => ['Documents', 'Proforma invoices', null, $L, null],
            'api.receipts.index' => ['Documents', 'Sales and payment receipts', null, $L, null],
            'api.documents.store' => ['Documents', 'Create a quotation, proforma invoice or invoice (draft; issue=true to issue at once)',
                ['doc_type' => 'quotation', 'party_id' => 41, 'issue_date' => '2026-12-01', 'valid_until' => '2026-12-15', 'lines' => [['product_id' => 7, 'qty' => 10, 'unit_price' => 3000]], 'issue' => true], [], null],
            'api.documents.show' => ['Documents', 'One document with lines and payment state', null, [], null],
            'api.documents.pdf' => ['Documents', 'Download the PDF (application/pdf)', null, [], null],
            'api.documents.issue' => ['Documents', 'Issue a draft (assigns the number; an invoice records the sale)', null, [], null],
            'api.documents.convert' => ['Documents', 'Convert a quotation / proforma to a proforma / invoice draft', ['target' => 'invoice'], [], null],
            'api.documents.payments' => ['Documents', 'Record a payment on an invoice; returns the payment receipt', $pay, [], null],
            'api.documents.void' => ['Documents', 'Void a document', ['reason' => 'Issued in error'], [], null],

            // Reports
            'api.reports.index' => ['Reports', 'Reports available to the user', null, [], null],
            'api.reports.show' => ['Reports', 'Run a report as JSON: rows (paged), columns, totals, KPIs, chart', null, $period + ['per_page' => '25 | 50 | 100', 'page' => 'Page', 'sort' => 'Column key', 'dir' => 'asc | desc', 'search' => 'Text'], null],
            'api.reports.export' => ['Reports', 'Export to Excel / PDF / CSV (small exports are ready at once, large ones are queued)', ['format' => 'xlsx'], $period, null],
            'api.reports.export.status' => ['Reports', 'Export status', null, [], null],
            'api.reports.export.download' => ['Reports', 'Download a finished export', null, [], null],

            // Notifications, subscription, specialised modules
            'api.notifications.index' => ['Notifications', 'In-app notifications (unread count in meta)', null, ['unread' => '1 = unread only', 'per_page' => '1–100'], null],
            'api.notifications.read' => ['Notifications', 'Mark one notification as read', null, [], null],
            'api.notifications.read-all' => ['Notifications', 'Mark all as read', null, [], null],
            'api.subscription.show' => ['Subscription', 'Plan, status, features and limits (invoices with subscriptions.view)', null, [], null],
            'api.wakala.agents' => ['Wakala', 'Agent lines with float balance', null, [], null],
            'api.wakala.transactions' => ['Wakala', 'Wakala transactions', null, $L, null],
            'api.wakala.store' => ['Wakala', 'Record a cash-in / cash-out (cash-in needs enough e-float)', ['agent_id' => 2, 'type' => 'Cash-In', 'amount' => 50000, 'phone' => '0754000000', 'transdate' => '2026-12-01'], [], null],
            'api.production.recipes' => ['Production', 'Recipe (bill of materials) of a product', null, ['product_id' => 'Product'], null],
            'api.production.runs' => ['Production', 'Production runs', null, $L, null],
            'api.production.store' => ['Production', 'Post a production run (materials from the recipe unless given)', ['product_id' => 9, 'qty' => 20, 'extra_cost' => 5000, 'materials' => null], [], null],

            // Sync
            'api.sync.status' => ['Synchronisation', 'Server time, entities the user may sync, this device\'s last report', null, [], null],
            'api.sync.report' => ['Synchronisation', 'Report the result of a sync run (status, counts, errors)',
                ['status' => 'partial', 'entities' => ['sales' => ['pushed' => 12, 'failed' => 1], 'products' => ['pulled' => 240]], 'errors' => [['entity' => 'sales', 'code' => 'insufficient_stock', 'message' => 'Not enough Sukari 1kg', 'idempotency_key' => '9b2f…']], 'pending_writes' => 1, 'app_version' => '1.0.0'], [], null],
            'api.sync.pull' => ['Synchronisation', 'Incremental pull of one entity (records changed since the cursor + deleted ids)', null,
                ['cursor' => 'next_cursor from the previous pull (omit to start)', 'limit' => '1–500 (default 200)'],
                ['entity' => 'products', 'data' => [['id' => 7, 'name' => 'Sukari 1kg', 'qnty' => 48, 'updated_at' => '2026-12-01T06:00:03Z']], 'deleted' => ['15'], 'next_cursor' => 'eyJ0IjoiMjAyNi0xMi0wMSAwNjowMDowMyIsImlkIjo3LCJ0b21iIjo0fQ', 'has_more' => false, 'server_time' => '2026-12-01T06:00:10Z']],
        ];
    }
}
