<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LaunchGate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && config('launch.gate_enabled') && now()->lt(Carbon::parse(config('launch.at')))
            && ! $request->routeIs('login', 'logout', 'password.*', 'admin.*', 'donations.payment.*', 'payments.webhook', 'locale.update')
            && ! $request->user()?->can('dashboard.view')) {
            return response()->view('public.launch', [], 503)->header('Retry-After', max(1, now()->diffInSeconds(Carbon::parse(config('launch.at')), false)));
        }

        return $next($request);
    }
}
