<?php

namespace Database\Seeders\Modules;

use App\Models\Agreement;
use App\Models\StaffEvent;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Personal y voluntariado: colaboradores, voluntarios, eventos de diciembre y convenios. */
class PersonalSeeder extends Seeder
{
    public function run(): void
    {
        $user = fn (string $alias) => User::where('email', "{$alias}@rumbo.test")->first();

        $collaborators = [
            ['Mariana Torres', 'Psicóloga', 'clinica', 'tiempo_completo', 'terapeuta', '2024-03-01'],
            ['Jorge Ramos', 'Terapeuta de grupo', 'clinica', 'tiempo_completo', 'terapeuta2', '2024-08-15'],
            ['Luis Herrera', 'Médico', 'clinica', 'medio_tiempo', 'medico', '2023-11-06'],
            ['Ana Gómez', 'Auxiliar administrativa', 'administrativa', 'tiempo_completo', 'administrativo', '2025-01-13'],
            ['Laura Vega', 'Trabajo social', 'clinica', 'medio_tiempo', null, '2025-05-05'],
            ['Elena Cruz', 'Cocina', 'servicios', 'tiempo_completo', null, '2022-09-01'],
            ['Ricardo Soto', 'Mantenimiento', 'servicios', 'honorarios', null, '2023-02-20'],
            ['Héctor Díaz', 'Vigilancia', 'servicios', 'tiempo_completo', null, '2024-06-10'],
        ];

        foreach ($collaborators as [$name, $position, $area, $contract, $alias, $start]) {
            $account = $alias ? $user($alias) : null;

            StaffMember::firstOrCreate(['type' => 'colaborador', 'name' => $name], [
                'user_id' => $account?->id,
                'email' => $account?->email,
                'phone' => '984 '.random_int(100, 999).' '.random_int(1000, 9999),
                'position' => $position,
                'area' => $area,
                'contract_type' => $contract,
                'system_role' => $account?->role()?->value,
                'start_date' => $start,
                'status' => 'activo',
            ]);
        }

        // Baja en revisión del Comité.
        $admin = $user('admin');
        StaffMember::where('name', 'Ricardo Soto')->where('status', 'activo')->update([
            'status' => 'baja_pendiente',
            'exit_reason' => 'Renuncia voluntaria por cambio de residencia.',
            'exit_date' => '2026-12-15',
            'exit_requested_by' => $admin?->id,
            'exit_requested_at' => now()->subDays(2),
        ]);

        $volunteers = [
            ['Andrea Paredes', 'platicas', 12, 'Martes y jueves por la tarde', '2025-02-01', null],
            ['Tomás Ruiz', 'talleres', 8, 'Sábados por la mañana', '2025-06-14', null],
            ['Gabriela López', 'acompanamiento', 16, 'Lunes a viernes, 9:00 a 13:00', '2024-10-01', null],
            ['Iván Salas', 'mantenimiento', 6, 'Fines de semana', today()->subDays(10)->toDateString(), null],
            ['Pedro Sánchez', 'cocina', 10, 'Miércoles y viernes', '2025-09-01', 'voluntario'],
        ];

        foreach ($volunteers as [$name, $activity, $hours, $availability, $start, $alias]) {
            $account = $alias ? $user($alias) : null;

            StaffMember::firstOrCreate(['type' => 'voluntario', 'name' => $name], [
                'user_id' => $account?->id,
                'email' => $account?->email,
                'activity' => $activity,
                'monthly_hours' => $hours,
                'availability' => $availability,
                'start_date' => $start,
                'confidentiality_accepted_at' => now(),
                'status' => 'activo',
            ]);
        }

        $events = [
            ['Taller de prevención de recaídas', '2026-12-04', '17:00', 'Salón de usos múltiples', 'Herramientas prácticas para identificar señales de alerta y construir un plan de prevención.', 18, false],
            ['Plática para familias', '2026-12-12', '10:00', 'Comedor del centro', 'Espacio de orientación para familiares sobre el proceso de recuperación y la codependencia.', 12, false],
            ['Jornada de voluntariado', '2026-12-18', '09:00', 'Instalaciones del centro', 'Mantenimiento de áreas comunes y convivencia con residentes. Abierta a nuevos voluntarios.', 0, true],
        ];

        foreach ($events as [$title, $date, $time, $location, $description, $enrolled, $open]) {
            StaffEvent::firstOrCreate(['title' => $title, 'date' => $date], [
                'time' => $time,
                'location' => $location,
                'description' => $description,
                'enrolled' => $enrolled,
                'open_call' => $open,
            ]);
        }

        $agreements = [
            ['Fundación Comunidad Solidaria', 'Donativo en especie de despensas y apoyo para la cocina comunitaria.', '2025-12-15', '2026-12-15'],
            ['Clínica de salud municipal', 'Atención médica de primer nivel y canalización de urgencias de residentes.', '2025-07-01', '2027-06-30'],
            ['Universidad Tecnológica de la Riviera', 'Prácticas profesionales y servicio social de estudiantes de Psicología y Trabajo Social.', '2025-09-01', '2027-08-31'],
        ];

        foreach ($agreements as [$institution, $purpose, $start, $end]) {
            Agreement::firstOrCreate(['institution' => $institution], [
                'purpose' => $purpose,
                'starts_on' => $start,
                'expires_on' => $end,
            ]);
        }
    }
}
