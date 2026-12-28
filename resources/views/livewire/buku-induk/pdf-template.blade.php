<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Induk - {{ $siswa->nama_lengkap }}</title>
    <style>
        /* ============================================================
           Buku Induk PDF - mPDF-safe (tanpa Bootstrap runtime)
           Palet: Cream #F7F2EA, Navy #1C2B5A, Orange #FF7A1A
           ============================================================ */
        @page {
            size: A4 portrait;
            margin: 15mm 12mm 18mm 12mm;
        }
        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.25;
            color: #0D1321;
            margin: 0;
            padding: 0;
        }

        /* Header */
        .print-header { text-align: center; margin-bottom: 8px; }
        .print-header h1 { font-size: 13pt; font-weight: bold; margin: 0 0 4px 0; color: #1C2B5A; letter-spacing: 0.5px; }
        .header-info { font-size: 9pt; color: #333; margin-top: 2px; }
        .kop-img { width: 100%; max-height: 28mm; object-fit: contain; margin-bottom: 6px; }

        /* Card / section */
        .card { border: 1px solid #D9DDE5; margin-bottom: 8px; page-break-inside: avoid; }
        .card-header { padding: 5px 8px; background-color: #F7F2EA; border-bottom: 1px solid #D9DDE5; }
        .card-header.primary { background-color: #EEF1F8; border-bottom-color: #B6C3E0; }
        .card-header.success { background-color: #F0F7F2; border-bottom-color: #CFE3D5; }
        .card-header.info { background-color: #EEF4FA; border-bottom-color: #C9D9EA; }
        .card-header.warning { background-color: #FFF7EE; border-bottom-color: #FFCDAD; }
        .card-header.secondary { background-color: #F5F5F5; border-bottom-color: #D9DDE5; }
        .card-title { font-size: 9.5pt; margin: 0; font-weight: bold; color: #1C2B5A; text-transform: uppercase; }
        .card-title .accent { color: #FF7A1A; }
        .card-body { padding: 6px 8px; }

        /* Tables - no background fill so watermark stays visible */
        table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #C9CED8; padding: 3px 5px; font-size: 8.5pt; vertical-align: top; }
        .table th { text-align: left; font-weight: 600; color: #1C2B5A; width: 35%; }
        .table td { color: #0D1321; }
        .table-compact th, .table-compact td { padding: 2px 4px; font-size: 8pt; }
        .table-full th { width: auto; }
        .muted { color: #666; }
        /* Ensure table bg is transparent so watermark shows through */
        table, .table, .table-th, .table-td { background: none !important; }

        /* Foto */
        .foto-wrap { text-align: center; vertical-align: top; width: 30mm; }
        .photo-frame { border: 1px solid #D9DDE5; padding: 3px; background: #fff; display: inline-block; }
        .student-photo { width: 26mm; height: 34mm; object-fit: cover; display: block; }
        .foto-caption { font-size: 7pt; color: #555; margin-top: 3px; text-align: center; }
        .foto-grid { width: auto; border-collapse: collapse; margin: 0 auto; }
        .foto-grid td { border: none; padding: 0 2px; vertical-align: top; text-align: center; width: 30mm; }

        /* Two-column layout helper (mPDF-safe using table) */
        .layout-table { width: 100%; border-collapse: collapse; }
        .layout-table td { vertical-align: top; border: none; padding: 0; }
        .col-left { width: 32mm; padding-right: 6px; }
        .col-right { width: auto; }

        /* Signature */
        .signature-container { margin-top: 14px; page-break-inside: avoid; }
        .signature-card { border: 1px solid #D9DDE5; padding: 8px; }
        .signature-table { width: 100%; border-collapse: collapse; }
        .signature-table td { vertical-align: top; border: none; padding: 0; }
        .qr-section { width: 42mm; text-align: center; vertical-align: top; }
        .qr-title { font-size: 7pt; font-weight: bold; color: #1C2B5A; margin: 0 0 4px 0; text-transform: uppercase; }
        .qr-caption { font-size: 6.5pt; color: #666; margin-top: 4px; line-height: 1.2; }
        .sig-spacer { width: auto; }
        .sig-right { width: 70mm; text-align: center; vertical-align: top; }
        .sig-location { font-size: 9pt; margin: 0 0 4px 0; color: #0D1321; }
        .sig-role { font-size: 9pt; margin: 0; color: #0D1321; }
        .sig-name { font-size: 9pt; font-weight: bold; margin: 0; color: #0D1321; text-decoration: underline; }
        .sig-nip { font-size: 8.5pt; margin: 2px 0 0 0; color: #333; }

        .page-break { page-break-before: always; }
        .mb-4 { margin-bottom: 8px; }
        .small { font-size: 8pt; }
    </style>
</head>
<body>
@php
    $bulanId = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $fmtTanggal = function ($date) use ($bulanId) {
        if (empty($date)) return '-';
        $ts = ($date instanceof \DateTimeInterface) ? $date->getTimestamp() : strtotime((string) $date);
        if (!$ts) return '-';
        return (int) date('j', $ts) . ' ' . $bulanId[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    };
    $jk = $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : ($siswa->jenis_kelamin === 'P' ? 'Perempuan' : '-');
    $agamaLabel = $siswa->agama?->label ?? $siswa->agama?->alias ?? '-';
    $tempatTinggalLabel = $siswa->tempatTinggal?->label ?? $siswa->tempatTinggal?->alias ?? '-';
    $modaLabel = $siswa->modaTransportasi?->label ?? $siswa->modaTransportasi?->alias ?? '-';
    $val = fn($v) => ($v === null || $v === '') ? '-' : $v;
@endphp

    <!-- KOP / Header -->
    @if(!empty($kopDataUri))
        <div style="text-align:center; margin-bottom:6px;">
            <img src="{{ $kopDataUri }}" alt="KOP Sekolah" class="kop-img">
        </div>
    @endif

    <div class="print-header">
        <h1 style="margin:0 0 2px 0;">LEMBAR BUKU INDUK REGISTER</h1>
        <div style="font-size:9pt; color:#333;">NISN/NIPD : {{ $siswa->nisn ?: '-' }}/{{ $siswa->nipd ?: '-' }}</div>
    </div>

    <!-- A. KETERANGAN PESERTA DIDIK -->
    <div class="card mb-4">
        <div class="card-header primary">
            <h3 class="card-title"><span class="accent">A.</span> KETERANGAN PESERTA DIDIK</h3>
        </div>
        <div class="card-body">
            <table class="layout-table">
                <tr>
                    <td class="col-left foto-wrap" style="width: {{ count($fotoTampil ?? []) > 1 ? '66mm' : '32mm' }};">
                        @if(!empty($fotoTampil))
                            <table class="foto-grid">
                                <tr>
                                    @foreach($fotoTampil as $foto)
                                        <td>
                                            <div class="photo-frame">
                                                <img src="{{ $foto['dataUri'] }}" alt="{{ $foto['label'] }}" class="student-photo">
                                            </div>
                                            <div class="foto-caption">
                                                {{ $foto['label'] }}
                                                @if(!empty($foto['tahun']))
                                                    <br>{{ $foto['tahun'] }}
                                                @endif
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            </table>
                        @else
                            <div class="photo-frame">
                                <div style="width:26mm;height:34mm;line-height:34mm;text-align:center;font-size:7pt;color:#777;background:#fafafa;">Pas Foto 3x4</div>
                            </div>
                            <div class="foto-caption">Pas Foto 3x4</div>
                        @endif
                    </td>
                    <td class="col-right">
                        <table class="table table-compact">
                            <tbody>
                                <tr><th>NIPD</th><td>{{ $val($siswa->nipd) }}</td></tr>
                                <tr><th>NISN</th><td>{{ $val($siswa->nisn) }}</td></tr>
                                <tr><th>Nama Lengkap</th><td>{{ $val($siswa->nama_lengkap) }}</td></tr>
                                <tr><th>Nama Panggilan</th><td>{{ $val($siswa->nama_panggilan) }}</td></tr>
                                <tr><th>Jenis Kelamin</th><td>{{ $jk }}</td></tr>
                                <tr><th>Tempat Lahir</th><td>{{ $val($siswa->tempat_lahir) }}</td></tr>
                                <tr><th>Tanggal Lahir</th><td>{{ $fmtTanggal($siswa->tanggal_lahir) }}</td></tr>
                                <tr><th>Agama</th><td>{{ $agamaLabel }}</td></tr>
                                <tr><th>Kewarganegaraan</th><td>{{ $val($siswa->kewarganegaraan) }}</td></tr>
                                <tr><th>Anak ke</th><td>{{ $val($siswa->anak_ke_berapa) }}</td></tr>
                                <tr><th>Jumlah Saudara Kandung</th><td>{{ $val($siswa->jumlah_saudara_kandung) }}</td></tr>
                                <tr><th>Jumlah Saudara Tiri</th><td>-</td></tr>
                                <tr><th>Jumlah Saudara Angkat</th><td>-</td></tr>
                                <tr><th>Status Anak</th><td>-</td></tr>
                                <tr><th>Bahasa sehari-hari</th><td>-</td></tr>
                                <tr><th>Alamat</th><td>{{ $val($siswa->alamat_jalan) }}</td></tr>
                                <tr><th>Kontak</th><td>Rumah: {{ $val($siswa->telepon_rumah) }} / HP: {{ $val($siswa->no_hp) }}</td></tr>
                                <tr><th>No. Registrasi Akta Lahir</th><td>{{ $val($siswa->no_registrasi_akta_lahir) }}</td></tr>
                                <tr><th>NIK</th><td>{{ $val($siswa->nik) }}</td></tr>
                                <tr><th>No. KK</th><td>{{ $val($siswa->no_kk) }}</td></tr>
                                <tr><th>Email</th><td>{{ $val($siswa->email) }}</td></tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- B. KETERANGAN TEMPAT TINGGAL -->
    <div class="card mb-4">
        <div class="card-header info">
            <h3 class="card-title"><span class="accent">B.</span> KETERANGAN TEMPAT TINGGAL</h3>
        </div>
        <div class="card-body">
            <table class="table table-compact">
                <tbody>
                    <tr><th>Alamat Jalan</th><td>{{ $val($siswa->alamat_jalan) }}</td></tr>
                    <tr><th>RT/RW</th><td>{{ $val($siswa->rt) }} / {{ $val($siswa->rw) }}</td></tr>
                    <tr><th>Nama Dusun</th><td>{{ $val($siswa->nama_dusun) }}</td></tr>
                    <tr><th>Kelurahan</th><td>{{ $val($siswa->kelurahan) }}</td></tr>
                    <tr><th>Kecamatan</th><td>{{ $val($siswa->kecamatan) }}</td></tr>
                    <tr><th>Kabupaten</th><td>Kulon Progo</td></tr>
                    <tr><th>Provinsi</th><td>D.I. Yogyakarta</td></tr>
                    <tr><th>Kode POS</th><td>{{ $val($siswa->kode_pos) }}</td></tr>
                    <tr><th>Nomor Telepon/HP</th><td>{{ $val($siswa->telepon_rumah) }} / {{ $val($siswa->no_hp) }}</td></tr>
                    <tr><th>Jenis Tinggal</th><td>{{ $tempatTinggalLabel }}</td></tr>
                    <tr><th>Moda Transportasi</th><td>{{ $modaLabel }}</td></tr>
                    <tr><th>Jarak ke sekolah</th><td>{{ $val($siswa->jarak_rumah_ke_sekolah) }} km</td></tr>
                    <tr><th>Waktu Tempuh</th><td>{{ $val($siswa->waktu_tempuh_jam) }} jam {{ $val($siswa->waktu_tempuh_menit) }} menit</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- C. DATA ORANG TUA / WALI -->
    <div class="card mb-4">
        <div class="card-header success">
            <h3 class="card-title"><span class="accent">C.</span> DATA ORANG TUA / WALI</h3>
        </div>
        <div class="card-body">
            @if($ortu_wali->count() > 0)
                <table class="table table-compact table-full">
                    <thead>
                        <tr>
                            <th style="width:18%;">Hubungan</th>
                            <th style="width:22%;">Nama</th>
                            <th style="width:14%;">NIK</th>
                            <th style="width:10%;">Tahun Lahir</th>
                            <th style="width:12%;">Pendidikan</th>
                            <th style="width:12%;">Pekerjaan</th>
                            <th style="width:12%;">Penghasilan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ortu_wali as $ot)
                            <tr>
                                <td>{{ $val($ot->hubungan) }}</td>
                                <td>{{ $val($ot->nama) }}</td>
                                <td>{{ $val($ot->nik) }}</td>
                                <td>{{ $val($ot->tahun_lahir) }}</td>
                                <td>{{ $ot->pendidikan?->label ?? $ot->pendidikan?->alias ?? '-' }}</td>
                                <td>{{ $ot->pekerjaan?->label ?? $ot->pekerjaan?->alias ?? '-' }}</td>
                                <td>{{ $ot->penghasilan?->label ?? $ot->penghasilan?->alias ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="small muted" style="margin-top:4px;">Keterangan tambahan: kewarganegaraan/alamat/telepon orang tua belum tersimpan di modul ini.</div>
            @else
                <div class="muted small">Data orang tua/wali belum tersedia.</div>
            @endif
        </div>
    </div>

    <!-- D. RIWAYAT SEKOLAH / PENDAFTARAN -->
    <div class="card mb-4">
        <div class="card-header info">
            <h3 class="card-title"><span class="accent">D.</span> RIWAYAT SEKOLAH / PENDAFTARAN</h3>
        </div>
        <div class="card-body">
            <table class="table table-compact">
                <tbody>
                    <tr><th>Sekolah Asal</th><td>{{ $val($siswa->sekolah_asal) }}</td></tr>
                    <tr><th>Jenis Pendaftaran</th><td>{{ $val($siswa->jenis_pendaftaran) }}</td></tr>
                    <tr><th>Tanggal Masuk</th><td>{{ $fmtTanggal($siswa->tanggal_masuk) }}</td></tr>
                    <tr><th>Tahun Masuk</th><td>{{ $val($siswa->tahun_masuk) }}</td></tr>
                    <tr><th>No. Seri Ijazah</th><td>{{ $val($siswa->no_seri_ijazah) }}</td></tr>
                    <tr><th>Status</th><td>{{ $val($siswa->status) }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- E. RIWAYAT KELAS (placeholder, kolom tetap ada) -->
    <div class="card mb-4">
        <div class="card-header warning">
            <h3 class="card-title"><span class="accent">E.</span> RIWAYAT KELAS</h3>
        </div>
        <div class="card-body">
            <table class="table table-compact table-full">
                <thead>
                    <tr>
                        <th style="width:28%;">Tahun Pelajaran</th>
                        <th style="width:28%;">Kelas/Rombel</th>
                        <th style="width:22%;">Tanggal Mulai</th>
                        <th style="width:22%;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @if($siswa->rombelRiwayat->isNotEmpty())
                        @foreach($siswa->rombelRiwayat as $r)
                            <tr>
                                <td class="muted">{{ $r->tahunAjaran->tahun_ajaran ?? '-' }}</td>
                                <td class="muted">{{ $r->kelas?->labelLengkap() ?? '-' }}</td>
                                <td class="muted">{{ $r->tanggal_mulai?->format('d-m-Y') ?? '-' }}</td>
                                <td class="muted">{{ \App\Models\SiswaRombel::statusLabel($r->status) }}</td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td class="muted" colspan="4">Belum ada data rombel.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
            <div class="small muted" style="margin-top:4px;">Data di atas diambil dari riwayat rombel siswa.</div>
        </div>
    </div>

    <!-- F. KESEHATAN / PENGUKURAN PERIODIK -->
    <div class="card mb-4">
        <div class="card-header info">
            <h3 class="card-title"><span class="accent">F.</span> KESEHATAN / PENGUKURAN PERIODIK</h3>
        </div>
        <div class="card-body">
            <table class="table table-compact table-full">
                <thead>
                    <tr>
                        <th style="width:20%;">Periode</th>
                        <th style="width:15%;">Tinggi (cm)</th>
                        <th style="width:15%;">Berat (kg)</th>
                        <th style="width:15%;">Lingkar Kepala (cm)</th>
                        <th style="width:35%;">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pengukuranList as $p)
                        <tr>
                            <td>{{ $p->semester ?: '-' }} {{ $p->tahun_ajaran ?: '' }}</td>
                            <td>{{ $p->tinggi_badan !== null ? number_format((float)$p->tinggi_badan, 1, ',', '.') : '-' }}</td>
                            <td>{{ $p->berat_badan !== null ? number_format((float)$p->berat_badan, 1, ',', '.') : '-' }}</td>
                            <td>{{ $p->lingkar_kepala !== null ? number_format((float)$p->lingkar_kepala, 1, ',', '.') : '-' }}</td>
                            <td>{{ $p->catatan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Belum ada data pengukuran periodik.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- G. BANTUAN / KESEJAHTERAAN -->
    <div class="card mb-4">
        <div class="card-header warning">
            <h3 class="card-title"><span class="accent">G.</span> BANTUAN / KESEJAHTERAAN</h3>
        </div>
        <div class="card-body">
            <table class="table table-compact">
                <tbody>
                    <tr><th>Penerima KIP</th><td>{{ $siswa->penerima_kip ? 'Ya' : 'Tidak' }} | Nomor: {{ $val($siswa->nomor_kip) }} | Nama: {{ $val($siswa->nama_di_kip) }}</td></tr>
                    <tr><th>Penerima KPS</th><td>{{ $siswa->penerima_kps ? 'Ya' : 'Tidak' }} | Nomor: {{ $val($siswa->no_kps) }}</td></tr>
                    <tr><th>Nomor KKS</th><td>{{ $val($siswa->nomor_kks) }}</td></tr>
                    <tr><th>Layak PIP</th><td>{{ $siswa->layak_pip ? 'Ya' : 'Tidak' }} | Alasan: {{ $siswa->alasanLayakPip?->label ?? $siswa->alasanLayakPip?->alias ?? '-' }}</td></tr>
                    <tr><th>Alasan Menolak PIP</th><td>{{ $val($siswa->alasan_menolak_pip) }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- H. PRESTASI -->
    <div class="card mb-4">
        <div class="card-header secondary">
            <h3 class="card-title"><span class="accent">H.</span> PRESTASI</h3>
        </div>
        <div class="card-body">
            <table class="table table-compact table-full">
                <thead>
                    <tr>
                        <th style="width:10%;">Jenis</th>
                        <th style="width:14%;">Tingkat</th>
                        <th style="width:30%;">Nama Prestasi</th>
                        <th style="width:10%;">Tahun</th>
                        <th style="width:24%;">Penyelenggara</th>
                        <th style="width:12%;">Peringkat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($prestasiList as $pr)
                        <tr>
                            <td>{{ $val($pr->jenis) }}</td>
                            <td>{{ $val($pr->tingkat) }}</td>
                            <td>{{ $val($pr->nama_prestasi) }}</td>
                            <td>{{ $val($pr->tahun) }}</td>
                            <td>{{ $val($pr->penyelenggara) }}</td>
                            <td>{{ $val($pr->peringkat) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada data prestasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- I. BEASISWA -->
    <div class="card mb-4">
        <div class="card-header secondary">
            <h3 class="card-title"><span class="accent">I.</span> BEASISWA</h3>
        </div>
        <div class="card-body">
            <table class="table table-compact table-full">
                <thead>
                    <tr>
                        <th style="width:20%;">Jenis</th>
                        <th style="width:40%;">Keterangan</th>
                        <th style="width:20%;">Tahun Mulai</th>
                        <th style="width:20%;">Tahun Selesai</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($beasiswaList as $bs)
                        <tr>
                            <td>{{ $val($bs->jenis) }}</td>
                            <td>{{ $val($bs->keterangan) }}</td>
                            <td>{{ $val($bs->tahun_mulai) }}</td>
                            <td>{{ $val($bs->tahun_selesai) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Belum ada data beasiswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- J. KEBUTUHAN KHUSUS & DOKUMEN -->
    <div class="card mb-4">
        <div class="card-header secondary">
            <h3 class="card-title"><span class="accent">J.</span> KEBUTUHAN KHUSUS & DOKUMEN</h3>
        </div>
        <div class="card-body">
            <table class="table table-compact" style="margin-bottom:6px;">
                <tbody>
                    <tr><th style="width:35%;">Kebutuhan Khusus</th>
                        <td>
                            @if($kebutuhanList->count() > 0)
                                {{ $kebutuhanList->pluck('label')->filter()->implode(', ') ?: $kebutuhanList->pluck('alias')->filter()->implode(', ') ?: '-' }}
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>

            <table class="table table-compact table-full">
                <thead>
                    <tr>
                        <th style="width:28%;">Jenis Dokumen</th>
                        <th style="width:24%;">Nomor</th>
                        <th style="width:20%;">Tanggal Terbit</th>
                        <th style="width:28%;">Status Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dokumenList as $dk)
                        <tr>
                            <td>{{ $dk->jenis_label }}</td>
                            <td>{{ $val($dk->nomor) }}</td>
                            <td>{{ $fmtTanggal($dk->tanggal_terbit) }}</td>
                            <td>{{ $dk->status_verifikasi ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Belum ada dokumen arsip.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- K. INFORMASI TAMBAHAN -->
    <div class="card mb-4">
        <div class="card-header secondary">
            <h3 class="card-title"><span class="accent">K.</span> INFORMASI TAMBAHAN</h3>
        </div>
        <div class="card-body">
            <table class="table table-compact">
                <tbody>
                    <tr><th>Keterangan Khusus</th><td>{{ $val($siswa->catatan) }}</td></tr>
                    <tr><th>Catatan Penting</th><td>-</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Signature + QR Verifikasi Digital -->
    <div class="signature-container">
        <div class="signature-card">
            <table class="signature-table">
                <tr>
                    <td class="qr-section" style="width:40mm; vertical-align:top; text-align:center;">
                        <table style="width:40mm; border-collapse:collapse; margin:0 auto;">
                            <tr>
                                <td style="text-align:center; font-size:7pt; font-weight:bold; color:#1C2B5A; padding:0 0 4px 0;">VERIFIKASI DIGITAL</td>
                            </tr>
                            <tr>
                                <td style="text-align:center; padding:0;">
                                    <img src="{{ $qrDataUri }}" alt="QR Code Verifikasi" style="width:28mm; height:28mm; display:block; margin:0 auto;">
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align:center; font-size:6.5pt; color:#333; padding-top:3px; line-height:1.25;">
                                    <strong>{{ $verification?->serial }}</strong>
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align:center; font-size:6pt; color:#555; padding-top:2px; line-height:1.25;">
                                    Diverifikasi secara digital oleh<br>
                                    <strong>{{ $verificationSchoolName ?? ($sekolah?->nama_satuan_pendidikan ?: 'Sekolah') }}</strong><br>
                                    Pindai QR untuk memeriksa keaslian.
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td class="sig-spacer" style="width:auto;">&nbsp;</td>
                    <td class="sig-right">
                        <table style="width:100%; border-collapse:collapse;">
                            <tr><td style="text-align:center; font-size:9pt; padding:0;">Pengasih, {{ $fmtTanggal($tanggal_cetak ?? now()) }}</td></tr>
                            <tr><td style="text-align:center; font-size:9pt; padding:0;">Kepala Sekolah</td></tr>
                            <tr><td style="height:20mm; padding:0;">&nbsp;</td></tr>
                            <tr><td style="text-align:center; font-size:9pt; font-weight:bold; text-decoration:underline; padding:0;">{{ $sekolah?->nama_kepala_sekolah ?: '-' }}</td></tr>
                            <tr><td style="text-align:center; font-size:8.5pt; color:#333; padding:0;">NIP. {{ $sekolah?->nip_kepala_sekolah ?: '-' }}</td></tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    </div>

</body>
</html>
