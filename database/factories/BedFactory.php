<?php

namespace Database\Factories;

use App\Models\Bed;
use App\Models\ResidenceArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Bed> Requiere un centro activo. */
class BedFactory extends Factory
{
    public function definition(): array
    {
        return [
            'residence_area_id' => ResidenceArea::factory(),
            'label' => (string) fake()->unique()->numberBetween(1, 9999),
            'active' => true,
        ];
    }
}
