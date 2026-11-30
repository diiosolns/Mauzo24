<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // public/build (Vite manifest) is not committed; Breeze layouts use @vite.
        $this->withoutVite();
    }

    /**
     * Called by RefreshDatabase BEFORE migrate:fresh runs.
     */
    protected function beforeRefreshingDatabase()
    {
        $this->guardAgainstNonTestDatabase();
    }

    /**
     * Hard stop if the suite is ever pointed at a non-test database. RefreshDatabase
     * runs migrate:fresh, which would wipe production.
     */
    private function guardAgainstNonTestDatabase(): void
    {
        $name = (string) DB::connection()->getDatabaseName();

        if ($name !== ':memory:' && ! str_ends_with($name, '_test') && ! str_ends_with($name, 'testing')) {
            throw new RuntimeException("Refusing to run tests against database [{$name}]. Use :memory: or a *_test database.");
        }
    }
}
