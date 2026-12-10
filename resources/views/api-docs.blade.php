<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>API Documentation · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
    <style>
        body {
            margin: 0;
            background: #F3F6FC;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .dsc-topbar {
            background: linear-gradient(135deg, #1E64F0 0%, #1552D6 100%);
            color: #FFFFFF;
            padding: 14px 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 4px 18px rgba(27, 100, 242, 0.2);
        }
        .dsc-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .dsc-brand img {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1.5px solid rgba(255, 255, 255, 0.35);
        }
        .dsc-brand h1 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -0.2px;
        }
        .dsc-brand p {
            margin: 2px 0 0;
            font-size: 12px;
            color: #DBEAFE;
        }
        .dsc-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .dsc-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .dsc-btn-ghost {
            background: rgba(255, 255, 255, 0.15);
            color: #FFFFFF;
            border: 1px solid rgba(255, 255, 255, 0.28);
        }
        .dsc-btn-ghost:hover {
            background: rgba(255, 255, 255, 0.26);
        }
        .dsc-btn-white {
            background: #FFFFFF;
            color: #1B64F2;
        }
        .dsc-btn-white:hover {
            background: #EFF6FF;
        }
        .dsc-guide {
            max-width: 1420px;
            margin: 18px auto 0;
            padding: 0 20px;
        }
        .dsc-guide-box {
            background: #FFFFFF;
            border: 1px solid #DBEAFE;
            border-left: 4px solid #1B64F2;
            border-radius: 14px;
            padding: 14px 18px;
            font-size: 13px;
            color: #334155;
            line-height: 1.55;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }
        .dsc-guide-box strong {
            color: #0F172A;
        }
        .dsc-guide-box code {
            background: #EFF6FF;
            color: #1B64F2;
            padding: 2px 6px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
        }
        .swagger-ui .topbar {
            display: none;
        }
        .swagger-ui .wrapper {
            max-width: 1460px;
        }
    </style>
</head>
<body>
    <header class="dsc-topbar">
        <div class="dsc-brand">
            <img src="{{ asset('favicon.png') }}" alt="DSC Logo">
            <div>
                <h1>Digital Solusi Cerdas · Web Service API Docs</h1>
                <p>OpenAPI 3.0 · JWT Bearer Authentication · Multi-Platform (Android Flutter & Web Admin)</p>
            </div>
        </div>
        <div class="dsc-actions">
            <a href="{{ route('api.docs.spec') }}" target="_blank" class="dsc-btn dsc-btn-ghost">
                OpenAPI JSON
            </a>
            <a href="{{ route('admin.api-monitor.index') }}" class="dsc-btn dsc-btn-white">
                &larr; Kembali ke Web Service Monitor
            </a>
        </div>
    </header>

    <div class="dsc-guide">
        <div class="dsc-guide-box">
            <strong>Cara Uji Coba Langsung (Live Try It Out):</strong>
            1) Buka <code>POST /api/v1/auth/login</code> &rarr; klik <strong>Try it out</strong> &rarr; <strong>Execute</strong> untuk mendapatkan <strong>JWT Token</strong> (<code>eyJ...</code>).
            2) Salin nilai <code>token</code>, klik tombol <strong>Authorize</strong> di kanan atas, tempel token lalu klik <strong>Authorize</strong>.
            3) Semua endpoint privat &amp; <code>/api/v1/admin/*</code> kini siap diuji langsung dari browser!
        </div>
    </div>

    <div id="swagger-ui"></div>

    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        window.addEventListener('load', function () {
            window.ui = SwaggerUIBundle({
                url: "{{ route('api.docs.spec') }}",
                dom_id: '#swagger-ui',
                deepLinking: true,
                persistAuthorization: true,
                displayRequestDuration: true,
                docExpansion: 'list',
                filter: true,
                presets: [
                    SwaggerUIBundle.presets.apis,
                ],
            });
        });
    </script>
</body>
</html>
