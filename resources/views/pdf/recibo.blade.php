{{-- Recibo simple de donativo (no fiscal). Variables: $receipt (App\Models\Receipt), $org (PdfBranding::for) --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recibo {{ $receipt->formattedFolio() }}</title>
    <style>
        @page { margin: 40px 48px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #1D2B2E; }
        .header { width: 100%; border-bottom: 2px solid {{ $org['color'] }}; padding-bottom: 12px; }
        .header td { vertical-align: top; }
        .logo { max-height: 64px; max-width: 140px; }
        .org-name { font-size: 15px; font-weight: bold; }
        .muted { color: #5A6A6E; font-size: 10px; line-height: 1.5; }
        .folio-box { text-align: right; }
        .folio { font-size: 18px; font-weight: bold; color: {{ $org['color'] }}; }
        .body { margin-top: 28px; font-size: 13px; line-height: 1.9; }
        .amount { font-size: 22px; font-weight: bold; margin: 8px 0; }
        .words { font-size: 11px; font-weight: bold; letter-spacing: .3px; }
        .legend { margin-top: 28px; padding: 10px 12px; background: #F4F6F2; font-size: 10px; color: #3D4F53; }
        .signature { margin-top: 70px; width: 260px; border-top: 1px solid #1D2B2E; text-align: center; padding-top: 6px; font-size: 10px; }
        .cancelled { position: fixed; top: 300px; left: 40px; width: 620px; text-align: center; font-size: 80px; font-weight: bold;
            color: rgba(180, 30, 30, .25); transform: rotate(-25deg); letter-spacing: 6px; }
        .cancel-note { margin-top: 18px; padding: 10px 12px; border: 1px solid #B41E1E; color: #B41E1E; font-size: 11px; }
    </style>
</head>
<body>
@if ($receipt->isCancelled())
    <div class="cancelled">CANCELADO</div>
@endif

<table class="header">
    <tr>
        <td style="width: 150px">
            @if ($org['logo'])
                <img class="logo" src="{{ $org['logo'] }}" alt="">
            @endif
        </td>
        <td>
            <div class="org-name">{{ $org['name'] }}</div>
            <div class="muted">
                @if ($org['rfc']) RFC: {{ $org['rfc'] }}<br> @endif
                @if ($org['address']) {{ $org['address'] }}<br> @endif
                @if ($org['phone']) Tel. {{ $org['phone'] }} @endif
                @if ($org['email']) · {{ $org['email'] }} @endif
            </div>
        </td>
        <td class="folio-box" style="width: 150px">
            <div class="muted">RECIBO SIMPLE</div>
            <div class="folio">No. {{ $receipt->formattedFolio() }}</div>
            <div class="muted">{{ $receipt->date->locale('es')->translatedFormat('j \d\e F \d\e Y') }}</div>
        </td>
    </tr>
</table>

<div class="body">
    Recibimos de <strong>{{ $receipt->received_from }}</strong> la cantidad de
    <div class="amount">${{ number_format((float) $receipt->amount, 2) }}</div>
    <div class="words">({{ $receipt->amount_words }})</div>
    por concepto de <strong>{{ $receipt->concept }}</strong>.
</div>

@if ($receipt->legend)
    <div class="legend">{{ $receipt->legend }}</div>
@endif

@if ($receipt->isCancelled())
    <div class="cancel-note">
        Recibo CANCELADO el {{ $receipt->cancelled_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}@if ($receipt->canceller) por {{ $receipt->canceller->name }}@endif.
        Motivo: {{ $receipt->cancel_reason }}
    </div>
@endif

<div class="signature">
    {{ $receipt->issuer?->name ?? 'Nombre y firma' }}<br>
    Recibió por {{ $org['short_name'] }}
</div>
</body>
</html>
