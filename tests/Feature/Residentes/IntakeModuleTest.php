<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\AdmissionRequirement;
use App\Models\FinancialMovement;
use App\Models\Resident;
use App\Models\ResidentAppointment;
use App\Models\ResidentCharge;
use App\Models\ResidentOuting;
use App\Models\ResidentPhoto;
use App\Models\ToxicologyTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Módulo de ingreso: requisitos, fotos, familiares, seguimientos médicos, toxicológico, asuntos externos, cargos y avisos. */
class IntakeModuleTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    private User $admin;

    private User $doctor;

    private User $therapist;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->admin = $this->actingAsMember(Role::Admin);
        $org = current_organization();
        $this->doctor = $this->staffMember($org, Role::Medico, 'Luis Herrera');
        $this->therapist = $this->staffMember($org, Role::Terapeuta, 'Mariana Torres');
    }

    /** @return array<string, mixed> */
    private function admission(array $overrides = []): array
    {
        return [
            'first_name' => 'Luis',
            'last_name' => 'Arriaga Torres',
            'admission_type' => 'voluntario',
            'admission_date' => now()->toDateString(),
            'status' => 'valoracion',
            'physician_id' => $this->doctor->id,
            'therapist_id' => $this->therapist->id,
            'photo' => UploadedFile::fake()->image('rostro.jpg', 450, 600),
            'medical_date' => now()->addDay()->toDateString(),
            'medical_time' => '10:00',
            'toxicology_date' => now()->toDateString(),
            'consent_privacy' => true,
            'consent_sensitive' => true,
            ...$overrides,
        ];
    }

    private function requirement(string $name): AdmissionRequirement
    {
        AdmissionRequirement::ensureDefaults();

        return AdmissionRequirement::where('name', $name)->firstOrFail();
    }

    public function test_requirements_catalog_starts_with_defaults_and_is_editable_by_administration(): void
    {
        $this->get('/configuracion/requisitos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('configuracion/requisitos')
                ->has('requirements', 4)
                ->where('requirements.0.name', 'Acta de nacimiento')
                ->where('requirements.2.name', 'INE')
                ->where('requirements.2.photos_required', 2));

        $this->post('/configuracion/requisitos', [
            'name' => 'Carta de referencia', 'photos_required' => 1, 'required' => false,
        ])->assertSessionHasNoErrors();
        $this->post('/configuracion/requisitos', ['name' => 'CURP', 'photos_required' => 1])->assertSessionHasErrors('name');

        $ine = $this->requirement('INE');
        $this->put("/configuracion/requisitos/{$ine->id}", [
            'name' => 'INE', 'photos_required' => 2, 'required' => true, 'active' => false,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($ine->fresh()->active);
        $this->assertSame(5, AdmissionRequirement::count());

        $this->actingAs($this->doctor);
        $this->get('/configuracion/requisitos')->assertForbidden();
    }

    public function test_admission_saves_requirements_photos_family_and_schedules_assessment_and_toxicology(): void
    {
        $ine = $this->requirement('INE');
        $acta = $this->requirement('Acta de nacimiento');
        $curp = $this->requirement('CURP');

        $this->post('/residentes', $this->admission([
            'family' => [
                ['name' => 'Elena Arriaga', 'relationship' => 'Hermana', 'phone' => '984 333 4444'],
                ['name' => 'José Arriaga', 'relationship' => 'Padre'],
            ],
            'share_family' => true,
            'photos' => [
                'perfil_izquierdo' => UploadedFile::fake()->image('izq.jpg'),
                'senas' => [UploadedFile::fake()->image('tatuaje1.jpg'), UploadedFile::fake()->image('tatuaje2.jpg')],
            ],
            'photos_description' => 'Tatuaje en el brazo derecho',
            'requirements' => [
                $ine->id => ['photos' => [UploadedFile::fake()->image('ine-frente.jpg'), UploadedFile::fake()->image('ine-reverso.jpg')]],
                $acta->id => ['photos' => [UploadedFile::fake()->create('acta.pdf', 50, 'application/pdf')]],
                $curp->id => ['status' => 'no_aplica'],
            ],
        ]))->assertSessionHasNoErrors();

        $resident = Resident::firstOrFail();

        $this->assertSame(['Elena Arriaga', 'José Arriaga'], $resident->familyMembers->pluck('name')->all());

        $statuses = $resident->requirements()->pluck('status', 'name')->all();
        $this->assertSame('entregado', $statuses['INE']);
        $this->assertSame('entregado', $statuses['Acta de nacimiento']);
        $this->assertSame('no_aplica', $statuses['CURP']);
        $this->assertSame('pendiente', $statuses['Comprobante de domicilio']);
        $this->assertSame(3, ResidentPhoto::where('kind', 'requisito')->count());

        $this->assertSame(['perfil_izquierdo', 'rostro', 'senas', 'senas'], $resident->photos()->where('kind', 'ingreso')->orderBy('slot')->pluck('slot')->all());
        $this->assertSame($resident->photo_path, $resident->photos()->where('slot', 'rostro')->value('path'));

        $appointment = ResidentAppointment::where('resident_id', $resident->id)->firstOrFail();
        $this->assertSame('valoracion_medica', $appointment->type);
        $this->assertSame('inicial', $appointment->sequence);
        $this->assertSame($this->doctor->id, $appointment->therapist_id);
        $this->assertSame(now()->addDay()->toDateString().' 10:00', $appointment->scheduled_at->format('Y-m-d H:i'));

        $test = ToxicologyTest::where('resident_id', $resident->id)->firstOrFail();
        $this->assertSame('pendiente', $test->status);
        $this->assertSame(now()->toDateString(), $test->scheduled_date->toDateString());

        // El expediente muestra la página de ingreso con las fotos y el requisito pendiente.
        $this->get("/residentes/{$resident->id}/ingreso")->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('residentes/ingreso')
                ->has('requirements', 4)
                ->has('photos', 4)
                ->has('resident.family', 2));
    }

    public function test_admission_rules_for_face_photo_family_limit_and_sharing(): void
    {
        $this->post('/residentes', $this->admission(['photo' => null]))->assertSessionHasErrors('photo');

        $four = array_fill(0, 4, ['name' => 'Familiar']);
        $this->post('/residentes', $this->admission(['family' => $four]))->assertSessionHasErrors('family');

        $this->post('/residentes', $this->admission(['share_family' => true]))->assertSessionHasErrors('share_family');

        $this->post('/residentes', $this->admission(['medical_date' => '']))->assertSessionHasErrors('medical_date');

        $this->assertSame(0, Resident::count());

        // Sin familiares y con requisitos pendientes, el ingreso sí se guarda.
        $this->post('/residentes', $this->admission())->assertSessionHasNoErrors();
        $this->assertSame(4, Resident::firstOrFail()->requirements()->where('status', 'pendiente')->count());
    }

    public function test_reception_only_captures_admissions(): void
    {
        $reception = $this->staffMember(current_organization(), Role::Recepcion, 'Rosa Medina');
        $this->actingAs($reception);

        $this->get('/residentes/nuevo')->assertOk();
        $this->post('/residentes', $this->admission())->assertRedirect('/residentes/nuevo');

        $resident = Resident::firstOrFail();
        $this->get('/residentes')->assertForbidden();
        $this->get("/residentes/{$resident->id}")->assertForbidden();
        $this->get("/residentes/{$resident->id}/ingreso")->assertForbidden();
        $this->get('/finanzas')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('sections', fn ($sections) => collect($sections)->pluck('key')->all() === ['recepcion']));
    }

    public function test_assessment_schedules_follow_up_in_a_month_then_fifteen_days_and_charges_the_family(): void
    {
        current_organization()->update(['price_medical_assessment' => 500, 'price_medical_followup' => 350]);
        $resident = $this->resident(['physician_id' => $this->doctor->id, 'therapist_id' => $this->therapist->id]);
        ResidentAppointment::create([
            'resident_id' => $resident->id, 'type' => 'valoracion_medica', 'therapist_id' => $this->doctor->id,
            'scheduled_at' => now()->setTime(10, 0), 'status' => 'pendiente', 'sequence' => 'inicial',
        ]);

        $this->actingAs($this->doctor);
        $this->post("/residentes/{$resident->id}/sesiones", $this->consultation(['type' => 'valoracion_medica']))->assertRedirect("/residentes/{$resident->id}?tab=sesiones");

        $this->assertSame('realizada', ResidentAppointment::where('sequence', 'inicial')->value('status'));
        $month = ResidentAppointment::where('sequence', 'mes')->firstOrFail();
        $this->assertSame('consulta_medica', $month->type);
        $this->assertSame(now()->addMonthNoOverflow()->toDateString(), $month->scheduled_at->toDateString());

        $charge = ResidentCharge::firstOrFail();
        $this->assertSame('valoracion_medica', $charge->kind);
        $this->assertSame('500.00', $charge->amount);

        // Un mes después, la consulta atiende la cita del mes y programa la de 15 días.
        $this->travel(1)->months();
        $this->useOrganization(current_organization());
        $this->post("/residentes/{$resident->id}/sesiones", $this->consultation())->assertRedirect("/residentes/{$resident->id}?tab=sesiones");
        $this->assertSame('realizada', $month->fresh()->status);
        $fifteen = ResidentAppointment::where('sequence', 'quincena')->firstOrFail();
        $this->assertSame(now()->addDays(15)->toDateString(), $fifteen->scheduled_at->toDateString());
        $this->assertSame('350.00', ResidentCharge::latest('id')->value('amount'));

        // Después de los 15 días ya no se programan más solos.
        $this->travel(15)->days();
        $this->useOrganization(current_organization());
        $this->post("/residentes/{$resident->id}/sesiones", $this->consultation())->assertRedirect("/residentes/{$resident->id}?tab=sesiones");
        $this->assertSame('realizada', $fifteen->fresh()->status);
        $this->assertSame(0, ResidentAppointment::where('status', 'pendiente')->count());

        // El médico decide si hay otro seguimiento.
        $this->post("/residentes/{$resident->id}/ingreso/citas", [
            'type' => 'consulta_medica', 'date' => now()->addDays(20)->toDateString(), 'time' => '11:00',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, ResidentAppointment::where('status', 'pendiente')->count());
    }

    public function test_payment_by_deposit_requires_voucher_and_every_payment_issues_a_receipt(): void
    {
        $resident = $this->resident();
        $deposit = ResidentCharge::create([
            'resident_id' => $resident->id, 'kind' => 'consulta_medica', 'concept' => 'Consulta médica', 'amount' => 350,
            'status' => 'pendiente', 'charged_at' => now()->toDateString(),
        ]);
        $cash = $deposit->replicate();
        $cash->save();

        $url = "/residentes/{$resident->id}/ingreso/cargos";
        $this->post("{$url}/{$deposit->id}/pago", [
            'method' => 'deposito', 'date' => now()->toDateString(), 'payer' => 'Elena Arriaga',
        ])->assertSessionHasErrors('voucher');

        $this->post("{$url}/{$deposit->id}/pago", [
            'method' => 'deposito', 'date' => now()->toDateString(), 'payer' => 'Elena Arriaga', 'reference' => 'ABC123',
            'voucher' => UploadedFile::fake()->image('comprobante.jpg'),
        ])->assertSessionHasNoErrors();

        $this->post("{$url}/{$cash->id}/pago", [
            'method' => 'efectivo', 'date' => now()->toDateString(), 'payer' => 'Elena Arriaga',
        ])->assertSessionHasNoErrors();

        $deposit->refresh();
        $this->assertSame('pagado', $deposit->status);
        $this->assertSame('deposito', $deposit->payment_method);
        $movement = FinancialMovement::findOrFail($deposit->financial_movement_id);
        $this->assertSame('servicios_medicos', $movement->category);
        $this->assertSame($resident->id, $movement->resident_id);
        $this->assertNotNull($movement->receipt_id);
        Storage::disk('local')->assertExists((string) $movement->attachment_path);

        $cashMovement = FinancialMovement::findOrFail($cash->fresh()->financial_movement_id);
        $this->assertNotNull($cashMovement->receipt_id);
        $this->assertNull($cashMovement->attachment_path);
        $this->assertSame(2, DB::table('receipts')->count());

        // Ya pagado no se vuelve a cobrar; Recepción y el terapeuta no registran pagos.
        $this->post("{$url}/{$cash->id}/pago", ['method' => 'efectivo', 'date' => now()->toDateString(), 'payer' => 'X'])->assertNotFound();
        $this->actingAs($this->therapist);
        $this->post("{$url}/{$cash->id}/pago", ['method' => 'efectivo', 'date' => now()->toDateString(), 'payer' => 'X'])->assertForbidden();
    }

    public function test_toxicology_result_is_encrypted_and_generates_a_charge(): void
    {
        current_organization()->update(['price_toxicology' => 400]);
        $resident = $this->resident(['physician_id' => $this->doctor->id]);
        $test = ToxicologyTest::create(['resident_id' => $resident->id, 'scheduled_date' => now()->toDateString(), 'status' => 'pendiente']);

        $this->actingAs($this->doctor);
        $url = "/residentes/{$resident->id}/ingreso/toxicologicos/{$test->id}/resultado";
        $this->post($url, ['result' => 'positivo', 'performed_at' => now()->toDateString()])->assertSessionHasErrors('substances');
        $this->post($url, [
            'result' => 'positivo', 'performed_at' => now()->toDateString(), 'substances' => ['Cannabis'], 'notes' => 'Muestra de orina',
        ])->assertSessionHasNoErrors();

        $test->refresh();
        $this->assertSame('realizado', $test->status);
        $this->assertSame(['Cannabis'], $test->substances);
        $this->assertStringNotContainsString('Cannabis', (string) DB::table('toxicology_tests')->where('id', $test->id)->value('substances'));
        $this->assertSame('400.00', ResidentCharge::where('toxicology_test_id', $test->id)->value('amount'));

        // Solo se repite si el médico lo solicita.
        $this->post("/residentes/{$resident->id}/ingreso/toxicologicos", ['scheduled_date' => now()->addWeek()->toDateString()])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, ToxicologyTest::count());

        $this->actingAs($this->therapist);
        $this->post("/residentes/{$resident->id}/ingreso/toxicologicos", ['scheduled_date' => now()->toDateString()])->assertForbidden();
    }

    public function test_outings_are_scheduled_and_tracked(): void
    {
        $resident = $this->resident(['therapist_id' => $this->therapist->id]);
        $url = "/residentes/{$resident->id}/ingreso/asuntos";

        $this->post($url, [
            'type' => 'juzgado', 'date' => now()->addDays(2)->toDateString(), 'time' => '10:00',
            'place' => 'Juzgado familiar', 'notice_days' => 2, 'return_date' => now()->addDays(2)->toDateString(), 'return_time' => '14:00',
        ])->assertSessionHasNoErrors();
        $outing = ResidentOuting::firstOrFail();
        $this->assertSame(2, $outing->notice_days);

        $this->post("{$url}/{$outing->id}/estado", ['action' => 'salida'])->assertSessionHasNoErrors();
        $this->assertSame('fuera', $outing->fresh()->status);
        $this->post("{$url}/{$outing->id}/estado", ['action' => 'regreso'])->assertSessionHasNoErrors();
        $this->assertSame('realizado', $outing->fresh()->status);
        $this->post("{$url}/{$outing->id}/estado", ['action' => 'cancelar'])->assertSessionHasErrors('action');

        $this->actingAs($this->therapist);
        $this->post($url, ['type' => 'otro', 'date' => now()->toDateString(), 'time' => '10:00', 'notice_days' => 1])->assertForbidden();
    }

    public function test_alerts_panel_shows_each_role_what_it_needs(): void
    {
        current_organization()->update(['price_medical_assessment' => 500]);
        $otherTherapist = $this->staffMember(current_organization(), Role::Terapeuta, 'Jorge Ramos');
        $administrative = $this->staffMember(current_organization(), Role::Administrativo, 'Ana Gómez');

        $resident = $this->resident([
            'physician_id' => $this->doctor->id, 'therapist_id' => $this->therapist->id,
            'planned_discharge_date' => now()->addDays(4)->toDateString(),
        ]);
        ResidentAppointment::create([
            'resident_id' => $resident->id, 'type' => 'consulta_medica', 'therapist_id' => $this->doctor->id,
            'scheduled_at' => now()->addDay()->setTime(9, 0), 'status' => 'pendiente', 'sequence' => 'mes',
        ]);
        ToxicologyTest::create(['resident_id' => $resident->id, 'scheduled_date' => now()->toDateString(), 'status' => 'pendiente']);
        ResidentOuting::create([
            'resident_id' => $resident->id, 'type' => 'tramite', 'scheduled_at' => now()->addDays(2)->setTime(9, 0),
            'notice_days' => 1, 'status' => 'pendiente',
        ]);
        ResidentOuting::create([
            'resident_id' => $resident->id, 'type' => 'juzgado', 'scheduled_at' => now()->addDays(2)->setTime(11, 0),
            'notice_days' => 2, 'status' => 'pendiente',
        ]);
        ResidentCharge::create([
            'resident_id' => $resident->id, 'kind' => 'consulta_medica', 'concept' => 'Consulta', 'amount' => 350,
            'status' => 'pendiente', 'charged_at' => now()->toDateString(),
        ]);
        $this->requirement('INE');
        $resident->requirements()->create([
            'admission_requirement_id' => $this->requirement('INE')->id, 'name' => 'INE', 'status' => 'pendiente',
        ]);

        $keys = function (User $user): array {
            $this->actingAs($user);
            $sections = collect($this->get('/dashboard')->viewData('page')['props']['sections']);
            $avisos = $sections->firstWhere('key', 'avisos');

            return $avisos ? collect($avisos['data']['items'])->pluck('category')->sort()->values()->all() : [];
        };

        $this->assertSame(['Médico', 'Toxicológico'], $keys($this->doctor));
        // El trámite avisa 1 día antes (aún no); la audiencia, 2 días antes (ya).
        $this->assertSame(['Asunto externo', 'Salida programada'], $keys($this->therapist));
        $this->assertSame([], $keys($otherTherapist));
        $this->assertSame(['Documentación', 'Pago'], $keys($administrative));
        $this->assertCount(6, $keys($this->admin));
    }

    /** @return array<string, mixed> */
    private function consultation(array $overrides = []): array
    {
        return [
            'type' => 'consulta_medica',
            'therapist_id' => $this->doctor->id,
            'session_date' => now()->toDateString(),
            'session_time' => '10:00',
            'attendance' => 'asistio',
            'note' => 'Evolución favorable.',
            'systolic' => 120,
            'diastolic' => 80,
            'heart_rate' => 72,
            'temperature' => 36.6,
            'oxygen_saturation' => 98,
            'diagnosis' => 'Abstinencia leve',
            'withdrawal_risk' => 'leve',
            ...$overrides,
        ];
    }
}
