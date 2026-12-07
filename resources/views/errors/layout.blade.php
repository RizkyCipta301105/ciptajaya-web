{{--
    Halaman error sengaja tidak memakai database, Vite, atau komponen lain:
    halaman ini harus tetap tampil walaupun database atau build sedang bermasalah.
    Karena itu nama toko dan nomor WhatsApp ditulis langsung (sumber: docs/handoff-redesain.md).
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') - Cipta Jaya Printing</title>
    <style>
        :root {
            --paper: #F6F2EA;
            --ink: #1B1A22;
            --ink-deep: #0E0D13;
            --magenta: #C0185A;
            --magenta-deep: #99104A;
            --muted: #57534D;
            --line: #8A837C;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--paper);
            color: var(--ink);
            font-family: 'Archivo Variable', 'Archivo', system-ui, -apple-system, 'Segoe UI', sans-serif;
            line-height: 1.5;
        }
        .cmyk-bar {
            height: 6px;
            background: linear-gradient(90deg, #00A3E0 0 25%, var(--magenta) 25% 50%, #F5C400 50% 75%, var(--ink) 75% 100%);
        }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }
        .card {
            width: 100%;
            max-width: 34rem;
            background: #fff;
            border: 1px solid #D6D3D1;
            border-radius: 16px;
            padding: 28px 24px;
        }
        .brand {
            margin: 0;
            font-size: 1rem;
            font-weight: 900;
            font-stretch: 120%;
        }
        .code {
            margin: 20px 0 0;
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--muted);
        }
        h1 {
            margin: 4px 0 0;
            font-size: 1.625rem;
            line-height: 1.2;
            font-weight: 900;
            font-stretch: 112%;
        }
        p.body {
            margin: 12px 0 0;
            font-size: 0.9375rem;
            color: var(--muted);
        }
        .actions {
            margin-top: 24px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 16px;
            border-radius: 8px;
            border: 1px solid var(--ink);
            font-size: 0.875rem;
            font-weight: 700;
            text-decoration: none;
            color: var(--ink);
            background: #fff;
            cursor: pointer;
        }
        .btn:hover { background: var(--ink); color: #fff; }
        .btn-primary { background: var(--magenta); border-color: var(--magenta); color: #fff; }
        .btn-primary:hover { background: var(--magenta-deep); border-color: var(--magenta-deep); }
        :focus-visible { outline: 2px solid var(--magenta); outline-offset: 2px; }
        @media (min-width: 640px) {
            .card { padding: 36px 40px; }
            h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>
    <div class="cmyk-bar" aria-hidden="true"></div>
    <main>
        <div class="card">
            <p class="brand">Cipta Jaya Printing</p>
            <p class="code">Kode @yield('code')</p>
            <h1>@yield('heading')</h1>
            <p class="body">@yield('body')</p>
            <div class="actions">
                @yield('actions')
            </div>
        </div>
    </main>
    <div class="cmyk-bar" aria-hidden="true"></div>
</body>
</html>
