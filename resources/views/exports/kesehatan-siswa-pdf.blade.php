<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        h2 { font-size: 12px; margin: 0 0 12px; color: #4b5563; font-weight: normal; }
        .meta { margin-bottom: 12px; }
        .meta td { padding: 2px 8px 2px 0; vertical-align: top; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #d1d5db; padding: 5px 6px; }
        table.data th { background: #f3f4f6; font-size: 10px; text-transform: uppercase; }
        .muted { color: #6b7280; font-size: 10px; margin-top: 14px; }
    </style>
</head>
<body>
    <h1>Riwayat Kesehatan Siswa</h1>
    <h2>SD Negeri Kedungrejo &middot; SISKEDO</h2>

    <table class="meta">
        <tr><td>Nama Siswa</td><td>: <strong>{{ $siswa->nama_lengkap }}</strong></td></tr>
        <tr><td>NISN / NIPD</td><td>: {{ $siswa->nisn ?: '-' }} / {{ $siswa->nipd ?: '-' }}</td></tr>
        <tr><td>Tahun Pelajaran</td><td>: {{ $tahunAjaranLabel }}</td></tr>
        <tr><td>Dicetak</td><td>: {{ $printedAt->format('d/m/Y H:i') }}</td></tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:28px;">No</th>
                <th>Tanggal</th>
                <th>Tahun Ajaran</th>
                <th>Semester</th>
                <th>TB (cm)</th>
                <th>BB (kg)</th>
                <th>LK (cm)</th>
                <th>BMI</th>
                <th>Kategori</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $row)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $row->tanggal_periode?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $row->tahunAjaran?->tahun_ajaran ?? ($row->tahun_ajaran ?? '-') }}</td>
                    <td>{{ $row->semester ?? '-' }}</td>
                    <td>{{ $row->tinggi_badan !== null ? number_format((float)$row->tinggi_badan, 1) : '-' }}</td>
                    <td>{{ $row->berat_badan !== null ? number_format((float)$row->berat_badan, 1) : '-' }}</td>
                    <td>{{ $row->lingkar_kepala !== null ? number_format((float)$row->lingkar_kepala, 1) : '-' }}</td>
                    <td>{{ $row->bmi_nilai !== null ? number_format((float)$row->bmi_nilai, 2) : '-' }}</td>
                    <td>{{ $row->bmi_kategori ?? '-' }}</td>
                    <td>{{ $row->catatan ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center; color:#6b7280;">Belum ada data riwayat kesehatan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted">Kategori BMI adalah indikator sederhana (bukan diagnosis klinis/BMI-for-age WHO). Dicetak dari SISKEDO.</p>
</body>
</html>
