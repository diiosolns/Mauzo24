<?php

/*
 * Phase 9 — the API documentation stays complete and consistent with the routes.
 */

test('every /api/v1 route is documented', function () {
    $this->artisan('mauzo:api-docs --check')->assertExitCode(0);
});

test('the committed OpenAPI document is structurally valid and matches the routes', function () {
    $spec = json_decode(file_get_contents(base_path('docs/api/openapi.json')), true, 512, JSON_THROW_ON_ERROR);
    expect($spec['openapi'])->toBe('3.1.0')->and($spec['components']['securitySchemes']['bearerAuth']['scheme'])->toBe('bearer');

    // Every $ref resolves.
    $refs = [];
    array_walk_recursive($spec, function ($v, $k) use (&$refs) {
        if ($k === '$ref') {
            $refs[] = $v;
        }
    });
    foreach (array_unique($refs) as $ref) {
        $node = $spec;
        foreach (explode('/', substr($ref, 2)) as $part) {
            expect($node)->toHaveKey($part);
            $node = $node[$part];
        }
    }

    // Unique operation ids; path parameters declared; success and error responses present.
    $ids = [];
    $ops = 0;
    foreach ($spec['paths'] as $path => $methods) {
        preg_match_all('/\{(\w+)\}/', $path, $m);
        foreach ($methods as $method => $op) {
            $ops++;
            $ids[] = $op['operationId'];
            $declared = collect($op['parameters'])->where('in', 'path')->pluck('name')->all();
            expect($declared)->toEqualCanonicalizing($m[1]);
            expect(collect(array_keys($op['responses']))->contains(fn ($c) => str_starts_with((string) $c, '2')))->toBeTrue();
            expect($op['tags'])->not->toBeEmpty()->and($op['summary'])->not->toBeEmpty();
        }
    }
    expect(count($ids))->toBe(count(array_unique($ids)));

    // Same operations as the live routes (regenerate with: php artisan mauzo:api-docs).
    $live = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/v1/'))
        ->sum(fn ($r) => count(array_diff($r->methods(), ['HEAD'])));
    expect($ops)->toBe($live);

    $postman = json_decode(file_get_contents(base_path('docs/api/mauzo24-api.postman_collection.json')), true, 512, JSON_THROW_ON_ERROR);
    expect(collect($postman['item'])->sum(fn ($f) => count($f['item'])))->toBe($live);
    expect(file_get_contents(base_path('docs/api/ENDPOINTS.md')))->toContain('/sync/{entity}')->toContain('idempotency_key_required');
});

test('financial endpoints are marked as requiring an Idempotency-Key in the spec', function () {
    $spec = json_decode(file_get_contents(base_path('docs/api/openapi.json')), true);
    foreach (['/sales' => 'post', '/expenses' => 'post', '/accounts/transfers' => 'post', '/wakala/transactions' => 'post', '/customers/{id}/payments' => 'post'] as $path => $m) {
        expect($spec['paths'][$path][$m]['description'])->toContain('Idempotency-Key')
            ->and(array_keys($spec['paths'][$path][$m]['responses']))->toContain(428);
    }
});
