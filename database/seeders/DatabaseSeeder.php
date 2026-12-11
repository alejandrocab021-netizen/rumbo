<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo para desarrollo local. Contraseña de todas las cuentas: password
 *   admin@rumbo.test (Administración), consejo@, comite@, terapeuta@, medico@, administrativo@, voluntario@
 *   super@rumbo.test (superadmin de la plataforma)
 * Cada módulo agrega sus datos de ejemplo en database/seeders/Modules/*Seeder.php (se ejecutan solos).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::firstOrCreate(['slug' => 'demo'], [
            'name' => 'Centro de Rehabilitación Demo, A.C.',
            'short_name' => 'Centro Demo',
            'legal_name' => 'Centro de Rehabilitación Demo, A.C.',
            'phone' => '984 000 0000',
            'email' => 'contacto@demo.test',
            'city' => 'Playa del Carmen',
            'state' => 'Quintana Roo',
            'privacy_officer' => 'Administración',
            'privacy_email' => 'privacidad@demo.test',
            'receipt_start_folio' => 1,
            'receipt_legend' => 'El recibo simple no es un comprobante fiscal ni deducible de impuestos.',
            'beds_total' => 24,
            'modules' => ['residencia' => true, 'finanzas' => true, 'personal' => true, 'comite' => true],
        ]);

        $people = [
            ['admin', 'Administración', Role::Admin],
            ['consejo', 'Consejo Directivo', Role::Consejo],
            ['comite', 'Comité de Vigilancia', Role::Comite],
            ['terapeuta', 'Mariana Torres', Role::Terapeuta],
            ['terapeuta2', 'Jorge Ramos', Role::Terapeuta],
            ['medico', 'Luis Herrera', Role::Medico],
            ['administrativo', 'Ana Gómez', Role::Administrativo],
            ['recepcion', 'Rosa Medina', Role::Recepcion],
            ['voluntario', 'Pedro Sánchez', Role::Voluntario],
        ];

        foreach ($people as [$alias, $name, $role]) {
            $user = User::firstOrCreate(
                ['email' => "{$alias}@rumbo.test"],
                ['name' => $name, 'password' => 'password'],
            );
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
            $org->addMember($user, $role);
        }

        User::firstOrCreate(
            ['email' => 'super@rumbo.test'],
            ['name' => 'alxforge', 'password' => 'password'],
        )->forceFill(['is_superadmin' => true, 'email_verified_at' => now()])->save();

        // Seeders de cada módulo, con el centro demo como activo.
        app(CurrentOrganization::class)->runAs($org, function () {
            foreach (glob(database_path('seeders/Modules/*Seeder.php')) ?: [] as $file) {
                $this->call('Database\\Seeders\\Modules\\'.basename($file, '.php'));
            }
        });
    }
}
