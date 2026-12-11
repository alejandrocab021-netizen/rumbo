<?php

namespace Database\Seeders\Modules;

use App\Models\AdmissionRequirement;
use App\Models\Bed;
use App\Models\ClinicalSession;
use App\Models\Consent;
use App\Models\MedicalAssessment;
use App\Models\MedicalHistory;
use App\Models\MedicationAdministration;
use App\Models\Prescription;
use App\Models\ResidenceArea;
use App\Models\Resident;
use App\Models\ResidentAppointment;
use App\Models\ResidentCharge;
use App\Models\ResidentOuting;
use App\Models\ResidentRequirement;
use App\Models\ToxicologyTest;
use App\Models\User;
use App\Support\Folio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo del módulo Residencia (centro demo activo): áreas y camas, 21 residentes
 * (18 activos), plan de tratamiento, sesiones, agenda de hoy y medicación.
 */
class ResidentesSeeder extends Seeder
{
    private const NOTES = [
        'Se muestra participativo. Identifica detonantes asociados al estrés laboral y propone dos estrategias de afrontamiento.',
        'Refiere ansiedad nocturna moderada. Se trabaja técnica de respiración diafragmática y registro de pensamientos.',
        'Buena adherencia a la rutina del centro. Reconoce avances en la comunicación con su familia.',
        'Sesión enfocada en prevención de recaídas: se elabora mapa de situaciones de riesgo.',
        'Se observa resistencia al hablar del consumo; se valida y se acuerda retomar el tema en la siguiente sesión.',
        'Comparte en grupo su experiencia de la primera semana. Muestra empatía con compañeros de nuevo ingreso.',
        'Signos vitales estables. Sin datos de abstinencia. Se ajusta hidratación y se mantiene vigilancia.',
        'Expresa culpa por conflictos familiares previos. Se trabaja responsabilidad sin autocastigo.',
    ];

    private const AGREEMENTS = [
        'Escribir una carta a su familia antes de la próxima sesión.',
        'Practicar la respiración diafragmática dos veces al día.',
        'Registrar en su cuaderno tres situaciones de riesgo durante la semana.',
        'Participar activamente en la terapia grupal del jueves.',
        null,
    ];

    public function run(): void
    {
        if (ResidenceArea::query()->exists()) {
            return; // Ya sembrado.
        }

        $users = collect(['terapeuta', 'terapeuta2', 'medico', 'administrativo', 'admin'])
            ->mapWithKeys(fn (string $alias) => [$alias => User::where('email', "{$alias}@rumbo.test")->first()]);

        $mariana = $users['terapeuta'];
        $jorge = $users['terapeuta2'];
        $luis = $users['medico'];
        $recorder = $users['administrativo'] ?? $users['admin'];

        // Áreas y camas (24 en total, igual que la configuración del centro demo).
        /** @var array<string, ResidenceArea> $areas */
        $areas = [];
        foreach ([['Área de hombres', 12], ['Área de mujeres', 8], ['Valoración y desintoxicación', 4]] as $i => [$name, $beds]) {
            $area = ResidenceArea::create(['name' => $name, 'sort_order' => $i + 1]);
            for ($n = 1; $n <= $beds; $n++) {
                $area->beds()->create(['label' => (string) $n, 'active' => true]);
            }
            $areas[$name] = $area;
        }

        $today = CarbonImmutable::today();

        // [nombre, apellidos, sexo, edad, área, cama, estatus, días desde ingreso, terapeuta, sustancia, tipo]
        /** @var list<array{string, string, string, int, string, int|null, string, int, string, string, string}> $people */
        $people = [
            ['Ricardo', 'Alvarado Núñez', 'M', 41, 'Área de hombres', 1, 'tratamiento', 95, 'jorge', 'Alcohol', 'familiar'],
            ['Hugo', 'Benítez Salas', 'M', 29, 'Área de hombres', 2, 'tratamiento', 82, 'mariana', 'Estimulantes', 'voluntario'],
            ['Fernando', 'Castro Ibarra', 'M', 36, 'Área de hombres', 3, 'tratamiento', 70, 'jorge', 'Alcohol', 'institucion'],
            ['Rosa', 'Solís Mendoza', 'F', 45, 'Área de mujeres', 1, 'tratamiento', 88, 'mariana', 'Alcohol', 'familiar'],
            ['Daniel', 'Cervantes Ruiz', 'M', 33, 'Área de hombres', 4, 'tratamiento', 76, 'jorge', 'Cannabis', 'voluntario'],
            ['Jorge', 'Paredes Lima', 'M', 38, 'Área de hombres', 5, 'tratamiento', 63, 'jorge', 'Opioides', 'institucion'],
            ['Sofía', 'Fuentes Aguilar', 'F', 27, 'Área de mujeres', 2, 'tratamiento', 53, 'mariana', 'Estimulantes', 'familiar'],
            ['Luis', 'Arriaga Torres', 'M', 34, 'Área de hombres', 7, 'tratamiento', 49, 'mariana', 'Alcohol', 'voluntario'],
            ['Ana', 'Guerrero Pineda', 'F', 31, 'Área de mujeres', 3, 'tratamiento', 46, 'mariana', 'Otra o varias', 'voluntario'],
            ['Óscar', 'Méndez Rangel', 'M', 52, 'Área de hombres', 8, 'tratamiento', 40, 'jorge', 'Alcohol', 'familiar'],
            ['Patricia', 'Lozano Vega', 'F', 39, 'Área de mujeres', 4, 'tratamiento', 35, 'mariana', 'Alcohol', 'institucion'],
            ['Emilio', 'Navarro Cruz', 'M', 24, 'Área de hombres', 9, 'tratamiento', 28, 'jorge', 'Cannabis', 'familiar'],
            ['Alejandro', 'Ríos Bautista', 'M', 30, 'Área de hombres', 10, 'tratamiento', 21, 'mariana', 'Estimulantes', 'voluntario'],
            ['Mónica', 'Herrera Ortiz', 'F', 35, 'Área de mujeres', 5, 'tratamiento', 15, 'mariana', 'Alcohol', 'familiar'],
            ['Iván', 'Domínguez Peña', 'M', 26, 'Área de hombres', 11, 'tratamiento', 12, 'jorge', 'Inhalables', 'institucion'],
            ['Carlos', 'Morales Gil', 'M', 44, 'Valoración y desintoxicación', 1, 'valoracion', 6, 'mariana', 'Alcohol', 'familiar'],
            ['Miguel', 'Vargas Chávez', 'M', 37, 'Valoración y desintoxicación', 2, 'valoracion', 5, 'jorge', 'Opioides', 'voluntario'],
            ['Laura', 'Estrada Flores', 'F', 28, 'Valoración y desintoxicación', 3, 'valoracion', 3, 'mariana', 'Estimulantes', 'voluntario'],
            // Egresos
            ['Raúl', 'Santana Ochoa', 'M', 47, 'Área de hombres', null, 'egresado', 120, 'jorge', 'Alcohol', 'familiar'],
            ['Gabriela', 'Pacheco Luna', 'F', 32, 'Área de mujeres', null, 'egresado', 110, 'mariana', 'Cannabis', 'voluntario'],
            ['Tomás', 'Quintero Reyes', 'M', 22, 'Área de hombres', null, 'baja', 60, 'jorge', 'Estimulantes', 'familiar'],
        ];

        $relations = ['Hermana', 'Madre', 'Esposa', 'Padre', 'Hermano', 'Hija', 'Esposo'];
        $familyNames = ['Elena', 'Teresa', 'Claudia', 'Roberto', 'Arturo', 'Verónica', 'Manuel'];
        $fees = [2500, 3000, 1800, 2000, 3500, 0, 2500];

        $residents = [];
        foreach ($people as $i => [$first, $last, $sex, $age, $areaName, $bedLabel, $status, $days, $ther, $substance, $type]) {
            $area = $areas[$areaName];
            $bed = $bedLabel ? Bed::where('residence_area_id', $area->id)->where('label', (string) $bedLabel)->first() : null;
            $admission = $today->subDays($days);
            $discharged = in_array($status, ['egresado', 'baja'], true);

            $resident = Resident::create([
                'folio' => Folio::format('resident', 'R-'),
                'first_name' => $first,
                'last_name' => $last,
                'sex' => $sex,
                'birth_date' => $today->subYears($age)->subDays(40 + $i * 9)->toDateString(),
                'phone' => '984 '.(100 + $i * 7).' '.str_pad((string) (1000 + $i * 113), 4, '0'),
                'address' => 'Calle '.(10 + $i).' #'.(100 + $i * 3).', Col. Centro',
                'status' => $status,
                'admission_type' => $type,
                'admission_date' => $admission->toDateString(),
                'discharge_date' => $discharged ? $admission->addDays($status === 'baja' ? 25 : 84)->toDateString() : null,
                'discharge_reason' => $discharged ? ($status === 'baja' ? 'Abandono voluntario del programa.' : 'Concluyó el programa de 12 semanas.') : null,
                'residence_area_id' => $area->id,
                'bed_id' => $bed?->id,
                'primary_substance' => $substance,
                'admission_reason' => 'Consumo problemático de '.mb_strtolower($substance).' con deterioro familiar y laboral. Acude con disposición al tratamiento.',
                'therapist_id' => $status === 'valoracion' && $i % 2 ? $luis?->id : ($ther === 'mariana' ? $mariana?->id : $jorge?->id),
                'physician_id' => $luis?->id,
                'monthly_fee' => $fees[$i % count($fees)],
                'program_weeks' => 26,
                'planned_discharge_date' => $admission->addMonths(6)->toDateString(),
                'created_by' => $recorder?->id,
            ]);
            $resident->familyMembers()->create([
                'name' => $familyNames[$i % 7].' '.explode(' ', $last)[0],
                'relationship' => $relations[$i % 7],
                'phone' => '984 '.(200 + $i * 5).' '.str_pad((string) (2000 + $i * 37), 4, '0'),
                'sort_order' => 0,
            ]);
            $residents[] = $resident;

            $this->consents($resident, $admission, $recorder, $i);
            $this->plan($resident, $mariana, $jorge, $luis, $i);
            $this->sessions($resident, $mariana, $jorge, $luis, $today, $i);
        }

        $this->agenda($residents, $mariana, $jorge, $luis, $today);
        $this->medication($residents, $luis, $today);
        $this->intake($residents, $recorder, $today);
    }

    /**
     * Módulo de ingreso: requisitos, precios, un toxicológico de hoy, un asunto externo y un cargo pendiente.
     *
     * @param  list<Resident>  $residents
     */
    private function intake(array $residents, ?User $by, CarbonImmutable $today): void
    {
        current_organization()?->update([
            'price_medical_assessment' => 500, 'price_medical_followup' => 350, 'price_toxicology' => 400,
        ]);

        AdmissionRequirement::ensureDefaults();
        $catalog = AdmissionRequirement::query()->orderBy('sort_order')->get();
        $active = array_values(array_filter($residents, fn (Resident $r) => $r->isActive()));

        foreach ($active as $i => $resident) {
            foreach ($catalog as $n => $requirement) {
                $delivered = ($i + $n) % 4 !== 0;
                ResidentRequirement::create([
                    'resident_id' => $resident->id, 'admission_requirement_id' => $requirement->id, 'name' => $requirement->name,
                    'status' => $delivered ? 'entregado' : 'pendiente',
                    'delivered_at' => $delivered ? $resident->admission_date->toDateString() : null,
                    'received_by' => $delivered ? $by?->id : null,
                ]);
            }
        }

        if (isset($active[2])) {
            ToxicologyTest::create(['resident_id' => $active[2]->id, 'scheduled_date' => $today->toDateString(), 'status' => 'pendiente', 'requested_by' => $by?->id]);
        }
        if (isset($active[6])) {
            ResidentOuting::create([
                'resident_id' => $active[6]->id, 'type' => 'juzgado', 'scheduled_at' => $today->addDay()->setTime(10, 0),
                'place' => 'Juzgado de lo familiar', 'companion' => 'Terapeuta asignado', 'notice_days' => 2,
                'expected_return_at' => $today->addDay()->setTime(14, 0), 'status' => 'pendiente', 'created_by' => $by?->id,
            ]);
        }
        if (isset($active[15])) {
            ResidentCharge::create([
                'resident_id' => $active[15]->id, 'kind' => 'valoracion_medica',
                'concept' => 'Valoración médica · '.$active[15]->folio.' '.$active[15]->fullName(),
                'amount' => 500, 'status' => 'pendiente', 'charged_at' => $today->toDateString(), 'created_by' => $by?->id,
            ]);
        }
    }

    private function consents(Resident $resident, CarbonImmutable $date, ?User $by, int $i): void
    {
        $at = $date->setTime(11, 0);
        $base = ['resident_id' => $resident->id, 'recorded_by' => $by?->id, 'notice_version' => '2026-1'];

        Consent::create([...$base, 'type' => 'privacy_notice', 'granted' => true, 'granted_at' => $at]);
        Consent::create([...$base, 'type' => 'sensitive_data', 'granted' => true, 'granted_at' => $at]);
        Consent::create([...$base, 'type' => 'voluntary_purposes', 'granted' => true, 'granted_at' => $at, 'details' => ['purposes' => [
            'family_followup' => true, 'events' => true, 'statistics' => true, 'donations' => $i % 3 === 0,
        ]]]);
        Consent::create([...$base, 'type' => 'share_family', 'granted' => $i % 5 !== 4, 'granted_at' => $i % 5 !== 4 ? $at : null,
            'details' => ['family_name' => $resident->familyMembers()->value('name'), 'relationship' => $resident->familyMembers()->value('relationship')]]);
    }

    private function plan(Resident $resident, ?User $mariana, ?User $jorge, ?User $luis, int $i): void
    {
        $done = in_array($resident->status, ['egresado', 'baja'], true) ? 'concluida' : 'activa';

        if ($resident->status === 'valoracion') {
            $resident->planItems()->create(['therapy_type' => 'desintoxicacion', 'responsible_id' => $luis?->id, 'frequency' => 'Diario', 'status' => 'activa']);
            $resident->planItems()->create(['therapy_type' => 'individual', 'responsible_id' => $resident->therapist_id, 'frequency' => '1 vez por semana', 'status' => 'activa']);

            return;
        }

        $resident->planItems()->create(['therapy_type' => 'individual', 'responsible_id' => $resident->therapist_id, 'frequency' => '2 veces por semana', 'status' => $done]);
        $resident->planItems()->create(['therapy_type' => 'grupal', 'responsible_id' => $jorge?->id, 'frequency' => '5 veces por semana', 'status' => $done]);
        if ($i % 3 === 0) {
            $resident->planItems()->create(['therapy_type' => 'familiar', 'responsible_id' => $mariana?->id, 'frequency' => 'Cada 15 días', 'status' => $done]);
        }
        if ($i % 4 === 1) {
            $resident->planItems()->create(['therapy_type' => 'farmacoterapia', 'responsible_id' => $luis?->id, 'frequency' => 'Según prescripción', 'status' => $done]);
        }
    }

    /** Historia médica y datos de la valoración de ingreso (y una consulta de seguimiento). */
    private function medical(Resident $resident, ClinicalSession $assessment, ?User $luis, int $i): void
    {
        $substance = mb_strtolower((string) $resident->primary_substance);
        MedicalHistory::create([
            'resident_id' => $resident->id,
            'blood_type' => ['O+', 'A+', 'B+', 'O-', 'AB+'][$i % 5],
            'allergies' => $i % 6 === 0 ? 'Penicilina' : ($i % 6 === 3 ? 'Sulfas y AINE' : null),
            'chronic_conditions' => $i % 4 === 0 ? 'Hipertensión arterial controlada' : ($i % 7 === 2 ? 'Gastritis crónica' : null),
            'current_medications' => $i % 4 === 0 ? 'Losartán 50 mg cada 24 h' : null,
            'surgical_history' => $i % 5 === 1 ? 'Apendicectomía (2015)' : null,
            'psychiatric_history' => $i % 3 === 1 ? 'Episodios de ansiedad; sin tratamiento previo' : null,
            'family_history' => $i % 2 === 0 ? 'Padre con consumo de alcohol; madre con diabetes tipo 2' : 'Sin antecedentes relevantes',
            'substance_history' => "Consumo de {$substance} desde los ".(15 + $i % 8).' años, diario en el último año. Último consumo un día antes del ingreso.',
            'updated_by' => $luis?->id,
        ]);

        $vitals = fn (int $k) => [
            'systolic' => 115 + ($i + $k) % 4 * 5, 'diastolic' => 75 + ($i + $k) % 3 * 5, 'heart_rate' => 68 + ($i * 3 + $k) % 20,
            'respiratory_rate' => 16 + $k % 3, 'temperature' => 36.4 + ($i % 4) / 10, 'oxygen_saturation' => 96 + $i % 4,
            'weight_kg' => 62 + $i % 20, 'height_cm' => 160 + $i % 22, 'glucose' => 88 + $i % 15,
        ];

        $risk = ['leve', 'moderado', 'sin_datos', 'leve'][$i % 4];
        $assessment->assessment()->create([
            'resident_id' => $resident->id,
            ...$vitals(0),
            'chief_complaint' => "Ingreso para tratamiento por consumo de {$substance}. Refiere insomnio y ansiedad.",
            'physical_exam' => 'Consciente, orientado, hidratado. Sin focalización neurológica. Leve temblor distal.',
            'diagnosis' => "Trastorno por consumo de {$substance}; ".mb_strtolower(MedicalAssessment::WITHDRAWAL_RISK[$risk]).'.',
            'withdrawal_risk' => $risk,
        ]);

        // Consulta de seguimiento a la semana para quienes siguen en tratamiento.
        $followUp = $resident->admission_date->addDays(7);
        if ($resident->status === 'tratamiento' && $followUp->lt(CarbonImmutable::today())) {
            $session = ClinicalSession::create([
                'resident_id' => $resident->id, 'type' => 'consulta_medica', 'therapist_id' => $luis?->id, 'recorded_by' => $luis?->id,
                'session_date' => $followUp->toDateString(), 'session_time' => '11:00', 'duration_minutes' => 20,
                'attendance' => 'asistio', 'evolution' => 'favorable',
                'note' => 'Mejoría del patrón de sueño. Sin datos de abstinencia. Se mantiene tratamiento y vigilancia.',
            ]);
            $session->assessment()->create([
                'resident_id' => $resident->id,
                ...$vitals(1),
                'chief_complaint' => 'Seguimiento semanal.',
                'physical_exam' => 'Sin temblor. Buen estado general.',
                'diagnosis' => "Trastorno por consumo de {$substance} en remisión temprana, sin abstinencia.",
                'withdrawal_risk' => 'sin_datos',
            ]);
        }
    }

    private function sessions(Resident $resident, ?User $mariana, ?User $jorge, ?User $luis, CarbonImmutable $today, int $i): void
    {
        $start = $resident->admission_date;
        $end = $resident->discharge_date ?? $today->subDay();

        $assessment = ClinicalSession::create([
            'resident_id' => $resident->id, 'type' => 'valoracion_medica', 'therapist_id' => $luis?->id, 'recorded_by' => $luis?->id,
            'session_date' => $start->toDateString(), 'session_time' => '12:00', 'duration_minutes' => 40,
            'attendance' => 'asistio', 'evolution' => 'estable', 'note' => self::NOTES[6],
        ]);
        $this->medical($resident, $assessment, $luis, $i);

        // Últimas ~3 semanas: individual con su terapeuta y grupal con Jorge Ramos.
        $from = $end->subDays(20)->max($start->addDay());
        $k = 0;
        for ($d = $from; $d->lte($end); $d = $d->addDays(2 + ($k % 2))) {
            $individual = $k % 2 === 0;
            $therapist = $individual ? ($resident->therapist_id === $jorge?->id ? $jorge : $mariana) : $jorge;
            ClinicalSession::create([
                'resident_id' => $resident->id,
                'type' => $individual ? 'individual' : 'grupal',
                'therapist_id' => $therapist?->id,
                'recorded_by' => $therapist?->id,
                'session_date' => $d->toDateString(),
                'session_time' => $individual ? '09:00' : '10:30',
                'duration_minutes' => $individual ? 50 : 90,
                'attendance' => ($k + $i) % 9 === 4 ? 'falto' : 'asistio',
                'evolution' => ['favorable', 'estable', 'favorable', 'requiere_atencion'][($k + $i) % 4],
                'note' => self::NOTES[($k + $i) % count(self::NOTES)],
                'agreements' => self::AGREEMENTS[($k + $i) % count(self::AGREEMENTS)],
            ]);
            $k++;
        }
    }

    /** @param list<Resident> $residents */
    private function agenda(array $residents, ?User $mariana, ?User $jorge, ?User $luis, CarbonImmutable $today): void
    {
        $active = array_values(array_filter($residents, fn (Resident $r) => $r->isActive()));

        // Agenda de hoy: [residente, tipo, terapeuta, hora, estatus]
        $plan = [
            [$active[7], 'individual', $mariana, '09:00', 'realizada'],
            [$active[4], 'grupal', $jorge, '10:30', 'realizada'],
            [$active[15], 'valoracion_medica', $luis, '12:00', 'realizada'],
            [$active[16], 'valoracion_medica', $luis, '13:00', 'pendiente'],
            [$active[3], 'familiar', $mariana, '16:00', 'pendiente'],
            [$active[8], 'individual', $mariana, '17:00', 'pendiente'],
            [$active[17], 'valoracion_medica', $luis, '17:30', 'pendiente'],
            [$active[1], 'individual', $mariana, '18:00', 'pendiente'],
            [$active[5], 'individual', $jorge, '18:30', 'pendiente'],
        ];

        foreach ($plan as $n => [$resident, $type, $therapist, $time, $status]) {
            $sessionId = null;
            if ($status === 'realizada') {
                $sessionId = ClinicalSession::create([
                    'resident_id' => $resident->id, 'type' => $type, 'therapist_id' => $therapist?->id, 'recorded_by' => $therapist?->id,
                    'session_date' => $today->toDateString(), 'session_time' => $time, 'duration_minutes' => 50,
                    'attendance' => 'asistio', 'evolution' => 'favorable', 'note' => self::NOTES[$n % count(self::NOTES)],
                ])->id;
            }
            ResidentAppointment::create([
                'resident_id' => $resident->id, 'type' => $type, 'therapist_id' => $therapist?->id,
                'scheduled_at' => $today->setTimeFromTimeString($time), 'status' => $status, 'clinical_session_id' => $sessionId,
            ]);
        }

        // Próximas sesiones del resto de la semana.
        foreach ($active as $n => $resident) {
            $therapist = $resident->therapist_id === $jorge?->id ? $jorge : ($resident->therapist_id === $luis?->id ? $luis : $mariana);
            ResidentAppointment::create([
                'resident_id' => $resident->id,
                'type' => $resident->status === 'valoracion' ? 'valoracion_medica' : 'individual',
                'therapist_id' => $therapist?->id,
                'scheduled_at' => $today->addDays(1 + $n % 5)->setTime(9 + $n % 8, $n % 2 ? 30 : 0),
                'status' => 'pendiente',
            ]);
        }
    }

    /** @param list<Resident> $residents */
    private function medication(array $residents, ?User $luis, CarbonImmutable $today): void
    {
        $active = array_values(array_filter($residents, fn (Resident $r) => $r->isActive()));

        $catalog = [
            ['Naltrexona', '50 mg, 1 tableta', ['08:00'], 'Tomar con alimentos.'],
            ['Complejo B', '1 tableta', ['08:00'], null],
            ['Ácido fólico', '5 mg, 1 tableta', ['14:00'], null],
            ['Tiamina', '100 mg, 1 tableta', ['08:00', '20:00'], 'Durante la desintoxicación.'],
            ['Sertralina', '50 mg, 1 tableta', ['08:00'], 'Vigilar efectos adversos la primera semana.'],
            ['Melatonina', '3 mg, 1 tableta', ['22:00'], 'Solo si hay insomnio.'],
        ];

        $assign = [0 => [0, 1, 2], 1 => [4], 3 => [1, 2], 5 => [0], 9 => [1], 12 => [4, 5], 15 => [3, 1], 16 => [3], 17 => [3, 2]];

        foreach ($assign as $idx => $meds) {
            $resident = $active[$idx] ?? null;
            if (! $resident) {
                continue;
            }
            foreach ($meds as $m) {
                [$name, $dose, $schedule, $instructions] = $catalog[$m];
                $p = Prescription::create([
                    'resident_id' => $resident->id, 'prescribed_by' => $luis?->id, 'medication' => $name, 'dose' => $dose,
                    'schedule' => $schedule, 'start_date' => $resident->admission_date->addDay()->toDateString(),
                    'instructions' => $instructions, 'active' => true,
                ]);

                // La toma de las 08:00 de hoy ya se registró.
                foreach ($schedule as $time) {
                    if ($time === '08:00') {
                        MedicationAdministration::create([
                            'prescription_id' => $p->id, 'resident_id' => $resident->id, 'date' => $today->toDateString(),
                            'scheduled_time' => $time, 'status' => 'administrado', 'administered_by' => $luis?->id,
                            'administered_at' => $today->setTime(8, 10),
                        ]);
                    }
                }
            }
        }
    }
}
