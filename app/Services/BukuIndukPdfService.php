<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BukuIndukCetak;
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
            'margin_bottom' => 15,
            'margin_left' => 15,
            'margin_right' => 15,
        ]);

        // --- Logo watermark ---
        $logoDataUri = '';
        $logoPath = $sekolah?->logo_path;
        if (!empty($logoPath)) {
            foreach ([$logoPath, 'public/' . ltrim($logoPath, '/')] as $candidate) {
                if (Storage::disk('local')->exists($candidate)) {
                    $logoBytes = Storage::disk('local')->get($candidate);
                    $logoMime = Storage::disk('local')->mimeType($candidate) ?: 'image/png';
                    $tmpLogo = tempnam(sys_get_temp_dir(), 'siskedo_logo_');
                    $ext = str_contains($logoMime, 'png') ? '.png' : (str_contains($logoMime, 'jpeg') || str_contains($logoMime, 'jpg') ? '.jpg' : '.img');
                    $tmpLogoPath = $tmpLogo . $ext;
                    @rename($tmpLogo, $tmpLogoPath);
                    file_put_contents($tmpLogoPath, $logoBytes);
                    $mpdf->SetWatermarkImage($tmpLogoPath, 0.12, 'P', 'F');
                    $mpdf->showWatermarkImage = true;
                    $mpdf->watermarkImgBehind = true;
                    $logoDataUri = 'data:' . $logoMime . ';base64,' . base64_encode($logoBytes);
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
                if (Storage::disk('local')->exists($candidate)) {
                    $kopBytes = Storage::disk('local')->get($candidate);
                    $kopMime = Storage::disk('local')->mimeType($candidate) ?: 'image/png';
                    $kopDataUri = 'data:' . $kopMime . ';base64,' . base64_encode($kopBytes);
                    break;
                }
            }
        }

        // --- Build HTML ---
        $agama = $siswa->agama;
        $tempat_tinggal = $siswa->tempatTinggal;
        $ortu_wali = $siswa->orangTuaWali()->latest()->first();
        $pengukuran = $siswa->pengukuranPeriodik()->latest()->first();
        $prestasi = $siswa->prestasi()->latest()->first();
        $beasiswa = $siswa->beasiswa()->latest()->first();
        try {
            $kesejahteraan = $siswa->kesejahteraan()->latest()->first();
        } catch (\Throwable $e) {
            $kesejahteraan = null;
        }

        $html = view('livewire.buku-induk.pdf-template', [
            'siswa' => $siswa,
            'sekolah' => $sekolah,
            'logoDataUri' => $logoDataUri,
            'agama' => $agama,
            'tempat_tinggal' => $tempat_tinggal,
            'ortu_wali' => $ortu_wali,
            'pengukuran' => $pengukuran,
            'prestasi' => $prestasi,
            'beasiswa' => $beasiswa,
            'kesejahteraan' => $kesejahteraan,
            'kebutuhanList' => $siswa->kebutuhanKhusus()->get(),
            'tanggal_cetak' => $tanggal,
            'logo_path' => $sekolah?->logo_path,
            'kop_path' => $sekolah?->kop_path,
            'kopDataUri' => $kopDataUri,
        ])->render();

        $mpdf->WriteHTML($html);
        $output = $mpdf->Output('', 'S');

        Storage::disk('local')->put('buku-induk/' . $siswa->uuid . '.pdf', $output);

        return $riwayat;
    }
}
