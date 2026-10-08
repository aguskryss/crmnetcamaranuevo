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
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminOnly::class,
            'track.activity' => \App\Http\Middleware\TrackUserActivity::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'resend/webhook',
            'webhooks/website-lead',
            // Public page for mail recipients: the per-recipient token in the URL is the auth,
            // and a stale CSRF session (email left open for days) shouldn't block opting out.
            'mailing/desuscribirme/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
