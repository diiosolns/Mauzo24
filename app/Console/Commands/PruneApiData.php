<?php

namespace App\Console\Commands;

use App\Services\Api\TokenService;
use Illuminate\Console\Command;

/** Phase 9 — removes expired / idle API tokens, old idempotency records and old sync tombstones. */
class PruneApiData extends Command
{
    protected $signature = 'mauzo:api-prune';

    protected $description = 'Delete expired or idle API tokens, expired idempotency records and old sync tombstones';

    public function handle(TokenService $tokens): int
    {
        $n = $tokens->prune();
        $this->info("Tokens: {$n['tokens']}, idempotency records: {$n['idempotency_records']}, tombstones: {$n['tombstones']}");

        return self::SUCCESS;
    }
}
