<!DOCTYPE html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unduh Buku Induk PDF - SISKEDO</title>
    <style>
        :root {
            --brand: #1a6b4a; --brand-dark: #14553b; --ink-900: #111827; --ink-700: #374151;
            --ink-500: #6b7280; --ink-300: #d1d5db; --ink-100: #f3f4f6; --ink-50: #f9fafb; --white: #fff;
        }
        * { box-sizing: border-box; }
        body { margin:0; font-family: "Segoe UI", Tahoma, Arial, sans-serif; background: #f0f4f2; color: var(--ink-900); }
        .wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
        .card { width: 100%; max-width: 440px; background: var(--white); border-radius: 14px; padding: 28px; box-shadow: 0 8px 24px rgba(17,24,39,.08); border: 1px solid #e5ebe8; }
        .brand { display:flex; align-items:center; gap:10px; margin-bottom: 18px; }
        .brand-mark { width:36px; height:36px; border-radius:10px; background: var(--brand); color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:14px; }
        .brand-name { font-size: 13px; font-weight: 700; color: var(--brand); letter-spacing: .3px; }
        .brand-sub { font-size: 11px; color: var(--ink-500); }
        h1 { margin: 0 0 6px; font-size: 20px; color: var(--ink-900); }
        p { margin: 0 0 18px; font-size: 13px; color: var(--ink-500); line-height: 1.5; }
        label { display:block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: var(--ink-700); }
        input[type="date"] { width:100%; padding: 10px 12px; border: 1px solid #cfd8d4; border-radius: 10px; font-size: 14px; color: var(--ink-900); background:#fff; }
        input[type="date"]:focus { outline: 2px solid rgba(26,107,74,.18); border-color: var(--brand); }
        .actions { display:flex; gap:10px; margin-top: 18px; }
        .btn { display:inline-flex; align-items:center; justify-content:center; padding: 10px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; text-decoration:none; border:1px solid transparent; cursor:pointer; }
        .btn-primary { background: var(--brand); color:#fff; }
        .btn-primary:hover { background: var(--brand-dark); }
        .btn-ghost { background:#fff; color: var(--ink-700); border-color: #d1d5db; }
        .btn-ghost:hover { background: var(--ink-50); }
        .meta { margin-top: 14px; padding-top: 14px; border-top: 1px solid #edf1ef; font-size: 11px; color: var(--ink-500); }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <div class="brand">
                <div class="brand-mark">S</div>
                <div>
                    <div class="brand-name">SISKEDO</div>
                    <div class="brand-sub">SD Negeri Kedungrejo</div>
                </div>
            </div>

            <h1>Unduh Buku Induk PDF</h1>
            <p>Pilih tanggal cetak untuk <strong>{{ $siswa->nama_lengkap }}</strong>. Dokumen akan diunduh sebagai PDF arsip.</p>

            <form action="{{ route('buku-induk.cetak-process', $siswa) }}" method="POST">
                @csrf
                <label for="tanggal">Tanggal Cetak</label>
                <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', $tanggalDefault ?? date('Y-m-d')) }}" required>

                <div class="actions">
                    <a href="{{ route('buku-induk.show', $siswa) }}" wire:navigate class="btn btn-ghost">Batal</a>
                    <button type="submit" class="btn btn-primary">Generate &amp; Download PDF</button>
                </div>
            </form>

            <div class="meta">Format: PDF (A4) ? Watermark logo sekolah ? KOP identitas sekolah</div>
        </div>
    </div>
</body>
</html>