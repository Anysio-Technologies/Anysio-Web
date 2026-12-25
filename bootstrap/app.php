<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\PortalSecurityHeaders;
use App\Http\Middleware\RecordAdminActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Published websites: after the portal's routes, and without sessions or cookies.
        then: fn () => Route::middleware('site')->group(base_path('routes/sites.php')),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->group('site', [
            SubstituteBindings::class,
        ]);
        $middleware->web(append: [PortalSecurityHeaders::class]);
        $middleware->alias(['account.active' => EnsureAccountActive::class, 'platform.admin' => EnsurePlatformAdmin::class, 'admin.activity' => RecordAdminActivity::class]);
        $middleware->trustProxies(at: env('TRUSTED_PROXIES') ? explode(',', (string) env('TRUSTED_PROXIES')) : null);
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
