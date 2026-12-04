<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Prescription;
use App\Support\Inventario\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrescriptionDispenseTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    private function medicine(string $name = 'Naltrexona 50 mg', float $first = 2, float $second = 5): InventoryItem
    {
        InventoryCategory::ensureDefaults();
        $item = InventoryItem::create([
            'category_id' => InventoryCategory::where('name', 'Medicamentos')->sole()->id,
            'name' => $name, 'unit' => 'caja', 'min_stock' => 1,
        ]);
        Stock::receive($item, $second, 'compra', now(), 'L-LATE', now()->addDays(200)->toDateString());
        Stock::receive($item, $first, 'compra', now(), 'L-SOON', now()->addDays(20)->toDateString());

        return $item->refresh();
    }

    public function test_doctor_dispenses_a_prescription_and_stock_goes_down_fefo(): void
    {
        $doctor = $this->actingAsMember(Role::Medico);
        $resident = $this->resident(['physician_id' => $doctor->id]);
        $prescription = Prescription::factory()->create(['resident_id' => $resident->id, 'medication' => 'Naltrexona']);
        $item = $this->medicine();

        $this->post("/residentes/{$resident->id}/medicacion/{$prescription->id}/surtir", [
            'inventory_item_id' => $item->id, 'quantity' => 3,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEquals(4, (float) $item->refresh()->stock);
        $movements = InventoryMovement::where('prescription_id', $prescription->id)->orderBy('id')->get();
        $this->assertSame(['L-SOON', 'L-LATE'], $movements->map(fn ($m) => $m->lot?->lot_code)->all());
        $this->assertSame(['consumo', 'consumo'], $movements->pluck('reason')->all());
        $this->assertSame($item->id, $prescription->refresh()->inventory_item_id);

        // El expediente muestra lo surtido y el artículo ya queda ligado a la receta.
        $this->get("/residentes/{$resident->id}")->assertInertia(fn (Assert $page) => $page
            ->where('can.dispense', true)
            ->where('medication.prescriptions.0.dispensed.quantity', 3)
            ->has('medication.inventory', 1));
    }

    public function test_cannot_dispense_more_than_available(): void
    {
        $doctor = $this->actingAsMember(Role::Medico);
        $resident = $this->resident(['physician_id' => $doctor->id]);
        $prescription = Prescription::factory()->create(['resident_id' => $resident->id]);
        $item = $this->medicine();

        $this->post("/residentes/{$resident->id}/medicacion/{$prescription->id}/surtir", [
            'inventory_item_id' => $item->id, 'quantity' => 10,
        ])->assertSessionHasErrors('quantity');

        $this->assertEquals(7, (float) $item->refresh()->stock);
        $this->assertSame(0, InventoryMovement::where('type', 'salida')->count());
    }

    public function test_dispense_requires_inventory_permission_and_module(): void
    {
        $this->actingAsMember(Role::Terapeuta);
        $resident = $this->resident();
        $prescription = Prescription::factory()->create(['resident_id' => $resident->id]);
        $item = $this->medicine();

        $this->post("/residentes/{$resident->id}/medicacion/{$prescription->id}/surtir", [
            'inventory_item_id' => $item->id, 'quantity' => 1,
        ])->assertForbidden();

        $this->actingAs($this->staffMember(current_organization(), Role::Medico, 'Doc'));
        current_organization()->update(['modules' => ['inventario' => false]]);

        $this->post("/residentes/{$resident->id}/medicacion/{$prescription->id}/surtir", [
            'inventory_item_id' => $item->id, 'quantity' => 1,
        ])->assertForbidden();
    }

    public function test_suspended_prescriptions_cannot_be_dispensed(): void
    {
        $doctor = $this->actingAsMember(Role::Medico);
        $resident = $this->resident(['physician_id' => $doctor->id]);
        $prescription = Prescription::factory()->create(['resident_id' => $resident->id, 'active' => false]);
        $item = $this->medicine();

        $this->post("/residentes/{$resident->id}/medicacion/{$prescription->id}/surtir", [
            'inventory_item_id' => $item->id, 'quantity' => 1,
        ])->assertSessionHasErrors('quantity');
    }
}
