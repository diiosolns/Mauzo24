<?php

/*
 * Phase 9 — pagination, search, sorting, filtering, incremental sync, tombstones and conflicts.
 */

use App\Models\Api\ApiDevice;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->token = apiToken($this->owner, 'sync-device-0001');
});

test('pagination, per_page bounds, search, sort, filters and cursor pages', function () {
    foreach (range(1, 30) as $i) {
        customerFor($this->biz)->forceFill(['name' => sprintf('Mteja %02d', $i), 'status' => $i % 3 ? 'Active' : 'Inactive'])->save();
    }
    $h = bearer($this->token);

    $p = $this->getJson('/api/v1/customers?per_page=10&page=2&sort=name', $h)->assertOk();
    expect($p->json('current_page'))->toBe(2)->and($p->json('per_page'))->toBe(10)->and($p->json('total'))->toBe(30)->and($p->json('last_page'))->toBe(3)
        ->and($p->json('data.0.name'))->toBe('Mteja 11')->and($p->json('next_page_url'))->toContain('page=3');

    $this->getJson('/api/v1/customers?per_page=500', $h)->assertStatus(422)->assertJsonStructure(['errors' => ['per_page']]);
    $this->getJson('/api/v1/customers?sort=password', $h)->assertStatus(422)->assertJsonStructure(['errors' => ['sort']]);
    $this->getJson('/api/v1/customers?filter[businessid]=x', $h)->assertStatus(422)->assertJsonStructure(['errors' => ['filter']]);

    expect($this->getJson('/api/v1/customers?q=Mteja 2', $h)->json('total'))->toBe(10)   // 20–29
        ->and($this->getJson('/api/v1/customers?filter[status]=Inactive', $h)->json('total'))->toBe(10)
        ->and($this->getJson('/api/v1/customers?sort=-name&per_page=1', $h)->json('data.0.name'))->toBe('Mteja 30');

    $c1 = $this->getJson('/api/v1/customers?per_page=20&cursor=', $h)->assertOk();
    expect($c1->json('data'))->toHaveCount(20)->and($c1->json('next_cursor'))->not->toBeNull();
    $c2 = $this->getJson('/api/v1/customers?per_page=20&cursor='.$c1->json('next_cursor'), $h)->assertOk();
    expect($c2->json('data'))->toHaveCount(10)->and(array_intersect(collect($c1->json('data'))->pluck('id')->all(), collect($c2->json('data'))->pluck('id')->all()))->toBe([]);

    $this->travel(5)->seconds();
    $since = now()->subSecond()->toIso8601String();
    $this->travel(2)->seconds();
    Customer::where('businessid', $this->biz->businessid)->orderBy('id')->first()->update(['notes' => 'changed']);
    expect($this->getJson('/api/v1/customers?updated_since='.urlencode($since), $h)->json('total'))->toBe(1);
});

test('incremental sync returns changes once, in order, then only new changes and deletions', function () {
    $a = productFor($this->biz, ['name' => 'A']);
    $b = productFor($this->biz, ['name' => 'B']);
    $this->travel(10)->seconds();   // outside the settling window
    $h = bearer($this->token);

    $first = $this->getJson('/api/v1/sync/products?limit=1', $h)->assertOk();
    expect($first->json('data'))->toHaveCount(1)->and($first->json('has_more'))->toBeTrue()->and($first->json('deleted'))->toBe([]);
    $second = $this->getJson('/api/v1/sync/products?limit=1&cursor='.$first->json('next_cursor'), $h)->assertOk();
    $third = $this->getJson('/api/v1/sync/products?limit=1&cursor='.$second->json('next_cursor'), $h)->assertOk();
    expect([$first->json('data.0.name'), $second->json('data.0.name')])->toBe(['A', 'B'])->and($third->json('data'))->toBe([])->and($third->json('has_more'))->toBeFalse();
    $cursor = $third->json('next_cursor');

    // Changes after the cursor: one update, one new record, one deletion.
    $a->update(['name' => 'A2']);
    $c = productFor($this->biz, ['name' => 'C']);
    $this->deleteJson('/api/v1/products/'.$b->id, [], $h)->assertOk();
    $this->travel(10)->seconds();
    $delta = $this->getJson('/api/v1/sync/products?cursor='.$cursor, $h)->assertOk();
    expect(collect($delta->json('data'))->pluck('name')->sort()->values()->all())->toBe(['A2', 'C'])
        ->and($delta->json('deleted'))->toBe([(string) $b->id]);

    // Nothing new: empty answer, same position.
    $again = $this->getJson('/api/v1/sync/products?cursor='.$delta->json('next_cursor'), $h)->assertOk();
    expect($again->json('data'))->toBe([])->and($again->json('deleted'))->toBe([]);
});

test('records changed within the settling window are held back until the next pull', function () {
    productFor($this->biz, ['name' => 'Fresh']);
    $r = $this->getJson('/api/v1/sync/products', bearer($this->token))->assertOk();
    expect($r->json('data'))->toBe([]);
    $this->travel(10)->seconds();
    expect($this->getJson('/api/v1/sync/products?cursor='.$r->json('next_cursor'), bearer($this->token))->json('data.0.name'))->toBe('Fresh');
});

test('invalid and expired cursors; unknown entities', function () {
    $h = bearer($this->token);
    $this->getJson('/api/v1/sync/products?cursor=%%%garbage', $h)->assertStatus(422)->assertJsonStructure(['errors' => ['cursor']]);
    $old = rtrim(strtr(base64_encode(json_encode(['t' => now()->subDays(1)->format('Y-m-d H:i:s'), 'id' => 1, 'tomb' => 0, 'at' => now()->subDays(200)->getTimestamp()])), '+/', '-_'), '=');
    $this->getJson('/api/v1/sync/products?cursor='.$old, $h)->assertStatus(410)->assertJsonPath('code', 'cursor_expired');
    $this->getJson('/api/v1/sync/passwords', $h)->assertNotFound()->assertJsonPath('code', 'unknown_entity');
    $this->getJson('/api/v1/sync/products?limit=100000', $h)->assertStatus(422);
});

test('every sync entity works and stays inside the business', function () {
    $this->travel(10)->seconds();
    $status = $this->getJson('/api/v1/sync/status', bearer($this->token))->assertOk();
    foreach ($status->json('data.entities') as $e) {
        if ($e['allowed']) {
            $this->getJson('/api/v1/sync/'.$e['entity'], bearer($this->token))->assertOk()->assertJsonStructure(['entity', 'data', 'deleted', 'next_cursor', 'has_more', 'server_time']);
        }
    }
    expect($status->json('data.device.device_id'))->toBe('sync-device-0001');
});

test('devices report sync results; failures are audited', function () {
    $h = bearer($this->token);
    $this->postJson('/api/v1/sync/status', ['status' => 'partial', 'entities' => ['sales' => ['pushed' => 3, 'failed' => 1]],
        'errors' => [['entity' => 'sales', 'code' => 'insufficient_stock', 'message' => 'Not enough Sukari', 'idempotency_key' => 'k1']], 'pending_writes' => 1], $h)->assertOk();
    $d = ApiDevice::where('device_uid', 'sync-device-0001')->first();
    expect($d->last_sync_status)->toBe('partial')->and($d->last_sync_report['errors'][0]['code'])->toBe('insufficient_stock')
        ->and(\App\Models\AuditLog::where('event', 'api.sync_problem')->exists())->toBeTrue();
    $this->getJson('/api/v1/auth/devices', $h)->assertOk()->assertJsonPath('data.0.last_sync_status', 'partial');
    $this->postJson('/api/v1/sync/status', ['status' => 'weird'], $h)->assertStatus(422);
});

test('conflict detection: an update based on an old copy is refused with the current version', function () {
    $p = productFor($this->biz, ['name' => 'Old name']);
    $seen = $this->getJson('/api/v1/products/'.$p->id, bearer($this->token))->json('data.updated_at');
    $this->travel(5)->seconds();
    $p->update(['name' => 'Changed on the web']);

    $this->putJson('/api/v1/products/'.$p->id, ['name' => 'From phone', 'expected_updated_at' => $seen], bearer($this->token))
        ->assertStatus(409)->assertJsonPath('code', 'conflict')->assertJsonPath('current.name', 'Changed on the web');
    expect($p->fresh()->name)->toBe('Changed on the web');

    $fresh = $this->getJson('/api/v1/products/'.$p->id, bearer($this->token))->json('data.updated_at');
    $this->putJson('/api/v1/products/'.$p->id, ['name' => 'From phone'], bearer($this->token, ['If-Unmodified-Since' => $fresh]))->assertOk()->assertJsonPath('data.name', 'From phone');

    $c = customerFor($this->biz);
    $seenC = $this->getJson('/api/v1/customers/'.$c->id, bearer($this->token))->json('data.updated_at');
    $this->travel(5)->seconds();
    $c->update(['phone' => '0700']);
    $this->putJson('/api/v1/customers/'.$c->id, ['phone' => '0711', 'expected_updated_at' => $seenC], bearer($this->token))->assertStatus(409);
});

test('deleting records in the web app also leaves tombstones for devices', function () {
    $p = productFor($this->biz);
    $this->actingAs($this->owner)->delete(route('product.destroy', $p->id));
    expect(DB::table('sync_tombstones')->where('entity', 'products')->where('record_id', (string) $p->id)->exists())->toBeTrue();
});

test('an initial sync over old records pages through without expiring (expiry counts from when the cursor was issued)', function () {
    foreach (range(1, 3) as $i) {
        $p = productFor($this->biz, ['name' => 'Old '.$i]);
        Product::whereKey($p->id)->update(['updated_at' => now()->subDays(400 + $i), 'created_at' => now()->subDays(500)]);
    }
    $h = bearer($this->token);
    $names = [];
    $cursor = null;
    do {
        $r = $this->getJson('/api/v1/sync/products?limit=1'.($cursor ? '&cursor='.$cursor : ''), $h)->assertOk();
        $names = array_merge($names, collect($r->json('data'))->pluck('name')->all());
        $cursor = $r->json('next_cursor');
    } while ($r->json('has_more'));
    expect($names)->toBe(['Old 3', 'Old 2', 'Old 1']);

    // The same cursor, used 200 days later, has expired.
    $this->travel(200)->days();
    $this->getJson('/api/v1/sync/products?cursor='.$cursor, $h)->assertStatus(410)->assertJsonPath('code', 'cursor_expired');
});
