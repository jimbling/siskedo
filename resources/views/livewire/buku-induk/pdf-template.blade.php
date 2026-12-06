<!DOCTYPE html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Induk Peserta Didik - {{ $siswa->nama_lengkap }}</title>
    <style>
        /* ---------- SISKEDO DESIGN TOKENS ---------- */
        :root {
            --sisked-primary: #1a73e8;
            --sisked-primary-dark: #1557b0;
            --sisked-success: #34a853;
            --sisked-warning: #f9c835;
            --sisked-danger: #ea4335;
            --sisked-bg-light: #f8f9fa;
            --sisked-bg-white: #ffffff;
            --sisked-text-dark: #202124;
            --sisked-text-muted: #666666;
            --sisked-border: #dadce0;
            --sisked-radius-sm: 4px;
            --sisked-radius-md: 8px;
            --sisked-shadow-sm: 0 1px 2px rgba(0,0,0,0.05);
            --sisked-shadow-md: 0 4px 6px rgba(0,0,0,0.05);
        }

        @page {
            size: A4 portrait;
            margin: 20mm 15mm 15mm 15mm;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
            font-size: 9pt;
            color: #202124;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }

        /* ---------- Header KOP ---------- */
        .kop-header {
            text-align: center;
            margin-bottom: 12px;
        }

        .kop-header .logo {
            width: 56px;
            height: 56px;
            margin: 0 auto 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .kop-header .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .kop-header .nama-sekolah {
            font-size: 13px;
            font-weight: 700;
            color: #1a73e8;
            margin: 0 0 2px;
            line-height: 1.3;
        }

        .kop-header .alamat-sekolah {
            font-size: 10px;
            color: #666666;
            margin: 0;
            display: block;
        }

        .kop-header .npsn-email-telep {
            font-size: 9px;
            color: #666666;
            margin: 2px 0 0;
            display: block;
        }

        /* ---------- Garis pemisah ---------- */
        .hr-separator {
            width: 100%;
            height: 1px;
            background: #dadce0;
            margin: 10px 0;
        }

        /* ---------- Signature Area (tanda tangan) ---------- */
        .signature-area {
            margin: 20px 0;
            padding-top: 12px;
            border-top: 1px solid #dadce0;
        }

        .signature-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin: 6px 0;
            font-size: 10px;
        }

        .signature-row .ketua {
            text-align: left;
            width: 55%;
        }

        .signature-row .nip {
            text-align: right;
            width: 30%;
        }

        .signature-row .ttd {
            text-align: center;
            width: 15%;
            font-style: italic;
        }

        /* ---------- Main Content ---------- */
        .main-content { margin-top: 6px; }

        h2 {
            font-size: 11px;
            font-weight: 600;
            color: #1a73e8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 10px 0;
            padding-bottom: 3px;
            border-bottom: 1px solid #dadce0;
        }

        h3 {
            font-size: 10px;
            font-weight: 600;
            color: #1557b0;
            margin: 0 0 6px 0;
        }

        /* ---------- Tabel Data Siswa ---------- */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 12px 0;
            font-size: 8px;
        }

        .data-table th {
            background: #f8f9fa;
            border: 1px solid #000;
            padding: 4px 3px;
            font-weight: 600;
            text-align: left;
            color: #202124;
            white-space: nowrap;
        }

        .data-table td {
            border: 1px solid #000;
            padding: 3px 2px;
        }

        .data-table tr:nth-child(even) td {
            background: #f1f3f4; border-color: #000;
        }

        .data-table .field-label {
            font-weight: 600;
            min-width: 50px;
            display: inline-block;
        }

        .data-table .field-value {
            min-width: 120px;
            display: inline-block;
        }

        .empty-value {
            color: #666666;
            font-style: italic;
        }

        /* ---------- Footer Tanda Tangan ---------- */
        .footer-ttd {
            margin-top: 24px;
            padding-top: 12px;
            border-top: 1px solid #dadce0;
            font-size: 9px;
        }

        .footer-ttd .tempat-tanggal {
            margin-bottom: 8px;
        }

        .footer-ttd .ttd-label {
            font-weight: 600;
            display: block;
            margin-bottom: 2px;
        }

        .footer-ttd .ttd-line {
            width: 40%;
            border: none;
            border-top: 1px dashed #cccccc;
            height: 1px;
        }

        .no-print { display: none; }

        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
@php
    $bulanId = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $hariId = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $fmtTanggal = function ($date) use ($bulanId) {
        if (empty($date)) return '-';
        $ts = ($date instanceof \DateTimeInterface) ? $date->getTimestamp() : strtotime((string) $date);
        if (!$ts) return '-';
        return (int) date('j', $ts) . ' ' . $bulanId[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    };
    $fmtHari = function ($date) use ($hariId) {
        if (empty($date)) return '';
        $ts = ($date instanceof \DateTimeInterface) ? $date->getTimestamp() : strtotime((string) $date);
        if (!$ts) return '';
        return $hariId[(int) date('w', $ts)];
    };
@endphp

    <!-- KOP & Header - akan ditampakkan di header + watermark di mPDF -->
    <div class="kop-header">
        {{-- Logo via data URI (di-embed ke PDF) - watermark tengah halaman; KOP sebagai header --}}
        @if(!empty($logoDataUri))
            <div class="logo">
                <img src="{{ $logoDataUri }}" alt="Logo Sekolah" style="width:56px;height:56px;object-fit:contain;">
            </div>
        @elseif(!empty($logo_path) && Storage::disk('local')->exists('public/' . $logo_path))
            <div class="logo">
                <img src="{{ Storage::disk('local')->url('public/' . $logo_path) }}" alt="Logo Sekolah">
            </div>
        @else
            <div class="logo" style="width:56px;height:56px;margin:0 auto 6px;background:#e8f0fe;border:2px solid #1a73e8;border-radius:8px;text-align:center;line-height:52px;font-size:14px;color:#1a73e8;font-weight:700;">LOGO</div>
        @endif

        <div>
            <div class="nama-sekolah">{{ $sekolah->nama_satuan_pendidikan ?? 'SD Negeri Kedungrejo' }}</div>
            <div class="alamat-sekolah">{{ $sekolah->alamat ?? 'Jl. Kompleks Kemasan, Kedungrejo, Kec. Pengasih, Kab. Kulon Progo' }}</div>
            <div class="npsn-email-telep">
                NPSN: {{ $sekolah->npsn ?? '-' }} &nbsp;|&nbsp; Email: {{ $sekolah->email ?? '-' }} &nbsp;|&nbsp; Telp: {{ $sekolah->no_telp ?? '-' }}
            </div>
        </div>
    </div>

    {{-- KOP (header image) --}}
    @if(!empty($kopDataUri))
        <img src="{{ $kopDataUri }}" alt="KOP Sekolah" style="display:block;width:100%;max-width:100%;margin:8px auto;">
    @endif

    <div class="hr-separator"></div>

    <h2>LEMBAR BUKU INDUK REGISTER</h2>

    <!-- Signature Area -->
    <div class="signature-area">
        <div class="signature-row">
            <div class="ketua">
                <strong>Kepala Sekolah:</strong> {{ $sekolah->nama_kepala_sekolah ?? '-' }}
            </div>
            <div class="nip">
                <strong>NIP:</strong> {{ $sekolah->nip_kepala_sekolah ?? '-' }}
            </div>
        </div>

        <div class="signature-row">
            <div class="ttd" style="width: 100%; text-align: center;">
                <span style="font-size: 9px;">&nbsp;</span>
            </div>
        </div>

        <div class="footer-ttd">
            <div class="tempat-tanggal">
                <strong>{{ $fmtTanggal($tanggal_cetak ?? now()) }}, {{ $fmtHari($tanggal_cetak ?? now()) }}</strong>
            </div>

            <div class="signature-row" style="justify-content: flex-end; margin-top: 16px;">
                <div class="ketua" style="text-align: right; width: 50%; font-size: 10px;">
                    Kepala Sekolah
                </div>
                <div class="ttd" style="width: 40%; text-align: center; font-size: 10px;">
                    _________________________
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content & Tabel Data -->
    <div class="main-content">
        <h3>Data Peserta Didik</h3>

        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Field</th>
                    <th>Value</th>
                </tr>
            </thead>
            <tbody>
                {{-- Data Prasisasi (A1-A11) --}}

                {{-- 1. Nama Lengkap --}}
                <tr>
                    <td>1</td>
                    <td class="field-label">Nama Lengkap</td>
                    <td class="field-value">{{ $siswa->nama_lengkap }}</td>
                </tr>

                {{-- 2. NISN --}}
                <tr>
                    <td>2</td>
                    <td class="field-label">NISN</td>
                    <td class="field-value">{{ $siswa->nisn ?: '-' }}</td>
                </tr>

                {{-- 3. NIK / No. KK --}}
                <tr>
                    <td>3</td>
                    <td class="field-label">NIK / No. KK</td>
                    <td class="field-value">
                        NIK: {{ $siswa->nik ?: '-' }} &nbsp;|&nbsp; No. KK: {{ $siswa->no_kk ?: '-' }}
                    </td>
                </tr>

                {{-- 4. Tempat Lahir --}}
                <tr>
                    <td>4</td>
                    <td class="field-label">Tempat Lahir</td>
                    <td class="field-value">{{ $siswa->tempat_lahir ?: '-' }}</td>
                </tr>

                {{-- 5. Tanggal Lahir --}}
                <tr>
                    <td>5</td>
                    <td class="field-label">Tanggal Lahir</td>
                    <td class="field-value">
                        {{ $siswa->tanggal_lahir ? $fmtTanggal($siswa->tanggal_lahir) : '-' }}
                    </td>
                </tr>

                {{-- 6. Jenis Kelamin --}}
                <tr>
                    <td>6</td>
                    <td class="field-label">Jenis Kelamin</td>
                    <td class="field-value">
                        {{ $siswa->jenis_kelamin == 'L' ? 'Laki-laki' : ($siswa->jenis_kelamin == 'P' ? 'Perempuan' : '-') }}
                    </td>
                </tr>

                {{-- 7. Agama --}}
                <tr>
                    <td>7</td>
                    <td class="field-label">Agama</td>
                    <td class="field-value">
                        @if($siswa->agama)
                            {{ $siswa->agama->label ?: '-' }}
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- 8. Kewarganegaraan --}}
                <tr>
                    <td>8</td>
                    <td class="field-label">Kewarganegaraan</td>
                    <td class="field-value">{{ $siswa->kewarganegaraan ?: '-' }}</td>
                </tr>

                {{-- 9. Berkebutuhan Khusus --}}
                <tr>
                    <td>9</td>
                    <td class="field-label">Berkebutuhan Khusus</td>
                    <td class="field-value">
                        @if($kebutuhanList->count() > 0)
                            @foreach($kebutuhanList as $k)
                                {{ $k->label ?: $k->alias ?: '—' }}{{ $loop->last ? '' : ', ' }}
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- 10. No. Registrasi Akta Lahir --}}
                <tr>
                    <td>10</td>
                    <td class="field-label">No. Registrasi Akta Lahir</td>
                    <td class="field-value">{{ $siswa->no_registrasi_akta_lahir ?: '-' }}</td>
                </tr>

                {{-- 11. Tempat Tinggal --}}
                <tr>
                    <td>11</td>
                    <td class="field-label">Tempat Tinggal</td>
                    <td class="field-value">
                        @if($siswa->tempat_tinggal)
                            {{ $siswa->tempat_tinggal->label ?: $siswa->tempat_tinggal->alias ?: '-' }}
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Alamat Lengkap --}}
                <tr>
                    <td></td>
                    <td class="field-label">Alamat</td>
                    <td class="field-value">
                        {{ $siswa->alamat_jalan ?: '-' }}, RT {{ $siswa->rt ?: '-' }}, RW {{ $siswa->rw ?: '-' }},
                        <br>{{ $siswa->kelurahan ?: '-' }}, {{ $siswa->kecamatan ?: '-' }},
                        {{ $siswa->kode_pos ?: '-' }}
                    </td>
                </tr>

                {{-- Kontak --}}
                <tr>
                    <td></td>
                    <td class="field-label">Telepon/HP</td>
                    <td class="field-value">
                        Rumah: {{ $siswa->telepon_rumah ?: '-' }} &nbsp;|&nbsp; HP: {{ $siswa->no_hp ?: '-' }}
                    </td>
                </tr>

                {{-- Moda Transportasi --}}
                <tr>
                    <td></td>
                    <td class="field-label">Moda Transportasi</td>
                    <td class="field-value">
                        @if($siswa->modaTransportasi)
                            {{ $siswa->modaTransportasi->label ?: $siswa->modaTransportasi->alias ?: '-' }}
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Data tambahan lainnya --}}

                {{-- Nama Panggilan --}}
                <tr>
                    <td></td>
                    <td class="field-label">Nama Panggilan</td>
                    <td class="field-value">{{ $siswa->nama_panggilan ?: '-' }}</td>
                </tr>

                {{-- Agama & Kepercayaan --}}
                <tr>
                    <td></td>
                    <td class="field-label">Agama & Kepercayaan</td>
                    <td class="field-value">
                        @if($siswa->agama)
                            Islam / Kristen / Katolik / Hindu / Buddha / Khonghucu / Kepercayaan(kpd Tuhan YME)
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Tempat/Tanggal Lahir --}}
                <tr>
                    <td></td>
                    <td class="field-label">Tempat/Tanggal Lahir</td>
                    <td class="field-value">
                        {{ $siswa->tempat_lahir ?: '-' }}, {{ $siswa->tanggal_lahir ? $fmtTanggal($siswa->tanggal_lahir) : '-' }}
                    </td>
                </tr>

                {{-- Kewarganegaraan --}}
                <tr>
                    <td></td>
                    <td class="field-label">Kewarganegaraan</td>
                    <td class="field-value">{{ $siswa->kewarganegaraan ?: '-' }}</td>
                </tr>

                {{-- Golongan Darah --}}
                <tr>
                    <td></td>
                    <td class="field-label">Golongan Darah</td>
                    <td class="field-value empty-value">- (belum diisi)</td>
                </tr>

                {{-- Penyakit pernah diderita --}}
                <tr>
                    <td></td>
                    <td class="field-label">Penyakit pernah diderita</td>
                    <td class="field-value empty-value">- (belum diisi)</td>
                </tr>

                {{-- Tinggi Badan --}}
                <tr>
                    <td></td>
                    <td class="field-label">Tinggi Badan</td>
                    <td class="field-value">
                        @if($pengukuran && $pengukuran->tinggi_badan)
                            {{ number_format($pengukuran->tinggi_badan, 1, ',', '.') }} cm
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Berat Badan --}}
                <tr>
                    <td></td>
                    <td class="field-label">Berat Badan</td>
                    <td class="field-value">
                        @if($pengukuran && $pengukuran->berat_badan)
                            {{ number_format($pengukuran->berat_badan, 1, ',', '.') }} kg
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Lingkar Kepala --}}
                <tr>
                    <td></td>
                    <td class="field-label">Lingkar Kepala</td>
                    <td class="field-value">
                        @if($pengukuran && $pengukuran->lingkar_kepala)
                            {{ number_format($pengukuran->lingkar_kepala, 1, ',', '.') }} cm
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Masa Depan --}}
                <tr>
                    <td></td>
                    <td class="field-label">Masa Depan</td>
                    <td class="field-value empty-value">- (pilihan administrasi)</td>
                </tr>

                {{-- Riwayat Kelas (data tidak tersimpan di tabel induk) --}}
                <tr>
                    <td></td>
                    <td class="field-label">Riwayat Kelas</td>
                    <td class="field-value empty-value">- (data tidak tersimpan)</td>
                </tr>

                {{-- Ayah / Ibu / Wali --}}
                <tr>
                    <td></td>
                    <td class="field-label">Ayah / Ibu / Wali</td>
                    <td class="field-value">
                        @if($ortu_wali)
                            <strong>{{ $ortu_wali->nama ?: '-' }}</strong> ({{ $ortu_wali->hubungan ?: '-' }})
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Pekerjaan Ayah/Ibu/Wali --}}
                <tr>
                    <td></td>
                    <td class="field-label">Pekerjaan Ayah/Ibu/Wali</td>
                    <td class="field-value">
                        @if($ortu_wali && $ortu_wali->pekerjaan_id)
                            @if($ortu_wali->pekerjaan)
                                {{ $ortu_wali->pekerjaan->label ?: $ortu_wali->pekerjaan->alias ?: '-' }}
                            @else
                                -
                            @endif
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Penghasilan Ayah/Ibu/Wali --}}
                <tr>
                    <td></td>
                    <td class="field-label">Penghasilan Ayah/Ibu/Wali</td>
                    <td class="field-value">
                        @if($ortu_wali && $ortu_wali->penghasilan_id)
                            @if($ortu_wali->penghasilan)
                                {{ $ortu_wali->penghasilan->label ?: $ortu_wali->penghasilan->alias ?: '-' }}
                            @else
                                -
                            @endif
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Tahun Lahir Ayah/Ibu/Wali --}}
                <tr>
                    <td></td>
                    <td class="field-label">Tahun Lahir Ayah/Ibu/Wali</td>
                    <td class="field-value">
                        @if($ortu_wali)
                            {{ $ortu_wali->tahun_lahir ?: '-' }}
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Pendidikan Ayah/Ibu/Wali --}}
                <tr>
                    <td></td>
                    <td class="field-label">Pendidikan Ayah/Ibu/Wali</td>
                    <td class="field-value">
                        @if($ortu_wali && $ortu_wali->pendidikan_id)
                            @if($ortu_wali->pendidikan)
                                {{ $ortu_wali->pendidikan->label ?: $ortu_wali->pendidikan->alias ?: '-' }}
                            @else
                                -
                            @endif
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Prestasi Terbaru --}}
                <tr>
                    <td></td>
                    <td class="field-label">Prestasi Terbaru</td>
                    <td class="field-value">
                        @if($prestasi)
                            {{ $prestasi->nama_prestasi ?: '-' }} ({{ $prestasi->tingkat ?: '-' }}, {{ $prestasi->tahun ?: '-' }})
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Beasiswa --}}
                <tr>
                    <td></td>
                    <td class="field-label">Beasiswa</td>
                    <td class="field-value">
                        @if($beasiswa)
                            {{ $beasiswa->nama_beasiswa ?: '-' }} ({{ $beasiswa->jenis ?: '-' }})
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Kesejahteraan Sosial --}}
                <tr>
                    <td></td>
                    <td class="field-label">Kesejahteraan Sosial</td>
                    <td class="field-value">
                        @if($kesejahteraan && is_iterable($kesejahteraan)) @foreach($kesejahteraan as $ks)
                                {{ $ks->jenis_bantuan ?: '-' }}: {{ $ks->jumlah_bantuan ?: '-' }}{{ $loop->last ? '' : ', ' }}
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                </tr>

                {{-- Tanggal Masuk Sekolah --}}
                <tr>
                    <td></td>
                    <td class="field-label">Tanggal Masuk Sekolah</td>
                    <td class="field-value">
                        @if($siswa->tanggal_masuk)
                            {{ $fmtTanggal($siswa->tanggal_masuk) }}
                        @else
                            -
                        @endif
                    </td>
                </tr>

            </tbody>
        </table>
    </div>

    <!-- Footer Tanda Tangan -->
    <div class="footer-ttd">
        <div class="tempat-tanggal">
            <strong>{{ $fmtTanggal($tanggal_cetak ?? now()) }}</strong>
        </div>

        <div class="signature-row" style="justify-content: flex-end; margin-top: 20px;">
            <div class="ketua" style="text-align: right; width: 50%; font-size: 10px;">
                Kepala Sekolah
            </div>
            <div class="ttd" style="width: 40%; text-align: center; font-size: 10px;">
                _________________________
            </div>
        </div>

        <div style="margin-top: 6px; font-size: 8px; color: #666666;">
            Dicetak pada: {{ now()->format('H:i') }} WIB | {{ $fmtTanggal(now()) }}
        </div>
    </div>

</body>
</html>




