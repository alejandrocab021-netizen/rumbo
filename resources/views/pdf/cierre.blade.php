{{-- Cierre mensual de finanzas. Variables: $org, $label, $summary (MonthSummary), $movements, $closedBy, $closedAt, $requiresSignature --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cierre de {{ $label }}</title>
    <style>
        @page { margin: 36px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1D2B2E; }
        .header { width: 100%; border-bottom: 2px solid {{ $org['color'] }}; padding-bottom: 10px; }
        .header td { vertical-align: top; }
        .logo { max-height: 54px; max-width: 120px; }
        .org-name { font-size: 13px; font-weight: bold; }
        .muted { color: #5A6A6E; font-size: 9px; line-height: 1.5; }
        h1 { font-size: 16px; margin: 18px 0 4px; }
        h2 { font-size: 12px; margin: 18px 0 6px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { text-align: left; background: #F4F6F2; padding: 5px 6px; font-size: 9px; text-transform: uppercase; color: #3D4F53; }
        table.data td { padding: 4px 6px; border-bottom: 1px solid #E2E7E1; }
        .num, table.data th.num { text-align: right; white-space: nowrap; }
        .totals td { font-weight: bold; }
        .income { color: #1F6B45; }
        .expense { color: #8F3B28; }
        .cancelled td { color: #8A9599; text-decoration: line-through; }
        .kpis { width: 100%; margin-top: 8px; }
        .kpis td { border: 1px solid #E2E7E1; padding: 8px 10px; width: 33%; }
        .kpi-value { font-size: 14px; font-weight: bold; }
        .sign { margin-top: 40px; width: 100%; }
        .sign td { width: 50%; padding-top: 40px; text-align: center; font-size: 9px; }
        .line { border-top: 1px solid #1D2B2E; margin: 0 30px; padding-top: 4px; }
    </style>
</head>
<body>
<table class="header">
    <tr>
        <td style="width: 130px">
            @if ($org['logo'])
                <img class="logo" src="{{ $org['logo'] }}" alt="">
            @endif
        </td>
        <td>
            <div class="org-name">{{ $org['name'] }}</div>
            <div class="muted">
                @if ($org['rfc']) RFC: {{ $org['rfc'] }}<br> @endif
                @if ($org['address']) {{ $org['address'] }} @endif
            </div>
        </td>
    </tr>
</table>

<h1>Cierre mensual de {{ $label }}</h1>
<div class="muted">
    Cerrado por {{ $closedBy }} el {{ $closedAt->timezone(config('app.timezone'))->format('d/m/Y H:i') }}.
    {{ $summary->count }} movimientos vigentes.
</div>

<table class="kpis">
    <tr>
        <td><div class="muted">Ingresos</div><div class="kpi-value income">${{ number_format($summary->income, 2) }}</div></td>
        <td><div class="muted">Egresos</div><div class="kpi-value expense">${{ number_format($summary->expense, 2) }}</div></td>
        <td><div class="muted">Balance del mes</div><div class="kpi-value">{{ $summary->balance() < 0 ? '-' : '+' }}${{ number_format(abs($summary->balance()), 2) }}</div></td>
    </tr>
</table>

<h2>Totales por categoría</h2>
<table class="data">
    <tr><th>Categoría</th><th>Tipo</th><th class="num">Total</th></tr>
    @foreach ($summary->incomeByCategory() as $row)
        <tr><td>{{ $row['label'] }}</td><td>Ingreso</td><td class="num income">${{ number_format($row['amount'], 2) }}</td></tr>
    @endforeach
    @foreach ($summary->expenseByCategory() as $row)
        <tr><td>{{ $row['label'] }}</td><td>Egreso</td><td class="num expense">${{ number_format($row['amount'], 2) }}</td></tr>
    @endforeach
    @if ($summary->budget > 0)
        <tr class="totals"><td colspan="2">Presupuesto de egresos ejercido ({{ $summary->budgetUsedPercent() }}%)</td><td class="num">${{ number_format($summary->expense, 2) }} de ${{ number_format($summary->budget, 2) }}</td></tr>
    @endif
</table>

<h2>Movimientos del mes</h2>
<table class="data">
    <tr><th>Fecha</th><th>Tipo</th><th>Categoría</th><th>Concepto</th><th>Comprobante</th><th class="num">Monto</th></tr>
    @forelse ($movements as $m)
        <tr class="{{ $m->isCancelled() ? 'cancelled' : '' }}">
            <td>{{ $m->date->format('d/m/Y') }}</td>
            <td>{{ \App\Models\FinancialMovement::TYPES[$m->type] ?? $m->type }}</td>
            <td>{{ \App\Models\FinancialMovement::categoryLabel($m->category) }}</td>
            <td>{{ $m->concept }}@if ($m->party) · {{ $m->party }}@endif @if ($m->isCancelled()) (cancelado: {{ $m->cancel_reason }})@endif</td>
            <td>{{ $m->receipt ? 'Recibo '.$m->receipt->formattedFolio() : (\App\Models\FinancialMovement::VOUCHERS[$m->voucher_type] ?? '') }}</td>
            <td class="num {{ $m->isIncome() ? 'income' : 'expense' }}">{{ $m->isIncome() ? '+' : '-' }}${{ number_format((float) $m->amount, 2) }}</td>
        </tr>
    @empty
        <tr><td colspan="6">Sin movimientos en el mes.</td></tr>
    @endforelse
</table>

<table class="sign">
    <tr>
        <td><div class="line">Cerró: {{ $closedBy }}</div></td>
        <td>
            @if ($requiresSignature)
                <div class="line">Revisión del Comité de Vigilancia<br>(firma electrónica registrada en Rumbo)</div>
            @endif
        </td>
    </tr>
</table>
</body>
</html>
