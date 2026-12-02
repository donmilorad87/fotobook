<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePaymentsEnabled
{
    /**
     * Handle an incoming request.
     * Payment pages do not exist (404) when PRICING is off.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('subscription.payments_enabled'), 404);

        return $next($request);
    }
}
