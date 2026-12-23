<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Keaslian Dokumen — {{ $data['penerbit']['nama_sekolah'] ?? 'Sekolah' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        :root {
            --cream: #F7F2EA;
            --paper: #FFFFFF;
            --navy: #1C2B5A;
            --navy-soft: #EEF1F8;
            --ink: #141C30;
            --muted: #667085;
            --line: #E3D6C1;
            --brand: #FF7A1A;
            --ok: #047857;
            --ok-bg: #ECFDF5;
            --ok-line: #A7F3D0;
            --warn: #B45309;
            --warn-bg: #FFFBEB;
            --warn-line: #FDE68A;
            --bad: #B91C1C;
            --bad-bg: #FEF2F2;
            --bad-line: #FECACA;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Poppins', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: radial-gradient(circle at top left, #FFF7EE 0, var(--cream) 48%, #EFE7D9 100%);
            color: var(--ink);
            min-height: 100vh;
            padding: 20px 14px 36px;
        }
        .wrap { max-width: 640px; margin: 0 auto; }
        .brand {
            display: flex; align-items: center; gap: 12px;
            margin: 4px 2px 16px;
        }
        .brand-mark {
            width: 44px; height: 44px; border-radius: 13px; flex: 0 0 44px;
            background: var(--navy); color: #fff;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 10px 24px -12px rgba(28,43,90,.55);
        }
        .brand-name { font-size: 15px; font-weight: 700; color: var(--navy); line-height: 1.25; }
        .brand-sub { font-size: 11px; color: var(--muted); letter-spacing: .02em; margin-top: 2px; }
        .card {
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 18px 40px -28px rgba(13,22,48,.38);
            overflow: hidden;
        }
        .status {
            padding: 22px 20px 20px;
            display: flex; gap: 14px; align-items: flex-start;
            border-bottom: 1px solid var(--line);
        }
        .status.valid { background: linear-gradient(135deg, var(--ok-bg), #fff); }
        .status.superseded { background: linear-gradient(135deg, var(--warn-bg), #fff); }
        .status.revoked { background: linear-gradient(135deg, var(--bad-bg), #fff); }
        .status-icon {
            width: 48px; height: 48px; border-radius: 14px; flex: 0 0 48px;
            display: flex; align-items: center; justify-content: center;
            color: #fff;
        }
        .valid .status-icon { background: var(--ok); }
        .superseded .status-icon { background: var(--warn); }
        .revoked .status-icon { background: var(--bad); }
        .status-label {
            display: inline-block; font-size: 10px; font-weight: 700; letter-spacing: .08em;
            text-transform: uppercase; padding: 3px 8px; border-radius: 999px; margin-bottom: 6px;
        }
        .valid .status-label { background: var(--ok-bg); color: var(--ok); border: 1px solid var(--ok-line); }
        .superseded .status-label { background: var(--warn-bg); color: var(--warn); border: 1px solid var(--warn-line); }
        .revoked .status-label { background: var(--bad-bg); color: var(--bad); border: 1px solid var(--bad-line); }
        .status-title { margin: 0; font-size: 17px; line-height: 1.3; color: var(--ink); font-weight: 700; }
        .status-msg { margin: 6px 0 0; font-size: 12.5px; line-height: 1.55; color: #475467; }
        .note {
            margin: 0 20px 18px; padding: 12px 14px; border-radius: 12px;
            background: var(--warn-bg); border: 1px solid var(--warn-line);
            font-size: 12.5px; line-height: 1.55; color: #78350F;
        }
        .note a { color: var(--navy); font-weight: 600; }
        .body { padding: 18px 20px 20px; }
        .section-title {
            font-size: 10.5px; text-transform: uppercase; letter-spacing: .1em;
            color: var(--muted); font-weight: 700; margin: 0 0 10px;
        }
        .rows { border: 1px solid var(--line); border-radius: 12px; overflow: hidden; margin-bottom: 18px; }
        .row { display: flex; gap: 12px; padding: 9px 12px; border-bottom: 1px solid #F0E8DA; font-size: 12.5px; }
        .row:last-child { border-bottom: none; }
        .row .k { flex: 0 0 38%; color: var(--muted); }
        .row .v { flex: 1; min-width: 0; font-weight: 500; color: var(--ink); overflow-wrap: anywhere; }
        .seal {
            border: 1px solid var(--navy-soft); background: #FAFBFE;
            border-radius: 14px; padding: 14px; display: flex; gap: 12px; align-items: flex-start;
            margin-bottom: 14px;
        }
        .seal-icon { color: var(--navy); flex: 0 0 auto; margin-top: 1px; }
        .seal-title { font-size: 12.5px; font-weight: 600; color: var(--navy); line-height: 1.45; margin: 0; }
        .seal-sub { font-size: 11.5px; color: var(--muted); line-height: 1.5; margin: 4px 0 0; }
        details { border: 1px dashed var(--line); border-radius: 12px; padding: 10px 12px; }
        summary { cursor: pointer; font-size: 12px; font-weight: 600; color: var(--navy); }
        .hash-block { margin-top: 10px; }
        .hash-label { font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); margin-bottom: 3px; }
        .hash { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 10.5px; color: #344054; word-break: break-all; background: #F8F3EA; border-radius: 8px; padding: 7px 9px; }
        .footer { text-align: center; font-size: 11px; color: #736C62; line-height: 1.6; margin-top: 18px; }
        .footer strong { color: var(--navy); font-weight: 600; }
        @media (min-width: 640px) {
            body { padding-top: 36px; }
            .body { padding: 22px 24px 24px; }
            .status { padding: 26px 24px 22px; }
            .note { margin-left: 24px; margin-right: 24px; }
        }
    </style>
</head>
<body>
@php
    $sigValid = (bool) ($data['tanda_tangan']['valid'] ?? false);
    $rawStatus = $data['status'] ?? 'tidak_diketahui';
    $tone = match (true) {
        $rawStatus === 'valid' && $sigValid => 'valid',
        $rawStatus === 'superseded' && $sigValid => 'superseded',
        default => 'revoked',
    };
    $label = match (true) {
        ! $sigValid => 'Tanda Tangan Tidak Valid',
        $rawStatus === 'valid' => 'Dokumen Sah',
        $rawStatus === 'superseded' => 'Sudah Digantikan',
        $rawStatus === 'revoked' => 'Dokumen Dicabut',
        default => 'Tidak Diketahui',
    };
@endphp
<div class="wrap">
    <div class="brand">
        <div class="brand-mark" aria-hidden="true">
            @if ($tone === 'valid')
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
            @elseif ($tone === 'superseded')
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
            @else
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            @endif
        </div>
        <div>
            <div class="brand-name">{{ $data['penerbit']['nama_sekolah'] ?? 'Sekolah' }}</div>
            <div class="brand-sub">
                Verifikasi Keaslian Dokumen
                @if (! empty($data['penerbit']['npsn']))
                    · NPSN {{ $data['penerbit']['npsn'] }}
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="status {{ $tone }}">
            <div class="status-icon" aria-hidden="true">
                @if ($tone === 'valid')
                    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                @elseif ($tone === 'superseded')
                    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
                @else
                    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                @endif
            </div>
            <div>
                <span class="status-label">{{ $label }}</span>
                <h1 class="status-title">{{ $data['dokumen']['jenis_label'] ?? 'Dokumen' }}</h1>
                <p class="status-msg">{{ $data['message'] ?? '' }}</p>
            </div>
        </div>

        @if ($tone === 'superseded' && ! empty($data['digantikan_oleh']))
            <div class="note">
                Dokumen ini masih tercatat sebagai dokumen sah yang pernah diterbitkan, tetapi datanya sudah diperbarui/dicetak ulang.
                Versi terbaru: <strong>{{ $data['digantikan_oleh']['serial'] }}</strong>
                @if (! empty($data['digantikan_oleh']['diterbitkan_wib']))
                    ({{ $data['digantikan_oleh']['diterbitkan_wib'] }})
                @endif.
                <a href="{{ $data['digantikan_oleh']['url'] }}">Buka verifikasi versi terbaru</a>.
            </div>
        @endif

        <div class="body">
            <h2 class="section-title">Keterangan Dokumen</h2>
            <div class="rows">
                <div class="row"><div class="k">Jenis Dokumen</div><div class="v">{{ $data['dokumen']['jenis_label'] ?? '-' }}</div></div>
                <div class="row"><div class="k">Nomor Seri</div><div class="v">{{ $data['dokumen']['serial'] ?? '-' }}</div></div>
                <div class="row"><div class="k">Nama Siswa</div><div class="v">{{ $data['siswa']['nama'] ?? '-' }}</div></div>
                <div class="row"><div class="k">NISN</div><div class="v">{{ $data['siswa']['nisn_masked'] ?? '-' }}</div></div>
                <div class="row"><div class="k">NIPD</div><div class="v">{{ $data['siswa']['nipd'] ?: '-' }}</div></div>
                @if (! empty($data['siswa']['rombel']))
                    <div class="row"><div class="k">Rombel</div><div class="v">{{ $data['siswa']['rombel'] }}</div></div>
                @endif
                @if (! empty($data['siswa']['tahun_ajaran']))
                    <div class="row"><div class="k">Tahun Ajaran</div><div class="v">{{ $data['siswa']['tahun_ajaran'] }}</div></div>
                @endif
                <div class="row"><div class="k">Tanggal Dokumen</div><div class="v">{{ $data['dokumen']['tanggal_dokumen'] ?? '-' }}</div></div>
                <div class="row"><div class="k">Diterbitkan</div><div class="v">{{ $data['dokumen']['diterbitkan_wib'] ?? '-' }}</div></div>
                <div class="row"><div class="k">Penerbit</div><div class="v">{{ $data['penerbit']['nama_sekolah'] ?? '-' }}</div></div>
                <div class="row"><div class="k">Kepala Sekolah</div><div class="v">{{ $data['penandatangan']['nama'] ?: '-' }}</div></div>
                <div class="row"><div class="k">NIP</div><div class="v">{{ $data['penandatangan']['nip'] ?: '-' }}</div></div>
            </div>

            <div class="seal">
                <div class="seal-icon" aria-hidden="true">
                    @if ($sigValid)
                        <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                    @else
                        <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
                    @endif
                </div>
                <div>
                    <p class="seal-title">Diverifikasi secara digital oleh {{ $data['penerbit']['nama_sekolah'] ?? 'Sekolah' }}</p>
                    <p class="seal-sub">
                        Tanda tangan: <strong>{{ $sigValid ? 'SAH' : 'TIDAK VALID' }}</strong>
                        ({{ $data['tanda_tangan']['algoritma'] ?? 'RSA-SHA256' }}).
                        Dokumen ini diterbitkan dan dicatat oleh sistem sekolah.
                    </p>
                </div>
            </div>

            <details>
                <summary>Lihat sidik jari dokumen</summary>
                <div class="hash-block">
                    <div class="hash-label">SHA-256 isi dokumen</div>
                    <div class="hash">{{ $data['dokumen']['content_sha256'] ?? '-' }}</div>
                </div>
                @if (! empty($data['dokumen']['pdf_sha256']))
                    <div class="hash-block">
                        <div class="hash-label">SHA-256 berkas PDF</div>
                        <div class="hash">{{ $data['dokumen']['pdf_sha256'] }}</div>
                    </div>
                @endif
                <p class="seal-sub" style="margin-top:10px;">
                    Untuk memastikan berkas PDF tidak diubah, cocokkan sidik jari PDF melalui API verifikasi.
                </p>
            </details>
        </div>
    </div>

    <div class="footer">
        Halaman ini hanya menampilkan data minimum yang diperlukan untuk verifikasi keaslian.<br>
        <strong>{{ $data['penerbit']['nama_sekolah'] ?? 'Sekolah' }}</strong>
    </div>
</div>
</body>
</html>
