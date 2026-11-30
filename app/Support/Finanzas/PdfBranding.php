<?php

namespace App\Support\Finanzas;

use App\Models\Organization;
use Illuminate\Support\Facades\Storage;

/** Datos del centro para los PDF de Finanzas (logo embebido para que dompdf no haga peticiones). */
class PdfBranding
{
    /** @return array<string, mixed> */
    public static function for(Organization $org): array
    {
        return [
            'name' => $org->legal_name ?: $org->name,
            'short_name' => $org->displayName(),
            'rfc' => $org->rfc,
            'address' => collect([$org->address, $org->city, $org->state])->filter()->implode(', '),
            'phone' => $org->phone,
            'email' => $org->email,
            'color' => $org->primary_color ?: '#1F5F5B',
            'logo' => self::logoDataUri($org),
        ];
    }

    public static function logoDataUri(Organization $org): ?string
    {
        if (! $org->logo_path || ! Storage::disk('public')->exists($org->logo_path)) {
            return null;
        }

        $ext = strtolower(pathinfo($org->logo_path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            default => null,
        };

        return $mime ? 'data:'.$mime.';base64,'.base64_encode((string) Storage::disk('public')->get($org->logo_path)) : null;
    }
}
