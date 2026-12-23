<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Tidak Ditemukan</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0; min-height: 100vh;
            font-family: 'Poppins', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: radial-gradient(circle at top left, #FFF7EE 0, #F7F2EA 48%, #EFE7D9 100%);
            color: #141C30; display: flex; align-items: center; justify-content: center;
            padding: 24px 16px;
        }
        .card {
            max-width: 460px; width: 100%; background: #fff;
            border: 1px solid #E3D6C1; border-radius: 18px; padding: 28px 24px;
            text-align: center; box-shadow: 0 18px 40px -28px rgba(13,22,48,.38);
        }
        .icon {
            width: 54px; height: 54px; margin: 0 auto 14px; border-radius: 16px;
            background: #FEF2F2; color: #B91C1C; display: flex; align-items: center; justify-content: center;
        }
        h1 { font-size: 18px; margin: 0 0 8px; color: #1C2B5A; }
        p { font-size: 13px; line-height: 1.6; color: #667085; margin: 0; }
        .code {
            margin-top: 16px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11px; color: #736C62; background: #F8F3EA; border-radius: 8px; padding: 8px 10px;
            overflow-wrap: anywhere;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon" aria-hidden="true">
            <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
        </div>
        <h1>Dokumen Tidak Ditemukan</h1>
        <p>Kode verifikasi pada QR tidak cocok dengan dokumen yang pernah diterbitkan. Pastikan QR dipindai dengan benar atau periksa kembali keaslian dokumen.</p>
        <div class="code">Kode: {{ $token }}</div>
    </div>
</body>
</html>
