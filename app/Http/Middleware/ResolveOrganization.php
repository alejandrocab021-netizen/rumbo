<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Determina el centro activo:
 * 1. Por subdominio: <slug>.<RUMBO_BASE_DOMAIN>  (producción)
 * 2. Si no hay subdominio (desarrollo local, dominio base): el centro elegido en sesión
 *    o el primer centro al que pertenece el usuario.
 * Verifica además que el usuario pertenezca a ese centro.
 * Con 'tenant:optional' (p. ej. ajustes de la cuenta) no exige que el usuario tenga centro.
 * Con 'tenant:public' (páginas públicas) tampoco exige que el usuario pertenezca al centro.
 */
class ResolveOrganization
{
    public function __construct(private CurrentOrganization $current) {}

    public function handle(Request $request, Closure $next, string $mode = 'required'): Response
    {
        $user = $request->user();
        $organization = null;
        $slug = $this->slugFromHost($request->getHost());

        if ($slug !== null) {
            $organization = Organization::where('slug', $slug)->where('active', true)->first();
            abort_if($organization === null, 404, 'Centro no encontrado.');
        } elseif ($user) {
            $sessionId = $request->session()->get('organization_id');
            $query = $user->is_superadmin
                ? Organization::query()
                : $user->organizations()->wherePivot('active', true);

            $organization = ($sessionId ? (clone $query)->where('organizations.id', $sessionId)->first() : null)
                ?? $query->orderBy('organizations.id')->first();
        }

        if ($mode !== 'public' && $user && $organization && ! $user->is_superadmin && ! $user->membershipIn($organization)) {
            abort(403, 'No perteneces a este centro.');
        }

        if ($user && ! $organization && $mode === 'required') {
            abort(403, 'Tu cuenta no está asignada a ningún centro.');
        }

        $this->current->set($organization);

        if ($organization && $mode !== 'public' && $request->hasSession()) {
            $request->session()->put('organization_id', $organization->id);
        }

        return $next($request);
    }

    private function slugFromHost(string $host): ?string
    {
        $base = strtolower((string) config('rumbo.base_domain'));
        $host = strtolower($host);

        if ($base === '' || $host === $base || ! str_ends_with($host, '.'.$base)) {
            return null;
        }

        $sub = substr($host, 0, -strlen('.'.$base));

        return ($sub === '' || $sub === 'www' || str_contains($sub, '.')) ? null : $sub;
    }
}
