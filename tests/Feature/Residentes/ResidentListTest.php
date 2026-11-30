<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ResidentListTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    public function test_list_shows_status_tabs_with_counts_and_paginates(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $this->resident(['status' => 'valoracion']);
        $this->resident(['status' => 'tratamiento']);
        $this->resident(['status' => 'tratamiento']);
        $this->resident(['status' => 'egresado', 'discharge_date' => now()->toDateString()]);
        $this->resident(['status' => 'baja', 'discharge_date' => now()->toDateString()]);

        $this->get('/residentes')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('residentes/index')
                ->where('filters.estatus', 'activos')
                ->where('counts.activos', 3)
                ->where('counts.valoracion', 1)
                ->where('counts.tratamiento', 2)
                ->where('counts.egresados', 2)
                ->has('residents.data', 3)
                ->has('residents.links'));

        $this->get('/residentes?estatus=egresados')
            ->assertInertia(fn (Assert $page) => $page->has('residents.data', 2));
    }

    public function test_search_by_name_or_folio(): void
    {
        $this->actingAsMember(Role::Consejo);
        $luis = $this->resident(['first_name' => 'Luis', 'last_name' => 'Arriaga Torres']);
        $this->resident(['first_name' => 'Rosa', 'last_name' => 'Solís']);

        $this->get('/residentes?q=arriaga')
            ->assertInertia(fn (Assert $page) => $page->has('residents.data', 1)->where('residents.data.0.folio', $luis->folio));

        $this->get('/residentes?q='.$luis->folio)
            ->assertInertia(fn (Assert $page) => $page->has('residents.data', 1)->where('residents.data.0.name', 'Luis Arriaga Torres'));
    }

    public function test_voluntario_cannot_see_residents(): void
    {
        $this->actingAsMember(Role::Voluntario);

        $this->get('/residentes')->assertForbidden();
    }

    public function test_module_disabled_returns_404(): void
    {
        $org = Organization::factory()->create(['modules' => ['residencia' => false, 'finanzas' => true, 'personal' => true, 'comite' => true]]);
        $this->actingAsMember(Role::Admin, $org);

        $this->get('/residentes')->assertNotFound();
        $this->get('/residentes/nuevo')->assertNotFound();
    }

    public function test_centers_do_not_see_each_others_residents(): void
    {
        $orgB = $this->org();
        $this->useOrganization($orgB);
        $foreign = $this->resident(['first_name' => 'Ajeno']);

        $this->actingAsMember(Role::Admin);
        $this->resident(['first_name' => 'Propio']);

        $this->get('/residentes')
            ->assertInertia(fn (Assert $page) => $page->has('residents.data', 1)->where('residents.data.0.name', fn ($n) => str_starts_with($n, 'Propio')));

        $this->get("/residentes/{$foreign->id}")->assertNotFound();
        $this->get("/residentes/{$foreign->id}/ficha")->assertNotFound();
        $this->get("/residentes/{$foreign->id}/sesiones/nueva")->assertNotFound();
        $this->post("/residentes/{$foreign->id}/egreso", [])->assertNotFound();
    }
}
