<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api;
use App\Models\Api\ApiDevice;
use App\Models\Api\PersonalAccessToken;
use App\Models\Api\SyncTombstone;
use App\Services\Subscriptions\FeatureGate;
use App\Support\Api\ApiResponse;
use App\Support\Legacy\TransactionTypes;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Phase 9 — incremental synchronisation for offline-capable apps.
 *
 * GET /sync/{entity}?cursor=…&limit=…
 *   Returns records of the active business changed since the cursor, oldest first, ordered by
 *   (updated_at, id), plus the ids deleted since then (tombstones), and next_cursor. Repeat with
 *   next_cursor while has_more is true; store next_cursor for the next sync.
 *   - Records changed in the last few seconds are held back (settling window) so a row that is
 *     still being committed can never be skipped.
 *   - A cursor older than the tombstone retention → 410 cursor_expired: drop local data and resync.
 *   - Permissions and plan features are checked per entity, exactly like the list endpoints.
 * Writes are NOT synced here: devices send them to the normal endpoints with an Idempotency-Key
 * (safe retry) and expected_updated_at (conflict detection). The server validates everything again.
 */
class SyncController extends Controller
{
    use Concerns;

    public const SETTLE_SECONDS = 5;

    /** entity => [model, resource, permissions (any of), plan feature, extra constraint] */
    private function entities(): array
    {
        return [
            'products' => [\App\Models\Product::class, Api\ProductResource::class, ['inventory.view', 'sales.create'], null, null],
            'customers' => [\App\Models\Customer::class, Api\PartyResource::class, ['customers.manage', 'sales.view', 'receivables.manage'], null, fn ($q) => $q->where('type', 'Customer')],
            'suppliers' => [\App\Models\Customer::class, Api\PartyResource::class, ['suppliers.manage', 'purchases.view'], null, fn ($q) => $q->where('type', 'Supplier')],
            'sales' => [\App\Models\Transaction::class, Api\SaleResource::class, ['sales.view'], 'module.sales', fn ($q) => $q->whereIn('type', TransactionTypes::SALE_ALIASES)],
            'purchases' => [\App\Models\Transaction::class, Api\SaleResource::class, ['purchases.view'], 'module.purchases', fn ($q) => $q->whereIn('type', TransactionTypes::PURCHASE_ALIASES)],
            'expenses' => [\App\Models\Expense::class, Api\ExpenseResource::class, ['expenses.view'], 'module.expenses', null],
            'income' => [\App\Models\Operations\IncomeEntry::class, Api\IncomeResource::class, ['income.view'], null, null],
            'accounts' => [\App\Models\BankInfo::class, Api\AccountResource::class, ['banking.view'], 'module.banking', null],
            'account_transactions' => [\App\Models\BankTrans::class, Api\AccountTransactionResource::class, ['banking.view'], 'module.banking', null],
            'documents' => [\App\Models\Documents\Document::class, Api\DocumentResource::class, ['documents.view'], 'module.sales', null],
            'wakala_transactions' => [\App\Models\WakalaTrans::class, Api\WakalaTransactionResource::class, ['wakala.view'], 'module.wakala', null],
            'locations' => [\App\Models\Operations\StockLocation::class, Api\RowResource::class, ['inventory.view'], null, null],
            'item_categories' => [\App\Models\ItemFamily::class, Api\RowResource::class, [], null, null],
            'categories' => [\App\Models\Dropdown::class, Api\RowResource::class, [], null, null],
            'wakala_agents' => [\App\Models\WakalaInfo::class, Api\RowResource::class, ['wakala.view'], 'module.wakala', null],
        ];
    }

    public function pull(Request $request, string $entity, FeatureGate $gate)
    {
        $map = $this->entities();
        if (! isset($map[$entity])) {
            return ApiResponse::error('unknown_entity', __('Unknown sync entity. Use one of: :v1.', ['v1' => implode(', ', array_keys($map))]), 404);
        }
        [$model, $resource, $perms, $feature, $constraint] = $map[$entity];
        $bid = $this->businessId();
        if ($perms && ! app(\App\Services\Rbac\BusinessAuthorizer::class)->allowsAny($request->user(), $perms, $bid)) {
            return response()->json(['message' => __('Forbidden.'), 'code' => 'permission_denied', 'required_permission' => $perms], 403);
        }
        if ($feature && ! $gate->allows($bid, $feature)) {
            return ApiResponse::error('feature_not_in_plan', __(':v1 is not included in your current plan.', ['v1' => __(config("platform.features.$feature.label", $feature))]), 403);
        }
        $request->validate(['cursor' => ['nullable', 'string', 'max:500'], 'limit' => ['nullable', 'integer', 'min:1', 'max:'.(int) config('api.pagination.sync_max', 500)]]);
        $limit = (int) $request->query('limit', 200);
        $cursor = $this->decode($request->query('cursor'));

        // A cursor issued longer ago than the tombstone retention may have missed pruned deletions:
        // the device must resync. (The age of the records themselves does not matter.)
        if ($cursor['at'] && CarbonImmutable::createFromTimestampUTC($cursor['at'])->lt(now()->subDays((int) config('api.tombstone_days', 90)))) {
            return ApiResponse::error('cursor_expired', __('This sync cursor is too old. Delete the local copy and sync again from the start.'), 410);
        }

        $instance = new $model;
        $table = $instance->getTable();
        $cutoff = now()->subSeconds(self::SETTLE_SECONDS)->format('Y-m-d H:i:s');
        $q = $model::query()->where("$table.businessid", $bid)->whereNotNull("$table.updated_at")->where("$table.updated_at", '<=', $cutoff);
        if ($constraint) {
            $constraint($q);
        }
        if ($cursor['t']) {
            $q->where(fn ($w) => $w->where("$table.updated_at", '>', $cursor['t'])
                ->orWhere(fn ($x) => $x->where("$table.updated_at", $cursor['t'])->where("$table.id", '>', $cursor['id'])));
        }
        $rows = $q->orderBy("$table.updated_at")->orderBy("$table.id")->limit($limit + 1)->get();
        $more = $rows->count() > $limit;
        $rows = $rows->take($limit);

        // Tombstones are kept per table (customers + suppliers share one, as do sales + purchases; ids are unique per table).
        $tombEntity = defined($model.'::SYNC_ENTITY') ? constant($model.'::SYNC_ENTITY') : $entity;
        $tombs = SyncTombstone::where('businessid', $bid)->where('entity', $tombEntity)
            ->where('id', '>', $cursor['tomb'])->orderBy('id')->limit(1000)->get();

        if (in_array($entity, ['sales', 'purchases'], true)) {
            // One query for the party names of the whole page.
            $names = \App\Models\Customer::where('businessid', $bid)->whereIn('id', $rows->pluck('customerid')->filter()->unique()->values())->pluck('name', 'id');
            $rows->each(fn ($r) => $r->m24_party = $r->customerid ? ($names[$r->customerid] ?? null) : null);
        }

        $last = $rows->last();
        $next = [
            't' => $last ? CarbonImmutable::parse($last->updated_at)->format('Y-m-d H:i:s') : $cursor['t'],
            'id' => $last ? (int) $last->id : $cursor['id'],
            'tomb' => $tombs->isNotEmpty() ? (int) $tombs->last()->id : $cursor['tomb'],
            'at' => now()->getTimestamp(),   // when this cursor was issued (expiry is measured from here)
        ];
        if (! $cursor['t'] && ! $last) {
            // Nothing yet: start from "now minus the window" so the next pull only returns new changes.
            $next['t'] = $cutoff;
            $next['tomb'] = (int) (SyncTombstone::where('businessid', $bid)->max('id') ?? 0);
        }

        return response()->json([
            'entity' => $entity,
            'data' => $rows->map(fn ($r) => $resource === Api\RowResource::class ? $this->plain($r) : (new $resource($r))->resolve($request))->values(),
            'deleted' => $tombs->pluck('record_id')->values(),
            'next_cursor' => $this->encode($next),
            'has_more' => $more || $tombs->count() >= 1000,
            'server_time' => now()->utc()->toIso8601ZuluString(),
        ]);
    }

    public function status(Request $request, FeatureGate $gate)
    {
        $bid = $this->businessId();
        $auth = app(\App\Services\Rbac\BusinessAuthorizer::class);
        $entities = collect($this->entities())->map(fn ($e, $name) => [
            'entity' => $name,
            'allowed' => (! $e[2] || $auth->allowsAny($request->user(), $e[2], $bid)) && (! $e[3] || $gate->allows($bid, $e[3])),
            'url' => route('api.sync.pull', $name),
        ])->values();
        $device = $this->device($request);

        return ApiResponse::item([
            'server_time' => now()->utc()->toIso8601ZuluString(),
            'businessid' => $bid,
            'settle_seconds' => self::SETTLE_SECONDS,
            'tombstone_days' => (int) config('api.tombstone_days', 90),
            'entities' => $entities,
            'device' => $device ? (new Api\DeviceResource($device))->resolve($request) + ['last_sync_report' => $device->last_sync_report] : null,
        ]);
    }

    /** The app reports how its last sync went (shown to support and in the devices list). */
    public function report(Request $request)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['ok', 'partial', 'failed'])],
            'started_at' => ['nullable', 'date'],
            'finished_at' => ['nullable', 'date'],
            'entities' => ['nullable', 'array', 'max:50'],
            'entities.*.pulled' => ['nullable', 'integer', 'min:0'],
            'entities.*.pushed' => ['nullable', 'integer', 'min:0'],
            'entities.*.failed' => ['nullable', 'integer', 'min:0'],
            'errors' => ['nullable', 'array', 'max:50'],
            'errors.*.entity' => ['nullable', 'string', 'max:50'],
            'errors.*.code' => ['nullable', 'string', 'max:50'],
            'errors.*.message' => ['nullable', 'string', 'max:500'],
            'errors.*.idempotency_key' => ['nullable', 'string', 'max:100'],
            'pending_writes' => ['nullable', 'integer', 'min:0'],
            'app_version' => ['nullable', 'string', 'max:30'],
        ]);
        $device = $this->device($request);
        if (! $device) {
            return ApiResponse::error('device_required', __('Sync reports need a device: sign in with a device_id (token) or send X-Device-Id.'), 400);
        }
        $device->forceFill(['last_sync_at' => now(), 'last_sync_status' => $data['status'], 'last_sync_report' => $data + ['businessid' => $this->businessId()],
            'app_version' => $data['app_version'] ?? $device->app_version])->save();
        if ($data['status'] !== 'ok') {
            app(\App\Services\Audit\AuditLogger::class)->log('api.sync_problem', $device, new: ['status' => $data['status'], 'errors' => array_slice($data['errors'] ?? [], 0, 10)]);
        }

        return ApiResponse::item(['received' => true, 'server_time' => now()->utc()->toIso8601ZuluString()]);
    }

    private function device(Request $request): ?ApiDevice
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken && $token->device_id) {
            return $token->device;
        }
        $uid = trim((string) $request->header('X-Device-Id', ''));

        return $uid !== '' ? ApiDevice::where('user_id', $request->user()->id)->where('device_uid', $uid)->whereNull('revoked_at')->first() : null;
    }

    private function plain($row): array
    {
        $a = collect($row->getAttributes())->except(['businessid', 'userid', 'password', 'remember_token'])->all();
        foreach (['created_at', 'updated_at'] as $k) {
            if (! empty($a[$k])) {
                $a[$k] = CarbonImmutable::parse($a[$k])->utc()->toIso8601ZuluString();
            }
        }

        return $a;
    }

    private function encode(array $c): string
    {
        return rtrim(strtr(base64_encode(json_encode($c)), '+/', '-_'), '=');
    }

    /** @return array{t: ?string, id: int, tomb: int, at: ?int} */
    private function decode(?string $raw): array
    {
        if ($raw === null || $raw === '') {
            return ['t' => null, 'id' => 0, 'tomb' => 0, 'at' => null];
        }
        $json = json_decode((string) base64_decode(strtr($raw, '-_', '+/')), true);
        if (! is_array($json) || ! array_key_exists('t', $json)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['cursor' => __('Invalid sync cursor. Start again without a cursor.')]);
        }
        $t = $json['t'] !== null ? CarbonImmutable::parse((string) $json['t'])->format('Y-m-d H:i:s') : null;

        return ['t' => $t, 'id' => (int) ($json['id'] ?? 0), 'tomb' => (int) ($json['tomb'] ?? 0), 'at' => isset($json['at']) ? (int) $json['at'] : null];
    }
}
