<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * Un centro de rehabilitación (cliente del SaaS). Todo lo que se muestra del centro
 * (nombre, logo, color, datos fiscales, aviso de privacidad) sale de aquí.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $short_name
 * @property array<string, bool>|null $modules
 * @property string|null $price_medical_assessment
 * @property string|null $price_medical_followup
 * @property string|null $price_toxicology
 */
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    protected $fillable = [
        'slug', 'name', 'short_name', 'system_name', 'legal_name', 'logo_path',
        'phone', 'email', 'website', 'rfc', 'address', 'city', 'state', 'postal_code',
        'privacy_officer', 'privacy_email', 'receipt_start_folio', 'receipt_legend',
        'beds_total', 'modules', 'active',
        'price_medical_assessment', 'price_medical_followup', 'price_toxicology',
    ];

    protected function casts(): array
    {
        return [
            'modules' => 'array',
            'price_medical_assessment' => 'decimal:2',
            'price_medical_followup' => 'decimal:2',
            'price_toxicology' => 'decimal:2',
            'active' => 'boolean',
            'receipt_start_folio' => 'integer',
            'beds_total' => 'integer',
        ];
    }

    /** @return BelongsToMany<User, $this, Membership> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(Membership::class)
            ->withPivot(['id', 'role', 'active'])
            ->withTimestamps();
    }

    public function hasModule(string $module): bool
    {
        $modules = $this->modules ?? [];

        return (bool) ($modules[$module] ?? true);
    }

    /** @return array<string, bool> */
    public function moduleMap(): array
    {
        return collect(array_keys(config('rumbo.modules')))
            ->mapWithKeys(fn (int|string $m) => [(string) $m => $this->hasModule((string) $m)])
            ->all();
    }

    public function displayName(): string
    {
        return $this->short_name ?: $this->name;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function addMember(User $user, Role $role): void
    {
        $this->users()->syncWithoutDetaching([$user->id => ['role' => $role->value, 'active' => true]]);
    }

    /**
     * Datos del centro que se comparten con el frontend en cada página.
     *
     * @return array<string, mixed>
     */
    public function toSharedArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'short_name' => $this->displayName(),
            'system_name' => $this->system_name,
            'legal_name' => $this->legal_name,
            'logo_url' => $this->logoUrl(),
            'modules' => $this->moduleMap(),
        ];
    }
}
