<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BukuIndukCetak;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use App\Services\BukuIndukPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BukuIndukCetakController extends Controller
{
    /**
     * Download the already-generated Buku Induk PDF for a student.
     * If the file is missing but a cetak record exists, regenerate it from the saved date.
     */
    public function download(Siswa $siswa): BinaryFileResponse
    {
        $riwayat = BukuIndukCetak::where('siswa_id', $siswa->id)->first();

        abort_if(! $riwayat, 404, 'Buku induk belum di-generate untuk siswa ini.');

        $filePath = $riwayat->file_path;

        if (! Storage::disk('local')->exists($filePath)) {
            // Regenerate using the saved tanggal_cetak
            BukuIndukPdfService::generate(
                $siswa,
                SchoolIdentity::query()->first(),
                $riwayat->tanggal_cetak?->toDateString(),
                Auth::id() ?? 1,
            );
        }

        abort_unless(Storage::disk('local')->exists($filePath), 404, 'File PDF tidak ditemukan.');

        return response()->download($this->absolutePath($filePath), $this->fileName($siswa));
    }

    /**
     * Generate PDF for a single student with the requested date, then download it.
     * Used by the per-student modal form on the detail page.
     */
    public function cetak(Request $request, Siswa $siswa): BinaryFileResponse
    {
        $validated = $request->validate([
            'tanggal' => 'nullable|date|before_or_equal:today',
        ]);

        BukuIndukPdfService::generate(
            $siswa,
            SchoolIdentity::query()->first(),
            $validated['tanggal'] ?? now()->toDateString(),
            Auth::id() ?? 1,
        );

        $filePath = 'buku-induk/' . $siswa->uuid . '.pdf';

        abort_unless(Storage::disk('local')->exists($filePath), 404, 'File PDF tidak ditemukan.');

        return response()->download($this->absolutePath($filePath), $this->fileName($siswa));
    }

    private function absolutePath(string $filePath): string
    {
        return Storage::disk('local')->path($filePath);
    }

    private function fileName(Siswa $siswa): string
    {
        $nama = str_replace([' ', '/', '\\'], '_', (string) $siswa->nama_lengkap);

        return 'Buku_Induk_' . ($siswa->nipd ?: $siswa->uuid) . '_' . $nama . '.pdf';
    }
}
