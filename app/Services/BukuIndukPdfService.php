<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BukuIndukCetak;
use App\Models\DokumenVerifikasi;
use App\Models\FotoSiswa;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Mpdf\Mpdf;

class BukuIndukPdfService
{
    /**
     * Generate (or regenerate) PDF for a single siswa and upsert the cetak record.
     * Returns the BukuIndukCetak record.
     */
    public static function generate(Siswa $siswa, ?SchoolIdentity $sekolah = null, ?string $tanggal = null, ?int $userId = null): BukuIndukCetak
    {
        $sekolah = $sekolah ?: SchoolIdentity::query()->first();
        $tanggal = $tanggal ?: now()->toDateString();
        $userId = $userId ?? Auth::id();

        // Upsert: one record per siswa (unique siswa_id)
        $riwayat = BukuIndukCetak::updateOrCreate(
            ['siswa_id' => $siswa->id],
            [
                'tanggal_cetak' => $tanggal,
                'dicetak_oleh' => $userId,
                'file_path' => 'buku-induk/' . $siswa->uuid . '.pdf',
            ]
        );

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'dejavu-sans',
            'margin_top' => 20,
            'margin_bottom' => 20,
            'margin_left' => 15,
            'margin_right' => 15,
        ]);

        $namaSekolah = trim((string) ($sekolah?->nama_satuan_pendidikan ?: 'Buku Induk Peserta Didik'));
        $namaSekolahHtml = htmlspecialchars($namaSekolah, ENT_QUOTES, 'UTF-8');
        $mpdf->SetHTMLFooter('
            <style>table{border-collapse:collapse;width:100%;font-size:7pt;color:#666;} td{padding:0}</style>
            <table width="100%">
                <tr>
                    <td width="50%">'.$namaSekolahHtml.' — Buku Induk Peserta Didik</td>
                    <td width="50%" style="text-align:right;">Halaman {PAGENO} dari {nbpg}</td>
                </tr>
            </table>
        ');

        // --- Logo watermark ---
        $logoDataUri = '';
        $logoPath = $sekolah?->logo_path;
        if (!empty($logoPath)) {
            foreach ([$logoPath, 'public/' . ltrim($logoPath, '/')] as $candidate) {
                $bytes = self::readFromAnyDisk($candidate);
                if ($bytes !== null) {
                    $logoMime = self::mimeFromAnyDisk($candidate) ?: 'image/png';
                    $tmpLogo = tempnam(sys_get_temp_dir(), 'siskedo_logo_');
                    $ext = str_contains($logoMime, 'png') ? '.png' : (str_contains($logoMime, 'jpeg') || str_contains($logoMime, 'jpg') ? '.jpg' : '.img');
                    $tmpLogoPath = $tmpLogo . $ext;
                    @rename($tmpLogo, $tmpLogoPath);
                    file_put_contents($tmpLogoPath, $bytes);
                    $mpdf->SetWatermarkImage($tmpLogoPath, 0.05, 45, 'F');
                    $mpdf->showWatermarkImage = true;
                    $mpdf->watermarkImgBehind = true;
                    $logoDataUri = 'data:' . $logoMime . ';base64,' . base64_encode($bytes);
                    register_shutdown_function(static function () use ($tmpLogoPath): void {
                        @unlink($tmpLogoPath);
                    });
                    break;
                }
            }
        }

        // --- KOP data URI ---
        $kopDataUri = '';
        $kopPath = $sekolah?->kop_path;
        if (!empty($kopPath)) {
            foreach ([$kopPath, 'public/' . ltrim($kopPath, '/')] as $candidate) {
                $bytes = self::readFromAnyDisk($candidate);
                if ($bytes !== null) {
                    $kopMime = self::mimeFromAnyDisk($candidate) ?: 'image/png';
                    $kopDataUri = 'data:' . $kopMime . ';base64,' . base64_encode($bytes);
                    break;
                }
            }
        }

        // --- Foto siswa (data URI agar aman & ikut ter-embed) ---
        // Tampilkan kedua foto berlabel (foto masuk & foto lulus) bila ada;
        // fallback ke kolom lama foto_path untuk data yang belum termigrasi.
        $fotoTampil = self::susunFotoTampil($siswa);
        $fotoDataUri = $fotoTampil[0]['dataUri'] ?? '';

        // --- Verifikasi digital: token + QR asli (URL publik /v/{token}) ---
        $verificationService = app(DocumentVerificationService::class);
        $verification = $verificationService->issuePending($siswa, $sekolah, $tanggal, $userId);
        $verificationUrl = $verificationService->verificationUrl($verification);
        $qrDataUri = QrCodeService::dataUri($verificationUrl, 320);
        $verificationSchoolName = (string) ($sekolah?->nama_satuan_pendidikan ?: 'SD Negeri Kedungrejo');

        try {
        // --- Build HTML ---
        $agama = $siswa->agama;
        $tempat_tinggal = $siswa->tempatTinggal;
        $ortu_wali = $siswa->orangTuaWali()->get(); // semua ayah/ibu/wali
        $pengukuranList = $siswa->pengukuranPeriodik()->get();
        $pengukuran = $pengukuranList->first();
        $prestasiList = $siswa->prestasi()->get();
        $prestasi = $prestasiList->first();
        $beasiswaList = $siswa->beasiswa()->get();
        $beasiswa = $beasiswaList->first();
        $dokumenList = $siswa->dokumenSiswa()->get();
        try {
            $kesejahteraan = $siswa->kesejahteraan()->get();
        } catch (\Throwable $e) {
            $kesejahteraan = collect();
        }

        $html = view('livewire.buku-induk.pdf-template', [
            'siswa' => $siswa,
            'sekolah' => $sekolah,
            'logoDataUri' => $logoDataUri,
            'fotoDataUri' => $fotoDataUri,
            'fotoTampil' => $fotoTampil,
            'qrDataUri' => $qrDataUri,
            'agama' => $agama,
            'tempat_tinggal' => $tempat_tinggal,
            'ortu_wali' => $ortu_wali,
            'pengukuran' => $pengukuran,
            'pengukuranList' => $pengukuranList,
            'prestasi' => $prestasi,
            'prestasiList' => $prestasiList,
            'beasiswa' => $beasiswa,
            'beasiswaList' => $beasiswaList,
            'dokumenList' => $dokumenList,
            'kesejahteraan' => $kesejahteraan,
            'kebutuhanList' => $siswa->kebutuhanKhusus()->get(),
            'tanggal_cetak' => $tanggal,
            'logo_path' => $sekolah?->logo_path,
            'kop_path' => $sekolah?->kop_path,
            'kopDataUri' => $kopDataUri,
            'verification' => $verification,
            'verificationUrl' => $verificationUrl,
            'verificationSchoolName' => $verificationSchoolName,
        ])->render();

        $mpdf->WriteHTML($html);
        $output = $mpdf->Output('', 'S');

        $disk = Storage::disk('r2');
        $saved = $disk->put('buku-induk/' . $siswa->uuid . '.pdf', $output, 'public');

        if (! $saved || ! $disk->exists('buku-induk/' . $siswa->uuid . '.pdf')) {
            throw new \RuntimeException('Gagal menyimpan PDF Buku Induk ke R2.');
        }

        $verificationService->finalize($verification, $output);
        } catch (\Throwable $e) {
            $fresh = $verification->fresh();
            if ($fresh && $fresh->status === DokumenVerifikasi::STATUS_PENDING) {
                $fresh->delete();
            }

            throw $e;
        }

        return $riwayat;
    }

    /**
     * Susun daftar foto yang akan ditampilkan di PDF Buku Induk.
     *
     * @return list<array{dataUri: string, label: string, tahun: ?string}>
     */
    public static function susunFotoTampil(Siswa $siswa): array
    {
        $siswa->loadMissing('fotoSiswa.tahunAjaran');

        $tampil = [];
        foreach ([FotoSiswa::JENIS_MASUK, FotoSiswa::JENIS_LULUS] as $jenis) {
            $foto = $siswa->fotoSiswa->firstWhere('jenis', $jenis);
            if (! $foto || empty($foto->path)) {
                continue;
            }

            $dataUri = self::dataUriFoto($foto->path);
            if ($dataUri === '') {
                continue;
            }

            $tampil[] = [
                'dataUri' => $dataUri,
                'label' => FotoSiswa::labelJenis($jenis),
                'tahun' => $foto->tahunAjaran?->tahun_ajaran,
            ];
        }

        if ($tampil === [] && ! empty($siswa->foto_path)) {
            $dataUri = self::dataUriFoto($siswa->foto_path);
            if ($dataUri !== '') {
                $tampil[] = [
                    'dataUri' => $dataUri,
                    'label' => 'Foto Siswa',
                    'tahun' => null,
                ];
            }
        }

        return $tampil;
    }

    private static function dataUriFoto(string $path): string
    {
        $bytes = self::readFromAnyDisk($path);
        if ($bytes === null) {
            return '';
        }

        $mime = self::mimeFromAnyDisk($path) ?: 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    /**
     * Baca file dari disk yang sesuai (R2 jika prefix R2, else local). Return bytes atau null.
     */
    private static function readFromAnyDisk(string $path): ?string
    {
        $path = ltrim($path, '/');
        if (str_starts_with($path, 'siswa/foto/') || str_starts_with($path, 'identitas-sekolah/')) {
            $disk = Storage::disk('r2');
            return $disk->exists($path) ? $disk->get($path) : null;
        }

        // Legacy local (termasuk public/ prefix)
        foreach ([$path, 'public/' . ltrim($path, '/')] as $candidate) {
            if (Storage::disk('local')->exists($candidate)) {
                return Storage::disk('local')->get($candidate);
            }
        }

        return null;
    }

    private static function mimeFromAnyDisk(string $path): ?string
    {
        $path = ltrim($path, '/');
        try {
            if (str_starts_with($path, 'siswa/foto/') || str_starts_with($path, 'identitas-sekolah/')) {
                $disk = Storage::disk('r2');
                return $disk->exists($path) ? ($disk->mimeType($path) ?: null) : null;
            }
            foreach ([$path, 'public/' . ltrim($path, '/')] as $candidate) {
                if (Storage::disk('local')->exists($candidate)) {
                    return Storage::disk('local')->mimeType($candidate) ?: null;
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }
}
