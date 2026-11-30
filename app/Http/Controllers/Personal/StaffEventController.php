<?php

namespace App\Http\Controllers\Personal;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\StaffEvent;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/** Cursos y eventos del centro. */
class StaffEventController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::StaffManage->value);

        $event = StaffEvent::create($this->validated($request));

        Audit::log('created', $event, "registró el evento {$event->title}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evento registrado.']);

        return to_route('personal.index', ['pestana' => 'eventos']);
    }

    public function update(Request $request, int $event): RedirectResponse
    {
        Gate::authorize(Permission::StaffManage->value);

        $model = StaffEvent::findOrFail($event);
        $model->fill($this->validated($request))->save();

        Audit::log('updated', $model, "actualizó el evento {$model->title}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evento actualizado.']);

        return to_route('personal.index', ['pestana' => 'eventos']);
    }

    public function destroy(int $event): RedirectResponse
    {
        Gate::authorize(Permission::StaffManage->value);

        $model = StaffEvent::findOrFail($event);
        Audit::log('deleted', $model, "eliminó el evento {$model->title}");
        $model->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evento eliminado.']);

        return to_route('personal.index', ['pestana' => 'eventos']);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date'],
            'time' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'enrolled' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'open_call' => ['boolean'],
        ], [], [
            'title' => 'título',
            'date' => 'fecha',
            'time' => 'hora',
            'location' => 'lugar',
            'description' => 'descripción',
            'enrolled' => 'inscritos',
            'open_call' => 'convocatoria abierta',
        ]);

        $data['enrolled'] = (int) ($data['enrolled'] ?? 0);
        $data['open_call'] = (bool) ($data['open_call'] ?? false);

        return $data;
    }
}
