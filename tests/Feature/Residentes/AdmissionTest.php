<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\Resident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdmissionTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'first_name' => 'Luis',
            'last_name' => 'Arriaga Torres',
            'birth_date' => '1992-04-10',
            'sex' => 'M',
            'phone' => '984 111 2222',
            'address' => [
                'neighborhood' => 'Centro', 'postal_code' => '97000', 'street' => 'Calle 10', 'cross_streets' => '21 y 23',
                'block' => '4', 'lot' => '7', 'exterior_number' => '45', 'interior_number' => '',
            ],
            'admission_type' => 'voluntario',
            'admission_date' => now()->toDateString(),
            'status' => 'valoracion',
            'primary_substance' => 'Alcohol',
            'monthly_fee' => 2500,
            'admission_reason' => 'Consumo diario con deterioro familiar.',
            'family' => [['name' => 'Elena Arriaga', 'relationship' => 'Hermana', 'phone' => '984 333 4444']],
            'photo' => UploadedFile::fake()->image('rostro.jpg', 450, 600),
            'medical_date' => now()->addDay()->toDateString(),
            'medical_time' => '10:00',
            'toxicology_date' => now()->toDateString(),
            'consent_privacy' => true,
            'consent_sensitive' => true,
            'purposes' => ['family_followup' => true, 'events' => true, 'statistics' => true, 'donations' => false],
            'share_family' => true,
            ...$overrides,
        ];
    }

    public function test_admission_creates_resident_consents_and_audit(): void
    {
        Storage::fake('local');
        $admin = $this->actingAsMember(Role::Administrativo);
        $org = current_organization();
        $therapist = $this->staffMember($org, Role::Terapeuta, 'Mariana Torres');
        $doctor = $this->staffMember($org, Role::Medico, 'Luis Herrera');
        $bed = $this->bed('Área de hombres', '7');

        $this->get('/residentes/nuevo')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('residentes/create')
                ->has('beds', 1)
                ->has('therapists', 2)
                ->has('physicians', 1)
                ->where('noticeVersion', '2026-1'));

        $response = $this->post('/residentes', $this->payload([
            'bed_id' => $bed->id,
            'therapist_id' => $therapist->id,
            'physician_id' => $doctor->id,
            'signature' => UploadedFile::fake()->image('firma.png'),
        ]));

        $resident = Resident::firstOrFail();
        $response->assertRedirect("/residentes/{$resident->id}");

        $this->assertSame('R-001', $resident->folio);
        $this->assertSame($bed->id, $resident->bed_id);
        $this->assertSame($bed->residence_area_id, $resident->residence_area_id);
        // Salida programada: 6 meses después del ingreso.
        $this->assertSame(now()->addMonths(6)->toDateString(), $resident->planned_discharge_date?->toDateString());
        $this->assertContains($resident->program_weeks, [26, 27]);
        $this->assertSame('Alcohol', $resident->primary_substance);

        // Sustancia y motivo se guardan cifrados.
        $raw = DB::table('residents')->where('id', $resident->id)->first();
        $this->assertNotSame('Alcohol', $raw->primary_substance);
        $this->assertStringNotContainsString('deterioro', $raw->admission_reason);

        $consents = Consent::where('resident_id', $resident->id)->get()->keyBy('type');
        $this->assertCount(4, $consents);
        $this->assertTrue($consents['privacy_notice']->granted);
        $this->assertSame('2026-1', $consents['privacy_notice']->notice_version);
        $this->assertTrue($consents['sensitive_data']->granted);
        $this->assertTrue($consents['voluntary_purposes']->granted);
        $this->assertFalse($consents['voluntary_purposes']->details['purposes']['donations']);
        $this->assertTrue($consents['share_family']->granted);
        $this->assertNotNull($consents['sensitive_data']->signature_path);
        Storage::disk('local')->assertExists($consents['sensitive_data']->signature_path);

        $this->assertTrue(AuditLog::where('action', 'created')->where('subject_id', $resident->id)->exists());

        // La firma solo se sirve con permiso.
        $this->get("/residentes/{$resident->id}/consentimientos/{$consents['sensitive_data']->id}/firma")->assertOk();
        $this->actingAs($therapist);
        $this->get("/residentes/{$resident->id}/consentimientos/{$consents['sensitive_data']->id}/firma")->assertForbidden();
    }

    public function test_admission_stores_contact_data_photo_and_drawn_signature_privately(): void
    {
        Storage::fake('local');
        $this->actingAsMember(Role::Admin);
        $volunteer = $this->staffMember(current_organization(), Role::Voluntario);

        $this->post('/residentes', $this->payload([
            'email' => 'luis@example.com',
            'curp' => ' aitl920410hqrrrs09 ',
            'photo' => UploadedFile::fake()->image('foto.jpg', 600, 600),
            'signature' => UploadedFile::fake()->image('firma.png', 600, 160),
        ]))->assertSessionHasNoErrors();

        $resident = Resident::firstOrFail();
        $this->assertSame('AITL920410HQRRRS09', $resident->curp);
        $this->assertSame('luis@example.com', $resident->email);
        $this->assertSame('Calle 10 #45, entre 21 y 23, Mz. 4, Lt. 7, Col. Centro, C.P. 97000', $resident->address);
        $this->assertSame('97000', $resident->address_parts['postal_code']);
        $this->assertArrayNotHasKey('interior_number', $resident->address_parts);
        Storage::disk('local')->assertExists($resident->photo_path);
        $this->assertStringStartsWith("residentes/{$resident->organization_id}/{$resident->id}/", $resident->photo_path);

        // CURP y correo se guardan cifrados.
        $raw = DB::table('residents')->where('id', $resident->id)->first();
        $this->assertStringNotContainsString('AITL', $raw->curp);
        $this->assertStringNotContainsString('luis@', $raw->email);
        $this->assertStringNotContainsString('97000', $raw->address_parts);

        $audit = AuditLog::where('action', 'created')->where('subject_id', $resident->id)->firstOrFail();
        $this->assertTrue($audit->properties['fotografia']);
        $this->assertTrue($audit->properties['firma']);

        $this->get("/residentes/{$resident->id}")->assertInertia(fn (Assert $page) => $page
            ->where('resident.curp', 'AITL920410HQRRRS09')
            ->where('resident.email', 'luis@example.com')
            ->where('resident.has_photo', true));
        $this->get("/residentes/{$resident->id}/foto")->assertOk();
        $this->get("/residentes/{$resident->id}/ficha")->assertOk();

        // Sin acceso al expediente no hay foto; otro centro ni siquiera lo encuentra.
        $this->actingAs($volunteer);
        $this->get("/residentes/{$resident->id}/foto")->assertForbidden();
        $this->actingAsMember(Role::Admin);
        $this->get("/residentes/{$resident->id}/foto")->assertNotFound();
    }

    public function test_contact_fields_are_validated(): void
    {
        $this->actingAsMember(Role::Admin);

        $this->post('/residentes', $this->payload([
            'curp' => 'AITL921310HQRRRS09',
            'email' => 'no-es-correo',
            'phone' => 'llamar mañana',
            'address' => ['postal_code' => '9700', 'pais' => 'MX'],
            'photo' => UploadedFile::fake()->create('foto.pdf', 10, 'application/pdf'),
        ]))->assertSessionHasErrors(['curp', 'email', 'phone', 'photo', 'address']);

        $this->post('/residentes', $this->payload(['address' => ['postal_code' => '9700']]))
            ->assertSessionHasErrors('address.postal_code');

        $this->assertSame(0, Resident::count());
    }

    public function test_both_required_consents_are_mandatory(): void
    {
        $this->actingAsMember(Role::Admin);

        $this->post('/residentes', $this->payload(['consent_sensitive' => false]))
            ->assertSessionHasErrors('consent_sensitive');

        $this->post('/residentes', $this->payload(['consent_privacy' => false, 'first_name' => '']))
            ->assertSessionHasErrors(['consent_privacy', 'first_name']);

        $this->assertSame(0, Resident::count());
    }

    public function test_occupied_or_foreign_beds_and_staff_are_rejected(): void
    {
        $orgB = $this->org();
        $this->useOrganization($orgB);
        $foreignBed = $this->bed('Ajena', '1');
        $foreignTherapist = $this->staffMember($orgB, Role::Terapeuta);

        $this->actingAsMember(Role::Admin);
        $bed = $this->bed();
        $this->resident(['bed_id' => $bed->id, 'status' => 'tratamiento']);

        $this->post('/residentes', $this->payload(['bed_id' => $bed->id]))->assertSessionHasErrors('bed_id');
        $this->post('/residentes', $this->payload(['bed_id' => $foreignBed->id]))->assertSessionHasErrors('bed_id');
        $this->post('/residentes', $this->payload(['therapist_id' => $foreignTherapist->id]))->assertSessionHasErrors('therapist_id');
        $this->assertSame(1, Resident::count());
    }

    public function test_only_residents_manage_can_admit(): void
    {
        foreach ([Role::Terapeuta, Role::Medico, Role::Consejo, Role::Comite, Role::Voluntario] as $role) {
            $this->actingAsMember($role);
            $this->get('/residentes/nuevo')->assertForbidden();
            $this->post('/residentes', $this->payload())->assertForbidden();
        }

        $this->assertSame(0, Resident::withoutGlobalScopes()->count());
    }
}
