<?php

namespace Database\Factories;

use App\Models\ResidenceArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ResidenceArea> Requiere un centro activo. */
class ResidenceAreaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Área '.fake()->unique()->word(),
            'sort_order' => 0,
        ];
    }
}
