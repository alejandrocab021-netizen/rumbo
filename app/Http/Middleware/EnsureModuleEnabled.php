<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso en rutas: ->middleware('module:finanzas') */
class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        abort_unless(current_organization()?->hasModule($module), 404, 'Este módulo no está activo en el centro.');

        return $next($request);
    }
}
