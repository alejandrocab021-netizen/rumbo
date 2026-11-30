<?php

namespace Database\Factories;

use App\Models\Resident;
use App\Models\TreatmentPlanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TreatmentPlanItem> Requiere un centro activo. */
class TreatmentPlanItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'resident_id' => Resident::factory(),
            'therapy_type' => 'individual',
            'frequency' => '2 veces por semana',
            'status' => 'activa',
        ];
    }
}
