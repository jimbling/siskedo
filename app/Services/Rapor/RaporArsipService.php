<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use App\Models\Kelas;
use App\Models\RaporArsip;
use App\Models\TahunAjaran;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class RaporArsipService
{
    public const DIR_AKHIR = 'siskedo/rapor-arsip';

    /**
     * Simpan berkas arsip rapor (biasanya hasil impor PDF) ke storage privat
     * lalu catat metadata-nya ke tabel rapor_arsip.
     */
    public function simpanBerkas(
        int $tahunAjaranId,
        string $semester,
        ?int $kelasId,
        string $namaFileAsli,
        string $tempPath,
        int $jumlahSiswa,
        ?int $user = null,
        string $sumber = 'pdf',
        bool $gantiJikaAda = false,
    ): RaporArsip {
        $tahunAjaran = TahunAjaran::query()->find($tahunAjaranId);
        if (! $tahunAjaran) {
            throw new RuntimeException('Tahun ajaran tidak ditemukan untuk arsip rapor.');
        }

        $kelas = $kelasId ? Kelas::query()->find($kelasId) : null;

        $safeTahun = Str::slug($tahunAjaran->tahun_ajaran, '-');
        $safeKelas = $kelas ? Str::slug($kelas->labelLengkap(), '-') : 'umum';
        $targetPath = sprintf('%s/%s/%s/%s.pdf', self::DIR_AKHIR, $safeTahun, $semester, $safeKelas);

        $disk = Storage::disk('local');
        $disk->put($targetPath, file_get_contents($tempPath));

        $atribut = [
            'tahun_ajaran_id' => $tahunAjaranId,
            'kelas_id' => $kelasId,
            'semester' => $semester,
            'nama_file_asli' => $namaFileAsli,
            'path' => $targetPath,
            'ukuran_bytes' => filesize($tempPath) ?: 0,
            'jumlah_siswa' => max(0, $jumlahSiswa),
            'sumber' => in_array($sumber, ['pdf', 'erapor'], true) ? $sumber : 'pdf',
            'diunggah_oleh' => $user !== null && $user > 0 ? $user : null,
        ];

        $arsip = null;
        if ($gantiJikaAda) {
            $arsip = RaporArsip::query()
                ->where('tahun_ajaran_id', $tahunAjaranId)
                ->where('semester', $semester)
                ->when($kelasId !== null, fn ($q) => $q->where('kelas_id', $kelasId))
                ->when($kelasId === null, fn ($q) => $q->whereNull('kelas_id'))
                ->orderByDesc('id')
                ->first();
        }

        if ($arsip) {
            $arsip->update($atribut);
        } else {
            $arsip = RaporArsip::query()->create($atribut);
        }

        AuditLogger::record(
            'rapor.arsip.disimpan',
            $arsip,
            [],
            ['path' => $arsip->path, 'ukuran_bytes' => $arsip->ukuran_bytes, 'sumber' => $arsip->sumber],
        );

        return $arsip;
    }

    public function hapus(RaporArsip $arsip): void
    {
        $disk = Storage::disk('local');
        if ($disk->exists($arsip->path)) {
            $disk->delete($arsip->path);
        }

        AuditLogger::record(
            'rapor.arsip.dihapus',
            $arsip,
            ['path' => $arsip->path],
            [],
        );

        $arsip->delete();
    }

    public function unduhSatu(RaporArsip $arsip)
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($arsip->path)) {
            throw new RuntimeException('File arsip rapor tidak ditemukan di storage.');
        }

        return $disk->download($arsip->path, $this->namaUnduh($arsip));
    }

    /**
     * Kumpulkan seluruh berkas arsip sesuai filter untuk di-zip.
     *
     * @return list<RaporArsip>
     */
    public function kumpulkanUntukZip(?int $tahunAjaranId, ?string $semester, ?int $kelasId): array
    {
        return RaporArsip::query()
            ->with(['tahunAjaran', 'kelas'])
            ->when($tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->when(! is_null($semester), fn ($q) => $q->where('semester', $semester))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('kelas_id')
            ->orderBy('nama_file_asli')
            ->get()
            ->all();
    }

    public function namaUnduh(RaporArsip $arsip): string
    {
        $kelas = $arsip->kelas?->labelLengkap() ?? 'Umum';
        $tahun = $arsip->tahunAjaran?->tahun_ajaran ?? 'TA';

        $slugKelas = Str::slug($kelas, '-');
        $slugTahun = Str::slug($tahun, '-');
        $nama = Str::slug(basename($arsip->nama_file_asli), '-');

        return "Rapor_{$slugKelas}_{$arsip->semester}_{$slugTahun}_{$nama}.pdf";
    }
}
