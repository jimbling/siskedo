<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; }
        h1 { font-size: 15px; margin: 0 0 4px; }
        h2 { font-size: 11px; margin: 0 0 10px; color: #4b5563; font-weight: normal; }
        .meta { margin-bottom: 10px; }
        .meta td { padding: 2px 8px 2px 0; vertical-align: top; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #d1d5db; padding: 4px 4px; }
        table.data th { background: #f3f4f6; font-size: 8px; text-transform: uppercase; }
        .muted { color: #6b7280; font-size: 9px; margin-top: 10px; }
    </style>
</head>
<body>
    <h1>Rekap Riwayat Kesehatan Siswa</h1>
    <h2>SD Negeri Kedungrejo &middot; SISKEDO</h2>

    <table class="meta">
        <tr><td>Kelas/Rombel</td><td>: <strong>{{ $kelasLabel }}</strong></td></tr>
        <tr><td>Tahun Pelajaran</td><td>: {{ $tahunAjaranLabel }}</td></tr>
        <tr><td>Semester</td><td>: {{ $semester !== '' ? $semester : 'Semua' }}</td></tr>
        <tr><td>Dicetak</td><td>: {{ $printedAt->format('d/m/Y H:i') }}</td></tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:22px;">No</th>
                <th>Nama Siswa</th>
                <th>NISN</th>
                <th>Kelas</th>
                <th>TA</th>
                <th>Smt</th>
                <th>Tanggal</th>
                <th>TB</th>
                <th>BB</th>
                <th>LK</th>
                <th>BMI</th>
                <th>Kategori</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $row)
                @php $kelasNama = trim(($row->kelas_nama ?? '') . (($row->rombel ?? '') ? ' ' . $row->rombel : '')); @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $row->siswa_nama ?? '-' }}</td>
                    <td>{{ $row->siswa_nisn ?? '-' }}</td>
                    <td>{{ $kelasNama !== '' ? $kelasNama : '-' }}</td>
                    <td>{{ $row->tahunAjaran?->tahun_ajaran ?? ($row->tahun_ajaran ?? '-') }}</td>
                    <td>{{ $row->semester ?? '-' }}</td>
                    <td>{{ $row->tanggal_periode?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $row->tinggi_badan !== null ? number_format((float)$row->tinggi_badan, 1) : '-' }}</td>
                    <td>{{ $row->berat_badan !== null ? number_format((float)$row->berat_badan, 1) : '-' }}</td>
                    <td>{{ $row->lingkar_kepala !== null ? number_format((float)$row->lingkar_kepala, 1) : '-' }}</td>
                    <td>{{ $row->bmi_nilai !== null ? number_format((float)$row->bmi_nilai, 2) : '-' }}</td>
                    <td>{{ $row->bmi_kategori ?? '-' }}</td>
                    <td>{{ $row->catatan ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="13" style="text-align:center; color:#6b7280;">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted">Kategori BMI adalah indikator sederhana (bukan diagnosis klinis/BMI-for-age WHO). Dicetak dari SISKEDO.</p>
</body>
</html>
