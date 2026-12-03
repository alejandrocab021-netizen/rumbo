<?php

namespace App\Privacy;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Collection;

/** Convierte registros de la bitácora en filas legibles. */
class AuditLogPresenter
{
    public const ACTIONS = [
        'viewed' => 'Consulta',
        'created' => 'Alta',
        'updated' => 'Cambio',
        'deleted' => 'Eliminación',
        'exported' => 'Exportación o impresión',
        'signed' => 'Firma',
        'published' => 'Publicación',
        'revoked' => 'Revocación',
        'status_changed' => 'Cambio de estatus',
        'login' => 'Inicio de sesión',
    ];

    public static function actionLabel(string $action): string
    {
        return self::ACTIONS[$action] ?? ucfirst(str_replace('_', ' ', $action));
    }

    /** @return array<string, mixed> */
    public static function present(AuditLog $log): array
    {
        return [
            'id' => $log->id,
            'created_at' => $log->created_at->toIso8601String(),
            'user' => $log->user->name ?? 'Sistema',
            'action' => $log->action,
            'action_label' => self::actionLabel($log->action),
            'description' => $log->description,
            'ip_address' => $log->ip_address,
        ];
    }

    /**
     * Usuarios activos del centro (para filtros y responsables).
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    public static function members(): Collection
    {
        $org = current_organization();

        return $org->users()
            ->wherePivot('active', true)
            ->orderBy('name')
            ->get(['users.id', 'users.name'])
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])
            ->values();
    }
}
