<?php

use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;

if (! function_exists('current_organization')) {
    /** Centro activo de la petición (o null). */
    function current_organization(): ?Organization
    {
        return app(CurrentOrganization::class)->get();
    }
}
