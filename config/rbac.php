<?php

/*
|--------------------------------------------------------------------------
| Mauzo24 RBAC catalog (Phase 3)
|--------------------------------------------------------------------------
| Synced into the `permissions`, `roles` and `permission_role` tables by
| App\Services\Rbac\PermissionCatalog::sync() (run by the Phase 3 migration
| and by `php artisan mauzo:rbac-sync`). Editing this file and re-syncing
| adds new permissions / system roles; it never deletes custom roles.
*/

return [

    /*
    | Business-scope permissions, grouped by module for the permission matrix.
    */
    'business_permissions' => [
        'Dashboard & reports' => [
            'dashboard.view' => 'View the business dashboard',
            'analytics.view' => 'View analytics (yearly trends)',
            'reports.view' => 'View reports and filtered summaries',
            'reports.export' => 'Export reports (Excel, PDF, CSV)',
            'reports.schedule' => 'Schedule reports to be e-mailed periodically',
            'reports.audit' => 'View the business audit log report',
        ],
        'Sales' => [
            'sales.view' => 'View sales and the transaction ledger',
            'sales.create' => 'Record sales (incl. quick sales)',
            'sales.update' => 'Edit sale details',
            'sales.delete' => 'Delete sales',
            'sales.refund' => 'Reverse / remove lines from a recorded sale',
            'invoices.manage' => 'Manage invoice details (payment status, due date, tax)',
            'receipts.manage' => 'Use scan-to-sell and issue scanned receipts',
            'customers.manage' => 'Create, edit and delete customers',
            'sales.approve' => 'Approve or reject sales held for approval (credit over limit, large discounts)',
            'receivables.manage' => 'Receive customer payments and view statements',
        ],
        'Documents' => [
            'documents.view' => 'View, preview, print and download business documents',
            'documents.create' => 'Create, edit and duplicate draft quotations, invoices, delivery notes and statements',
            'documents.issue' => 'Issue documents (assigns the number, posts invoices) and convert quotations / proformas',
            'documents.send' => 'Email documents and share secure links (WhatsApp)',
            'documents.void' => 'Void issued documents (reverses linked sales and payments)',
            'documents.settings' => 'Configure document branding, numbering and templates',
        ],
        'Purchases' => [
            'purchases.view' => 'View purchases',
            'purchases.create' => 'Record purchases',
            'purchases.update' => 'Edit purchases and remove purchase lines',
            'purchases.delete' => 'Delete purchases',
            'suppliers.manage' => 'Create, edit and delete suppliers',
            'purchases.receive' => 'Receive goods against purchase orders',
            'purchases.pay' => 'Record supplier payments',
        ],
        'Inventory' => [
            'inventory.view' => 'View products, services and barcodes',
            'inventory.adjust' => 'Add products, edit stock quantities and prices',
            'inventory.delete' => 'Delete products and item categories',
            'inventory.count' => 'Run stock counts and post reconciliations',
            'inventory.transfer' => 'Transfer stock between locations',
        ],
        'Expenses' => [
            'expenses.view' => 'View expenses',
            'expenses.create' => 'Record expenses',
            'expenses.update' => 'Edit expenses',
            'expenses.delete' => 'Delete expenses',
            'expenses.approve' => 'Approve expenses recorded by others (own expenses are auto-approved)',
        ],
        'Other income' => [
            'income.view' => 'View other income (not sales)',
            'income.create' => 'Record other income',
            'income.reverse' => 'Reverse income entries',
        ],
        'Banking' => [
            'banking.view' => 'View bank accounts and transactions',
            'banking.create' => 'Record deposits and withdrawals',
            'banking.delete' => 'Reverse / delete bank transactions',
            'banking.accounts.manage' => 'Add, edit and delete bank accounts (incl. balances)',
            'banking.transfer' => 'Transfer money between cash, bank and mobile-money accounts',
            'banking.reconcile' => 'Reconcile accounts against statements',
        ],
        'Wakala' => [
            'wakala.view' => 'View agents and wakala transactions',
            'wakala.create' => 'Record cash-in / cash-out',
            'wakala.delete' => 'Reverse / delete wakala transactions',
            'wakala.agents.manage' => 'Add, edit and delete agents; change capital and float',
        ],
        'Assets' => [
            'assets.view' => 'View the asset register',
            'assets.create' => 'Add assets',
            'assets.delete' => 'Delete assets',
            'assets.update' => 'Edit, depreciate and dispose of assets',
        ],
        'Production' => [
            'production.view' => 'View production records (module data exists; screens planned)',
            'production.manage' => 'Record production and material ratios (module data exists; screens planned)',
        ],
        'Administration' => [
            'settings.view' => 'View business settings (services, reasons)',
            'settings.manage' => 'Manage business settings (services, reasons)',
            'users.manage' => 'Add, edit and remove employees',
            'roles.manage' => 'Create and edit roles; assign roles to employees',
            'subscriptions.view' => 'View the subscription, invoices and payments',
            'subscriptions.manage' => 'Choose plans and submit subscription payments',
        ],
    ],

    /*
    | Permissions that legacy (pre-RBAC) employees never had through
    | access_rights levels, and which are therefore ALWAYS enforced, even in
    | legacy audit mode (Phase 1 restricted these screens to Owners).
    */
    'strict_permissions' => ['users.manage', 'roles.manage', 'subscriptions.view', 'subscriptions.manage'],

    /*
    | System business roles (templates available to every business, cannot be
    | edited — copy them to customise). '*' = every business permission.
    */
    'business_roles' => [
        'business_owner' => [
            'name' => 'Business Owner', 'description' => 'Full control. Held automatically by the owner of the business.',
            'permissions' => ['*'], 'owner_only' => true,
        ],
        'business_admin' => [
            'name' => 'Business Administrator', 'description' => 'Everything except ownership: settings, employees, roles and billing.',
            'permissions' => ['*'],
        ],
        'manager' => [
            'name' => 'Manager', 'description' => 'Runs daily operations across all modules; cannot manage employees, roles or billing.',
            'permissions' => ['dashboard.*', 'analytics.*', 'reports.*', 'sales.*', 'invoices.*', 'receipts.*', 'customers.*',
                'purchases.*', 'suppliers.*', 'inventory.*', 'expenses.*', 'banking.*', 'wakala.*', 'assets.*', 'production.*', 'income.*', 'receivables.*', 'documents.*',
                'settings.view', 'subscriptions.view'],
        ],
        'cashier' => [
            'name' => 'Sales Officer / Cashier', 'description' => 'Records sales and receipts and manages customers.',
            'permissions' => ['dashboard.view', 'sales.view', 'sales.create', 'receipts.manage', 'customers.manage', 'inventory.view', 'receivables.manage',
                'documents.view', 'documents.create', 'documents.issue', 'documents.send'],
        ],
        'inventory_officer' => [
            'name' => 'Inventory Officer', 'description' => 'Maintains products and stock levels.',
            'permissions' => ['dashboard.view', 'inventory.view', 'inventory.adjust', 'inventory.count', 'inventory.transfer', 'purchases.view', 'purchases.receive', 'suppliers.manage', 'production.view'],
        ],
        'accountant' => [
            'name' => 'Accountant', 'description' => 'Finance: expenses, banking, invoices and reports.',
            'permissions' => ['dashboard.view', 'analytics.view', 'reports.view', 'reports.export', 'sales.view', 'purchases.view',
                'invoices.manage', 'expenses.*', 'banking.*', 'assets.view', 'subscriptions.view', 'income.*', 'receivables.manage', 'purchases.pay', 'reports.schedule',
                'documents.view', 'documents.create', 'documents.issue', 'documents.send', 'documents.void'],
        ],
        'purchasing_officer' => [
            'name' => 'Purchasing Officer', 'description' => 'Records purchases and manages suppliers.',
            'permissions' => ['dashboard.view', 'purchases.view', 'purchases.create', 'purchases.update', 'purchases.receive', 'suppliers.manage', 'inventory.view',
                'documents.view', 'documents.create', 'documents.send'],
        ],
        'read_only' => [
            'name' => 'Read Only User', 'description' => 'Can view everything operational; cannot change anything.',
            'permissions' => ['*.view', 'analytics.view', 'reports.view'],
        ],
    ],

    /*
    | System platform roles. Keys match the Phase 2 platform_user_roles.role
    | values. Permissions are the Phase 2 abilities (config/platform.php).
    */
    'platform_roles' => [
        'super_admin' => ['name' => 'Platform Owner', 'description' => 'Full platform control, including settings and owner assignment.', 'permissions' => ['*']],
        'admin' => ['name' => 'Platform Administrator', 'description' => 'Manages businesses, users, billing and announcements.', 'permissions' => 'config:admin'],
        'support' => ['name' => 'Support Officer', 'description' => 'Helps customers: views businesses and users, resets access.', 'permissions' => 'config:support'],
        'finance' => ['name' => 'Finance Officer', 'description' => 'Subscriptions, invoices, payments and revenue reports.', 'permissions' => 'config:finance'],
        'auditor' => ['name' => 'Read Only Auditor', 'description' => 'Read-only access to platform records, reports and audit history.',
            'permissions' => ['platform.view', 'businesses.view', 'users.view', 'subscriptions.view', 'payments.view', 'reports.view', 'audit.view']],
    ],

    /*
    | Platform permission labels (keys are the Phase 2 abilities).
    */
    'platform_permissions' => [
        'Platform' => [
            'platform.view' => 'Open the platform dashboard',
            'settings.manage' => 'Change platform settings and feature flags',
            'announcements.send' => 'Send platform announcements',
            'audit.view' => 'View audit history',
            'reports.view' => 'View and export platform reports',
            'messages.manage' => 'Read and answer messages sent from the website contact form',
            'payment_details.manage' => 'Manage where businesses pay (Lipa Namba, mobile money, bank accounts)',
        ],
        'Businesses' => [
            'businesses.view' => 'View businesses',
            'businesses.manage' => 'Register, edit, suspend, archive and transfer businesses',
            'businesses.usage' => 'View business usage statistics (aggregates only)',
            'catalog.manage' => 'Manage business categories and types',
        ],
        'Users & roles' => [
            'users.view' => 'View users',
            'users.manage' => 'Suspend and reactivate users',
            'users.reset_access' => 'Issue one-time access reset links',
            'roles.manage' => 'Create platform roles and assign them',
        ],
        'Billing' => [
            'subscriptions.view' => 'View subscriptions and invoices',
            'subscriptions.manage' => 'Assign, approve, suspend and cancel subscriptions; invoices',
            'plans.manage' => 'Edit plans, prices and features',
            'payments.view' => 'View payments and legacy payment records',
            'payments.record' => 'Record payments',
            'payments.verify' => 'Verify, reject and reconcile payments',
            'payments.refund' => 'Record refunds',
        ],
    ],

    /*
    | Legacy access_rights → permissions. Levels: 0 none, 1 view, 2 view & add,
    | 3 full. Each entry lists the permissions granted at that minimum level.
    | Employees WITHOUT an access_rights row keep full module access (Phase 1
    | behaviour = level 3 everywhere). Legacy membership role 'Owner' (co-owner
    | employee) maps to the Business Administrator template.
    */
    'legacy_map' => [
        'dashboard' => [1 => ['dashboard.view', 'analytics.view', 'reports.view'], 2 => ['reports.export'], 3 => ['reports.schedule']],
        'sales' => [1 => ['sales.view', 'documents.view'], 2 => ['sales.create', 'receipts.manage', 'customers.manage', 'receivables.manage',
            'documents.create', 'documents.issue', 'documents.send'],
            3 => ['sales.update', 'sales.delete', 'sales.refund', 'invoices.manage', 'sales.approve', 'documents.void']],
        'income' => [1 => ['sales.view', 'income.view'], 2 => ['income.create'], 3 => ['income.reverse']],
        'store' => [1 => ['inventory.view', 'purchases.view', 'documents.view'], 2 => ['inventory.adjust', 'purchases.create', 'suppliers.manage', 'purchases.receive',
            'documents.create', 'documents.send'],
            3 => ['inventory.delete', 'purchases.update', 'purchases.delete', 'inventory.count', 'inventory.transfer', 'purchases.pay']],
        'expenses' => [1 => ['expenses.view'], 2 => ['expenses.create'], 3 => ['expenses.update', 'expenses.delete', 'expenses.approve']],
        'banking' => [1 => ['banking.view'], 2 => ['banking.create', 'banking.transfer'], 3 => ['banking.delete', 'banking.accounts.manage', 'banking.reconcile']],
        'wakala' => [1 => ['wakala.view'], 2 => ['wakala.create'], 3 => ['wakala.delete', 'wakala.agents.manage']],
        'assets' => [1 => ['assets.view'], 2 => ['assets.create'], 3 => ['assets.delete', 'assets.update']],
        'production' => [1 => ['production.view'], 2 => ['production.manage']],
        'settings' => [1 => ['settings.view'], 3 => ['settings.manage', 'documents.settings', 'reports.audit']],
    ],
];
