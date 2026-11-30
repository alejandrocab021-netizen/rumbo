<?php

namespace Database\Factories;

use App\Models\ClinicalSession;
use App\Models\Resident;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClinicalSession> Requiere un centro activo. */
class ClinicalSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'resident_id' => Resident::factory(),
            'type' => 'individual',
            'session_date' => now()->toDateString(),
            'session_time' => '10:00',
            'duration_minutes' => 50,
            'attendance' => 'asistio',
            'evolution' => 'estable',
            'note' => 'Nota clínica de prueba.',
        ];
    }
}
