<!DOCTYPE html>
<html lang="id" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title>Buku Induk Peserta Didik - {{ $siswa->nama_lengkap }}</title>
    <style>
        /* ---------- mPDF Page Setup ---------- */
        @page {
            size: A4 portrait;
            margin: 15mm 15mm 20mm 15mm;
        }
        @htmlpagefooter {
            content: none;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
            font-size: 8pt;
            color: #202124;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }

        /* ---------- SISKEDO Design Tokens (hex konstan, tanpa var(--)) ---------- */
        .cream { background:#F7F2EA; color:#0D1321; }
        .navy { background:#1C2B5A; color:#FFFFFF; }
        .orange { background:#FF7A1A; color:#FFFFFF; }
        .gray { background:#E8EFF5; color:#666D89; }

        /* ---------- Tabel Dasar ---------- */
        .tabel-utama {
            width:100%;
            border-collapse:collapse;
            margin:2px 0 6px 0;
            font-size:7.5pt;
        }
        .tabel-utama th {
            background:#F7F2EA;
            border:1px solid #E8EFF5;
            padding:3px 4px;
            font-weight:600;
            white-space:nowrap;
            font-size:7pt;
            color:#0D1321;
        }
        .tabel-utama td {
            border:1px solid #E8EFF5;
            padding:3px 4px;
            font-size:7.5pt;
        }
        .tabel-utama tr:nth-child(even) td { background:#F0F0F0; }
        .label-kiri { width:38%; font-weight:600; color:#333; display:inline-block; }
        .value-kanan { width:62%; display:inline-block; text-align:left; }
        .small { font-size:6.5pt; }

        /* ---------- Header Register ---------- */
        .kop-banner {
            width:100%; margin:0 0 6px 0;
        }
        .kop-banner img {
            width:100%; height:auto; max-height:30mm; object-fit:contain;
        }
        .judul-register {
            text-align:center; font-size:11pt; font-weight:bold; color:#FF7A1A;
            text-transform:uppercase; letter-spacing:1px; margin:2px 0 4px 0;
        }
        .register-bar {
            text-align:center; font-size:9pt; color:#0D1321; margin:2px 0;
        }
        .register-bar span { display:block; margin:1px 0; }
        .no-urut { font-weight:bold; }
        .logo-small { width:32px; height:32px; border:2px solid #E8EFF5; border-radius:6px; background:#fff; display:flex; align-items:center; justify-content:center; margin:0 auto 4px; }
        .foto-box { width:30mm; height:24mm; border:1px solid #CCC; text-align:center; font-size:7pt; color:#666; line-height:22px; margin:2px 6px 0 0; float:right; }
        .clearfix::after { content:""; clear:both; display:block; }

        /* ---------- Section Header (baris navy) ---------- */
        .section-title {
            background:#1C2B5A; color:#FFFFFF; font-size:8.5pt; font-weight:bold;
            text-transform:uppercase; letter-spacing:0.5px; padding:3px 6px; margin:6px 0 2px 0;
        }

        /* ---------- Ttd Area ---------- */
        .ttd-area { margin:14px 0 0 0; padding-top:8px; border-top:1px solid #E8EFF5; font-size:7pt; }
        .ttd-row { display:flex; justify-content:space-between; align-items:baseline; margin:2px 0; font-size:7pt; }
        .ttd-label { display:block; font-weight:600; margin-bottom:1px; }
        .ttd-garis { width:38%; border:none; border-top:1px dashed #CCC; height:1px; margin-top:1px; }

        /* ---------- Helper utilities ---------- */
        .no-print { display:none; }
        .page-break { page-break-before:always; }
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
    $val = fn($v) => ($v===null||$v=='') ? '-' : $v;
    $agamaLabel = fn($a) => $a ? ($a->label ?? $a->alias ?? '-') : '-';
    $keadaan = fn($o) => $o->masih_hidup ? 'Hidup' : 'Meninggal';
    $firstWhere = fn($col,$val) => collect($col)->firstWhere($col,$val);
@endphp

    <!-- ============================================================= -->
    <!-- 1. KOP & HEADER REGISTER (Halaman 1)                        -->
    <!-- ============================================================= -->
    <div class="kop-banner">
        @if(!empty($kopDataUri))
            <img src="{{ $kopDataUri }}" alt="KOP Sekolah" style="width:100%; height:auto; max-height:30mm; object-fit:contain;">
        @else
            <div class="logo-small"></div>
            <div style="text-align:center; margin:2px 0;">
                <strong>{{ $sekolah->nama_satuan_pendidikan ?? 'SD Negeri Kedungrejo' }}</strong><br>
                {{ $sekolah->alamat ?? 'Jl. Kompleks Kemasan, Kedungrejo, Kec. Pengasih, Kab. Kulon Progo' }}<br>
                NPSN: {{ $sekolah->npsn ?? '-' }} &nbsp;|&nbsp; Email: {{ $sekolah->email ?? '-' }} &nbsp;|&nbsp; Telp: {{ $sekolah->no_telp ?? '-' }}
            </div>
        @endif
    </div>

    <div class="judul-register">LEMBAR BUKU INDUK REGISTER</div>

    <div class="register-bar">
        <span class="no-urut">No. Urut: <strong>1</strong></span><br>
        NIS: {{ $siswa->nisn ?: '-' }} &nbsp;|&nbsp; NISN: {{ $siswa->nis ?: '-' }}
    </div>

    <div class="clearfix">
        <div class="foto-box">
            @if(!empty($fotoDataUri))
                <img src="{{ $fotoDataUri }}" alt="Foto Siswa" style="width:100%; height:auto; max-height:24mm; object-fit:contain;">
            @else
                Pas Foto 3×4 cm<br>belum ada foto
            @endif
        </div>

        <h3 class="section-title">A. KETERANGAN PESERTA DIDIK</h3>

        <table class="tabel-utama">
            <tbody>
                <!-- 1. Nama Lengkap -->
                <tr><td class="label-kiri">1. Nama Lengkap</td><td class="value-kanan">{{ $siswa->nama_lengkap }}</td></tr>

                <!-- 2. Nama Panggilan -->
                <tr><td class="label-kiri">2. Nama Panggilan</td><td class="value-kanan">{{ $siswa->nama_panggilan ?: '-' }}</td></tr>

                <!-- 3. Jenis Kelamin -->
                <tr><td class="label-kiri">3. Jenis Kelamin</td><td class="value-kanan">{{ $siswa->jenis_kelamin == 'L' ? 'Laki-laki' : ($siswa->jenis_kelamin == 'P' ? 'Perempuan' : '-') }}</td></tr>

                <!-- 4. Tempat Lahir -->
                <tr><td class="label-kiri">4. Tempat Lahir</td><td class="value-kanan">{{ $siswa->tempat_lahir ?: '-' }}</td></tr>

                <!-- 5. Tanggal Lahir -->
                <tr><td class="label-kiri">5. Tanggal Lahir</td><td class="value-kanan">{{ $fmtTanggal($siswa->tanggal_lahir) }}</td></tr>

                <!-- 6. Agama -->
                <tr><td class="label-kiri">6. Agama</td><td class="value-kanan">{{ $agamaLabel($siswa->agama) }}</td></tr>

                <!-- 7. Kewarganegaraan -->
                <tr><td class="label-kiri">7. Kewarganegaraan</td><td class="value-kanan">{{ $siswa->kewarganegaraan ?: '-' }}</td></tr>

                <!-- 8. Anak Ke -->
                <tr><td class="label-kiri">8. Anak Ke</td><td class="value-kanan">{{ $siswa->anak_ke_berapa ?: '-' }}</td></tr>

                <!-- 9. Jumlah Saudara Kandung -->
                <tr><td class="label-kiri">9. Jumlah Saudara Kandung</td><td class="value-kanan">{{ $siswa->jumlah_saudara_kandung ?: '-' }}</td></tr>

                <!-- 10. Anak Yatim/Yatim Piatu -->
                <tr><td class="label-kiri">10. Anak Yatim/Yatim Piatu</td><td class="value-kanan">-</td></tr>

                <!-- 11. Bahasa Sehari-hari -->
                <tr><td class="label-kiri">11. Bahasa Sehari-hari</td><td class="value-kanan">-</td></tr>

                <!-- Tambahan Identitas (tidak dalam formulir induk tapi wajib tertera di PDF) -->
                <tr><td class="label-kiri">NIK</td><td class="value-kanan">{{ $siswa->nik ?: '-' }}</td></tr>
                <tr><td class="label-kiri">No. KK</td><td class="value-kanan">{{ $siswa->no_kk ?: '-' }}</td></tr>
                <tr><td class="label-kiri">No. Registrasi Akta Lahir</td><td class="value-kanan">{{ $siswa->no_registrasi_akta_lahir ?: '-' }}</td></tr>
                <tr><td class="label-kiri">NIPD</td><td class="value-kanan">{{ $siswa->nipd ?: '-' }}</td></tr>
                <tr><td class="label-kiri">Email</td><td class="value-kanan">{{ $siswa->email ?: '-' }}</td></tr>
                <tr><td class="label-kiri">Telepon Rumah</td><td class="value-kanan">{{ $siswa->telepon_rumah ?: '-' }}</td></tr>
                <tr><td class="label-kiri">No. HP</td><td class="value-kanan">{{ $siswa->no_hp ?: '-' }}</td></tr>
                <tr><td class="label-kiri">Moda Transportasi</td><td class="value-kanan">{{ $siswa->modaTransportasi?->label ?: $siswa->modaTransportasi?->alias ?: '-' }}</td></tr>
            </tbody>
        </table>
    </div>

    <!-- Page break after Section A (tampilan A-D) -->
    <div class="page-break"></div>

    <!-- ============================================================= -->
    <!-- 2. BAGIAN B: KETERANGAN TEMPAT TINGGAL (12-13)              -->
    <!-- ============================================================= -->
    <h3 class="section-title">B. KETERANGAN TEMPAT TINGGAL</h3>

    <table class="tabel-utama">
        <tbody>
            <tr><td class="label-kiri">12. Alamat</td><td class="value-kanan">{{ $siswa->alamat_jalan ?: '-' }}, RT {{ $siswa->rt ?: '-' }}, RW {{ $siswa->rw ?: '-' }}, {{ $siswa->kelurahan ?: '-' }}, {{ $siswa->kecamatan ?: '-' }}, {{ $siswa->kode_pos ?: '-' }}</td></tr>
            <tr><td class="label-kiri">13. Penghuni &amp; Jarak</td><td class="value-kanan">Tegang bersama: {{ $siswa->tempat_tinggal?->label ?: $siswa->tempat_tinggal?->alias ?: '-' }}<br>Jarak ke sekolah: {{ $siswa->jarak_rumah_ke_sekolah ?: '-' }} km</td></tr>
        </tbody>
    </table>

    <!-- Page break after Section B -->
    <div class="page-break"></div>

    <!-- ============================================================= -->
    <!-- 3. BAGIAN C: KETERANGAN KESEHATAN (15-18)                  -->
    <!-- ============================================================= -->
    <h3 class="section-title">C. KETERANGAN KESEHATAN</h3>

    <table class="tabel-utama">
        <tbody>
            <tr><td class="label-kiri">15. Golongan Darah</td><td class="value-kanan">- (belum diisi)</td></tr>
            <tr><td class="label-kiri">16. Penyakit pernah diderita</td><td class="value-kanan">- (belum diisi)</td></tr>
            <tr><td class="label-kiri">17. Kelainan jasmani</td><td class="value-kanan">- (belum diisi)</td></tr>
            <tr><td class="label-kiri">18. Tinggi Badan</td><td class="value-kanan">
                @if($pengukuran && $pengukuran->tinggi_badan)
                    {{ number_format($pengukuran->tinggi_badan, 1, ',', '.') }} cm
                @else
                    - (belum diisi)
                @endif
            </td></tr>
            <tr><td class="label-kiri">&nbsp;</td><td class="value-kanan">
                @if($pengukuran && $pengukuran->berat_badan)
                    {{ number_format($pengukuran->berat_badan, 1, ',', '.') }} kg
                @else
                    - (belum diisi)
                @endif
            </td></tr>
        </tbody>
    </table>

    <!-- Page break after Section C -->
    <div class="page-break"></div>

    <!-- ============================================================= -->
    <!-- 4. BAGIAN D: KETERANGAN PENDIDIKAN (19-21)                 -->
    <!-- ============================================================= -->
    <h3 class="section-title">D. KETERANGAN PENDIDIKAN</h3>

    <table class="tabel-utama">
        <tbody>
            <tr><td class="label-kiri">19. Pendidikan Sebelumnya</td><td class="value-kanan">
                Sekolah Asal: {{ $siswa->sekolah_asal ?: '-' }}<br>
                No. Seri Ijazah: {{ $siswa->no_seri_ijazah ?: '-' }}
            </td></tr>
            <tr><td class="label-kiri">20. Pindahan</td><td class="value-kanan">-</td></tr>
            <tr><td class="label-kiri">21. Diterima di sekolah ini</td><td class="value-kanan">
                Di kelas: {{ $siswa->tanggal_masuk ? $fmtTanggal($siswa->tanggal_masuk) : '-' }}<br>
                Kelompok: {{ $siswa->tempat_tinggal?->alias ?: '-' }}<br>
                Jurusan: -<br>
                Tanggal: -<br>
                Jenis Pendaftaran: -<br>
                Tahun Masuk: -
            </td></tr>
        </tbody>
    </table>

    <!-- Page break after Section D -->
    <div class="page-break"></div>

    <!-- ============================================================= -->
    <!-- 5. BAGIAN E: ORANG TUA KANDUNG (22 Ayah, 23 Ibu)             -->
    <!-- ============================================================= -->
    <h3 class="section-title">E. ORANG TUA KANDUNG</h3>

    @php
        $ayah = $ortu_wali->firstWhere('hubungan','Ayah');
        $ibu = $ortu_wali->firstWhere('hubungan','Ibu');
    @endphp

    @if($ayah || $ibu)
        @if($ayah)
            <table class="tabel-utama">
                <tbody>
                    <tr><td class="label-kiri">22. Ayah Kandung</td><td class="value-kanan">
                        <strong>Nama:</strong> {{ $ayah->nama ?: '-' }}<br>
                        <strong>Agama:</strong> {{ $agamaLabel($ayah->agama) }}<br>
                        <strong>Kewarganegaraan:</strong> {{ $ayah->kewarganegaraan ?: '-' }}<br>
                        <strong>Pendidikan Terakhir:</strong> {{ $ayah->pendidikan?->label ?: $ayah->pendidikan?->alias ?: '-' }}<br>
                        <strong>Pekerjaan:</strong> {{ $ayah->pekerjaan?->label ?: $ayah->pekerjaan?->alias ?: '-' }}<br>
                        <strong>Penghasilan per Bulan:</strong> {{ $ayah->penghasilan?->label ?: $ayah->penghasilan?->alias ?: '-' }}<br>
                        <strong>Keadaan:</strong> {{ $keadaan($ayah) }}<br>
                        <strong>Alamat:</strong> {{ $ayah->alamat ?: '-' }}, RT/RW {{ $ayah->rt_rw ?: '-' }}<br>
                        <strong>Telepon/HP:</strong> {{ $ayah->no_hp ?: '-' }}
                    </td></tr>
                </tbody>
            </table>
        @endif

        @if($ibu)
            <table class="tabel-utama">
                <tbody>
                    <tr><td class="label-kiri">23. Ibu Kandung</td><td class="value-kanan">
                        <strong>Nama:</strong> {{ $ibu->nama ?: '-' }}<br>
                        <strong>Agama:</strong> {{ $agamaLabel($ibu->agama) }}<br>
                        <strong>Kewarganegaraan:</strong> {{ $ibu->kewarganegaraan ?: '-' }}<br>
                        <strong>Pendidikan Terakhir:</strong> {{ $ibu->pendidikan?->label ?: $ibu->pendidikan?->alias ?: '-' }}<br>
                        <strong>Pekerjaan:</strong> {{ $ibu->pekerjaan?->label ?: $ibu->pekerjaan?->alias ?: '-' }}<br>
                        <strong>Penghasilan per Bulan:</strong> {{ $ibu->penghasilan?->label ?: $ibu->penghasilan?->alias ?: '-' }}<br>
                        <strong>Keadaan:</strong> {{ $keadaan($ibu) }}<br>
                        <strong>Alamat:</strong> {{ $ibu->alamat ?: '-' }}, RT/RW {{ $ibu->rt_rw ?: '-' }}<br>
                        <strong>Telepon/HP:</strong> {{ $ibu->no_hp ?: '-' }}
                    </td></tr>
                </tbody>
            </table>
        @endif
    @endif

    <!-- Page break after Section E -->
    <div class="page-break"></div>

    <!-- ============================================================= -->
    <!-- 6. BAGIAN F: WALI (24)                                    -->
    <!-- ============================================================= -->
    @php
        $wali = $ortu_wali->firstWhere('hubungan','Wali');
    @endphp

    @if($wali)
        <h3 class="section-title">F. KETERANGAN TENTANG WALI</h3>
        <table class="tabel-utama">
            <tbody>
                <tr><td class="label-kiri">24. Wali</td><td class="value-kanan">
                    <strong>Nama:</strong> {{ $wali->nama ?: '-' }}<br>
                    <strong>Agama:</strong> {{ $agamaLabel($wali->agama) }}<br>
                    <strong>Kewarganegaraan:</strong> {{ $wali->kewarganegaraan ?: '-' }}<br>
                    <strong>Pendidikan Terakhir:</strong> {{ $wali->pendidikan?->label ?: $wali->pendidikan?->alias ?: '-' }}<br>
                    <strong>Pekerjaan:</strong> {{ $wali->pekerjaan?->label ?: $wali->pekerjaan?->alias ?: '-' }}<br>
                    <strong>Penghasilan per Bulan:</strong> {{ $wali->penghasilan?->label ?: $wali->penghasilan?->alias ?: '-' }}<br>
                    <strong>Alamat:</strong> {{ $wali->alamat ?: '-' }}, RT/RW {{ $wali->rt_rw ?: '-' }}
                </td></tr>
            </tbody>
        </table>
    @endif

    <!-- Page break after Section F -->
    <div class="page-break"></div>

    <!-- ============================================================= -->
    <!-- 7. BAGIAN G: KETERANGAN PERKEMBANGAN (25-27)               -->
    <!-- ============================================================= -->
    <h3 class="section-title">G. KETERANGAN PERKEMBANGAN</h3>

    <table class="tabel-utama">
        <tbody>
            <!-- 25. Menerima Beasiswa -->
            <tr><td class="label-kiri">25. Menerima Beasiswa</td><td class="value-kanan">
                @if($beasiswaList->count() > 0)
                    @foreach($beasiswaList as $b)
                        {{ $b->jenis ?: '-' }} ({{ $b->keterangan ?: '-' }}, Mulai: {{ $b->tahun_mulai ?: '-' }}, Selesai: {{ $b->tahun_selesai ?: '-' }}){{ $loop->last ? '' : ', ' }}
                    @endforeach
                @else
                    -
                @endif
            </td></tr>

            <!-- 26. Meninggalkan Sekolah -->
            <tr><td class="label-kiri">26. Meninggalkan Sekolah</td><td class="value-kanan">-</td></tr>

            <!-- 27. Akhir Pendidikan -->
            <tr><td class="label-kiri">27. Akhir Pendidikan</td><td class="value-kanan">-</td></tr>
        </tbody>
    </table>

    <!-- Page break after Section G -->
    <div class="page-break"></div>

    <!-- ============================================================= -->
    <!-- 8. BAGIAN H: KETERANGAN SETELAH SELESAI PENDIDIKAN (28-29)    -->
    <!-- ============================================================= -->
    <h3 class="section-title">H. KETERANGAN SETELAH SELESAI PENDIDIKAN</h3>

    <table class="tabel-utama">
        <tbody>
            <tr><td class="label-kiri">28. Melanjutkan ke</td><td class="value-kanan">-</td></tr>
            <tr><td class="label-kiri">29. Bekerja</td><td class="value-kanan">
                <strong>Tanggal Mulai bekerja:</strong> ####<br>
                <strong>Nama Perusahaan:</strong> 0<br>
                <strong>Penghasilan:</strong> ####
            </td></tr>
        </tbody>
    </table>

    <!-- ============================================================= -->
    <!-- 9. BAGIAN I: DATA BANTUAN PESERTA DIDIK (KIP/KPS/KKS)        -->
    <!-- ============================================================= -->
    <h3 class="section-title">I. DATA BANTUAN</h3>

    <table class="tabel-utama">
        <tbody>
            <tr><td class="label-kiri">Penerima KIP</td><td class="value-kanan">{{ $siswa->penerima_kip ? 'Ya' : 'Tidak' }} &nbsp;|&nbsp; Nomor: {{ $siswa->nomor_kip ?: '-' }} &nbsp;|&nbsp; Nama: {{ $siswa->nama_di_kip ?: '-' }}</td></tr>
            <tr><td class="label-kiri">Penerima KPS</td><td class="value-kanan">{{ $siswa->penerima_kps ? 'Ya' : 'Tidak' }} &nbsp;|&nbsp; Nomor: {{ $siswa->no_kps ?: '-' }}</td></tr>
            <tr><td class="label-kiri">Nomor KKS</td><td class="value-kanan">{{ $siswa->nomor_kks ?: '-' }}</td></tr>
            <tr><td class="label-kiri">Layak PIP</td><td class="value-kanan">{{ $siswa->layak_pip ? 'Ya' : 'Tidak' }} &nbsp;|&nbsp; Alasan: {{ $siswa->alasanLayakPip?->label ?: $siswa->alasanLayakPip?->alias ?: '-' }} &nbsp;|&nbsp; Alasan Menolak: {{ $siswa->alasan_menolak_pip ?: '-' }}</td></tr>
        </tbody>
    </table>

    <!-- ============================================================= -->
    <!-- 10. BAGIAN J: KEBUTUHAN KHUSUS                            -->
    <!-- ============================================================= -->
    <h3 class="section-title">J. KEBUTUHAN KHUSUS</h3>

    <table class="tabel-utama">
        <tbody>
            @if($kebutuhanList->count() > 0)
                @foreach($kebutuhanList as $k)
                    <tr><td class="label-kiri">{{ $k->label ?: $k->alias ?: 'Kebutuhan' }}</td><td class="value-kanan">{{ $k->label ?: $k->alias ?: '-' }}</td></tr>
                @endforeach
            @else
                <tr><td class="label-kiri">-</td><td class="value-kanan">-</td></tr>
            @endif
        </tbody>
    </table>

    <!-- ============================================================= -->
    <!-- 11. BAGIAN K: RIWAYAT PENGUKURAN PERIODIK                  -->
    <!-- ============================================================= -->
    <h3 class="section-title">K. RIWAYAT PENGUKURAN</h3>

    <table class="tabel-utama">
        <tbody>
            @foreach($pengukuranList as $pk)
                <tr>
                    <td class="label-kiri">Periode {{ $pk->semester ?: '-' }} {{ $pk->tahun_ajaran ?: '-' }}</td>
                    <td class="value-kanan">
                        TB: @if($pk->tinggi_badan) {{ number_format($pk->tinggi_badan,1,',','.') }} cm @else - @endif<br>
                        BB: @if($pk->berat_badan) {{ number_format($pk->berat_badan,1,',','.') }} kg @else - @endif<br>
                        LK: @if($pk->lingkar_kepala) {{ number_format($pk->lingkar_kepala,1,',','.') }} cm @else - @endif<br>
                        Catatan: {{ $pk->catatan ?: '-' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- ============================================================= -->
    <!-- 12. BAGIAN L: PRESTASI                                     -->
    <!-- ============================================================= -->
    <h3 class="section-title">L. PRESTASI</h3>

    <table class="tabel-utama">
        <tbody>
            @foreach($prestasiList as $pr)
                <tr><td class="label-kiri">Prestasi</td><td class="value-kanan">{{ $pr->nama_prestasi ?: '-' }} ({{ $pr->tingkat ?: '-' }}, {{ $pr->tahun ?: '-' }}, Penyelenggara: {{ $pr->penyelenggara ?: '-' }})</td></tr>
            @endforeach
        </tbody>
    </table>

    <!-- ============================================================= -->
    <!-- 13. BAGIAN M: BEASISWA                                    -->
    <!-- ============================================================= -->
    <h3 class="section-title">M. BEASISWA</h3>

    <table class="tabel-utama">
        <tbody>
            @foreach($beasiswaList as $bs)
                <tr><td class="label-kiri">Beasiswa</td><td class="value-kanan">{{ $bs->jenis ?: '-' }} ({{ $bs->keterangan ?: '-' }}, Mulai: {{ $bs->tahun_mulai ?: '-' }}, Selesai: {{ $bs->tahun_selesai ?: '-' }})</td></tr>
            @endforeach
        </tbody>
    </table>

    <!-- ============================================================= -->
    <!-- 14. BAGIAN N: DOKUMEN ARSIP                               -->
    <!-- ============================================================= -->
    <h3 class="section-title">N. DOKUMEN ARSIP</h3>

    <table class="tabel-utama">
        <tbody>
            @foreach($dokumenList as $dk)
                <tr><td class="label-kiri">{{ $dk->jenis_label }}</td><td class="value-kanan">{{ $dk->nomor ?: '-' }} | {{ $dk->status_verifikasi }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <!-- ============================================================= -->
    <!-- 15. FOOTER: TANDA TANGAN KEPAAL SEKOLAH                     -->
    <!-- ============================================================= -->
    <div class="ttd-area">
        <div class="tempat-tanggal">
            <strong>{{ $fmtTanggal($tanggal_cetak ?? now()) }}, {{ $fmtHari($tanggal_cetak ?? now()) }}</strong>
        </div>

        <div class="ttd-row">
            <div class="ttd-label">Kepala Sekolah</div>
            <div class="ttd-garis"></div>
            <div class="ttd-label" style="text-align:right;">NIP:</div>
            <div style="text-align:right; width:35%;">{{ $sekolah->nip_kepala_sekolah ?: '-' }}</div>
        </div>

        <div class="ttd-row" style="margin-top:6px; font-size:6.5pt; color:#666666;">
            Dicetak pada: {{ now()->format('H:i') }} WIB | {{ $fmtTanggal(now()) }}
        </div>
    </div>

</body>
</html>