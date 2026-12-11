<?php

namespace App\Dashboard;

use App\Enums\Role;
use App\Models\ClinicalSession;
use App\Models\Resident;
use App\Models\ResidentAppointment;
use App\Models\ResidentCharge;
use App\Models\ResidentOuting;
use App\Models\ResidentRequirement;
use App\Models\ToxicologyTest;
use App\Models\User;
use App\Support\Ingreso\MedicalFollowUp;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Panel de avisos del módulo de ingreso. Se calcula al abrir el panel (no necesita tarea programada):
 * un aviso desaparece cuando se atiende lo que lo genera (cita registrada, pago, regreso...).
 *
 * Quién ve qué:
 * - Citas médicas (1 día antes, el día y vencidas): médico responsable y Administración.
 * - Examen toxicológico (el día y vencido): médico responsable y Administración.
 * - Asuntos externos (1 o 2 días antes y el día) y salida programada (5 días antes): terapeuta asignado y Administración.
 * - Pagos pendientes y requisitos incompletos: Administrativo y Administración.
 */
class AvisosSection implements DashboardSection
{
    public const DISCHARGE_NOTICE_DAYS = 5;

    public function key(): string
    {
        return 'avisos';
    }

    public function order(): int
    {
        return 1;
    }

    public function visibleTo(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Medico, Role::Terapeuta, Role::Administrativo)
            && (bool) current_organization()?->hasModule('residencia');
    }

    public function data(User $user): array
    {
        $today = CarbonImmutable::now()->startOfDay();
        $admin = $user->hasRole(Role::Admin);
        $items = [];

        if ($admin || $user->hasRole(Role::Medico)) {
            $items = [...$items, ...$this->medical($user, $admin, $today), ...$this->toxicology($user, $admin, $today)];
        }
        if ($admin || $user->hasRole(Role::Terapeuta)) {
            $items = [...$items, ...$this->outings($user, $admin, $today), ...$this->discharges($user, $admin, $today)];
        }
        if ($admin || $user->hasRole(Role::Administrativo)) {
            $items = [...$items, ...$this->charges(), ...$this->requirements()];
        }

        $rank = ['danger' => 0, 'warning' => 1, 'info' => 2];
        usort($items, fn (array $a, array $b) => [$rank[$a['tone']] ?? 3, $a['sort']] <=> [$rank[$b['tone']] ?? 3, $b['sort']]);

        return ['items' => array_map(fn (array $i) => array_diff_key($i, ['sort' => true]), $items)];
    }

    /** @return Builder<Resident> */
    private function residents(User $user, bool $admin, string $column): Builder
    {
        return Resident::query()->active()->when(! $admin, fn ($q) => $q->where($column, $user->id));
    }

    /** @return array<int, array<string, mixed>> */
    private function medical(User $user, bool $admin, CarbonImmutable $today): array
    {
        $ids = $this->residents($user, $admin, 'physician_id')->pluck('id');

        return ResidentAppointment::query()
            ->with('resident:id,folio,first_name,last_name')
            ->whereIn('resident_id', $ids)
            ->whereIn('type', ClinicalSession::MEDICAL_TYPES)
            ->where('status', 'pendiente')
            ->where('scheduled_at', '<', $today->addDays(2))
            ->orderBy('scheduled_at')
            ->get()
            ->map(function (ResidentAppointment $a) use ($today) {
                $day = $a->scheduled_at->startOfDay();
                $label = $a->sequence ? (MedicalFollowUp::SEQUENCE_LABELS[$a->sequence] ?? null) : null;
                $label ??= ClinicalSession::TYPES[$a->type] ?? $a->type;

                return $this->item('medica'.$a->id, 'Médico', $a->resident, $label, $this->when($day, $today, $a->scheduled_at->format('H:i')),
                    $day->lt($today) ? 'danger' : ($day->eq($today) ? 'warning' : 'info'), $a->scheduled_at->getTimestamp(), 'ingreso');
            })->values()->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function toxicology(User $user, bool $admin, CarbonImmutable $today): array
    {
        $ids = $this->residents($user, $admin, 'physician_id')->pluck('id');

        return ToxicologyTest::query()
            ->with('resident:id,folio,first_name,last_name')
            ->whereIn('resident_id', $ids)
            ->where('status', 'pendiente')
            ->whereDate('scheduled_date', '<=', $today->toDateString())
            ->orderBy('scheduled_date')
            ->get()
            ->map(fn (ToxicologyTest $t) => $this->item('tox'.$t->id, 'Toxicológico', $t->resident, 'Examen toxicológico',
                $this->when($t->scheduled_date, $today), $t->scheduled_date->lt($today) ? 'danger' : 'warning',
                $t->scheduled_date->getTimestamp(), 'ingreso'))
            ->values()->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function outings(User $user, bool $admin, CarbonImmutable $today): array
    {
        $ids = $this->residents($user, $admin, 'therapist_id')->pluck('id');

        $upcoming = ResidentOuting::query()
            ->with('resident:id,folio,first_name,last_name')
            ->whereIn('resident_id', $ids)
            ->where('status', 'pendiente')
            ->where('scheduled_at', '<', $today->addDays(3))
            ->orderBy('scheduled_at')
            ->get()
            ->filter(fn (ResidentOuting $o) => (int) $today->diffInDays($o->scheduled_at->startOfDay(), false) <= $o->notice_days)
            ->map(function (ResidentOuting $o) use ($today) {
                $day = $o->scheduled_at->startOfDay();
                $title = $o->typeLabel().($o->place ? ' · '.$o->place : '');

                return $this->item('out'.$o->id, 'Asunto externo', $o->resident, $title, $this->when($day, $today, $o->scheduled_at->format('H:i')),
                    $day->lte($today) ? 'warning' : 'info', $o->scheduled_at->getTimestamp(), 'ingreso');
            });

        $late = ResidentOuting::query()
            ->with('resident:id,folio,first_name,last_name')
            ->whereIn('resident_id', $ids)
            ->where('status', 'fuera')
            ->whereNotNull('expected_return_at')
            ->where('expected_return_at', '<', now())
            ->get()
            ->map(fn (ResidentOuting $o) => $this->item('late'.$o->id, 'Asunto externo', $o->resident, 'No ha regresado de: '.$o->typeLabel(),
                'Regreso esperado '.$o->expected_return_at?->translatedFormat('j M, H:i'), 'danger', (int) $o->expected_return_at?->getTimestamp(), 'ingreso'));

        return [...$late->values()->all(), ...$upcoming->values()->all()];
    }

    /** @return array<int, array<string, mixed>> */
    private function discharges(User $user, bool $admin, CarbonImmutable $today): array
    {
        return $this->residents($user, $admin, 'therapist_id')
            ->whereNotNull('planned_discharge_date')
            ->whereDate('planned_discharge_date', '<=', $today->addDays(self::DISCHARGE_NOTICE_DAYS)->toDateString())
            ->orderBy('planned_discharge_date')
            ->get(['id', 'folio', 'first_name', 'last_name', 'planned_discharge_date'])
            ->map(function (Resident $r) use ($today) {
                $day = $r->planned_discharge_date->startOfDay();

                return $this->item('alta'.$r->id, 'Salida programada', $r, 'Salida programada', $this->when($day, $today),
                    $day->lt($today) ? 'danger' : ($day->eq($today) ? 'warning' : 'info'), $day->getTimestamp(), 'resumen');
            })->values()->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function charges(): array
    {
        return ResidentCharge::query()
            ->with('resident:id,folio,first_name,last_name')
            ->where('status', 'pendiente')
            ->orderBy('charged_at')
            ->get()
            ->groupBy('resident_id')
            ->map(function ($charges) {
                /** @var ResidentCharge $first */
                $first = $charges->first();
                $total = $charges->sum(fn (ResidentCharge $c) => (float) $c->amount);

                return $this->item('pago'.$first->resident_id, 'Pago', $first->resident,
                    '$'.number_format($total, 2).' por pagar',
                    $charges->count().' cargo(s) desde el '.$first->charged_at->translatedFormat('j M'),
                    'info', $first->charged_at->getTimestamp(), 'ingreso');
            })->values()->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function requirements(): array
    {
        return ResidentRequirement::query()
            ->with('resident:id,folio,first_name,last_name,status')
            ->where('status', 'pendiente')
            ->whereHas('resident', fn ($q) => $q->active())
            ->whereHas('requirement', fn ($q) => $q->where('required', true))
            ->get()
            ->groupBy('resident_id')
            ->map(function ($rows) {
                /** @var ResidentRequirement $first */
                $first = $rows->first();

                return $this->item('req'.$first->resident_id, 'Documentación', $first->resident, 'Documentación incompleta',
                    'Falta: '.$rows->pluck('name')->implode(', '), 'info', PHP_INT_MAX, 'ingreso');
            })->values()->all();
    }

    private function when(CarbonImmutable $day, CarbonImmutable $today, ?string $time = null): string
    {
        $diff = (int) $today->diffInDays($day->startOfDay(), false);
        $at = $time ? ' a las '.$time : '';

        return match (true) {
            $diff < 0 => 'Vencido desde el '.$day->translatedFormat('j \d\e F'),
            $diff === 0 => 'Hoy'.$at,
            $diff === 1 => 'Mañana'.$at,
            default => 'En '.$diff.' días ('.$day->translatedFormat('j \d\e F').')'.$at,
        };
    }

    /** @return array<string, mixed> */
    private function item(string $key, string $category, ?Resident $resident, string $title, string $detail, string $tone, int $sort, string $target): array
    {
        $id = $resident?->id;

        return [
            'key' => $key,
            'category' => $category,
            'resident_id' => $id,
            'resident' => $resident ? $resident->folio.' · '.$resident->fullName() : '',
            'title' => $title,
            'detail' => $detail,
            'tone' => $tone,
            'href' => $target === 'ingreso' ? "/residentes/{$id}/ingreso" : "/residentes/{$id}",
            'sort' => $sort,
        ];
    }
}
