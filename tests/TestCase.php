<?php

namespace Tests;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Las pruebas no necesitan los assets compilados.
        $this->withoutVite();
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Crea (o usa) un centro, un usuario con el rol dado en ese centro,
     * inicia sesión con él y deja el centro como activo.
     */
    protected function actingAsMember(Role $role = Role::Admin, ?Organization $organization = null): User
    {
        $organization ??= Organization::factory()->create();
        $user = User::factory()->create();
        $organization->addMember($user, $role);

        $this->actingAs($user);
        $this->useOrganization($organization);

        return $user;
    }

    /** Fija el centro activo (para crear datos con factories) y la sesión. */
    protected function useOrganization(Organization $organization): Organization
    {
        app(CurrentOrganization::class)->set($organization);
        $this->withSession(['organization_id' => $organization->id]);

        return $organization;
    }
}
