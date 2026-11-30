<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production-safe: only idempotent reference data. (The Laravel default that
 * created a "Test User" account was removed — `db:seed` on production would
 * have inserted it.)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SubscriptionPlanSeeder::class);
    }
}
