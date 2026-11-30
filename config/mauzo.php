<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    | `users.role` values found in the legacy code base. Platform administrators
    | are separated from business users: they are never granted implicit access
    | to a tenant's data through BusinessContext.
    */
    'platform_admin_roles' => ['admin', 'Admin'],

    // Roles an Owner may assign to employees. 'admin' is deliberately excluded.
    'assignable_business_roles' => ['Owner', 'Worker', 'Worker2'],

    // Roles that manage a business (employees, settings, business profile).
    'manager_roles' => ['Owner'],

    /*
    |--------------------------------------------------------------------------
    | Access rights (access_rights table) enforcement
    |--------------------------------------------------------------------------
    | Levels: 0 = No Access, 1 = View Only, 2 = View & Add, 3 = Full Access.
    | Existing employees were created with level 1 ("view only") for every module
    | while the application never enforced it, so turning enforcement on would
    | immediately block workers who record sales today. Default is therefore
    | "audit" mode: would-be denials are written to the audit log only.
    | Set MAUZO_ENFORCE_ACCESS_RIGHTS=true after the owners review employee rights.
    */
    'enforce_access_rights' => (bool) env('MAUZO_ENFORCE_ACCESS_RIGHTS', false),

    /*
    |--------------------------------------------------------------------------
    | Legacy password compatibility
    |--------------------------------------------------------------------------
    | If a stored hash is not bcrypt/argon, the login flow checks these digest
    | algorithms and, on success, transparently re-hashes with bcrypt.
    | Plain-text passwords are never accepted.
    */
    'legacy_password_algorithms' => array_filter(explode(',', (string) env('MAUZO_LEGACY_PASSWORD_ALGOS', 'md5,sha1'))),

    /*
    |--------------------------------------------------------------------------
    | Destructive database commands
    |--------------------------------------------------------------------------
    | migrate:fresh / refresh / reset / rollback and db:wipe are prohibited unless
    | APP_ENV=testing or this flag is explicitly enabled. Production currently
    | runs with APP_ENV=local, so Laravel's isProduction() guard is not enough.
    */
    'allow_destructive_db_commands' => (bool) env('MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS', false),

    /*
    |--------------------------------------------------------------------------
    | Login throttling
    |--------------------------------------------------------------------------
    */
    'login_max_attempts' => (int) env('MAUZO_LOGIN_MAX_ATTEMPTS', 5),
    'login_decay_seconds' => (int) env('MAUZO_LOGIN_DECAY_SECONDS', 60),
];
