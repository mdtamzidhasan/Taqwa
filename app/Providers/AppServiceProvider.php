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
use App\Services\Payments\TexonGateway;
use App\Support\BangladeshiPhoneNumber;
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
            return match (config('payments.driver')) {
                'texon' => new TexonGateway,
                'fake' => app()->environment('local', 'testing') ? new FakeBkashGateway : throw new \RuntimeException('Fake payments are forbidden outside local/testing.'),
                default => throw new \RuntimeException('Unsupported payment driver.'),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('password-reset-email', fn ($request) => [
            Limit::perMinute(5)->by('minute:'.$request->ip()),
            Limit::perHour(20)->by('hour:'.$request->ip()),
        ]);
        RateLimiter::for('login-ip', fn ($request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('membership-application', function ($request) {
            return Limit::perHour(5)->by($request->ip());
        });

        RateLimiter::for('membership-status', function ($request) {
            $phone = $request->input('phone');
            $phone = is_string($phone) ? (BangladeshiPhoneNumber::normalize($phone) ?? $phone) : '';

            // The per-phone limit stops anyone guessing a person's date of birth.
            return [
                Limit::perMinute(10)->by('ip:'.$request->ip()),
                Limit::perHour(10)->by('phone:'.sha1($phone)),
            ];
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
