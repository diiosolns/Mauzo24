# Mauzo24 REST API v1 — developer guide

The API used by the Mauzo24 Android and Flutter apps. It is independent of the web pages
(JSON only) and reuses the same business rules, permissions and calculations as the web app.

| Document | Contents |
|---|---|
| this file | authentication, conventions, errors, pagination and filtering, synchronisation, examples |
| [ENDPOINTS.md](ENDPOINTS.md) | every endpoint with its permission, plan feature and idempotency rule (generated) |
| [openapi.json](openapi.json) | OpenAPI 3.1 specification (generated) — import into Swagger UI, Redoc, Stoplight or a client generator |
| [mauzo24-api.postman_collection.json](mauzo24-api.postman_collection.json) | Postman collection (generated) — run **Sign in** first; the token is stored automatically |

Regenerate the three generated files after changing API routes: `php artisan mauzo:api-docs`
(a test fails if a route is not documented).

---

## 1. Basics

- Base URL: `https://<your-domain>/api/v1`. Use HTTPS only.
- Send `Accept: application/json`. Request bodies are JSON (`Content-Type: application/json`), except file uploads (multipart).
- Language: `Accept-Language: sw` or `en` chooses the language of messages and labels. Without it, the user's saved preference applies (default Swahili). The response carries `Content-Language`.
- Times are ISO-8601 in UTC (`2026-12-01T06:00:03Z`). Dates are `YYYY-MM-DD`. Amounts are numbers in the business currency (default TZS).
- Every business request returns the business it ran in, in the `X-Business-Id` response header.
- Check connectivity with `GET /ping` (no sign-in needed). It returns the server time and the minimum supported app version.

## 2. Authentication

Tokens are Laravel Sanctum personal access tokens. Send them as `Authorization: Bearer <token>`.

### Sign in

```http
POST /api/v1/auth/login
{"phone":"0712345678","password":"…","device_id":"6f1c2e9a-0b7d-4b8e-9d55-1d2f3a4b5c6d",
 "device_name":"Tecno Spark 10","platform":"android","app_version":"1.0.0"}
```

- `device_id` is required. It is a stable id that the app generates once (a UUID) and keeps across launches.
- The response (201) contains:
  - `token`, `token_type: Bearer`, `expires_at`;
  - the `user` and their `preferences`;
  - the active `business` and the user's `role`, `roles` and `permissions` in it;
  - all `businesses` the user belongs to.
- Use `permissions` to show or hide features. The server enforces them anyway.
- Sign-in uses the web rules: failed attempts lock the phone number and IP for a while (`429 too_many_attempts` with `Retry-After`); suspended accounts get `403 account_suspended`; sign-ins are audited and suspicious activity is reported.

### Token lifecycle

| Rule | Value / endpoint |
|---|---|
| Lifetime | `MAUZO_API_TOKEN_TTL_DAYS` (default 30 days). After that: `401 unauthenticated` → sign in again |
| Refresh (rotate) | `POST /auth/token/refresh` → new token; the old one stops working at once |
| One token per device | signing in again on the same `device_id` replaces that device's token |
| Maximum per user | `MAUZO_API_MAX_TOKENS` (default 10); the oldest are revoked |
| Idle tokens | revoked after `MAUZO_API_TOKEN_IDLE_DAYS` (default 60) without use (nightly `mauzo:api-prune`) |
| Device binding | if you send `X-Device-Id`, it must match the token's device (`401 device_mismatch`); a copied token cannot be used from another device |
| Sign out | `POST /auth/logout` (this token), `POST /auth/logout-all` (all devices), `DELETE /auth/devices/{id}` (one device), `DELETE /auth/tokens/{id}` |
| Password change / reset | `PUT /auth/password` revokes the other devices; `POST /auth/password/reset` revokes every token |
| Account suspended | the next request returns `403 account_suspended` and the token is deleted |

**Recommended app behaviour:**
1. Store the token in encrypted storage (Android Keystore / `flutter_secure_storage`).
2. Refresh it when fewer than 7 days remain before `expires_at`.
3. On any `401`, clear the token and show the sign-in screen.

### Password reset

1. `POST /auth/password/forgot {"email": …}` always answers 202 with the same message, so it cannot be used to discover accounts. If the e-mail belongs to an account, a reset link is e-mailed.
2. The user can open the link in a browser. Alternatively, the app sends `POST /auth/password/reset {"email","token","password","password_confirmation"}`.

### Businesses

- `GET /businesses` lists the businesses the user belongs to, with their role in each.
- `POST /auth/business {"businessid":"MB123456"}` selects the business for **this token**. The user's web session is not changed.
- One request can target another of the user's businesses with the `X-Business-Id` header.
- Membership and business status are checked on **every** request. A business id sent by the app is never trusted on its own:
  - a business the user does not belong to → `403 business_forbidden` (audited);
  - a suspended or archived business → `403`.

### Browser (first-party) use

The web app can call the same endpoints with its session cookie (same-site requests, CSRF-protected, through Sanctum's stateful middleware). The original endpoints `/me`, `/analytics`, `/sales`, `/products`, `/expenses` and `POST /customers` keep their original response shapes.

## 3. Response shapes

```jsonc
// one record
{"data": {...}, "meta": {...}}                       // meta only when there is extra information

// a page (Laravel paginator — also the shape of the original endpoints)
{"data": [...], "current_page": 2, "per_page": 25, "total": 312, "last_page": 13,
 "from": 26, "to": 50, "next_page_url": "…?page=3", "prev_page_url": "…?page=1", "links": [...]}

// a cursor page (?cursor=)
{"data": [...], "per_page": 25, "next_cursor": "eyJ…", "prev_cursor": null, "next_page_url": "…"}

// an error
{"message": "Human readable, in the request language", "code": "validation_failed",
 "errors": {"amount": ["The amount field is required."]}}
```

## 4. Errors

Always branch on `code` (stable), not on `message` (translated).

| HTTP | code | Meaning / what the app should do |
|---|---|---|
| 400 | `idempotency_key_invalid`, `token_required`, `device_required`, `bad_request` | Fix the request |
| 401 | `unauthenticated`, `invalid_credentials`, `device_mismatch`, `device_revoked` | Sign in again |
| 402 | `subscription_read_only` | Subscription expired with enforcement on: reads work, writes refused; show the renew message |
| 403 | `permission_denied` (+ `required_permission`), `forbidden`, `business_forbidden`, `no_business`, `feature_not_in_plan` (+ `feature`), `account_suspended`, `self_approval` | Not allowed; hide the action |
| 404 | `not_found`, `unknown_entity` | No such record **in the active business** (records of other businesses always look missing) |
| 405 | `method_not_allowed` | Wrong HTTP method |
| 409 | `conflict` (+ `current`, `server_updated_at`), `idempotency_key_reused`, `idempotency_in_progress` (+ `Retry-After`), `in_use` | See §6 and §7 |
| 410 | `cursor_expired` | Sync cursor too old: delete local data for that entity and sync from the start |
| 422 | `validation_failed` (+ `errors`), `insufficient_stock`, `insufficient_balance`, `business_rule`, `invalid_state`, `filter_required` | Nothing was saved. Show the message; the same Idempotency-Key may be retried later |
| 428 | `idempotency_key_required` | Financial write without `Idempotency-Key` |
| 429 | `rate_limited`, `too_many_attempts` | Wait for `Retry-After` seconds |
| 500 | `server_error` (+ `reference`) | Unexpected; retry later; quote `reference` to support. No internal details are ever returned |

## 5. Lists: pagination, search, sorting, filtering

All list endpoints accept:

| Parameter | Example | Notes |
|---|---|---|
| `per_page` | `per_page=50` | 1–100 (default 25; `/products` 100 and `/expenses` 50 by default, as before) |
| `page` | `page=2` | page numbers |
| `cursor` | `cursor=` then `cursor=<next_cursor>` | cursor pages: stable while records are being added |
| `q` | `q=sukari` | searches the endpoint's text columns (name, phone, number …) |
| `sort` | `sort=name`, `sort=-updated_at` | only listed fields; unknown → 422 with the allowed list |
| `filter[x]` | `filter[status]=Active,Inactive` | exact match, comma = any of; unknown filters → 422 |
| `updated_since` | `updated_since=2026-12-01T06:00:00Z` | records changed after that time (simple refresh; for offline sync use §7) |
| `period` / `from` / `to` | `period=last_month`, `from=2026-11-01&to=2026-11-30` | on sales, purchases, expenses, documents, stock movements |

The allowed sorts and filters of each endpoint are listed in the 422 message and in [openapi.json](openapi.json).

## 6. Writes, retries and idempotency

Mobile networks drop connections after the server has saved something. Financial writes therefore
**require** an `Idempotency-Key` header (`428 idempotency_key_required` otherwise):

- sales, payments on sales, customer and supplier payments, purchases, returns and cancellations;
- expenses and their reversals, other income, account movements and transfers;
- stock adjustments and transfers, Wakala transactions, production runs;
- issuing, converting, paying and voiding documents.

Other writes accept the header (recommended).

Rules:

1. Generate a new UUID **per operation**, store it with the pending operation, and reuse it for every retry of that operation.
2. If the first attempt succeeded, a retry returns the **same response** with `Idempotent-Replayed: true`. Nothing is recorded twice: no second sale, no second stock movement, no second payment.
3. The same key with a different body (or another endpoint) → `409 idempotency_key_reused`. That is a programming error: use a new key for a new operation.
4. A retry while the first request is still running → `409 idempotency_in_progress`. Wait `Retry-After` seconds and retry.
5. Only successes are stored. A refusal (`422` insufficient stock, validation, `403`, `5xx` …) saved nothing. The same key can be retried later, for example after stock has arrived.
6. Keys are kept for `MAUZO_API_IDEMPOTENCY_HOURS` (default 72 h) and are per user.

The server validates every write again, even when it was created offline: permissions, prices, discounts, tax, stock availability, credit limits, approvals and account balances. An offline sale can be refused when it is sent (`422 insufficient_stock`). Keep it in the app's outbox with the error and report it in the sync status (§7.4).

Send `client_reference` (your local id) and `client_created_at` (when the sale was made on the device) with sales. They are recorded for support and audit. The server time remains the official time.

### Conflicts (optimistic concurrency)

When updating a record you edited offline (`PUT /products/{id}`, `/customers/{id}`, `/business`), send the `updated_at` of the copy you edited, as `expected_updated_at` in the body or as the `If-Unmodified-Since` header. If the server copy changed since, the update is refused:

```json
{"message":"This record was changed on the server after your copy…","code":"conflict",
 "server_updated_at":"2026-12-01T07:12:44Z","current":{ …server version… }}
```

Show both versions, or merge, then resend with the new `updated_at`. Without the field, the update applies directly (last write wins).

Quantities on hand are never edited directly. Use `/inventory/adjustments`, purchases, sales or counts, so stock can never be overwritten by a stale device.

## 7. Mobile synchronisation guide

### 7.1 What can be synced

`GET /sync/status` lists the entities and whether this user may sync them (permissions and plan features apply):

`products, customers, suppliers, sales, purchases, expenses, income, accounts, account_transactions, documents, wakala_transactions, wakala_agents, locations, item_categories, categories`

Record ids are stable server ids: `id` (integer), plus `transid` for sales and purchases. Ids are never reused.

### 7.2 Pulling changes

```http
GET /sync/products?limit=200                       → first run: everything, oldest change first
GET /sync/products?cursor=<next_cursor>&limit=200  → afterwards: only what changed
```

```json
{"entity":"products","data":[…changed records…],"deleted":["15","22"],
 "next_cursor":"eyJ0Ijoi…","has_more":false,"server_time":"2026-12-01T06:00:10Z"}
```

1. Upsert every record in `data` by `id`, and delete the ids in `deleted` (tombstones).
2. Store `next_cursor` **only after** the page has been saved locally.
3. While `has_more` is true, request again at once with the new cursor.
4. The next sync starts from the stored cursor. A cursor is per entity, business and user; never mix them.
5. Records changed during the last 5 seconds are held back until the next pull (`settle_seconds`). A record still being saved on the server can therefore never be skipped.
6. Tombstones are kept for `MAUZO_API_TOMBSTONE_DAYS` (default 90). An older cursor gets `410 cursor_expired`: delete that entity's local data and pull from the start.
7. When the user switches business, keep separate local stores and cursors per business.

### 7.3 Pushing changes (outbox)

Changes made offline are queued in the app and sent to the normal endpoints (`POST /sales`, `POST /expenses`, `PUT /customers/{id}` …), oldest first:

1. Each queued operation keeps its own `Idempotency-Key`.
2. On a network error or `5xx`, retry with backoff (for example 2 s, 5 s, 15 s, 60 s …) using the same key.
3. On `409 idempotency_in_progress` or `429`, wait for `Retry-After`.
4. On `401`, stop and ask the user to sign in.
5. On `4xx` refusals (`422`, `403`, `409 conflict`), mark the operation failed, show it to the user and do not retry automatically.
6. After pushing, pull again: the server copies (numbers, totals, stock) are authoritative.

### 7.4 Reporting sync status

After each run, send a short report. It is stored on the device record (visible in `GET /auth/devices`), and problems are audited for support:

```http
POST /sync/status
{"status":"partial","entities":{"sales":{"pushed":12,"failed":1},"products":{"pulled":240}},
 "errors":[{"entity":"sales","code":"insufficient_stock","message":"…","idempotency_key":"9b2f…"}],
 "pending_writes":1,"app_version":"1.0.0"}
```

## 8. Rate limits

| Limit | Default | Setting |
|---|---|---|
| All API requests per token (or IP) | 120 / minute | `MAUZO_API_RATE` |
| Writes per token | 60 / minute | `MAUZO_API_WRITE_RATE` |
| Sync requests per token | 60 / minute | `MAUZO_API_SYNC_RATE` |
| Sign-in / password reset per phone + IP | 10 / minute (plus the web lockout after failed attempts) | `MAUZO_API_LOGIN_RATE` |

Exceeding a limit returns `429 rate_limited` with `Retry-After`.

## 9. Security summary

- Business isolation: every business request checks membership and business status. Records of other businesses return 404, ids of other businesses inside a body fail validation, and the token's business is re-verified on every request.
- Permissions: the same role permissions as the web, per endpoint and per sync entity, plus plan features and the read-only rule for expired subscriptions.
- Mass assignment: requests are validated by Form Requests and rules, and only listed fields are saved. `businessid`, owner, ids, types of existing records, stock quantities and stock values cannot be set by the client.
- Uploads: jpg, png or pdf only, by extension and content type; images must be real images; at most `MAUZO_API_UPLOAD_MAX_KB` (5 MB); stored privately.
- Errors never include traces, SQL or paths, even with `APP_DEBUG=true`. Internal errors return a `reference` that is logged with the details.
- Audit: sign-ins, token issue, refresh and revocation, device sign-outs, business switches and refusals, password changes and resets, all financial writes, sync problems and document downloads.

## 10. Examples (curl)

```bash
BASE=https://app.example.com/api/v1
# Sign in
TOKEN=$(curl -s -X POST $BASE/auth/login -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"phone":"0712345678","password":"secret","device_id":"6f1c2e9a-0b7d-4b8e-9d55-1d2f3a4b5c6d","platform":"android"}' | jq -r .data.token)

# Today's KPIs, in Swahili
curl -s $BASE/dashboard/kpis?period=today -H "Authorization: Bearer $TOKEN" -H 'Accept-Language: sw'

# Products, 50 per page, searched and sorted
curl -s "$BASE/products?q=sukari&sort=-updated_at&per_page=50" -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'

# A cash sale (safe to retry with the same key)
KEY=$(uuidgen)
curl -s -X POST $BASE/sales -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -H "Idempotency-Key: $KEY" \
  -d '{"items":[{"product_id":7,"qty":2,"unit_price":3000}],"payments":[{"method":"cash","amount":6000}],"client_reference":"APP-154"}'

# Incremental sync of products
curl -s "$BASE/sync/products?cursor=$CURSOR" -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'

# Invoice PDF
curl -s -o invoice.pdf $BASE/documents/42/pdf -H "Authorization: Bearer $TOKEN"
```

More examples (request and response bodies for every endpoint) are in [openapi.json](openapi.json) and the Postman collection.
