<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si RUMBO_REQUIRE_2FA=true, obliga a administración y personal clínico
 * a activar la verificación en dos pasos antes de usar el sistema.
 */
class EnsureTwoFactorEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (config('rumbo.require_2fa') && $user
            && ($user->is_superadmin || $user->role()?->requiresTwoFactor())
            && $user->two_factor_confirmed_at === null) {
            return redirect()->route('security.edit')
                ->with('warning', 'Activa la verificación en dos pasos para continuar.');
        }

        return $next($request);
    }
}
