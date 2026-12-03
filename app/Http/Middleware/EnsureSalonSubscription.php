<?php

namespace App\Http\Middleware;

use Axcore\CoreSaas\Http\Middleware\EnsureSubscriptionActive;
use Axcore\CoreSaas\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Same rule as the core middleware (trial / paid / grace keep full access), but a lapsed trial gets a friendly page:
 * the owner lands on Billing with a "your trial has ended, data is kept" notice, other logins see an explanation (not a bare 403).
 */
class EnsureSalonSubscription extends EnsureSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach ($this->alwaysAllowed as $pattern) {
            if ($request->routeIs($pattern)) {
                return $next($request);
            }
        }

        $subscription = Tenant::current()?->activeSubscription;
        if ($subscription && $subscription->isActive()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Your free trial has ended. Choose a plan to continue.')], 402);
        }
        if ($request->user()?->hasRole('owner')) {
            return redirect()->route('billing.index')->with('subscription_expired', true);
        }

        return response()->view('errors.subscription-ended', [], 402);
    }
}
