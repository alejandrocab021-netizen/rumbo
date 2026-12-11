<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Ficha {{ $resident->folio }}</title>
<style>
    @page { margin: 28px 36px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2933; }
    .header { border-bottom: 2px solid {{ config('rumbo.brand_color') }}; padding-bottom: 10px; margin-bottom: 14px; }
    .header table { width: 100%; }
    .logo { width: 56px; height: 56px; }
    .badge { display: inline-block; width: 52px; height: 52px; line-height: 52px; text-align: center; color: #fff; font-size: 18px; font-weight: bold; border-radius: 8px; background: {{ config('rumbo.brand_color') }}; }
    .org-name { font-size: 15px; font-weight: bold; }
    .muted { color: #6b7280; }
    h1 { font-size: 18px; margin: 0 0 2px; }
    h2 { font-size: 12px; text-transform: uppercase; letter-spacing: .5px; color: #374151; margin: 16px 0 6px; border-bottom: 1px solid #e5e7eb; padding-bottom: 3px; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data td { padding: 4px 6px; vertical-align: top; }
    table.data td.k { width: 32%; color: #6b7280; }
    table.list { width: 100%; border-collapse: collapse; }
    table.list th { text-align: left; font-size: 10px; color: #6b7280; border-bottom: 1px solid #e5e7eb; padding: 4px 6px; }
    table.list td { padding: 4px 6px; border-bottom: 1px solid #f3f4f6; }
    .note { margin-top: 18px; padding: 8px 10px; background: #f9fafb; border: 1px solid #e5e7eb; font-size: 10px; color: #4b5563; }
    .footer { position: fixed; bottom: -10px; left: 0; right: 0; font-size: 9px; color: #9ca3af; text-align: center; }
</style>
</head>
<body>
<div class="header">
    <table>
        <tr>
            <td style="width: 64px">
                @if ($logo)
                    <img src="{{ $logo }}" class="logo" alt="">
                @else
                    <span class="badge">{{ mb_strtoupper(mb_substr($org->displayName(), 0, 1)) }}</span>
                @endif
            </td>
            <td>
                <div class="org-name">{{ $org->legal_name ?: $org->name }}</div>
                <div class="muted">
                    {{ collect([$org->address, $org->city, $org->state])->filter()->implode(', ') }}
                    @if ($org->phone) · Tel. {{ $org->phone }} @endif
                </div>
            </td>
            <td style="text-align: right" class="muted">
                Ficha del residente<br>
                <strong style="color:#1f2933; font-size: 13px">{{ $resident->folio }}</strong>
            </td>
        </tr>
    </table>
</div>

@if ($photo)
    <img src="{{ $photo }}" alt="" style="float: right; width: 84px; height: 84px; object-fit: cover; border: 1px solid #e5e7eb">
@endif
<h1>{{ $resident->fullName() }}</h1>
<div class="muted">
    {{ \App\Models\Resident::STATUSES[$resident->status] ?? $resident->status }}
    · Ingreso {{ $resident->admission_date->translatedFormat('j \d\e F \d\e Y') }}
    @if ($resident->isActive()) · Semana {{ $week }} de {{ $resident->program_weeks }} @endif
</div>

<h2>Datos generales</h2>
<table class="data">
    <tr><td class="k">Fecha de nacimiento</td><td>{{ $resident->birth_date ? $resident->birth_date->translatedFormat('j \d\e F \d\e Y').' ('.$resident->birth_date->age.' años)' : '—' }}</td></tr>
    <tr><td class="k">Sexo</td><td>{{ ['M' => 'Masculino', 'F' => 'Femenino'][$resident->sex] ?? '—' }}</td></tr>
    <tr><td class="k">CURP</td><td>{{ $resident->curp ?: '—' }}</td></tr>
    <tr><td class="k">Teléfono</td><td>{{ $resident->phone ?: '—' }}</td></tr>
    <tr><td class="k">Correo electrónico</td><td>{{ $resident->email ?: '—' }}</td></tr>
    <tr><td class="k">Domicilio</td><td>{{ $resident->address ?: '—' }}</td></tr>
</table>

<h2>Ingreso y estancia</h2>
<table class="data">
    <tr><td class="k">Tipo de ingreso</td><td>{{ \App\Models\Resident::ADMISSION_TYPES[$resident->admission_type ?? ''] ?? '—' }}</td></tr>
    <tr><td class="k">Área y cama</td><td>{{ $resident->area?->name ?? '—' }}@if ($resident->bed) · cama {{ $resident->bed->label }}@endif</td></tr>
    <tr><td class="k">Terapeuta asignado</td><td>{{ $resident->therapist?->name ?? '—' }}</td></tr>
    <tr><td class="k">Médico responsable</td><td>{{ $resident->physician?->name ?? '—' }}</td></tr>
    <tr><td class="k">Cuota de recuperación</td><td>{{ $resident->monthly_fee !== null ? '$'.number_format((float) $resident->monthly_fee, 2).' mensuales' : '—' }}</td></tr>
    @if ($resident->planned_discharge_date && ! $resident->discharge_date)
        <tr><td class="k">Salida programada</td><td>{{ $resident->planned_discharge_date->translatedFormat('j \d\e F \d\e Y') }}</td></tr>
    @endif
    @if ($resident->discharge_date)
        <tr><td class="k">Fecha de egreso</td><td>{{ $resident->discharge_date->translatedFormat('j \d\e F \d\e Y') }}</td></tr>
    @endif
</table>

<h2>Familiares designados</h2>
@if ($resident->familyMembers->isEmpty())
    <p>Sin familiares designados.</p>
@else
    <table class="list">
        <tr><th>Nombre</th><th>Parentesco</th><th>Teléfono</th></tr>
        @foreach ($resident->familyMembers as $family)
            <tr><td>{{ $family->name }}</td><td>{{ $family->relationship ?: '—' }}</td><td>{{ $family->phone ?: '—' }}</td></tr>
        @endforeach
    </table>
@endif

@if ($resident->planItems->isNotEmpty())
    <h2>Plan de tratamiento</h2>
    <table class="list">
        <tr><th>Terapia</th><th>Responsable</th><th>Frecuencia</th><th>Estatus</th></tr>
        @foreach ($resident->planItems as $item)
            <tr>
                <td>{{ \App\Models\TreatmentPlanItem::TYPES[$item->therapy_type] ?? $item->therapy_type }}</td>
                <td>{{ $item->responsible?->name ?? '—' }}</td>
                <td>{{ $item->frequency }}</td>
                <td>{{ \App\Models\TreatmentPlanItem::STATUSES[$item->status] ?? $item->status }}</td>
            </tr>
        @endforeach
    </table>
@endif

<h2>Consentimientos</h2>
<table class="list">
    <tr><th>Consentimiento</th><th>Detalle</th><th>Estado</th></tr>
    @forelse ($consents as $c)
        <tr><td>{{ $c['label'] }}</td><td>{{ $c['detail'] ?? '—' }}</td><td>{{ $c['granted'] ? 'Otorgado' : 'No otorgado' }}</td></tr>
    @empty
        <tr><td colspan="3" class="muted">Sin consentimientos registrados.</td></tr>
    @endforelse
</table>

<div class="note">
    Documento confidencial. Contiene datos personales protegidos por la Ley Federal de Protección de Datos
    Personales en Posesión de los Particulares. No incluye notas clínicas.
</div>

<div class="footer">
    Generado el {{ $generatedAt->translatedFormat('j \d\e F \d\e Y, H:i') }} por {{ $generatedBy }} · {{ $org->displayName() }}
</div>
</body>
</html>
