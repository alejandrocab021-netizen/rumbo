<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Consentimiento para el tratamiento de datos personales</title>
<style>
    @page { margin: 1.8cm 2cm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1f2937; line-height: 1.45; }
    .header { border-bottom: 2px solid {{ $org->primary_color ?? '#0f766e' }}; padding-bottom: 8px; margin-bottom: 12px; }
    .header .name { font-size: 14px; font-weight: bold; }
    .meta { font-size: 9px; color: #6b7280; }
    h1 { font-size: 14px; margin: 6px 0 8px; text-align: center; }
    h2 { font-size: 11px; margin: 12px 0 6px; text-transform: uppercase; letter-spacing: .03em; color: #374151; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 5px 6px; vertical-align: top; }
    .fields td { border-bottom: 1px solid #9ca3af; height: 18px; }
    .fields .label { width: 28%; border-bottom: none; color: #4b5563; }
    .consents th { background: #f3f4f6; text-align: left; font-size: 9.5px; }
    .consents td { border-bottom: 1px solid #e5e7eb; }
    .box { display: inline-block; width: 10px; height: 10px; border: 1px solid #374151; margin-right: 4px; vertical-align: middle; }
    .center { text-align: center; }
    .sign td { padding-top: 46px; text-align: center; width: 50%; }
    .sign .line { border-top: 1px solid #374151; padding-top: 4px; margin: 0 18px; }
    .note { font-size: 9px; color: #6b7280; }
    .tag { font-size: 8.5px; color: #b45309; }
</style>
</head>
<body>
    <div class="header">
        <div class="name">{{ $org->legal_name ?: $org->name }}</div>
        <div class="meta">
            {{ collect([$org->address, $org->city, $org->state])->filter()->implode(', ') }}
            @if ($org->phone) · Tel. {{ $org->phone }} @endif
        </div>
        <div class="meta">
            Responsable de datos personales: {{ $org->privacy_officer ?: '—' }}
            @if ($org->privacy_email) · {{ $org->privacy_email }} @endif
        </div>
    </div>

    <h1>Consentimiento para el tratamiento de datos personales</h1>

    <p>
        Declaro que se me dio a conocer el aviso de privacidad integral de {{ $org->name }}
        @if ($notice) (versión {{ $notice->version }}) @endif,
        que leí y entendí su contenido, en particular el tratamiento de mis datos personales sensibles de salud,
        las finalidades necesarias y voluntarias, las transferencias y los medios para ejercer mis derechos ARCO
        y revocar mi consentimiento.
    </p>

    <h2>Datos del titular</h2>
    <table class="fields">
        <tr><td class="label">Nombre completo</td><td>{{ $resident?->fullName() }}</td></tr>
        <tr><td class="label">Folio de residente</td><td>{{ $resident?->folio }}</td></tr>
        <tr><td class="label">Fecha de nacimiento</td><td>{{ $resident?->birth_date?->format('d/m/Y') }}</td></tr>
        <tr><td class="label">Teléfono</td><td>{{ $resident?->phone }}</td></tr>
        <tr><td class="label">Identificación oficial (tipo y número)</td><td></td></tr>
    </table>

    <h2>Representante legal (si aplica)</h2>
    <table class="fields">
        <tr><td class="label">Nombre completo</td><td></td></tr>
        <tr><td class="label">Parentesco o carácter</td><td></td></tr>
        <tr><td class="label">Documento que acredita la representación</td><td></td></tr>
    </table>

    <h2>Consentimientos</h2>
    <table class="consents">
        <thead>
            <tr><th>Tratamiento</th><th class="center" style="width: 18%">Acepto</th><th class="center" style="width: 18%">No acepto</th></tr>
        </thead>
        <tbody>
            @foreach ($types as $key => $label)
                <tr>
                    <td>
                        {{ $label }}
                        @if (in_array($key, $required, true))
                            <br><span class="tag">Necesario para prestar el servicio</span>
                        @endif
                    </td>
                    <td class="center"><span class="box"></span></td>
                    <td class="center"><span class="box"></span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="note">
        Familiar designado para recibir información (si aceptó compartirla): ______________________________________
    </p>
    <p class="note">
        Puede revocar su consentimiento o ejercer sus derechos ARCO por escrito en el domicilio del centro
        @if ($org->privacy_email) o en {{ $org->privacy_email }} @endif.
        Negarse a las finalidades voluntarias no afecta la prestación del servicio.
    </p>

    <p style="margin-top: 14px;">Lugar y fecha: {{ $org->city ?: '________________' }}, a ______ de __________________ de ________.</p>

    <table class="sign">
        <tr>
            <td><div class="line">Firma del titular</div></td>
            <td><div class="line">Firma del representante legal (si aplica)</div></td>
        </tr>
        <tr>
            <td><div class="line">Nombre y firma de quien recaba por el centro</div></td>
            <td><div class="line">Testigo</div></td>
        </tr>
    </table>
</body>
</html>
