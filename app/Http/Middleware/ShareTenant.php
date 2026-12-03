<?php

namespace App\Http\Middleware;

use Axcore\CoreSaas\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Makes the signed-in salon available to every view as $org (explicit view data still wins). */
class ShareTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        View::share('org', Tenant::current());

        return $next($request);
    }
}
