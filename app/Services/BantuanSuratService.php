<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SchoolIdentity;
use App\Models\SiswaProgramBantuan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;

/**
 * Generate & simpan PDF Surat Keterangan Bantuan (Suket PIP).
 * - KOP diambil dari database (school_identity.kop_path)
 * - Nomor surat: 400.3.5.6/{id_siswa}/{tahap}
 * - Layout titik dua presisi (tabel)
 * - Watermark logo lebih kecil (30% lebih kecil)
 */
class BantuanSuratService
{
    public static function generate(SiswaProgramBantuan $bantuan, ?SchoolIdentity $sekolah = null): string
    {
        $sekolah ??= SchoolIdentity::instance();
        $siswa = $bantuan->siswa;

        if (! $siswa) {
            throw new \RuntimeException('Data siswa tidak ditemukan pada record bantuan.');
        }

        $logoAbs = ($sekolah->logo_path && Storage::disk('local')->exists($sekolah->logo_path))
            ? Storage::disk('local')->path($sekolah->logo_path)
            : null;

        $kopAbs = ($sekolah->kop_path && Storage::disk('local')->exists($sekolah->kop_path))
            ? Storage::disk('local')->path($sekolah->kop_path)
            : null;

        $namaSekolah = $sekolah->nama_satuan_pendidikan ?: 'SD Negeri Kedungrejo';
        $nama = $siswa->nama_lengkap ?? '-';
        $nisn = $siswa->nisn ?? '-';
        $tempatLahir = $siswa->tempat_lahir ?? '-';
        $tglLahir = $siswa->tanggal_lahir
            ? \Carbon\Carbon::parse($siswa->tanggal_lahir)->locale('id')->translatedFormat('d F Y')
            : '-';
        $tahun = $bantuan->tahun_terima ?? now()->format('Y');
        $tahap = $bantuan->tahap ?? '-';
        $noRekening = $bantuan->no_rekening ?? '-';
        $virtualAcc = $bantuan->virtual_acc ?? '-';

        // Nomor surat format: 400.3.5.6/{nomor urut siswa/id siswa}/Tahap
        $nomorUrut = $siswa->id ?? '-';
        $nomorSurat = '400.3.5.6/' . $nomorUrut . '/' . $tahap;

        // Nama ayah/ibu: wajib dari snapshot record bantuan (hasil import Excel/SIPINTAR).
        // Tidak ada fallback ke data wali/orang_tua_wali agar data surat tetap sesuai data
        // orang tua kandung/pemilik rekening bantuan. Jika kosong, tampilkan '-'.
        $ayah = trim((string) ($bantuan->nama_ayah ?? ''));
        $ibu = trim((string) ($bantuan->nama_ibu ?? ''));
        if ($ibu === '' || $ibu === '-') {
            // Backward compat: data lama menyimpan nama ibu kandung di kolom nama_rekening.
            $ibu = trim((string) ($bantuan->nama_rekening ?? ''));
        }
        if ($ayah === '' || $ayah === '-') {
            $ayah = '-';
        }
        if ($ibu === '' || $ibu === '-') {
            $ibu = '-';
        }

        $kepala = $sekolah->nama_kepala_sekolah ?: 'Kepala Sekolah';
        $nipKepala = $sekolah->nip_kepala_sekolah ?: '-';
        $tanggalCetak = now()->locale('id')->translatedFormat('d F Y');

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

        $isNominasi = $bantuan->isNominasi();
        $judulSurat = $isNominasi
            ? 'SURAT KETERANGAN AKTIVASI REKENING SIMPEL PIP'
            : 'SURAT KETERANGAN';

        $html .= $kopHtml;
        $html .= '<div class="title">' . e($judulSurat) . '</div>';
        $html .= '<div class="nomor">No. ' . e($nomorSurat) . '</div>';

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
        $html .= $row('Nama', $nama);
        $html .= $row('Tempat, Tgl. Lahir', $tempatLahir . ', ' . $tglLahir);
        $html .= $row('NISN', $nisn);
        $html .= $row('Sekolah', $namaSekolah);
        $html .= $row('Kelas', (string) ($bantuan->kelas ?? '-'));
        $html .= $row('No. Rekening', (string) $noRekening);
        $html .= $row('Virtual Account', (string) $virtualAcc);
        $html .= $row('Nama Ayah', $ayah);
        $html .= $row('Nama Ibu', $ibu);
        $html .= '</table>';

        $html .= '<div class="closing" style="margin-top:14px;">'
            . 'Bahwa anak tersebut di atas adalah benar-benar peserta didik ' . e($namaSekolah)
            . ' Kapanewon Pengasih Kabupaten Kulon Progo dan masuk dalam daftar Siswa Penerima PIP Tahun '
            . e((string) $tahun) . '.'
            . '</div>';
        $html .= '<div class="closing" style="margin-top:10px;">Demikian surat keterangan ini dibuat, agar dapat digunakan sebagaimana mestinya.</div>';

        $html .= '<div class="ttd"><div class="ttd-right">';
        $html .= '<div>Pengasih, ' . e($tanggalCetak) . '</div>';
        $html .= '<div>Kepala Sekolah</div>';
        $html .= '<div class="ttd-name">' . e($kepala) . '</div>';
        $html .= '<div>NIP. ' . e($nipKepala) . '</div>';
        $html .= '</div><div class="clear"></div></div>';
        $html .= '</div>';

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 18,
            'margin_right' => 18,
            'margin_top' => 15,
            'margin_bottom' => 18,
            'tempDir' => sys_get_temp_dir(),
        ]);

        // Footer dirender sebagai elemen fixed di HTML (lebih andal untuk layout surat ini).
        $downloadUrl = url('/bantuan/' . $bantuan->uuid . '/surat/download');

        // Watermark logo sekolah: diperkecil 30% (70% dari ukuran sebelumnya ~120mm => ~84mm)
        if ($logoAbs && is_file($logoAbs)) {
            $mpdf->SetWatermarkImage($logoAbs, 0.08, [84, 84], 'P');
            $mpdf->showWatermarkImage = true;
        }

        $html .= '<div style="position:fixed;bottom:6mm;left:18mm;right:18mm;font-size:6.5pt;color:#666;">'
            . '<table width="100%" style="border-collapse:collapse;table-layout:fixed;">'
            . '<tr>'
            . '<td style="width:18mm;white-space:nowrap;text-align:left;">Halaman {PAGENO}</td>'
            . '<td style="text-align:right;white-space:nowrap;overflow:hidden;">' . e($downloadUrl) . '</td>'
            . '</tr></table></div>';

        $mpdf->SetTitle(($isNominasi ? 'Surat Aktivasi SimPel PIP - ' : 'Surat Keterangan PIP - ') . $nama);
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

        $logoAbs = ($sekolah->logo_path && Storage::disk('local')->exists($sekolah->logo_path))
            ? Storage::disk('local')->path($sekolah->logo_path)
            : null;

        $kopAbs = ($sekolah->kop_path && Storage::disk('local')->exists($sekolah->kop_path))
            ? Storage::disk('local')->path($sekolah->kop_path)
            : null;

        $namaSekolah = $sekolah->nama_satuan_pendidikan ?: 'SD Negeri Kedungrejo';
        $kepala = $sekolah->nama_kepala_sekolah ?: 'Kepala Sekolah';
        $nipKepala = $sekolah->nip_kepala_sekolah ?: '-';
        $tanggalCetak = now()->locale('id')->translatedFormat('d F Y');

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

        $row = function (string $label, string $value): string {
            return '<tr>'
                . '<td style="width:52mm; padding:2px 0; vertical-align:top;">' . e($label) . '</td>'
                . '<td style="width:5mm; padding:2px 0; vertical-align:top; text-align:center;">:</td>'
                . '<td style="padding:2px 0; vertical-align:top;">' . e($value) . '</td>'
                . '</tr>';
        };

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
        $isNominasi = $first->isNominasi();
        $mpdf->SetTitle(($isNominasi ? 'Surat Aktivasi SimPel PIP (Masal) - ' : 'Surat Keterangan PIP (Masal) - ') . ($first->tahun_terima ?? ''));
        $mpdf->SetAuthor($namaSekolah);

        $baseStyle = '<style>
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

        $total = $records->count();
        foreach ($records as $index => $bantuan) {
            $siswa = $bantuan->siswa;
            if (! $siswa) {
                continue;
            }

            $nama = $siswa->nama_lengkap ?? '-';
            $nisn = $siswa->nisn ?? '-';
            $tempatLahir = $siswa->tempat_lahir ?? '-';
            $tglLahir = $siswa->tanggal_lahir
                ? \Carbon\Carbon::parse($siswa->tanggal_lahir)->locale('id')->translatedFormat('d F Y')
                : '-';
            $tahun = $bantuan->tahun_terima ?? now()->format('Y');
            $tahap = $bantuan->tahap ?? '-';
            $noRekening = $bantuan->no_rekening ?? '-';
            $virtualAcc = $bantuan->virtual_acc ?? '-';
            $nomorUrut = $siswa->id ?? '-';
            $nomorSurat = '400.3.5.6/' . $nomorUrut . '/' . $tahap;

            $ayah = trim((string) ($bantuan->nama_ayah ?? ''));
            $ibu = trim((string) ($bantuan->nama_ibu ?? ''));
            if ($ibu === '' || $ibu === '-') {
                $ibu = trim((string) ($bantuan->nama_rekening ?? ''));
            }
            if ($ayah === '' || $ayah === '-') $ayah = '-';
            if ($ibu === '' || $ibu === '-') $ibu = '-';

            $isNominasiRow = $bantuan->isNominasi();
            $judulSurat = $isNominasiRow
                ? 'SURAT KETERANGAN AKTIVASI REKENING SIMPEL PIP'
                : 'SURAT KETERANGAN';

            $html = $baseStyle;
            $html .= $kopHtml;
            $html .= '<div class="title">' . e($judulSurat) . '</div>';
            $html .= '<div class="nomor">No. ' . e($nomorSurat) . '</div>';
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
            $html .= $row('Nama', $nama);
            $html .= $row('Tempat, Tgl. Lahir', $tempatLahir . ', ' . $tglLahir);
            $html .= $row('NISN', $nisn);
            $html .= $row('Sekolah', $namaSekolah);
            $html .= $row('Kelas', (string) ($bantuan->kelas ?? '-'));
            $html .= $row('No. Rekening', (string) $noRekening);
            $html .= $row('Virtual Account', (string) $virtualAcc);
            $html .= $row('Nama Ayah', $ayah);
            $html .= $row('Nama Ibu', $ibu);
            $html .= '</table>';
            $html .= '<div class="closing" style="margin-top:14px;">'
                . 'Bahwa anak tersebut di atas adalah benar-benar peserta didik ' . e($namaSekolah)
                . ' Kapanewon Pengasih Kabupaten Kulon Progo dan masuk dalam daftar Siswa Penerima PIP Tahun '
                . e((string) $tahun) . '.'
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
        $prefix = $isNominasi ? 'surat-aktivasi-simpel-pip' : 'surat-keterangan-pip';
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
}
