<?php

namespace Database\Factories;

use App\Models\Resident;
use App\Support\Folio;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Resident> Requiere un centro activo (useOrganization / actingAsMember). */
class ResidentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'folio' => fn () => Folio::format('resident', 'R-'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_date' => fake()->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
            'sex' => fake()->randomElement(['M', 'F']),
            'status' => 'tratamiento',
            'admission_date' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
        ];
    }
}
