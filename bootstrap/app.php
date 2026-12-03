<?php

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
        $middleware->alias([
            'guest' => \Illuminate\Auth\Middleware\RedirectIfAuthenticated::class,
            'share.tenant' => \App\Http\Middleware\ShareTenant::class,
            'owner' => \App\Http\Middleware\OwnerOnly::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'role.any' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        ]);

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Interface language (cookie / signed-in salon / browser) and landing-page currency for every web page.
        $middleware->web(append: [\Axcore\CoreSaas\Http\Middleware\SetLocale::class]);

        // The tenant must be known before route model binding resolves {member}, {package}, etc.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \Axcore\CoreSaas\Http\Middleware\ResolveTenant::class,
        );

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');

        $middleware->trustProxies(at: '*', headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR
            | \Illuminate\Http\Request::HEADER_X_FORWARDED_HOST
            | \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT
            | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
