<?php

namespace App\Providers;

use App\Models\Business;
use App\Models\User;
use App\Policies\BusinessPolicy;
use App\Services\Tenancy\BusinessContext;
use App\Support\Console\GuardedRollbackCommand;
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
        // Phase 3 (RBAC)
        $this->app->scoped(\App\Services\Rbac\BusinessAuthorizer::class);
        // Phase 4: one analytics instance per request so the dashboard's memoised scans are shared by cards, charts and insights.
        $this->app->scoped(\App\Services\Analytics\BusinessAnalytics::class);
        // Phase 5: one settings cache per request so a saved setting is seen by every service immediately.
        $this->app->scoped(\App\Services\Operations\BusinessSettings::class);
        // Phase 6: fiscalization driver (TRA EFD / VFD). "none" until an authorised integration is installed.
        $this->app->bind(\App\Contracts\Documents\Fiscalizer::class, function ($app) {
            $driver = config('documents.fiscal.driver', 'none');
            $class = config('documents.fiscal.drivers.'.$driver) ?? \App\Services\Documents\Fiscal\NullFiscalizer::class;

            return $app->make($class);
        });

        // Phase 2 (platform)
        $this->app->scoped(\App\Services\Platform\PlatformAccess::class);
        $this->app->scoped(\App\Services\Platform\PlatformSettings::class);
        $this->app->scoped(\App\Services\Subscriptions\FeatureGate::class);

        $this->app->extend(RollbackCommand::class, fn ($command, $app) => new GuardedRollbackCommand($app['migrator']));
    }

    public function boot(): void
    {
        // Production runs with APP_ENV=local, so isProduction() alone is not a safe guard.
        // migrate:fresh|refresh|reset|rollback and db:wipe are blocked unless testing
        // or MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true.
        $prohibit = ! $this->app->environment('testing') && ! config('mauzo.allow_destructive_db_commands');
        DB::prohibitDestructiveCommands($prohibit);

        // Phase 9: REST API — Sanctum token model and rate limits (keyed by token, else user, else IP).
        \Laravel\Sanctum\Sanctum::usePersonalAccessTokenModel(\App\Models\Api\PersonalAccessToken::class);
        $apiKey = function (Request $request): string {
            $bearer = (string) $request->bearerToken();

            return $bearer !== '' ? 't:'.hash('sha256', $bearer) : ($request->user() ? 'u:'.$request->user()->id : 'ip:'.$request->ip());
        };
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute((int) config('api.rate_limits.api', 120))->by($apiKey($request)));
        RateLimiter::for('api-writes', fn (Request $request) => $request->isMethodSafe() ? Limit::none()
            : Limit::perMinute((int) config('api.rate_limits.writes', 60))->by('w:'.$apiKey($request)));
        RateLimiter::for('api-sync', fn (Request $request) => Limit::perMinute((int) config('api.rate_limits.sync', 60))->by('s:'.$apiKey($request)));
        RateLimiter::for('api-login', fn (Request $request) => [
            Limit::perMinute((int) config('api.rate_limits.login', 10))->by('l:'.strtolower((string) $request->input('phone')).'|'.$request->ip()),
            Limit::perMinute(30)->by('lip:'.$request->ip()),
        ]);
        GuardedRollbackCommand::prohibit($prohibit);

        Gate::policy(Business::class, BusinessPolicy::class);

        // Tenant record ownership check usable as $this->authorize-style gate.
        Gate::define('access-business-record', function (User $user, object $record) {
            return isset($record->businessid)
                && (string) $record->businessid === (string) app(BusinessContext::class)->id();
        });

        Gate::define('manage-business', fn (User $user) => app(\App\Services\Rbac\BusinessAuthorizer::class)->has($user, 'roles.manage'));

        // Business permissions: @can('sales.create') — same decision as the `permission` middleware
        // (including legacy audit-mode leniency), but without writing audit rows for UI rendering.
        foreach (app(\App\Services\Rbac\PermissionCatalog::class)->keys('business') as $permission) {
            Gate::define($permission, fn (User $user) => app(\App\Services\Rbac\BusinessAuthorizer::class)->allows($user, $permission, audit: false));
        }

        // Platform abilities: Gate::allows('platform.payments.verify') / @can('platform.payments.verify')
        foreach (\App\Services\Platform\PlatformAccess::allAbilities() as $ability) {
            Gate::define('platform.'.$ability, fn (User $user) => app(\App\Services\Platform\PlatformAccess::class)->can($user, $ability));
        }

        \Illuminate\Pagination\Paginator::useBootstrapFive();

        RateLimiter::for('login', function (Request $request) {
            $key = strtolower((string) $request->input('phone')).'|'.$request->ip();

            return Limit::perMinute(max(1, (int) config('mauzo.login_max_attempts', 5)) * 2)->by($key);
        });
    }
}
