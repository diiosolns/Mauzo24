<?php

namespace App\Providers;

use App\Support\Console\GuardedRollbackCommand;
use App\Models\Business;
use App\Models\User;
use App\Policies\BusinessPolicy;
use App\Services\Tenancy\AccessRights;
use App\Services\Tenancy\BusinessContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Console\Migrations\RollbackCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One context per request / job (scoped = reset between Octane requests and queue jobs).
        $this->app->scoped(BusinessContext::class);
        $this->app->scoped(AccessRights::class);

        $this->app->extend(RollbackCommand::class, fn ($command, $app) => new GuardedRollbackCommand($app['migrator']));
    }

    public function boot(): void
    {
        // Production runs with APP_ENV=local, so isProduction() alone is not a safe guard.
        // migrate:fresh|refresh|reset|rollback and db:wipe are blocked unless testing
        // or MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true.
        $prohibit = ! $this->app->environment('testing') && ! config('mauzo.allow_destructive_db_commands');
        DB::prohibitDestructiveCommands($prohibit);
        GuardedRollbackCommand::prohibit($prohibit);

        Gate::policy(Business::class, BusinessPolicy::class);

        // Tenant record ownership check usable as $this->authorize-style gate.
        Gate::define('access-business-record', function (User $user, object $record) {
            return isset($record->businessid)
                && (string) $record->businessid === (string) app(BusinessContext::class)->id();
        });

        Gate::define('manage-business', fn (User $user) => app(BusinessContext::class)->canManage($user));

        RateLimiter::for('login', function (Request $request) {
            $key = strtolower((string) $request->input('phone')).'|'.$request->ip();

            return Limit::perMinute(max(1, (int) config('mauzo.login_max_attempts', 5)) * 2)->by($key);
        });
    }
}
