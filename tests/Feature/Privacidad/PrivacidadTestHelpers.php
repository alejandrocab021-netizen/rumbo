<?php

namespace Tests\Feature\Privacidad;

use App\Models\ArcoRequest;
use App\Models\Consent;
use App\Models\PrivacyNotice;
use App\Models\Resident;
use App\Support\Folio;

/** Ayudantes para crear datos del módulo en el centro activo. */
trait PrivacidadTestHelpers
{
    protected function giveConsents(Resident $resident, array $types = Consent::REQUIRED, bool $revoked = false): void
    {
        foreach ($types as $type) {
            Consent::create([
                'resident_id' => $resident->id,
                'type' => $type,
                'granted' => true,
                'granted_at' => now(),
                'revoked_at' => $revoked ? now() : null,
            ]);
        }
    }

    /** @param array<string, mixed> $attributes */
    protected function makeArco(array $attributes = []): ArcoRequest
    {
        return ArcoRequest::create($attributes + [
            'folio' => Folio::format('arco', 'A-'),
            'right' => 'access',
            'holder_type' => 'other',
            'holder_name' => 'María López',
            'channel' => 'in_person',
            'received_on' => now()->toDateString(),
            'description' => 'Solicita copia de sus datos.',
            'identity_verified' => true,
            'status' => 'received',
        ]);
    }

    protected function makeNotice(string $version = '2026-1', string $status = 'published'): PrivacyNotice
    {
        return PrivacyNotice::create([
            'version' => $version,
            'content' => "# Aviso\n\nResponsable: {{razon_social}}. Correo: {{correo_privacidad}}.",
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);
    }
}
