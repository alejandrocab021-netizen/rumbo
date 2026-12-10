<?php

use App\Http\Middleware\EnforceSessionMaxAge;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveOrganization;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['sidebar_state']);

        // La app solo se expone detrás de un proxy (Nginx, Cloudflare, túnel): respeta su HTTPS y host.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'tenant' => ResolveOrganization::class,
            '2fa' => EnsureTwoFactorEnabled::class,
            'module' => EnsureModuleEnabled::class,
        ]);

        // El centro activo debe fijarse antes de resolver modelos en las rutas ({resident}, etc.).
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: ResolveOrganization::class,
        );

        $middleware->web(append: [
            EnforceSessionMaxAge::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
