<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Billing, accounting and salon settings are for the salon owner only. */
class OwnerOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->hasRole('owner'), 403, __('Only the salon owner can open this page.'));

        return $next($request);
    }
}
