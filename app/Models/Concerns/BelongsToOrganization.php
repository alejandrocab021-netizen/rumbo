<?php

namespace App\Models\Concerns;

use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\OrganizationScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Úsalo en TODO modelo de negocio (tabla con organization_id).
 * - Filtra automáticamente por el centro activo.
 * - Asigna organization_id al crear.
 * Para consultar sin filtro (solo superadmin / tareas internas): Model::withoutGlobalScope(OrganizationScope::class).
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::creating(function ($model) {
            if (empty($model->organization_id)) {
                $id = app(CurrentOrganization::class)->id();

                if ($id === null) {
                    throw new LogicException('No hay un centro activo para asignar a '.static::class);
                }

                $model->organization_id = $id;
            }
        });
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
