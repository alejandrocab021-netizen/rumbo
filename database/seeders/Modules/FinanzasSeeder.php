<?php

namespace Database\Seeders\Modules;

use App\Models\Asset;
use App\Models\Budget;
use App\Models\FinancialMovement;
use App\Models\Receipt;
use App\Models\Resident;
use App\Models\User;
use App\Support\Finanzas\MonthCloser;
use App\Support\Finanzas\MontoEnLetras;
use App\Support\Folio;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

/**
 * Finanzas de ejemplo: el mes anterior cerrado (sin firma del Comité) y el mes actual abierto,
 * con recibos simples, presupuesto e inventario de bienes. Se ejecuta con el centro demo activo.
 */
class FinanzasSeeder extends Seeder
{
    private ?User $admin = null;

    public function run(): void
    {
        if (FinancialMovement::exists()) {
            return;
        }

        $this->admin = User::where('email', 'administrativo@rumbo.test')->first()
            ?? User::where('email', 'admin@rumbo.test')->first();

        $current = now()->startOfMonth();
        $previous = $current->copy()->subMonth();

        $budget = [
            'alimentos' => 14000, 'medicamentos' => 5000, 'servicios' => 6500,
            'nomina' => 18000, 'mantenimiento' => 3000, 'otros_egresos' => 2500,
        ];
        foreach ([$previous, $current] as $month) {
            foreach ($budget as $category => $amount) {
                Budget::updateOrCreate(
                    ['year' => $month->year, 'month' => $month->month, 'category' => $category],
                    ['amount' => $amount],
                );
            }
        }

        $resident = Resident::orderBy('id')->first();

        // Mes anterior (se cierra al final, sin firma del Comité).
        $this->rows($previous, [
            [2, 'ingreso', 'donativos', 22000, 'Donativo mensual de empresa', 'Constructora del Caribe, S.A. de C.V.', true],
            [3, 'egreso', 'alimentos', 3200, 'Despensa semanal', 'Abarrotes La Palma', 'factura'],
            [5, 'ingreso', 'cuotas', 2500, 'Cuota de recuperación', 'Familia del residente', true, true],
            [7, 'egreso', 'servicios', 3400, 'Agua y luz', 'CFE / CAPA', 'factura'],
            [9, 'egreso', 'medicamentos', 1650, 'Compra en farmacia', 'Farmacia San Martín', 'factura'],
            [10, 'egreso', 'alimentos', 2900, 'Despensa semanal', 'Abarrotes La Palma', 'factura'],
            [12, 'ingreso', 'aportaciones', 5000, 'Aportación del patronato', 'Patronato del centro', false],
            [15, 'egreso', 'nomina', 9000, 'Quincena del personal', 'Personal del centro', 'recibo_nomina'],
            [17, 'egreso', 'alimentos', 3100, 'Despensa semanal', 'Abarrotes La Palma', 'factura'],
            [19, 'ingreso', 'donativos', 3000, 'Donativo de particular', 'Rosa María Canul', true],
            [23, 'ingreso', 'donativos', 6000, 'Donativo de club rotario', 'Club Rotario Playa del Carmen', true],
            [21, 'egreso', 'mantenimiento', 1800, 'Reparación de regaderas', 'Plomería Hernández', 'nota'],
            [22, 'ingreso', 'convenios', 2500, 'Convenio municipal de atención', 'DIF municipal', false],
            [24, 'egreso', 'alimentos', 2800, 'Despensa semanal', 'Abarrotes La Palma', 'factura'],
            [26, 'ingreso', 'cuotas', 2500, 'Cuota de recuperación', 'Familia del residente', true, true],
            [28, 'egreso', 'nomina', 9000, 'Quincena del personal', 'Personal del centro', 'recibo_nomina'],
            [28, 'egreso', 'otros_egresos', 950, 'Papelería y copias', 'Papelería Escolar', 'nota'],
        ], $resident);

        // Mes actual (abierto).
        $this->rows($current, [
            [3, 'ingreso', 'donativos', 20000, 'Donativo mensual de empresa', 'Constructora del Caribe, S.A. de C.V.', true],
            [4, 'egreso', 'alimentos', 3350, 'Despensa semanal', 'Abarrotes La Palma', 'factura'],
            [6, 'ingreso', 'aportaciones', 5000, 'Aportación del patronato', 'Patronato del centro', false],
            [8, 'ingreso', 'cuotas', 2500, 'Cuota de recuperación', 'Familia del residente', true, true],
            [11, 'egreso', 'alimentos', 3100, 'Despensa semanal', 'Abarrotes La Palma', 'factura'],
            [13, 'ingreso', 'cuotas', 2500, 'Cuota de recuperación', 'Familia del residente', true, true],
            [14, 'ingreso', 'convenios', 2500, 'Convenio municipal de atención', 'DIF municipal', false],
            [15, 'egreso', 'nomina', 9000, 'Quincena del personal', 'Personal del centro', 'recibo_nomina'],
            [18, 'ingreso', 'donativos', 2000, 'Donativo de particular', 'Jorge Pech Uc', true],
            [18, 'egreso', 'alimentos', 1850, 'Despensa semanal', 'Abarrotes La Palma', 'factura'],
            [20, 'egreso', 'servicios', 3500, 'Agua y luz', 'CFE / CAPA', 'factura'],
            [22, 'egreso', 'medicamentos', 1320, 'Compra en farmacia', 'Farmacia San Martín', 'factura'],
            [24, 'ingreso', 'cuotas', 2500, 'Cuota de recuperación', 'Familia del residente', true, true],
            [25, 'egreso', 'alimentos', 1850, 'Despensa semanal', 'Abarrotes La Palma', 'factura'],
            [26, 'ingreso', 'donativos', 10000, 'Donativo de empresa local', 'Hotel Arena Blanca', true],
            [27, 'egreso', 'mantenimiento', 1200, 'Pintura del comedor', 'Tlapalería El Faro', 'nota'],
        ], $resident);

        // Un movimiento cancelado para mostrar el flujo.
        $dup = FinancialMovement::where('category', 'alimentos')->orderByDesc('date')->first();
        if ($dup && $dup->date->greaterThanOrEqualTo($current)) {
            $copy = $dup->replicate(['receipt_id']);
            $copy->fill(['concept' => 'Despensa semanal (captura duplicada)'])->forceFill([
                'cancelled_at' => now(),
                'cancelled_by' => $this->admin?->id,
                'cancel_reason' => 'Se registró dos veces',
            ])->save();
        }

        if ($this->admin) {
            MonthCloser::close($previous->year, $previous->month, $this->admin);
        }

        $this->assets();
    }

    /**
     * @param  list<array{0:int,1:string,2:string,3:int,4:string,5:string,6:bool|string,7?:bool}>  $rows
     */
    private function rows(CarbonInterface $month, array $rows, ?Resident $resident): void
    {
        $org = current_organization();
        $lastDay = $month->isSameMonth(now()) ? now()->day : $month->daysInMonth;

        foreach ($rows as $row) {
            [$day, $type, $category, $amount, $concept, $party, $voucher] = $row;
            $withResident = $row[7] ?? false;
            $date = $month->copy()->day(min($day, $lastDay));
            $receipt = null;

            if ($voucher === true) {
                $receipt = Receipt::create([
                    'folio' => Folio::next('receipt', (int) $org->receipt_start_folio),
                    'date' => $date->toDateString(),
                    'received_from' => $party,
                    'amount' => $amount,
                    'amount_words' => MontoEnLetras::pesos($amount),
                    'concept' => $category === 'cuotas' ? 'cuota de recuperación' : 'donativo para la atención de residentes',
                    'legend' => $org->receipt_legend,
                    'issued_by' => $this->admin?->id,
                ]);
            }

            FinancialMovement::create([
                'type' => $type,
                'amount' => $amount,
                'date' => $date->toDateString(),
                'category' => $category,
                'concept' => $withResident && $resident ? $concept.' '.$resident->folio : $concept,
                'party' => $party,
                'resident_id' => $withResident ? $resident?->id : null,
                'voucher_type' => $receipt ? 'recibo' : ($voucher === false ? 'sin_comprobante' : $voucher),
                'receipt_id' => $receipt?->id,
                'created_by' => $this->admin?->id,
            ]);
        }
    }

    private function assets(): void
    {
        $items = [
            ['Casa principal (terreno y construcción)', 'inmueble', 2850000, '2014-03-20', 'Domicilio del centro', 'bueno'],
            ['Camioneta de traslados Nissan Urvan 2019', 'vehiculo', 310000, '2020-08-14', 'Estacionamiento', 'regular'],
            ['Literas metálicas (12 piezas)', 'mobiliario', 42000, '2021-01-10', 'Dormitorios', 'bueno'],
            ['Refrigerador comercial de 2 puertas', 'cocina', 28500, '2022-06-02', 'Cocina', 'bueno'],
            ['Computadora de escritorio', 'equipo_computo', 14500, '2023-02-15', 'Oficina administrativa', 'bueno'],
            ['Baumanómetro y glucómetro', 'equipo_medico', 3200, '2024-05-08', 'Consultorio', 'bueno'],
            ['Estufa industrial de 6 quemadores', 'cocina', 16000, '2016-09-01', 'Bodega', 'baja'],
        ];

        foreach ($items as [$name, $category, $value, $acquired, $location, $condition]) {
            Asset::create([
                'name' => $name, 'category' => $category, 'value' => $value,
                'acquired_on' => $acquired, 'location' => $location, 'condition' => $condition,
            ]);
        }
    }
}
