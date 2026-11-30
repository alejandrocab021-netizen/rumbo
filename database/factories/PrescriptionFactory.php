<?php

namespace Database\Factories;

use App\Models\Prescription;
use App\Models\Resident;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Prescription> Requiere un centro activo. */
class PrescriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'resident_id' => Resident::factory(),
            'medication' => 'Complejo B',
            'dose' => '1 tableta',
            'schedule' => ['08:00'],
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date' => null,
            'active' => true,
        ];
    }
}
