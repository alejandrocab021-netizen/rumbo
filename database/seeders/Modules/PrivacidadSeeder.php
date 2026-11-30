<?php

namespace Database\Seeders\Modules;

use App\Models\ArcoRequest;
use App\Models\Consent;
use App\Models\PrivacyNotice;
use App\Models\PrivacySetting;
use App\Models\Resident;
use App\Models\User;
use App\Privacy\ArcoDeadline;
use App\Support\Folio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Datos de ejemplo de Privacidad para el centro demo (se ejecuta con el centro activo):
 * aviso 2026-1 publicado, 3 solicitudes ARCO y consentimientos de los residentes existentes.
 */
class PrivacidadSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@rumbo.test')->first();
        $therapist = User::where('email', 'terapeuta@rumbo.test')->first();

        $notice = PrivacyNotice::query()->where('version', '2026-1')->first()
            ?? PrivacyNotice::create([
                'version' => '2026-1',
                'content' => PrivacyNotice::template(),
                'status' => 'published',
                'published_at' => CarbonImmutable::parse('2026-10-12 10:00:00'),
                'created_by' => $admin?->id,
                'published_by' => $admin?->id,
            ]);

        PrivacySetting::query()->firstOrCreate([], [
            'processor_contract_signed' => false,
            'legal_review_done' => false,
            'updated_by' => $admin?->id,
        ]);

        // Los seeders corren en orden alfabético: si el de Residentes existe y aún no corrió,
        // se ejecuta antes (es idempotente) para ligar las solicitudes ARCO a residentes reales.
        $residentsSeeder = 'Database\\Seeders\\Modules\\ResidentesSeeder';
        if (! Resident::query()->exists() && class_exists($residentsSeeder)) {
            $this->call($residentsSeeder);
        }

        $residents = Resident::query()->orderBy('folio')->get();

        $this->seedConsents($residents, $notice, $admin);

        if (ArcoRequest::query()->exists()) {
            return;
        }

        $today = CarbonImmutable::today();
        $pick = fn (int $i) => $residents->get($i);

        // 1) Acceso al expediente, en proceso y por vencer en 2 días.
        $r1 = $pick(0);
        $this->arco([
            'right' => 'access',
            'received_on' => $this->receivedForDue($today->addDays(2)),
            'status' => 'in_process',
            'channel' => 'in_person',
            'description' => 'Solicita copia de su expediente clínico y de las notas de valoración de ingreso.',
            'assigned_to' => $admin?->id,
        ], $r1, 'Luis Alberto Mendoza');

        // 2) Rectificación de domicilio, recibida recientemente.
        $r2 = $pick(1);
        $this->arco([
            'right' => 'rectification',
            'received_on' => $today->subDays(3),
            'status' => 'received',
            'channel' => 'privacy_email',
            'description' => 'Pide corregir su domicilio registrado; adjunta comprobante de domicilio reciente.',
            'assigned_to' => $therapist?->id ?? $admin?->id,
        ], $r2, 'Rosa Salazar Pérez');

        // 3) Revocación de finalidades voluntarias, atendida.
        $r3 = $pick(2);
        $attended = $this->arco([
            'right' => 'revocation',
            'received_on' => $today->subDays(30),
            'status' => 'attended',
            'channel' => 'legal_representative',
            'description' => 'Revoca el consentimiento para recibir invitaciones a actividades y eventos del centro.',
            'response' => 'Se dejó de usar su información para finalidades voluntarias. Se le notificó por escrito.',
            'responded_on' => $today->subDays(22),
            'assigned_to' => $admin?->id,
        ], $r3, 'Patricia Gómez Ruiz');

        if ($r3) {
            $now = CarbonImmutable::now()->subDays(22);
            Consent::query()->where('resident_id', $r3->id)->where('type', 'voluntary_purposes')
                ->whereNull('revoked_at')->update(['revoked_at' => $now]);
            $attended->update(['revoked_consent_type' => 'voluntary_purposes', 'consent_revoked_at' => $now]);
        }
    }

    /** @param Collection<int, Resident> $residents */
    private function seedConsents($residents, PrivacyNotice $notice, ?User $admin): void
    {
        foreach ($residents->values() as $i => $resident) {
            if ($resident->consents()->exists()) {
                continue;
            }

            // El último residente queda sin firma completa para mostrar la alerta.
            $complete = $i < $residents->count() - 1;
            $grantedAt = CarbonImmutable::parse($resident->admission_date ?? 'today')->setTime(11, 0);

            foreach (array_keys(Consent::TYPES) as $type) {
                if (! $complete && $type === 'sensitive_data') {
                    continue;
                }

                Consent::create([
                    'resident_id' => $resident->id,
                    'type' => $type,
                    'granted' => $type === 'share_family' ? $i % 3 !== 0 : true,
                    'notice_version' => $notice->version,
                    'granted_at' => $grantedAt,
                    'recorded_by' => $admin?->id,
                ]);
            }
        }
    }

    /** @param array<string, mixed> $data */
    private function arco(array $data, ?Resident $resident, string $fallbackName): ArcoRequest
    {
        return ArcoRequest::create($data + [
            'folio' => Folio::format('arco', 'A-'),
            'holder_type' => $resident ? 'resident' : 'other',
            'resident_id' => $resident?->id,
            'holder_name' => $resident ? null : $fallbackName,
            'identity_verified' => true,
            'created_by' => $data['assigned_to'] ?? null,
        ]);
    }

    /** Fecha de recepción más reciente cuyo plazo vence a más tardar en $due. */
    private function receivedForDue(CarbonImmutable $due): CarbonImmutable
    {
        $date = $due;
        while (ArcoDeadline::for($date)->greaterThan($due)) {
            $date = $date->subDay();
        }

        return $date;
    }
}
