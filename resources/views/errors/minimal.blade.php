<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ current_organization()?->system_name ?: (current_organization()?->displayName() ?? config('app.name', 'Rumbo')) }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: #F4F6F2;
            color: #1D2B2E;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .card {
            width: 100%;
            max-width: 460px;
            background: #fff;
            border: 1px solid #E2E7E1;
            border-radius: 16px;
            padding: 36px 32px;
            text-align: center;
        }
        .code {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 64px;
            height: 40px;
            padding: 0 14px;
            border-radius: 999px;
            background: #E3EFEC;
            color: #174744;
            font-weight: 600;
            font-size: 15px;
            letter-spacing: .04em;
        }
        h1 {
            margin: 20px 0 8px;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 26px;
            line-height: 1.25;
            font-weight: 600;
            color: #174744;
        }
        p { margin: 0; font-size: 15px; line-height: 1.6; color: #3D4F53; }
        .detail {
            margin-top: 16px;
            padding: 10px 14px;
            border-radius: 10px;
            background: #F4F6F2;
            color: #1D2B2E;
            font-size: 14px;
            font-weight: 500;
        }
        .actions { margin-top: 28px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .btn {
            display: inline-block;
            padding: 12px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid transparent;
        }
        .btn-primary { background: #1F5F5B; color: #fff; }
        .btn-primary:hover { background: #174744; }
        .btn-secondary { background: #fff; color: #1F5F5B; border-color: #CBD3CB; }
        .btn-secondary:hover { background: #F4F6F2; }
        a:focus-visible { outline: 2px solid #1F5F5B; outline-offset: 2px; }
        .brand { margin-top: 28px; font-size: 12px; color: #5A6A6E; }
    </style>
</head>
<body>
    <main class="card">
        <span class="code">@yield('code')</span>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>

        @hasSection('detail')
            <p class="detail">@yield('detail')</p>
        @endif

        <div class="actions">
            @hasSection('actions')
                @yield('actions')
            @else
                <a class="btn btn-primary" href="{{ url('/dashboard') }}">Ir al inicio</a>
                <a class="btn btn-secondary" href="javascript:history.back()">Regresar</a>
            @endif
        </div>

        <p class="brand">{{ config('app.name', 'Rumbo') }} · Sistema de gestión</p>
    </main>
</body>
</html>
