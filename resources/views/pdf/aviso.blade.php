<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Aviso de privacidad {{ $notice->version }}</title>
<style>
    @page { margin: 2cm 2cm 2.2cm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #1f2937; line-height: 1.5; }
    .header { border-bottom: 2px solid {{ $org->primary_color ?? '#0f766e' }}; padding-bottom: 8px; margin-bottom: 14px; }
    .header .name { font-size: 14px; font-weight: bold; }
    .header .meta { font-size: 9px; color: #6b7280; }
    h1 { font-size: 16px; margin: 10px 0 6px; }
    h2 { font-size: 12.5px; margin: 14px 0 4px; }
    h3 { font-size: 11px; margin: 10px 0 4px; }
    p { margin: 0 0 6px; }
    ul, ol { margin: 0 0 6px 18px; padding: 0; }
    blockquote { border: 1px solid #f59e0b; background: #fffbeb; margin: 0 0 10px; padding: 6px 10px; }
    .footer { position: fixed; bottom: -1.4cm; left: 0; right: 0; font-size: 8.5px; color: #6b7280; text-align: center; }
    .draft { color: #b91c1c; font-weight: bold; }
</style>
</head>
<body>
    <div class="footer">
        {{ $org->name }} · Aviso de privacidad versión {{ $notice->version }}
        @if ($notice->published_at) · Publicado el {{ $notice->published_at->timezone('America/Mexico_City')->translatedFormat('j \d\e F \d\e Y') }} @endif
    </div>

    <div class="header">
        <div class="name">{{ $org->legal_name ?: $org->name }}</div>
        <div class="meta">
            {{ collect([$org->address, $org->city, $org->state])->filter()->implode(', ') }}
            @if ($org->phone) · Tel. {{ $org->phone }} @endif
            @if ($org->privacy_email) · {{ $org->privacy_email }} @endif
        </div>
        <div class="meta">
            Versión {{ $notice->version }}
            @if ($notice->status === 'draft') · <span class="draft">BORRADOR — sin publicar</span>
            @elseif ($notice->status === 'retired') · <span class="draft">Versión retirada</span>
            @endif
        </div>
    </div>

    {!! $html !!}
</body>
</html>
