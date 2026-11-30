<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Organization> */
class OrganizationFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Centro '.fake()->unique()->lastName();

        return [
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'name' => $name,
            'short_name' => $name,
            'primary_color' => '#2563eb',
            'beds_total' => 24,
            'receipt_start_folio' => 1,
            'modules' => ['residencia' => true, 'finanzas' => true, 'personal' => true, 'comite' => true],
        ];
    }
}
