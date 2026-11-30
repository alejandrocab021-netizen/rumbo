<?php

namespace App\Http\Controllers\Personal;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\StaffMember;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Bajas de personal. Con el módulo "comite" activo, la baja queda pendiente
 * hasta que el Comité de Vigilancia la aprueba; si no, es inmediata.
 */
class StaffExitController extends Controller
{
    public function store(Request $request, int $staffMember): RedirectResponse
    {
        Gate::authorize(Permission::StaffManage->value);

        $member = StaffMember::findOrFail($staffMember);

        if (! $member->isActive()) {
            throw ValidationException::withMessages(['exit_reason' => 'Esta persona ya tiene una baja registrada o en revisión.']);
        }

        $data = $request->validate([
            'exit_reason' => ['required', 'string', 'max:1000'],
            'exit_date' => ['required', 'date'],
        ], [], ['exit_reason' => 'motivo', 'exit_date' => 'fecha de baja']);

        $needsApproval = current_organization()->hasModule('comite');
        $userId = $request->user()->id;

        DB::transaction(function () use ($member, $data, $needsApproval, $userId) {
            $member->fill([
                'exit_reason' => $data['exit_reason'],
                'exit_date' => $data['exit_date'],
                'exit_requested_by' => $userId,
                'exit_requested_at' => now(),
                'status' => $needsApproval ? 'baja_pendiente' : 'baja',
                'exit_decided_by' => $needsApproval ? null : $userId,
                'exit_decided_at' => $needsApproval ? null : now(),
            ])->save();

            if (! $needsApproval) {
                $this->revokeAccess($member);
            }
        });

        Audit::log(
            $needsApproval ? 'exit_requested' : 'exit_approved',
            $member,
            $needsApproval
                ? "solicitó la baja de {$member->name} (pendiente de aprobación del Comité)"
                : "registró la baja de {$member->name}",
            ['motivo' => $data['exit_reason'], 'fecha' => $data['exit_date']],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => $needsApproval
            ? 'Baja enviada al Comité de Vigilancia para su aprobación.'
            : 'Baja registrada.']);

        return back();
    }

    public function approve(Request $request, int $staffMember): RedirectResponse
    {
        Gate::authorize(Permission::StaffApproveExit->value);

        $member = $this->pending($staffMember, $request);

        DB::transaction(function () use ($member, $request) {
            $member->fill([
                'status' => 'baja',
                'exit_decided_by' => $request->user()->id,
                'exit_decided_at' => now(),
            ])->save();

            $this->revokeAccess($member);
        });

        Audit::log('exit_approved', $member, "aprobó la baja de {$member->name}");

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Baja aprobada. Se desactivó su acceso al sistema.']);

        return back();
    }

    public function reject(Request $request, int $staffMember): RedirectResponse
    {
        Gate::authorize(Permission::StaffApproveExit->value);

        $member = $this->pending($staffMember, $request);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['note' => 'observación']);

        $reason = $member->exit_reason;

        $member->fill([
            'status' => 'activo',
            'exit_reason' => null,
            'exit_date' => null,
            'exit_requested_by' => null,
            'exit_requested_at' => null,
            'exit_decided_by' => null,
            'exit_decided_at' => null,
        ])->save();

        Audit::log('exit_rejected', $member, "rechazó la baja de {$member->name}", array_filter([
            'motivo_solicitud' => $reason,
            'observacion' => $data['note'] ?? null,
        ]));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Baja rechazada. La persona sigue activa.']);

        return back();
    }

    private function pending(int $id, Request $request): StaffMember
    {
        $member = StaffMember::findOrFail($id);

        if (! $member->isExitPending()) {
            throw ValidationException::withMessages(['exit' => 'Esta baja no está pendiente de aprobación.']);
        }

        // Quien solicita la baja no puede aprobarla o rechazarla.
        if ($member->exit_requested_by === $request->user()->id) {
            throw ValidationException::withMessages(['exit' => 'La baja debe revisarla una persona distinta a quien la solicitó.']);
        }

        return $member;
    }

    private function revokeAccess(StaffMember $member): void
    {
        if ($member->user_id === null) {
            return;
        }

        $updated = Membership::query()
            ->where('organization_id', $member->organization_id)
            ->where('user_id', $member->user_id)
            ->where('active', true)
            ->update(['active' => false, 'updated_at' => now()]);

        if ($updated > 0) {
            Audit::log('updated', $member->user, "desactivó el acceso al sistema de {$member->name} por baja");
        }
    }
}
