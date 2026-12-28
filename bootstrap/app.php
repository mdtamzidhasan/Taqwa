<?php

use App\Http\Middleware\EnsureEligibleAccount;
use App\Http\Middleware\LaunchGate;
use App\Http\Middleware\RedirectIfPasswordChangeRequired;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustHosts(at: fn () => [
            '^'.preg_quote(parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost', '/').'$',
        ], subdomains: false);
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_PORT);
        $middleware->authenticateSessions();
        $middleware->web(append: [
            SecurityHeaders::class,
            SetLocale::class,
            EnsureEligibleAccount::class,
            RedirectIfPasswordChangeRequired::class,
            LaunchGate::class,
        ]);
        $middleware->validateCsrfTokens(except: ['payments/texon/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
