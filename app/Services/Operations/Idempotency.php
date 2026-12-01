<?php

namespace App\Services\Operations;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Prevents duplicate financial postings (double-clicked submit buttons,
 * browser re-posts, network retries). Forms send a random `idempotency_key`;
 * the first request with a key runs, later ones get the first result back.
 */
class Idempotency
{
    /**
     * @param  callable(): string  $callback  returns a reference to the created document
     * @return array{0: string, 1: bool} [reference, true when this call created it]
     */
    public function once(string $businessid, ?string $key, string $scope, callable $callback, ?int $userId = null): array
    {
        if ($key === null || $key === '') {
            return [DB::transaction($callback), true];
        }
        $key = substr(preg_replace('/[^A-Za-z0-9_-]/', '', $key), 0, 64);

        $existing = DB::table('idempotency_keys')->where('businessid', $businessid)->where('key', $key)->first();
        if ($existing && $existing->result !== null) {
            return [$existing->result, false];
        }

        try {
            return DB::transaction(function () use ($businessid, $key, $scope, $callback, $userId) {
                DB::table('idempotency_keys')->insert(['businessid' => $businessid, 'key' => $key, 'scope' => $scope, 'user_id' => $userId, 'created_at' => now()]);
                $result = (string) $callback();
                DB::table('idempotency_keys')->where('businessid', $businessid)->where('key', $key)->update(['result' => $result]);

                return [$result, true];
            });
        } catch (QueryException $e) {
            // A concurrent request with the same key won the unique index.
            $row = DB::table('idempotency_keys')->where('businessid', $businessid)->where('key', $key)->first();
            if ($row && $row->result !== null) {
                return [$row->result, false];
            }
            throw $e;
        }
    }
}
