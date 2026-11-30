<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aviso de privacidad · {{ $org->name }}</title>
    <style>
        :root { --accent: {{ $org->primary_color ?? '#0f766e' }}; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #1f2937; background: #f9fafb; line-height: 1.6; }
        header { background: #fff; border-bottom: 1px solid #e5e7eb; }
        .wrap { max-width: 760px; margin: 0 auto; padding: 0 16px; }
        header .wrap { display: flex; align-items: center; gap: 12px; padding-top: 16px; padding-bottom: 16px; }
        header img { width: 44px; height: 44px; object-fit: contain; border-radius: 8px; }
        .mark { width: 44px; height: 44px; border-radius: 8px; background: var(--accent); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 600; }
        header .name { font-weight: 600; }
        header .sub { font-size: 13px; color: #6b7280; }
        main .wrap { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; margin-top: 24px; margin-bottom: 24px; padding: 24px; }
        .meta { font-size: 13px; color: #6b7280; display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; border-bottom: 1px solid #e5e7eb; padding-bottom: 12px; margin-bottom: 8px; }
        .meta a { color: var(--accent); }
        h1 { font-size: 24px; } h2 { font-size: 18px; margin-top: 28px; } h3 { font-size: 15px; }
        blockquote { margin: 0 0 16px; padding: 10px 14px; border: 1px solid #f59e0b; background: #fffbeb; border-radius: 8px; }
        footer { text-align: center; font-size: 12px; color: #9ca3af; padding-bottom: 24px; }
    </style>
</head>
<body>
    <header>
        <div class="wrap">
            @if ($org->logoUrl())
                <img src="{{ $org->logoUrl() }}" alt="Logotipo de {{ $org->name }}">
            @else
                <div class="mark">{{ mb_strtoupper(mb_substr($org->short_name ?: $org->name, 0, 1)) }}</div>
            @endif
            <div>
                <div class="name">{{ $org->name }}</div>
                <div class="sub">Aviso de privacidad</div>
            </div>
        </div>
    </header>
    <main>
        <div class="wrap">
            <div class="meta">
                <span>Versión {{ $notice->version }} · Publicado el {{ $notice->published_at?->timezone('America/Mexico_City')->translatedFormat('j \d\e F \d\e Y') }}</span>
                <a href="{{ url('/aviso-de-privacidad/pdf') }}">Descargar PDF</a>
            </div>
            {!! $html !!}
        </div>
    </main>
    <footer>{{ $org->legal_name ?: $org->name }}</footer>
</body>
</html>
