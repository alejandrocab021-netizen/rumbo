<?php

namespace App\Http\Controllers\Privacidad;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Privacy\AuditLogPresenter;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bitácora de accesos y cambios del centro, con filtros y exportación CSV. */
class AuditLogController extends Controller
{
    /** Zona horaria para mostrar fechas en la exportación. */
    private const TIMEZONE = 'America/Mexico_City';

    public function index(Request $request): Response
    {
        Gate::authorize(Permission::PrivacyView->value);

        $filters = $this->filters($request);

        $logs = $this->query($filters)
            ->with('user:id,name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (AuditLog $l) => AuditLogPresenter::present($l));

        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action')
            ->map(fn (string $a) => ['value' => $a, 'label' => AuditLogPresenter::actionLabel($a)])
            ->values();

        return Inertia::render('privacidad/bitacora', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => AuditLogPresenter::members(),
            'actions' => $actions,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize(Permission::PrivacyManage->value);

        $filters = $this->filters($request);
        $query = $this->query($filters)->with('user:id,name');

        // Se registra antes de generar el archivo para que la propia exportación quede en la bitácora.
        Audit::log('exported', null, 'exportó la bitácora de accesos', array_filter($filters));

        $filename = 'bitacora-'.now(self::TIMEZONE)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel respete los acentos
            fputcsv($out, ['Fecha y hora', 'Usuario', 'Acción', 'Descripción', 'Dirección IP'], escape: '');

            $query->chunk(500, function ($logs) use ($out) {
                foreach ($logs as $log) {
                    fputcsv($out, [
                        $log->created_at->timezone(self::TIMEZONE)->format('Y-m-d H:i'),
                        $log->user->name ?? 'Sistema',
                        AuditLogPresenter::actionLabel($log->action),
                        $log->description,
                        $log->ip_address,
                    ], escape: '');
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{user: string|null, action: string|null, from: string|null, to: string|null} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'user' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:40'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return [
            'user' => isset($data['user']) ? (string) $data['user'] : null,
            'action' => $data['action'] ?? null,
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
        ];
    }

    /**
     * @param  array{user: string|null, action: string|null, from: string|null, to: string|null}  $filters
     * @return Builder<AuditLog>
     */
    private function query(array $filters): Builder
    {
        return AuditLog::query()
            ->when($filters['user'], fn (Builder $q, $u) => $q->where('user_id', (int) $u))
            ->when($filters['action'], fn (Builder $q, $a) => $q->where('action', $a))
            ->when($filters['from'], fn (Builder $q, $d) => $q->where('created_at', '>=', Carbon::parse($d, self::TIMEZONE)->startOfDay()->utc()))
            ->when($filters['to'], fn (Builder $q, $d) => $q->where('created_at', '<=', Carbon::parse($d, self::TIMEZONE)->endOfDay()->utc()))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
