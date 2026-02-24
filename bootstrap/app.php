<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {
        \App\Http\Middleware\SetLocal::class;
        App\Http\Middleware\FilamentAdminAccess::class;
        $middleware->alias([
            'localization' => \App\Http\Middleware\Localization::class,
            'admin.check' => \App\Http\Middleware\CheckAdminAccess::class,
            'check.blocked' => \App\Http\Middleware\CheckBlockedUser::class,
        ]);

        // Trust all proxies for AWS deployment
        $middleware->trustProxies(at: '*');

        // Force HTTPS in production
        $middleware->web(append: [
            \App\Http\Middleware\ForceHttps::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
