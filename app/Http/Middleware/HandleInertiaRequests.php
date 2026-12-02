<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        // Closures: se evalúan al renderizar, cuando el middleware 'tenant' ya fijó el centro.

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'role' => fn () => $user?->role()?->value,
                'role_label' => fn () => $user?->is_superadmin ? 'Superadmin' : $user?->role()?->label(),
                'permissions' => fn () => $user ? $user->permissionList() : [],
            ],
            'organization' => fn () => (current_organization() ?? $this->loneOrganizationForGuest($request))?->toSharedArray(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * En el dominio base (sin subdominio) el acceso no tiene centro activo; si la instalación
     * tiene un solo centro, su marca y nombre del sistema se muestran en el login.
     */
    private function loneOrganizationForGuest(Request $request): ?Organization
    {
        if ($request->user()) {
            return null;
        }

        $active = Organization::where('active', true)->limit(2)->get();

        return $active->count() === 1 ? $active->first() : null;
    }
}
