<?php

use App\Http\Middleware\ApiTokenAuth;
use App\Http\Middleware\EnsureGoogleConnected;
use App\Http\Middleware\EnsurePaymentsEnabled;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'google.connected' => EnsureGoogleConnected::class,
            'api.token' => ApiTokenAuth::class,
            'payments.enabled' => EnsurePaymentsEnabled::class,
        ]);

        // The admin portal has its own login page
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('adminportal', 'adminportal/*')
            ? route('adminportal.login')
            : route('login'));

        // Exclude Stripe webhook from CSRF verification
        $middleware->preventRequestForgery(except: [
            'stripe/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
