<?php

namespace Tests\Feature\Inventario;

use App\Enums\Role;
use App\Models\InventoryAsset;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\InventoryMovement;
use App\Models\Organization;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-03 10:00:00'));
    }

    private function category(string $name): InventoryCategory
    {
        InventoryCategory::ensureDefaults();

        return InventoryCategory::where('name', $name)->sole();
    }

    private function item(string $category = 'Medicamentos', array $overrides = []): InventoryItem
    {
        return InventoryItem::create([
            'category_id' => $this->category($category)->id,
            'name' => 'Paracetamol 500 mg',
            'unit' => 'caja',
            'min_stock' => 5,
            ...$overrides,
        ]);
    }

    public function test_default_categories_are_created_once_per_center(): void
    {
        $this->actingAsMember(Role::Admin);

        $this->get('/inventario/categorias')->assertOk()->assertInertia(fn ($page) => $page
            ->component('inventario/categorias')->has('categories', count(InventoryCategory::DEFAULTS)));
        $this->get('/inventario/categorias')->assertOk();
        $this->assertSame(count(InventoryCategory::DEFAULTS), InventoryCategory::count());
    }

    public function test_categories_can_be_added_and_kind_is_locked_once_used(): void
    {
        $this->actingAsMember(Role::Administrativo);

        $this->post('/inventario/categorias', ['name' => 'Ropa de cama', 'kind' => 'consumible', 'tracks_expiry' => false])
            ->assertSessionHasNoErrors();
        $this->post('/inventario/categorias', ['name' => 'Ropa de cama', 'kind' => 'activo'])->assertSessionHasErrors('name');

        $item = $this->item();
        $this->put("/inventario/categorias/{$item->category_id}", ['name' => 'Medicamentos', 'kind' => 'activo'])
            ->assertSessionHasErrors('kind');
        $this->put("/inventario/categorias/{$item->category_id}", ['name' => 'Farmacia', 'kind' => 'consumible', 'tracks_expiry' => true])
            ->assertSessionHasNoErrors();
        $this->assertSame('Farmacia', $item->category->fresh()->name);
    }

    public function test_items_are_created_only_in_consumable_categories(): void
    {
        $this->actingAsMember(Role::Administrativo);

        $this->post('/inventario/articulos', [
            'name' => 'Arroz', 'category_id' => $this->category('Alimentos')->id, 'unit' => 'kg', 'min_stock' => 10,
        ])->assertSessionHasNoErrors();
        $this->post('/inventario/articulos', [
            'name' => 'Martillo', 'category_id' => $this->category('Herramientas')->id, 'unit' => 'pieza',
        ])->assertSessionHasErrors('category_id');

        $this->assertSame(1, InventoryItem::count());
    }

    public function test_entries_require_expiry_when_the_category_tracks_it(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $item = $this->item();

        $this->post("/inventario/articulos/{$item->id}/entradas", ['quantity' => 10, 'reason' => 'compra', 'date' => '2026-12-01'])
            ->assertSessionHasErrors('expires_on');

        $this->post("/inventario/articulos/{$item->id}/entradas", [
            'quantity' => 10, 'reason' => 'compra', 'date' => '2026-12-01', 'lot_code' => 'A1', 'expires_on' => '2027-06-01',
        ])->assertSessionHasNoErrors();

        $this->assertSame(10.0, (float) $item->fresh()->stock);

        $clean = $this->item('Limpieza e higiene', ['name' => 'Cloro', 'unit' => 'litro']);
        $this->post("/inventario/articulos/{$clean->id}/entradas", ['quantity' => 4, 'reason' => 'donativo', 'date' => '2026-12-01'])
            ->assertSessionHasNoErrors();
        $this->assertSame(4.0, (float) $clean->fresh()->stock);
    }

    public function test_exits_take_the_lot_that_expires_first_and_never_go_negative(): void
    {
        $this->actingAsMember(Role::Medico);
        $item = $this->item();
        $later = InventoryLot::create(['item_id' => $item->id, 'lot_code' => 'TARDE', 'expires_on' => '2027-08-01', 'received_on' => '2026-11-01', 'quantity' => 10]);
        $sooner = InventoryLot::create(['item_id' => $item->id, 'lot_code' => 'PRONTO', 'expires_on' => '2026-12-20', 'received_on' => '2026-11-15', 'quantity' => 3]);
        $item->forceFill(['stock' => 13])->save();

        $this->post("/inventario/articulos/{$item->id}/salidas", ['quantity' => 5, 'reason' => 'consumo', 'date' => '2026-12-03'])
            ->assertSessionHasNoErrors();

        $this->assertSame(0.0, (float) $sooner->fresh()->quantity);
        $this->assertSame(8.0, (float) $later->fresh()->quantity);
        $this->assertSame(8.0, (float) $item->fresh()->stock);
        $this->assertSame(2, InventoryMovement::where('type', 'salida')->count());

        $this->post("/inventario/articulos/{$item->id}/salidas", ['quantity' => 9, 'reason' => 'consumo', 'date' => '2026-12-03'])
            ->assertSessionHasErrors('quantity');
        $this->assertSame(8.0, (float) $item->fresh()->stock);
    }

    public function test_alerts_for_minimum_and_expiry(): void
    {
        $this->actingAsMember(Role::Admin);
        $item = $this->item();
        InventoryLot::create(['item_id' => $item->id, 'expires_on' => '2026-12-20', 'received_on' => '2026-11-01', 'quantity' => 2]);
        InventoryLot::create(['item_id' => $item->id, 'expires_on' => '2026-11-30', 'received_on' => '2026-10-01', 'quantity' => 1]);
        $item->forceFill(['stock' => 3])->save();

        $this->get('/inventario')->assertInertia(fn ($page) => $page
            ->component('inventario/index')
            ->where('stats.below_minimum', 1)
            ->where('stats.expiring', 1)
            ->where('stats.expired', 1)
            ->where('items.0.next_expiry', '2026-11-30'));

        $this->get('/inventario?ver=bajo_minimo')->assertInertia(fn ($page) => $page->has('items', 1));

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('sections', fn ($sections) => collect($sections)->contains(fn ($s) => $s['key'] === 'inventario'
                && $s['data']['below_minimum'] === 1 && $s['data']['expired'] === 1)));
    }

    public function test_assets_are_assigned_lent_and_returned_with_history(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $staff = StaffMember::create(['type' => 'colaborador', 'name' => 'Ana Gómez', 'status' => 'activo']);
        $tools = $this->category('Herramientas');

        $this->post('/inventario/activos', ['name' => 'Taladro', 'category_id' => $tools->id, 'condition' => 'bueno'])
            ->assertSessionHasNoErrors();
        $this->post('/inventario/activos', ['name' => 'Cloro', 'category_id' => $this->category('Alimentos')->id, 'condition' => 'bueno'])
            ->assertSessionHasErrors('category_id');

        $asset = InventoryAsset::sole();
        $this->assertSame('INV-001', $asset->folio);
        $this->assertSame('disponible', $asset->status);

        $this->post("/inventario/activos/{$asset->id}/estado", ['status' => 'prestado', 'date' => '2026-12-03'])
            ->assertSessionHasErrors('responsible_id');
        $this->post("/inventario/activos/{$asset->id}/estado", [
            'status' => 'prestado', 'responsible_id' => $staff->id, 'due_on' => '2026-12-03', 'date' => '2026-12-03',
        ])->assertSessionHasNoErrors();
        $this->assertSame($staff->id, $asset->fresh()->responsible_id);

        // Menos de 24 h después (la sesión dura 24 h): el préstamo ya está vencido.
        $this->travelTo(Carbon::parse('2026-12-04 08:00:00'));
        $this->assertTrue($asset->fresh()->isOverdue());

        $this->post("/inventario/activos/{$asset->id}/estado", ['status' => 'disponible', 'date' => '2026-12-04'])
            ->assertSessionHasNoErrors();
        $fresh = $asset->fresh();
        $this->assertNull($fresh->responsible_id);
        $this->assertNull($fresh->due_on);

        $this->post("/inventario/activos/{$asset->id}/estado", ['status' => 'baja', 'date' => '2026-12-04'])->assertSessionHasErrors('notes');
        $this->post("/inventario/activos/{$asset->id}/estado", ['status' => 'baja', 'date' => '2026-12-04', 'notes' => 'Motor quemado'])
            ->assertSessionHasNoErrors();
        $this->post("/inventario/activos/{$asset->id}/estado", ['status' => 'disponible', 'date' => '2026-12-04'])->assertSessionHasErrors('status');

        $this->get("/inventario/activos/{$asset->id}")->assertInertia(fn ($page) => $page
            ->component('inventario/activo')->has('events', 4));
    }

    public function test_permissions_by_role(): void
    {
        $this->actingAsMember(Role::Comite);
        $org = current_organization();
        $item = $this->item();
        $this->get('/inventario')->assertOk();
        $this->post("/inventario/articulos/{$item->id}/salidas", ['quantity' => 1, 'reason' => 'consumo', 'date' => '2026-12-03'])->assertForbidden();
        $this->post('/inventario/articulos', ['name' => 'X', 'category_id' => $item->category_id, 'unit' => 'pieza'])->assertForbidden();

        $this->actingAsMember(Role::Medico, $org);
        $this->post("/inventario/articulos/{$item->id}/entradas", [
            'quantity' => 2, 'reason' => 'donativo', 'date' => '2026-12-03', 'expires_on' => '2027-01-01',
        ])->assertSessionHasNoErrors();
        $this->post('/inventario/articulos', ['name' => 'X', 'category_id' => $item->category_id, 'unit' => 'pieza'])->assertForbidden();

        $this->actingAsMember(Role::Terapeuta, $org);
        $this->get('/inventario')->assertForbidden();

        $this->actingAsMember(Role::Voluntario, $org);
        $this->get('/inventario/activos')->assertForbidden();
    }

    public function test_centers_never_see_each_other_inventory(): void
    {
        $this->actingAsMember(Role::Admin);
        $item = $this->item();

        $this->actingAsMember(Role::Admin, Organization::factory()->create());
        $this->get('/inventario')->assertInertia(fn ($page) => $page->has('items', 0));
        $this->get("/inventario/articulos/{$item->id}")->assertNotFound();
        $this->post("/inventario/articulos/{$item->id}/entradas", [
            'quantity' => 1, 'reason' => 'compra', 'date' => '2026-12-03', 'expires_on' => '2027-01-01',
        ])->assertNotFound();
        $this->post('/inventario/articulos', ['name' => 'X', 'category_id' => $item->category_id, 'unit' => 'pieza'])
            ->assertSessionHasErrors('category_id');
    }

    public function test_module_can_be_turned_off(): void
    {
        $this->actingAsMember(Role::Admin);
        current_organization()->update(['modules' => ['inventario' => false]]);

        $this->get('/inventario')->assertNotFound();
    }
}
