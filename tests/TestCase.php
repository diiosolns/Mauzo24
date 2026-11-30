<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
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
     * Runs after the application is created and BEFORE RefreshDatabase executes
     * migrate:fresh. (A beforeRefreshingDatabase() override does NOT work here:
     * the RefreshDatabase trait's own empty method takes precedence over a
     * parent-class method, which silently disabled the original Phase 1 guard.)
     */
    protected function setUpTraits()
    {
        if ($this->app->configurationIsCached()) {
            throw new RuntimeException('Configuration is cached (bootstrap/cache/config.php), so phpunit.xml cannot override the .env database. Run "php artisan config:clear" before testing.');
        }

        static::assertSafeTestDatabase((string) $this->app['config']->get('database.connections.'.$this->app['config']->get('database.default').'.database'));

        return parent::setUpTraits();
    }

    /**
     * Hard stop if the suite is ever pointed at a non-test database. RefreshDatabase
     * runs migrate:fresh, which would wipe production.
     */
    public static function assertSafeTestDatabase(string $name): void
    {
        if ($name !== ':memory:' && ! str_ends_with($name, '_test') && ! str_ends_with($name, 'testing')) {
            throw new RuntimeException("Refusing to run tests against database [{$name}]. Use :memory: or a *_test database.");
        }
    }
}
