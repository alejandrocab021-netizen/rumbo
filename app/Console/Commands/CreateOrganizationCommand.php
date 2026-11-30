<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Da de alta un centro nuevo con su cuenta de administración. */
class CreateOrganizationCommand extends Command
{
    protected $signature = 'rumbo:centro
        {slug : Subdominio del centro, p. ej. elshaddai}
        {nombre : Nombre del centro}
        {correo : Correo de la cuenta de administración}
        {--admin-nombre=Administración : Nombre de la persona administradora}';

    protected $description = 'Crea un centro (organización) y su usuario administrador';

    public function handle(): int
    {
        $slug = Str::slug($this->argument('slug'));

        if (Organization::where('slug', $slug)->exists()) {
            $this->error("Ya existe un centro con el subdominio {$slug}.");

            return self::FAILURE;
        }

        $password = Str::password(16);

        DB::transaction(function () use ($slug, $password) {
            $org = Organization::create([
                'slug' => $slug,
                'name' => $this->argument('nombre'),
                'modules' => ['residencia' => true, 'finanzas' => true, 'personal' => true, 'comite' => true],
            ]);

            $user = User::firstOrCreate(
                ['email' => strtolower($this->argument('correo'))],
                ['name' => $this->option('admin-nombre'), 'password' => $password],
            );
            $user->forceFill(['email_verified_at' => now()])->save();

            $org->addMember($user, Role::Admin);
        });

        $this->info("Centro creado: {$slug}.".config('rumbo.base_domain'));
        $this->line('Usuario: '.$this->argument('correo'));
        $this->line("Contraseña temporal: {$password}");
        $this->warn('Pide a la persona que cambie su contraseña y active la verificación en dos pasos.');

        return self::SUCCESS;
    }
}
