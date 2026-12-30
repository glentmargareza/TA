<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Terjadi Kendala') | Jeep Wukirsari</title>
    <link rel="icon" type="image/webp" href="{{ asset('img/logo.webp') }}">
    <style>
        body {
            margin: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #F7F7F2;
            color: #19231A;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            box-sizing: border-box;
        }
        .card {
            width: 100%;
            max-width: 480px;
            background: #FFFFFF;
            border: 1px solid #E2EAE3;
            border-radius: 24px;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 8px 24px rgba(20, 43, 22, 0.06);
        }
        .code {
            display: inline-block;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.06em;
            color: #1E3F20;
            background: #E8EFE9;
            padding: 6px 14px;
            border-radius: 9999px;
            margin-bottom: 16px;
        }
        h1 {
            font-size: 24px;
            line-height: 1.3;
            margin: 0 0 12px;
            color: #19231A;
        }
        p {
            font-size: 15px;
            line-height: 1.6;
            color: #526054;
            margin: 0 0 28px;
        }
        .actions {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }
        a.btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 22px;
            border-radius: 9999px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: opacity 0.15s ease;
        }
        a.btn-primary {
            background: #1E3F20;
            color: #FFFFFF;
        }
        a.btn-secondary {
            background: #E8EFE9;
            color: #1E3F20;
        }
        a.btn:hover { opacity: 0.9; }
        a.btn:focus-visible { outline: 2px solid #1E3F20; outline-offset: 2px; }
    </style>
</head>
<body>
    <main class="card">
        <div class="code">KODE @yield('code')</div>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke Beranda</a>
            @yield('secondary_action')
        </div>
    </main>
</body>
</html>
