<?php

use App\Http\Middleware\EnsureEligibleAccount;
use App\Http\Middleware\LaunchGate;
use App\Http\Middleware\RedirectIfPasswordChangeRequired;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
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
