<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Rapor;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use App\Models\SiswaProgramBantuan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;

/**
 * Generate & simpan PDF Surat Keterangan Bantuan (PIP, BSM, SIABAZKu, dll).
 * - KOP diambil dari database (school_identity.kop_path)
 * - Nomor surat: 400.3.5.6/{id_siswa}/{tahap} atau nomor_sk bila diisi
 * - Identitas siswa diambil dari data induk (fallback snapshot record bantuan)
 * - Nama bantuan pada kalimat penutup mengikuti data program_bantuan
 * - Layout titik dua presisi (tabel)
 * - Watermark logo lebih kecil (30% lebih kecil)
 */
class BantuanSuratService
{
    public static function generate(SiswaProgramBantuan $bantuan, ?SchoolIdentity $sekolah = null): string
    {
        $sekolah ??= SchoolIdentity::instance();
        $bantuan->loadMissing(['siswa', 'programBantuan']);
        $siswa = $bantuan->siswa;

        if (! $siswa) {
            throw new \RuntimeException('Data siswa tidak ditemukan pada record bantuan.');
        }

        $logoAbs = self::logoAbsolutePath($sekolah);
        $kopAbs = self::kopAbsolutePath($sekolah);

        $namaSekolah = $sekolah->nama_satuan_pendidikan ?: 'SD Negeri Kedungrejo';
        $nama = $siswa->nama_lengkap ?? '-';
        $html = self::buildHtml($bantuan, $sekolah, $kopAbs);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 18,
            'margin_right' => 18,
            'margin_top' => 15,
            'margin_bottom' => 18,
            'tempDir' => sys_get_temp_dir(),
        ]);

        $isNominasi = self::isNominasiPip($bantuan);
        if ($logoAbs && is_file($logoAbs)) {
            $mpdf->SetWatermarkImage($logoAbs, 0.08, [84, 84], 'P');
            $mpdf->showWatermarkImage = true;
        }

        $mpdf->SetTitle(($isNominasi ? 'Surat Aktivasi SimPel PIP - ' : 'Surat Keterangan ' . self::namaBantuan($bantuan) . ' - ') . $nama);
        $mpdf->SetAuthor($namaSekolah);
        $mpdf->WriteHTML($html);

        // Generate PDF ke string terlebih dahulu
        $pdfContent = $mpdf->Output('S', 'S');

        $suffix = $isNominasi ? '-aktivasi-simpel' : '';
        $relativePath = 'bantuan/surat/' . $siswa->uuid . '-' . $bantuan->id . $suffix . '.pdf';

        // Simpan ke R2 (bucket siskedo-r2, sumber utama — Full R2)
        $disk = Storage::disk('r2');

        try {
            $uploaded = $disk->put($relativePath, $pdfContent, 'public');
        } catch (\Throwable $e) {
            Log::error('Gagal upload surat keterangan bantuan ke R2', [
                'bantuan_id' => $bantuan->id,
                'path' => $relativePath,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('Gagal menyimpan surat keterangan ke penyimpanan awan (R2).', 0, $e);
        }

        if (! $uploaded || ! $disk->exists($relativePath)) {
            Log::error('Surat keterangan bantuan tidak terverifikasi di R2', [
                'bantuan_id' => $bantuan->id,
                'path' => $relativePath,
            ]);
            throw new \RuntimeException('Surat keterangan gagal diverifikasi di penyimpanan awan (R2).');
        }

        $bantuan->forceFill([
            'file_surat_keterangan' => $relativePath,
            'sudah_dicetak' => true,
        ])->save();

        return $relativePath;
    }

    /**
     * Render HTML surat keterangan (dipakai untuk generate PDF dan pengujian isi surat).
     */
    public static function renderHtml(SiswaProgramBantuan $bantuan, ?SchoolIdentity $sekolah = null): string
    {
        $sekolah ??= SchoolIdentity::instance();
        $bantuan->loadMissing(['siswa', 'programBantuan']);

        if (! $bantuan->siswa) {
            throw new \RuntimeException('Data siswa tidak ditemukan pada record bantuan.');
        }

        return self::buildHtml(
            $bantuan,
            $sekolah,
            self::kopAbsolutePath($sekolah),
        );
    }

    /**
     * Generate satu PDF gabungan (banyak halaman) untuk cetak masal.
     * Setiap record = 1 surat (1 halaman+), digabung jadi 1 file PDF.
     * File disimpan ke R2 dan path dikembalikan.
     *
     * @param \Illuminate\Support\Collection<int, SiswaProgramBantuan> $records
     */
    public static function generateMasal($records, ?SchoolIdentity $sekolah = null): string
    {
        $sekolah ??= SchoolIdentity::instance();
        $records = collect($records)->filter(fn ($r) => $r && $r->siswa)->values();

        if ($records->isEmpty()) {
            throw new \RuntimeException('Tidak ada data penerima bantuan yang valid untuk dicetak.');
        }

        $logoAbs = self::logoAbsolutePath($sekolah);
        $kopAbs = self::kopAbsolutePath($sekolah);

        $namaSekolah = $sekolah->nama_satuan_pendidikan ?: 'SD Negeri Kedungrejo';

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 18,
            'margin_right' => 18,
            'margin_top' => 15,
            'margin_bottom' => 18,
            'tempDir' => sys_get_temp_dir(),
        ]);

        if ($logoAbs && is_file($logoAbs)) {
            $mpdf->SetWatermarkImage($logoAbs, 0.08, [84, 84], 'P');
            $mpdf->showWatermarkImage = true;
        }

        $first = $records->first();
        $programNames = $records->map(fn ($r) => self::namaBantuan($r))->unique()->values();
        $programName = $programNames->count() === 1 ? $programNames->first() : 'Bantuan Lainnya';
        $isNominasi = self::isNominasiPip($first);
        $isPip = $programNames->count() === 1 && strtoupper($programName) === 'PIP';
        $mpdf->SetTitle(($isNominasi ? 'Surat Aktivasi SimPel PIP (Masal) - ' : 'Surat Keterangan ' . $programName . ' (Masal) - ') . ($first->tahun_terima ?? ''));
        $mpdf->SetAuthor($namaSekolah);

        foreach ($records as $index => $bantuan) {
            if (! $bantuan->siswa) {
                continue;
            }

            $html = self::buildHtml($bantuan, $sekolah, $kopAbs);

            if ($index > 0) {
                $mpdf->AddPage();
            }
            $mpdf->WriteHTML($html);

            // Tandai sudah dicetak
            $bantuan->forceFill(['sudah_dicetak' => true])->save();
        }

        $pdfContent = $mpdf->Output('S', 'S');

        $ids = $records->pluck('id')->toArray();
        SiswaProgramBantuan::whereIn('id', $ids)->update(['sudah_dicetak' => true]);

        $tahun = $first->tahun_terima ?? now()->format('Y');
        $tahap = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($first->tahap ?? 'tahap'));
        $prefix = $isNominasi ? 'surat-aktivasi-simpel-pip' : ($isPip ? 'surat-keterangan-pip' : 'surat-keterangan-lainnya');
        $relativePath = 'bantuan/surat-masal/' . $prefix . '-' . $tahun . '-' . $tahap . '-' . now()->format('YmdHis') . '.pdf';

        $disk = Storage::disk('r2');
        try {
            $uploaded = $disk->put($relativePath, $pdfContent, 'public');
        } catch (\Throwable $e) {
            Log::error('Gagal upload surat keterangan bantuan (masal) ke R2', [
                'path' => $relativePath,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('Gagal menyimpan PDF cetak masal ke penyimpanan awan (R2).', 0, $e);
        }

        if (! $uploaded || ! $disk->exists($relativePath)) {
            throw new \RuntimeException('PDF cetak masal gagal diverifikasi di penyimpanan awan (R2).');
        }

        return $relativePath;
    }

    public static function isNominasiPip(SiswaProgramBantuan $bantuan): bool
    {
        $bantuan->loadMissing('programBantuan');
        $kode = strtoupper(trim((string) ($bantuan->programBantuan?->kode ?? '')));

        return ($kode === 'PIP' || $kode === '') && $bantuan->isNominasi();
    }

    private static function logoAbsolutePath(SchoolIdentity $sekolah): ?string
    {
        return ($sekolah->logo_path && Storage::disk('local')->exists($sekolah->logo_path))
            ? Storage::disk('local')->path($sekolah->logo_path)
            : null;
    }

    private static function kopAbsolutePath(SchoolIdentity $sekolah): ?string
    {
        return ($sekolah->kop_path && Storage::disk('local')->exists($sekolah->kop_path))
            ? Storage::disk('local')->path($sekolah->kop_path)
            : null;
    }

    private static function namaBantuan(SiswaProgramBantuan $bantuan): string
    {
        $program = $bantuan->programBantuan;
        $nama = trim((string) ($program?->kode ?? ''));
        if ($nama === '') {
            $nama = trim((string) ($program?->label ?? ''));
        }

        return $nama !== '' ? $nama : 'Bantuan Lainnya';
    }

    private static function teks(mixed $nilai): string
    {
        $teks = trim((string) $nilai);

        return $teks !== '' ? $teks : '-';
    }

    /**
     * Susun identitas surat: utamakan data induk siswa, fallback snapshot bantuan.
     *
     * @return array<string, string>
     */
    private static function identitas(SiswaProgramBantuan $bantuan): array
    {
        $siswa = $bantuan->siswa;
        if ($siswa) {
            $siswa->loadMissing('orangTuaWali');
        }

        $nama = self::teks($siswa?->nama_lengkap);
        $nisn = self::teks($siswa?->nisn);
        if ($nisn === '-') {
            $nisn = self::teks($bantuan->nisn);
        }

        $tempatLahir = self::teks($siswa?->tempat_lahir);
        $tanggalLahir = $siswa?->tanggal_lahir
            ? Carbon::parse($siswa->tanggal_lahir)->locale('id')->translatedFormat('d F Y')
            : '-';

        $ayah = self::teks($bantuan->nama_ayah);
        if ($ayah === '-') {
            $ayah = self::namaOrangTua($siswa, 'ayah');
        }

        $ibu = self::teks($bantuan->nama_ibu);
        if ($ibu === '-') {
            $ibu = self::teks($bantuan->nama_rekening);
        }
        if ($ibu === '-') {
            $ibu = self::namaOrangTua($siswa, 'ibu');
        }

        $nomorSurat = self::teks($bantuan->nomor_sk);
        if ($nomorSurat === '-') {
            $nomorSurat = '400.3.5.6/' . ($siswa?->id ?? '-') . '/' . self::teks($bantuan->tahap);
        }

        $tanggalSurat = $bantuan->tanggal_sk
            ? Carbon::parse($bantuan->tanggal_sk)->locale('id')->translatedFormat('d F Y')
            : now()->locale('id')->translatedFormat('d F Y');

        $tahun = trim((string) ($bantuan->tahun_terima ?? ''));
        if ($tahun === '') {
            $tahun = now()->format('Y');
        }

        return [
            'nama' => $nama,
            'nisn' => $nisn,
            'tempat_lahir' => $tempatLahir,
            'tanggal_lahir' => $tanggalLahir,
            'kelas' => self::kelasSiswa($siswa, $bantuan),
            'no_rekening' => self::teks($bantuan->no_rekening),
            'virtual_acc' => self::teks($bantuan->virtual_acc),
            'nama_ayah' => $ayah,
            'nama_ibu' => $ibu,
            'tahun' => $tahun,
            'nomor_surat' => $nomorSurat,
            'tanggal_surat' => $tanggalSurat,
            'nama_bantuan' => self::namaBantuan($bantuan),
        ];
    }

    private static function namaOrangTua(?Siswa $siswa, string $hubungan): string
    {
        if (! $siswa) {
            return '-';
        }

        $target = strtolower($hubungan);
        foreach ($siswa->orangTuaWali as $ortu) {
            if (strtolower(trim((string) $ortu->hubungan)) === $target) {
                $nama = self::teks($ortu->nama);
                if ($nama !== '-') {
                    return $nama;
                }
            }
        }

        return '-';
    }

    private static function kelasSiswa(?Siswa $siswa, SiswaProgramBantuan $bantuan): string
    {
        if ($siswa) {
            $kelas = trim((string) ($siswa->rombelAktif?->kelas?->labelLengkap() ?? ''));
            if ($kelas !== '') {
                return $kelas;
            }

            $rombel = $siswa->rombelRiwayat()->whereNotNull('kelas_id')->with('kelas')->first();
            $kelas = trim((string) ($rombel?->kelas?->labelLengkap() ?? ''));
            if ($kelas !== '') {
                return $kelas;
            }

            $rapor = Rapor::query()
                ->where('siswa_id', $siswa->id)
                ->whereNotNull('kelas_id')
                ->orderByDesc('tahun_ajaran_id')
                ->orderByRaw("CASE WHEN semester = 'Genap' THEN 2 ELSE 1 END DESC")
                ->with('kelas:id,nama,kode')
                ->first();
            $kelas = trim((string) ($rapor?->kelas?->labelLengkap() ?? ''));
            if ($kelas !== '') {
                return $kelas;
            }
        }

        return self::teks($bantuan->kelas);
    }

    private static function buildHtml(
        SiswaProgramBantuan $bantuan,
        SchoolIdentity $sekolah,
        ?string $kopAbs,
    ): string {
        $data = self::identitas($bantuan);

        $namaSekolah = $sekolah->nama_satuan_pendidikan ?: 'SD Negeri Kedungrejo';
        $kepala = $sekolah->nama_kepala_sekolah ?: 'Kepala Sekolah';
        $nipKepala = $sekolah->nip_kepala_sekolah ?: '-';
        $tanggalCetak = $data['tanggal_surat'];

        // KOP: ambil dari database (gambar kop). Fallback teks minimal bila tidak ada.
        $kopHtml = '';
        if ($kopAbs && is_file($kopAbs)) {
            $kopHtml = '<div style="text-align:center; margin-bottom:6px;">'
                . '<img src="' . $kopAbs . '" style="width:100%; max-height:38mm; object-fit:contain;" />'
                . '</div>';
        } else {
            $kopHtml = '<div style="text-align:center; border-bottom:3px double #111; padding-bottom:6px; margin-bottom:10px;">'
                . '<div style="font-size:16pt;font-weight:bold;">' . e($namaSekolah) . '</div>'
                . '<div style="font-size:9.5pt;">NPSN: ' . e($sekolah->npsn ?? '-') . ' &nbsp;|&nbsp; Kec. Pengasih, Kab. Kulon Progo, D.I. Yogyakarta</div>'
                . '<div style="font-size:9pt;">' . e($sekolah->alamat ?? '-') . '</div>'
                . '<div style="font-size:9pt;">Email: ' . e($sekolah->email ?? '-') . '</div>'
                . '</div>';
        }

        // Baris data dengan tabel agar titik dua presisi
        $row = function (string $label, string $value): string {
            return '<tr>'
                . '<td style="width:52mm; padding:2px 0; vertical-align:top;">' . e($label) . '</td>'
                . '<td style="width:5mm; padding:2px 0; vertical-align:top; text-align:center;">:</td>'
                . '<td style="padding:2px 0; vertical-align:top;">' . e($value) . '</td>'
                . '</tr>';
        };

        $html = '<style>
            body { font-family: "Times New Roman", Times, serif; font-size: 11pt; color: #111; line-height: 1.4; }
            .title { text-align:center; margin: 14px 0 2px 0; font-size: 13pt; font-weight: bold; text-decoration: underline; }
            .nomor { text-align:center; margin-bottom: 18px; font-size: 10.5pt; }
            .content { margin: 0 4mm; }
            .intro { margin: 8px 0; }
            .data-table { width:100%; border-collapse: collapse; margin-left: 10mm; }
            .closing { margin-top: 14px; text-align: justify; }
            .ttd { margin-top: 28px; width: 100%; }
            .ttd-right { width: 70mm; float: right; text-align: left; }
            .ttd-name { margin-top: 22mm; font-weight: bold; text-decoration: underline; }
            .clear { clear: both; }
        </style>';

        $isNominasi = self::isNominasiPip($bantuan);
        $judulSurat = $isNominasi
            ? 'SURAT KETERANGAN AKTIVASI REKENING SIMPEL PIP'
            : 'SURAT KETERANGAN';

        $html .= $kopHtml;
        $html .= '<div class="title">' . e($judulSurat) . '</div>';
        $html .= '<div class="nomor">No. ' . e($data['nomor_surat']) . '</div>';

        $html .= '<div class="content">';
        $html .= '<div class="intro">Yang bertanda tangan dibawah ini :</div>';
        $html .= '<table class="data-table" cellpadding="0" cellspacing="0">';
        $html .= $row('Nama', $kepala);
        $html .= $row('NIP', $nipKepala);
        $html .= $row('Jabatan', 'Kepala Sekolah');
        $html .= $row('Alamat Kantor', $namaSekolah . ' Kapanewon Pengasih');
        $html .= '</table>';

        $html .= '<div class="intro" style="margin-top:10px;">Menerangkan dengan sebenarnya bahwa:</div>';
        $html .= '<table class="data-table" cellpadding="0" cellspacing="0">';
        $html .= $row('Nama', $data['nama']);
        $html .= $row('Tempat, Tgl. Lahir', $data['tempat_lahir'] . ', ' . $data['tanggal_lahir']);
        $html .= $row('NISN', $data['nisn']);
        $html .= $row('Sekolah', $namaSekolah);
        $html .= $row('Kelas', $data['kelas']);
        $html .= $row('No. Rekening', $data['no_rekening']);
        $html .= $row('Virtual Account', $data['virtual_acc']);
        $html .= $row('Nama Ayah', $data['nama_ayah']);
        $html .= $row('Nama Ibu', $data['nama_ibu']);
        $html .= '</table>';

        $html .= '<div class="closing" style="margin-top:14px;">'
            . 'Bahwa anak tersebut di atas adalah benar-benar peserta didik ' . e($namaSekolah)
            . ' Kapanewon Pengasih Kabupaten Kulon Progo dan masuk dalam daftar Siswa Penerima '
            . e($data['nama_bantuan']) . ' Tahun ' . e($data['tahun']) . '.'
            . '</div>';
        $html .= '<div class="closing" style="margin-top:10px;">Demikian surat keterangan ini dibuat, agar dapat digunakan sebagaimana mestinya.</div>';

        $html .= '<div class="ttd"><div class="ttd-right">';
        $html .= '<div>Pengasih, ' . e($tanggalCetak) . '</div>';
        $html .= '<div>Kepala Sekolah</div>';
        $html .= '<div class="ttd-name">' . e($kepala) . '</div>';
        $html .= '<div>NIP. ' . e($nipKepala) . '</div>';
        $html .= '</div><div class="clear"></div></div>';
        $html .= '</div>';

        $downloadUrl = url('/bantuan/' . $bantuan->uuid . '/surat/download');
        $html .= '<div style="position:fixed;bottom:6mm;left:18mm;right:18mm;font-size:6.5pt;color:#666;">'
            . '<table width="100%" style="border-collapse:collapse;table-layout:fixed;">'
            . '<tr>'
            . '<td style="width:18mm;white-space:nowrap;text-align:left;">Halaman {PAGENO}</td>'
            . '<td style="text-align:right;white-space:nowrap;overflow:hidden;">' . e($downloadUrl) . '</td>'
            . '</tr></table></div>';

        return $html;
    }
}
