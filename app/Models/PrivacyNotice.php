<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Versión del aviso de privacidad de un centro. El contenido es Markdown con
 * variables ({{nombre}}, {{correo_privacidad}}, ...) que se sustituyen con los
 * datos del centro al mostrarlo. Solo los borradores se editan; al publicar una
 * versión, la anterior queda retirada.
 *
 * @property int $id
 * @property string $version
 * @property string $content
 * @property string $status
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $retired_at
 */
class PrivacyNotice extends Model
{
    use BelongsToOrganization;

    public const STATUSES = [
        'draft' => 'Borrador',
        'published' => 'Vigente',
        'retired' => 'Retirado',
    ];

    /** Variables disponibles en el contenido => descripción. */
    public const VARIABLES = [
        'nombre' => 'Nombre del centro',
        'razon_social' => 'Razón social',
        'domicilio' => 'Domicilio',
        'ciudad' => 'Ciudad',
        'estado' => 'Estado',
        'telefono' => 'Teléfono',
        'responsable_privacidad' => 'Persona o área responsable de datos personales',
        'correo_privacidad' => 'Correo para solicitudes ARCO',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'retired_at' => 'datetime',
        ];
    }

    /** @param Builder<self> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published');
    }

    public static function current(): ?self
    {
        return self::query()->published()->latest('published_at')->first();
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return array<string, string> */
    public static function variablesFor(Organization $org): array
    {
        $pending = fn (string $label) => "[pendiente: {$label}]";

        $address = collect([$org->address, $org->postal_code ? 'C.P. '.$org->postal_code : null])
            ->filter()->implode(', ');

        return [
            'nombre' => $org->name,
            'razon_social' => $org->legal_name ?: $org->name,
            'domicilio' => $address ?: $pending('domicilio'),
            'ciudad' => $org->city ?: $pending('ciudad'),
            'estado' => $org->state ?: $pending('estado'),
            'telefono' => $org->phone ?: $pending('teléfono'),
            'responsable_privacidad' => $org->privacy_officer ?: $pending('responsable de datos personales'),
            'correo_privacidad' => $org->privacy_email ?: ($org->email ?: $pending('correo de privacidad')),
        ];
    }

    /** Contenido con las variables sustituidas (Markdown). */
    public function renderedText(Organization $org): string
    {
        $vars = self::variablesFor($org);

        return (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn ($m) => $vars[$m[1]] ?? $m[0], $this->content);
    }

    /** HTML seguro (el HTML escrito a mano se escapa). */
    public function renderedHtml(Organization $org): string
    {
        return Str::markdown($this->renderedText($org), [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }

    /** Siguiente nombre de versión sugerido: 2026-1, 2026-2... */
    public static function suggestVersion(): string
    {
        $year = now()->year;
        $n = 1;
        while (self::query()->where('version', "{$year}-{$n}")->exists()) {
            $n++;
        }

        return "{$year}-{$n}";
    }

    /** Plantilla de aviso integral. REQUIERE REVISIÓN LEGAL antes de publicarse. */
    public static function template(): string
    {
        return (string) file_get_contents(resource_path('views/privacidad/plantilla-aviso.md'));
    }
}
