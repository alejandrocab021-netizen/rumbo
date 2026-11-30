<?php

namespace Tests\Feature\Finanzas;

use App\Enums\Role;
use App\Models\Asset;
use App\Models\Budget;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetAndAssetTest extends TestCase
{
    use FinanzasTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeToday();
    }

    public function test_budget_is_saved_and_used_for_the_percentage(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $this->movement(['type' => 'egreso', 'category' => 'alimentos', 'amount' => 7400]);

        $this->get('/finanzas/presupuesto?mes=2026-11')->assertOk()->assertInertia(fn ($page) => $page
            ->component('finanzas/presupuesto')->has('rows', 6));

        $this->put('/finanzas/presupuesto', [
            'month' => '2026-11',
            'amounts' => ['alimentos' => '6000', 'servicios' => '4000', 'nomina' => ''],
        ])->assertRedirect('/finanzas?mes=2026-11');

        $this->assertSame(10000.0, Budget::totalFor(2026, 11));
        $this->get('/finanzas?mes=2026-11')->assertInertia(fn ($page) => $page->where('summary.budget_used_percent', 74));

        // Diciembre propone los montos de noviembre.
        $this->get('/finanzas/presupuesto?mes=2026-12')->assertInertia(fn ($page) => $page
            ->where('copiedFrom', 'Noviembre 2026')->where('rows.0.amount', 6000));
    }

    public function test_budget_rules(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $this->closeMonth(2026, 10);

        $this->put('/finanzas/presupuesto', ['month' => '2026-10', 'amounts' => ['alimentos' => 100]])->assertSessionHasErrors('month');
        $this->put('/finanzas/presupuesto', ['month' => '2026-11', 'amounts' => ['alimentos' => -5]])->assertSessionHasErrors('amounts.alimentos');

        $this->actingAsMember(Role::Comite);
        $this->get('/finanzas/presupuesto')->assertOk();
        $this->put('/finanzas/presupuesto', ['month' => '2026-11', 'amounts' => ['alimentos' => 100]])->assertForbidden();
        $this->assertSame(0, Budget::count());
    }

    public function test_assets_inventory(): void
    {
        $this->actingAsMember(Role::Consejo);
        $orgA = current_organization();

        $this->post('/finanzas/patrimonio', [
            'name' => 'Camioneta de traslados', 'category' => 'vehiculo', 'value' => '280000',
            'acquired_on' => '2023-05-10', 'location' => 'Estacionamiento', 'condition' => 'bueno',
        ])->assertSessionHasNoErrors();

        $asset = Asset::sole();
        $this->put("/finanzas/patrimonio/{$asset->id}", [
            'name' => 'Camioneta de traslados', 'category' => 'vehiculo', 'value' => '250000', 'condition' => 'regular',
        ])->assertSessionHasNoErrors();
        $this->assertSame('regular', $asset->fresh()->condition);
        $this->post('/finanzas/patrimonio', ['name' => '', 'category' => 'nave', 'value' => -1, 'condition' => 'x'])
            ->assertSessionHasErrors(['name', 'category', 'value', 'condition']);

        $this->get('/finanzas/patrimonio')->assertInertia(fn ($page) => $page->has('assets', 1)->where('total', 250000));

        $this->actingAsMember(Role::Comite, $orgA);
        $this->post('/finanzas/patrimonio', ['name' => 'Silla', 'category' => 'mobiliario', 'value' => 1, 'condition' => 'bueno'])->assertForbidden();

        $this->actingAsMember(Role::Admin, Organization::factory()->create());
        $this->get('/finanzas/patrimonio')->assertInertia(fn ($page) => $page->has('assets', 0));
        $this->put("/finanzas/patrimonio/{$asset->id}", ['name' => 'X', 'category' => 'otro', 'value' => 1, 'condition' => 'bueno'])->assertNotFound();
    }
}
