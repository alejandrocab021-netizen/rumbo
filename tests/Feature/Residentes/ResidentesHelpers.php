<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\Bed;
use App\Models\Organization;
use App\Models\ResidenceArea;
use App\Models\Resident;
use App\Models\User;

/** Utilidades compartidas por las pruebas del módulo Residencia. */
trait ResidentesHelpers
{
    protected function staffMember(Organization $org, Role $role, string $name = 'Personal'): User
    {
        $user = User::factory()->create(['name' => $name]);
        $org->addMember($user, $role);

        return $user;
    }

    protected function bed(string $area = 'Área de hombres', string $label = '1'): Bed
    {
        $areaModel = ResidenceArea::firstOrCreate(['name' => $area]);

        return Bed::create(['residence_area_id' => $areaModel->id, 'label' => $label, 'active' => true]);
    }

    /** @param array<string, mixed> $attributes */
    protected function resident(array $attributes = []): Resident
    {
        return Resident::factory()->create([
            'admission_date' => now()->subWeeks(5)->toDateString(),
            'primary_substance' => 'Alcohol',
            'admission_reason' => 'Motivo confidencial de ingreso',
            ...$attributes,
        ]);
    }

    protected function org(): Organization
    {
        return Organization::factory()->create();
    }
}
