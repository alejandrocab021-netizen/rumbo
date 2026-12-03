<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesión cuando pasan 24 horas desde el inicio de sesión, aunque haya actividad.
 * El cierre del navegador lo cubre session.expire_on_close.
 */
class EnforceSessionMaxAge
{
    public const SESSION_KEY = 'auth.started_at';

    public const MAX_AGE_SECONDS = 24 * 60 * 60;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $startedAt = $request->session()->get(self::SESSION_KEY);

        if ($startedAt === null) {
            $request->session()->put(self::SESSION_KEY, now()->getTimestamp());
        } elseif (now()->getTimestamp() - $startedAt >= self::MAX_AGE_SECONDS) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('status', 'Tu sesión cumplió 24 horas y se cerró. Vuelve a iniciar sesión.');
        }

        return $next($request);
    }
}
