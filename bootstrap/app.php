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
            'admin'          => \App\Http\Middleware\AdminMiddleware::class,
            'cashier'        => \App\Http\Middleware\CashierMiddleware::class,
            'role'           => \App\Http\Middleware\RoleMiddleware::class,
            'tenant.active'  => \App\Http\Middleware\EnsureTenantActive::class,
            'station.access' => \App\Http\Middleware\EnsureStationAccess::class,
            'permission'     => \App\Http\Middleware\EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();