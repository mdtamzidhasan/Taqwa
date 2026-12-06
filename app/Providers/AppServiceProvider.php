<?php

namespace App\Providers;

use App\Contracts\BotProtector;
use App\Contracts\PaymentGatewayContract;
use App\Models\User;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Services\BotProtection\HoneypotBotProtector;
use App\Services\Payments\FakeBkashGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BotProtector::class, function () {
            return match (config('services.bot_protection.driver')) {
                default => new HoneypotBotProtector,
            };
        });

        $this->app->bind(PaymentGatewayContract::class, function () {
            return match (config('services.bkash.driver')) {
                default => new FakeBkashGateway,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('membership-application', function ($request) {
            return Limit::perHour(5)->by($request->ip());
        });

        RateLimiter::for('membership-status', function ($request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('contact-message', function ($request) {
            return Limit::perHour(10)->by($request->ip());
        });

        RateLimiter::for('public-donation', function ($request) {
            return Limit::perHour(20)->by($request->ip());
        });

        // Super Admin has unconditional access to every ability. This is the
        // only role exempt from the "you can only grant what you already
        // have" privilege-escalation rule enforced elsewhere.
        Gate::before(function (User $user, string $ability) {
            return $user->hasRole('Super Admin') ?: null;
        });

        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Permission::class, PermissionPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
