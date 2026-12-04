<?php

namespace Database\Seeders\Modules;

use App\Models\InventoryAsset;
use App\Models\InventoryAssetEvent;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\StaffMember;
use App\Models\User;
use App\Support\Folio;
use App\Support\Inventario\Stock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Inventario de ejemplo: medicamentos y alimentos con lotes (uno por caducar y uno bajo el mínimo)
 * y algunas herramientas y equipo con responsable. Se ejecuta con el centro demo activo.
 */
class InventarioSeeder extends Seeder
{
    public function run(): void
    {
        if (InventoryItem::exists()) {
            return;
        }

        // Los seeders corren en orden alfabético; los activos necesitan al personal de ejemplo (idempotente).
        if (! StaffMember::exists()) {
            $this->call(PersonalSeeder::class);
        }

        InventoryCategory::ensureDefaults();
        $cat = InventoryCategory::pluck('id', 'name');

        $user = User::where('email', 'administrativo@rumbo.test')->first();
        if ($user) {
            Auth::setUser($user);
        }

        $today = now();
        // [categoría, nombre, unidad, mínimo, ubicación, [[cantidad, días atrás, caduca en días|null, lote]], [[salida, días atrás]]]
        /** @var list<array{string, string, string, int, string, list<array{int, int, int|null, string|null}>, list<array{int, int}>}> $items */
        $items = [
            ['Medicamentos', 'Paracetamol 500 mg', 'caja', 5, 'Botiquín', [[12, 40, 300, 'PA-2291'], [6, 10, 20, 'PA-1874']], [[4, 5]]],
            ['Medicamentos', 'Omeprazol 20 mg', 'caja', 4, 'Botiquín', [[3, 30, 200, 'OM-5520']], [[1, 3]]],
            ['Medicamentos', 'Complejo B inyectable', 'frasco', 2, 'Botiquín', [[6, 60, 150, 'CB-1102']], []],
            ['Medicamentos', 'Suero oral', 'pieza', 10, 'Botiquín', [[24, 20, 25, null]], [[6, 2]]],
            // Los que recetan los médicos en el ejemplo de Residentes (se surten desde la receta).
            ['Medicamentos', 'Naltrexona 50 mg', 'tableta', 30, 'Farmacia', [[90, 35, 400, 'NX-3301']], []],
            ['Medicamentos', 'Sertralina 50 mg', 'tableta', 30, 'Farmacia', [[60, 20, 500, 'SE-7720']], []],
            ['Medicamentos', 'Ácido fólico 5 mg', 'tableta', 30, 'Farmacia', [[100, 25, 300, 'AF-1180']], []],
            ['Medicamentos', 'Tiamina 100 mg', 'tableta', 20, 'Farmacia', [[40, 10, 220, 'TI-0912']], []],
            ['Medicamentos', 'Complejo B tabletas', 'tableta', 30, 'Farmacia', [[25, 40, 18, 'CB-0420']], []],
            ['Medicamentos', 'Melatonina 3 mg', 'tableta', 10, 'Farmacia', [[30, 15, 365, 'ME-5521']], []],
            ['Alimentos', 'Arroz', 'kg', 10, 'Bodega de cocina', [[25, 15, 180, null]], [[8, 3]]],
            ['Alimentos', 'Frijol negro', 'kg', 10, 'Bodega de cocina', [[20, 15, 240, null]], [[13, 2]]],
            ['Alimentos', 'Leche entera', 'litro', 12, 'Refrigerador', [[24, 6, 4, null]], [[10, 1]]],
            ['Alimentos', 'Aceite vegetal', 'litro', 3, 'Bodega de cocina', [[6, 25, 330, null]], [[2, 4]]],
            ['Limpieza e higiene', 'Cloro', 'litro', 5, 'Cuarto de limpieza', [[10, 20, null, null]], [[3, 6]]],
            ['Limpieza e higiene', 'Papel higiénico', 'paquete', 6, 'Cuarto de limpieza', [[12, 20, null, null]], [[8, 4]]],
        ];

        foreach ($items as [$category, $name, $unit, $min, $location, $entries, $exits]) {
            $item = InventoryItem::create([
                'category_id' => $cat[$category], 'name' => $name, 'unit' => $unit,
                'min_stock' => $min, 'location' => $location,
            ]);
            foreach ($entries as [$qty, $ago, $expiresIn, $lot]) {
                Stock::receive($item, $qty, $ago > 30 ? 'compra' : 'donativo', $today->copy()->subDays($ago), $lot,
                    $expiresIn === null ? null : $today->copy()->addDays($expiresIn)->toDateString());
            }
            foreach ($exits as [$qty, $ago]) {
                Stock::dispense($item, $qty, 'consumo', $today->copy()->subDays($ago));
            }
        }

        $staff = StaffMember::where('status', 'activo')->orderBy('id')->get();
        // [categoría, nombre, serie, valor, condición, ubicación, estado, índice de responsable, días para devolver]
        /** @var list<array{string, string, string|null, int, string, string, string, int|null, int|null}> $assets */
        $assets = [
            ['Herramientas', 'Taladro inalámbrico', 'DW-88213', 2400, 'bueno', 'Taller', 'prestado', 0, -2],
            ['Herramientas', 'Juego de desarmadores', null, 450, 'regular', 'Taller', 'disponible', null, null],
            ['Herramientas', 'Podadora de pasto', 'TR-5521', 5200, 'bueno', 'Bodega exterior', 'en_uso', 1, null],
            ['Equipo de cómputo', 'Laptop de recepción', 'HP-5CD123', 11500, 'bueno', 'Recepción', 'en_uso', 0, null],
            ['Equipo médico', 'Baumanómetro digital', 'OM-HEM7120', 900, 'bueno', 'Consultorio', 'disponible', null, null],
            ['Mobiliario', 'Mesa plegable', null, 800, 'malo', 'Comedor', 'reparacion', null, null],
        ];
        foreach ($assets as [$category, $name, $serial, $value, $condition, $location, $status, $who, $due]) {
            $responsible = $who !== null ? $staff->get($who) : null;
            if (in_array($status, InventoryAsset::NEEDS_RESPONSIBLE, true) && ! $responsible) {
                $status = 'disponible';
            }
            $asset = new InventoryAsset([
                'category_id' => $cat[$category], 'name' => $name, 'serial' => $serial, 'value' => $value,
                'condition' => $condition, 'location' => $location, 'acquired_on' => $today->copy()->subMonths(8)->toDateString(),
            ]);
            $asset->forceFill([
                'folio' => Folio::format('inventory_asset', 'INV-', 3),
                'status' => $status,
                'responsible_id' => $responsible?->id,
                'due_on' => $status === 'prestado' && $due !== null ? $today->copy()->addDays($due)->toDateString() : null,
            ])->save();

            InventoryAssetEvent::create(['asset_id' => $asset->id, 'status' => 'disponible', 'user_id' => $user?->id,
                'date' => $today->copy()->subMonths(8)->toDateString(), 'notes' => 'Alta en el inventario']);
            if ($status !== 'disponible') {
                InventoryAssetEvent::create(['asset_id' => $asset->id, 'status' => $status, 'responsible_id' => $asset->responsible_id,
                    'user_id' => $user?->id, 'date' => $today->copy()->subDays(7)->toDateString()]);
            }
        }

        Auth::forgetUser();
    }
}
