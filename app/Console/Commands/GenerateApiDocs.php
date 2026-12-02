<?php

namespace App\Console\Commands;

use App\Support\Api\ApiDocs;
use Illuminate\Console\Command;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\File;

/**
 * Phase 9 — writes docs/api/openapi.json, docs/api/mauzo24-api.postman_collection.json and
 * docs/api/ENDPOINTS.md from the live /api/v1 routes and App\Support\Api\ApiDocs.
 * Authentication, permissions, plan features and idempotency come from the route middleware,
 * so the documents always match what the server enforces. Run after changing API routes.
 */
class GenerateApiDocs extends Command
{
    protected $signature = 'mauzo:api-docs {--check : Only verify that every API route is documented}';

    protected $description = 'Generate the OpenAPI specification, Postman collection and endpoint reference for /api/v1';

    public const ERRORS = [
        400 => ['bad_request / idempotency_key_invalid / token_required / device_required', 'Malformed request.'],
        401 => ['unauthenticated / invalid_credentials / device_mismatch / device_revoked', 'Missing, invalid, expired or revoked token, or wrong credentials.'],
        402 => ['subscription_read_only', 'The subscription has expired and enforcement is on: reads work, writes are refused.'],
        403 => ['forbidden / permission_denied / business_forbidden / no_business / feature_not_in_plan / account_suspended / self_approval', 'Not allowed (see required_permission).'],
        404 => ['not_found / unknown_entity', 'No such record in the active business.'],
        409 => ['conflict / idempotency_key_reused / idempotency_in_progress / in_use', 'Stale copy, reused key, request still running or record in use.'],
        410 => ['cursor_expired / gone', 'Sync cursor older than tombstone retention: resync from scratch.'],
        422 => ['validation_failed / business_rule / insufficient_stock / insufficient_balance / invalid_state / filter_required', 'Invalid data or refused by a business rule. Nothing was saved.'],
        428 => ['idempotency_key_required', 'Financial write without an Idempotency-Key header.'],
        429 => ['rate_limited / too_many_attempts', 'Too many requests (see Retry-After).'],
        500 => ['server_error', 'Unexpected error; quote the reference to support. No details are exposed.'],
    ];

    public function handle(): int
    {
        $meta = ApiDocs::all();
        $routes = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn (Route $r) => str_starts_with($r->uri(), 'api/v1/') && ! str_starts_with($r->uri(), 'api/v1/_'))
            ->sortBy(fn (Route $r) => $r->uri())->values();

        $missing = $routes->filter(fn (Route $r) => ! isset($meta[$r->getName()]))->map(fn (Route $r) => $r->getName() ?: $r->uri())->values();
        if ($missing->isNotEmpty()) {
            $this->error('Undocumented API routes: '.$missing->implode(', '));

            return self::FAILURE;
        }
        if ($this->option('check')) {
            $this->info($routes->count().' API routes, all documented.');

            return self::SUCCESS;
        }

        $dir = base_path('docs/api');
        File::ensureDirectoryExists($dir);
        File::put($dir.'/openapi.json', json_encode($this->openapi($routes, $meta), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        File::put($dir.'/mauzo24-api.postman_collection.json', json_encode($this->postman($routes, $meta), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        File::put($dir.'/ENDPOINTS.md', $this->markdown($routes, $meta));
        $this->info('Wrote docs/api/openapi.json, docs/api/mauzo24-api.postman_collection.json and docs/api/ENDPOINTS.md ('.$routes->count().' routes).');

        return self::SUCCESS;
    }

    /** @return array{public: bool, business: bool, permissions: array, feature: ?string, idempotency: ?string, methods: array} */
    private function routeInfo(Route $r): array
    {
        $mw = $r->gatherMiddleware();
        $perm = collect($mw)->first(fn ($m) => is_string($m) && str_starts_with($m, 'permission:'));
        $feature = collect($mw)->first(fn ($m) => is_string($m) && str_starts_with($m, 'plan.feature:'));
        $idem = collect($mw)->first(fn ($m) => is_string($m) && str_starts_with($m, 'idempotent'));

        return [
            'public' => ! in_array('auth:sanctum', $mw, true),
            'business' => in_array('api.business', $mw, true),
            'permissions' => $perm ? explode('|', substr($perm, 11)) : [],
            'feature' => $feature ? substr($feature, 13) : null,
            'idempotency' => $idem ? (str_ends_with($idem, ':required') ? 'required' : 'optional') : null,
            'methods' => array_values(array_diff($r->methods(), ['HEAD'])),
        ];
    }

    private function openapi($routes, array $meta): array
    {
        $paths = [];
        foreach ($routes as $r) {
            $i = $this->routeInfo($r);
            [$tag, $summary, $body, $query, $example] = $meta[$r->getName()] + [null, null, null, [], null];
            $path = '/'.substr($r->uri(), strlen('api/v1/'));
            foreach ($i['methods'] as $method) {
                $notes = [];
                if ($i['permissions']) {
                    $notes[] = 'Permission (any of): `'.implode('`, `', $i['permissions']).'`.';
                }
                if ($i['feature']) {
                    $notes[] = 'Plan feature: `'.$i['feature'].'`.';
                }
                if ($i['idempotency'] === 'required') {
                    $notes[] = '**Financial write — `Idempotency-Key` header required.**';
                } elseif ($i['idempotency'] === 'optional') {
                    $notes[] = '`Idempotency-Key` header recommended.';
                }
                if ($i['business']) {
                    $notes[] = 'Runs in the token\'s selected business (or `X-Business-Id`).';
                }
                $op = [
                    'tags' => [$tag],
                    'summary' => $summary,
                    'operationId' => str_replace(['api.', '.', '-'], ['', '_', '_'], $r->getName()).(count($i['methods']) > 1 ? '_'.strtolower($method) : ''),
                    'description' => implode("\n\n", $notes),
                    'parameters' => [],
                    'responses' => [],
                ];
                if ($i['public']) {
                    $op['security'] = [];
                }
                preg_match_all('/\{(\w+)\}/', $path, $pm);
                foreach ($pm[1] as $p) {
                    $op['parameters'][] = ['name' => $p, 'in' => 'path', 'required' => true, 'schema' => ['type' => in_array($p, ['id', 'device', 'token'], true) ? 'integer' : 'string']];
                }
                foreach ($query as $name => $desc) {
                    $op['parameters'][] = ['name' => $name, 'in' => 'query', 'required' => false, 'description' => $desc, 'schema' => ['type' => 'string']];
                }
                if ($i['idempotency']) {
                    $op['parameters'][] = ['$ref' => '#/components/parameters/IdempotencyKey'];
                }
                if ($i['business']) {
                    $op['parameters'][] = ['$ref' => '#/components/parameters/BusinessId'];
                }
                $op['parameters'][] = ['$ref' => '#/components/parameters/AcceptLanguage'];
                if ($body !== null) {
                    $op['requestBody'] = ['required' => true, 'content' => ['application/json' => ['schema' => ['type' => 'object'], 'example' => $body]]];
                } elseif ($r->getName() === 'api.expenses.attachments') {
                    $op['requestBody'] = ['required' => true, 'content' => ['multipart/form-data' => ['schema' => ['type' => 'object', 'properties' => ['file' => ['type' => 'string', 'format' => 'binary']], 'required' => ['file']]]]];
                }
                $ok = $method === 'POST' && ! str_contains($r->getName(), 'logout') && ! str_contains($r->getName(), 'read') && ! str_contains($r->getName(), 'refresh')
                    && ! in_array($r->getName(), ['api.auth.business', 'api.sync.report', 'api.auth.password.reset', 'api.expenses.approve', 'api.documents.issue', 'api.documents.void', 'api.sales.cancel', 'api.expenses.reverse', 'api.income.reverse'], true) ? '201' : '200';
                if ($r->getName() === 'api.auth.password.forgot') {
                    $ok = '202';
                }
                $content = in_array($r->getName(), ['api.documents.pdf', 'api.reports.export.download'], true)
                    ? ['application/octet-stream' => ['schema' => ['type' => 'string', 'format' => 'binary']]]
                    : ['application/json' => array_filter(['schema' => ['type' => 'object'], 'example' => $example])];
                $op['responses'][$ok] = ['description' => 'Success', 'content' => $content];
                foreach ($this->errorCodes($i, $method) as $code) {
                    $op['responses'][(string) $code] = ['$ref' => '#/components/responses/E'.$code];
                }
                $paths[$path][strtolower($method)] = $op;
            }
        }

        $responses = [];
        foreach (self::ERRORS as $code => [$codes, $desc]) {
            $responses['E'.$code] = ['description' => $desc.' Codes: '.$codes, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error'],
                'example' => ['message' => $desc, 'code' => explode(' / ', $codes)[0]] + ($code === 422 ? ['errors' => ['field' => ['The field is required.']]] : [])]]];
        }

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'Mauzo24 REST API',
                'version' => '1.0.0',
                'description' => "Business management API for Mauzo24 mobile apps (Android / Flutter).\n\nGuides: docs/api/README.md (authentication, errors, pagination, synchronisation). Generated by `php artisan mauzo:api-docs`.",
            ],
            'servers' => [['url' => rtrim((string) config('app.url'), '/').'/api/v1', 'description' => 'This server']],
            'security' => [['bearerAuth' => []]],
            'tags' => collect($meta)->pluck(0)->unique()->values()->map(fn ($t) => ['name' => $t])->all(),
            'paths' => $paths,
            'components' => [
                'securitySchemes' => ['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'Sanctum personal access token from POST /auth/login']],
                'parameters' => [
                    'IdempotencyKey' => ['name' => 'Idempotency-Key', 'in' => 'header', 'required' => false, 'description' => 'Unique per operation (UUID). Retries with the same key replay the first success.', 'schema' => ['type' => 'string', 'minLength' => 8, 'maxLength' => 100]],
                    'BusinessId' => ['name' => 'X-Business-Id', 'in' => 'header', 'required' => false, 'description' => 'Optional: run this request in another business the user belongs to.', 'schema' => ['type' => 'string']],
                    'AcceptLanguage' => ['name' => 'Accept-Language', 'in' => 'header', 'required' => false, 'description' => 'sw or en (messages and labels). Default: the user\'s preference.', 'schema' => ['type' => 'string', 'enum' => ['sw', 'en']]],
                ],
                'schemas' => [
                    'Error' => ['type' => 'object', 'required' => ['message', 'code'], 'properties' => [
                        'message' => ['type' => 'string'], 'code' => ['type' => 'string'], 'errors' => ['type' => 'object', 'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string']]],
                        'required_permission' => ['type' => 'array', 'items' => ['type' => 'string']], 'reference' => ['type' => 'string'], 'current' => ['type' => 'object']]],
                ],
                'responses' => $responses,
            ],
        ];
    }

    private function errorCodes(array $i, string $method): array
    {
        $codes = [];
        if (! $i['public']) {
            $codes[] = 401;
        }
        if ($i['business'] || $i['permissions']) {
            $codes[] = 403;
        }
        if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            $codes[] = 422;
        }
        if ($i['idempotency']) {
            $codes = array_merge($codes, [409]);
        }
        if ($i['idempotency'] === 'required') {
            $codes[] = 428;
        }
        $codes[] = 429;

        return $codes;
    }

    private function postman($routes, array $meta): array
    {
        $folders = [];
        foreach ($routes as $r) {
            $i = $this->routeInfo($r);
            [$tag, $summary, $body] = $meta[$r->getName()] + [null, null, null];
            $raw = '{{base_url}}/'.preg_replace('/\{(\w+)\}/', ':$1', substr($r->uri(), strlen('api/v1/')));
            foreach ($i['methods'] as $method) {
                $headers = [['key' => 'Accept', 'value' => 'application/json'], ['key' => 'Accept-Language', 'value' => '{{lang}}']];
                if ($i['idempotency']) {
                    $headers[] = ['key' => 'Idempotency-Key', 'value' => '{{$guid}}'];
                }
                $req = ['method' => $method, 'header' => $headers, 'url' => ['raw' => $raw, 'host' => ['{{base_url}}'], 'path' => explode('/', substr($raw, strlen('{{base_url}}/')))],
                    'description' => $summary];
                if ($i['public']) {
                    $req['auth'] = ['type' => 'noauth'];
                }
                if ($body !== null) {
                    $req['body'] = ['mode' => 'raw', 'raw' => json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 'options' => ['raw' => ['language' => 'json']]];
                }
                $item = ['name' => $summary, 'request' => $req];
                if ($r->getName() === 'api.auth.login') {
                    $item['event'] = [['listen' => 'test', 'script' => ['type' => 'text/javascript', 'exec' => [
                        'const d = pm.response.json().data || {};', 'if (d.token) { pm.collectionVariables.set("token", d.token); }',
                    ]]]];
                }
                $folders[$tag][] = $item;
            }
        }

        return [
            'info' => ['name' => 'Mauzo24 API v1', 'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
                'description' => 'Run "Sign in" first: the token is stored in the collection variable {{token}}. Financial writes send a fresh Idempotency-Key ({{$guid}}).'],
            'auth' => ['type' => 'bearer', 'bearer' => [['key' => 'token', 'value' => '{{token}}', 'type' => 'string']]],
            'variable' => [['key' => 'base_url', 'value' => rtrim((string) config('app.url'), '/').'/api/v1'], ['key' => 'token', 'value' => ''], ['key' => 'lang', 'value' => 'sw']],
            'item' => collect($folders)->map(fn ($items, $tag) => ['name' => $tag, 'item' => $items])->values()->all(),
        ];
    }

    private function markdown($routes, array $meta): string
    {
        $out = "# Mauzo24 API v1 — endpoint reference\n\nGenerated by `php artisan mauzo:api-docs` from the live routes; do not edit by hand.\n"
            ."Base URL: `https://<your-domain>/api/v1`. Guides: [README.md](README.md). Machine-readable: [openapi.json](openapi.json), Postman: [mauzo24-api.postman_collection.json](mauzo24-api.postman_collection.json).\n\n"
            ."Legend: 🔓 public · 🏢 runs in the selected business · 🔑 Idempotency-Key required · (🔑) recommended.\n";
        $byTag = [];
        foreach ($routes as $r) {
            $i = $this->routeInfo($r);
            [$tag, $summary] = $meta[$r->getName()];
            foreach ($i['methods'] as $m) {
                $flags = trim(($i['public'] ? '🔓 ' : '').($i['business'] ? '🏢 ' : '').($i['idempotency'] === 'required' ? '🔑' : ($i['idempotency'] ? '(🔑)' : '')));
                $byTag[$tag][] = '| `'.$m.'` | `/'.substr($r->uri(), 7).'` | '.$summary.' | '.($i['permissions'] ? '`'.implode('` / `', $i['permissions']).'`' : '—')
                    .($i['feature'] ? ' · plan: `'.$i['feature'].'`' : '').' | '.$flags.' |';
            }
        }
        foreach ($byTag as $tag => $rows) {
            $out .= "\n## {$tag}\n\n| Method | Path | Description | Permission | |\n|---|---|---|---|---|\n".implode("\n", $rows)."\n";
        }
        $out .= "\n## Error codes\n\n| HTTP | code | Meaning |\n|---|---|---|\n";
        foreach (self::ERRORS as $http => [$codes, $desc]) {
            $out .= "| {$http} | `".str_replace(' / ', '` / `', $codes)."` | {$desc} |\n";
        }

        return $out;
    }
}
