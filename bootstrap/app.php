<?php

use App\Http\Middleware\EnsureAgencyAdministrator;
use App\Http\Middleware\EnsureApprovedAgency;
use App\Http\Middleware\EnsureBusinessOwner;
use App\Http\Middleware\EnsureUserIsAdmin;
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
            'admin' => EnsureUserIsAdmin::class,
            'business-owner' => EnsureBusinessOwner::class,
            'approved-agency' => EnsureApprovedAgency::class,
            'agency-admin' => EnsureAgencyAdministrator::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
