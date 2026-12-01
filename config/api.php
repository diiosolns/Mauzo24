<?php

/*
 * Phase 9 — REST API (/api/v1) settings. All values can be overridden in .env.
 */
return [
    // Personal access tokens: lifetime of a mobile token. Refreshing issues a new token and revokes the old one.
    'token_ttl_days' => (int) env('MAUZO_API_TOKEN_TTL_DAYS', 30),
    // Revoke tokens that have not been used for this many days (pruned nightly).
    'token_idle_days' => (int) env('MAUZO_API_TOKEN_IDLE_DAYS', 60),
    // Maximum active tokens per user; the oldest is revoked when a new device signs in.
    'max_tokens_per_user' => (int) env('MAUZO_API_MAX_TOKENS', 10),

    // Requests per minute.
    'rate_limits' => [
        'api' => (int) env('MAUZO_API_RATE', 120),          // per token (or user / IP)
        'login' => (int) env('MAUZO_API_LOGIN_RATE', 10),   // per phone + IP (failed sign-ins also lock as on the web)
        'writes' => (int) env('MAUZO_API_WRITE_RATE', 60),  // POST / PUT / PATCH / DELETE per token
        'sync' => (int) env('MAUZO_API_SYNC_RATE', 60),
    ],

    // Idempotency-Key replay window for financial writes.
    'idempotency_ttl_hours' => (int) env('MAUZO_API_IDEMPOTENCY_HOURS', 72),

    'pagination' => [
        'default' => 25,
        'max' => 100,
        'sync_max' => 500,
    ],

    // Keep tombstones (deletions) this long; devices that have not synced for longer must do a full resync.
    'tombstone_days' => (int) env('MAUZO_API_TOMBSTONE_DAYS', 90),

    // Uploads through the API (attachments).
    'upload_max_kb' => (int) env('MAUZO_API_UPLOAD_MAX_KB', 5120),
    'upload_mimes' => ['jpg', 'jpeg', 'png', 'pdf'],

    // Apps older than this are told to update (shown by GET /api/v1/ping). null = no minimum.
    'min_app_version' => env('MAUZO_API_MIN_APP_VERSION'),
];
