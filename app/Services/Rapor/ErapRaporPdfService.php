<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use App\Models\ErapInbox;
use App\Models\ErapPdfStaging;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Menarik / menerima berkas PDF rapor e-Rapor lalu menggabungkannya per kelas
 * menjadi satu arsip PDF (pola sama dengan arsip impor PDF).
 */
final class ErapRaporPdfService
{
    public const DIR_STAGING = 'siskedo/erapor-pdf-staging';

    public const CHUNK_PDF = 15;

    public const MAX_PDF_BYTES = 10485760; // 10 MB per berkas

    public function __construct(
        private readonly ErapBridgeClient $client,
        private readonly RaporPdfMerger $merger,
        private readonly RaporArsipService $arsip,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $baris
     * @return array{jumlah_arsip: int, jumlah_siswa: int, tidak_tersedia: int, pesan: list<string>}
     */
    public function arsipkan(
        array $baris,
        int $tahunAjaranId,
        string $semester,
        ?string $semesterId,
        ?string $inboxUuid,
        ?int $userId,
    ): array {
        $siap = $this->barisSiap($baris);
        if ($siap === []) {
            return $this->ringkasanKosong();
        }

        if ($inboxUuid !== null && $inboxUuid !== '') {
            return $this->arsipkanDariStaging($siap, $inboxUuid, $tahunAjaranId, $semester, $userId);
        }

        if ($semesterId === null || $semesterId === '') {
            return $this->ringkasanKosong(count($siap));
        }

        $kandidat = array_values(array_filter(
            $siap,
            fn (array $row): bool => ! empty($row['pdf_tersedia']) && $this->normalisasiNisn((string) ($row['nisn'] ?? '')) !== ''
        ));
        if ($kandidat === []) {
            return $this->ringkasanKosong(count($siap));
        }

        return $this->arsipkanDariBridge($kandidat, $siap, $semesterId, $tahunAjaranId, $semester, $userId);
    }

    /**
     * Simpan satu berkas PDF unggahan push ke area staging antrean.
     */
    public function simpanStaging(ErapInbox $inbox, string $nisn, string $bytes, ?string $namaFile = null): ErapPdfStaging
    {
        $nisn = $this->normalisasiNisn($nisn);
        if ($nisn === '') {
            throw new RuntimeException('NISN tidak valid.');
        }
        if ($bytes === '' || ! str_starts_with($bytes, '%PDF-')) {
            throw new RuntimeException('Berkas bukan PDF yang valid.');
        }
        if (strlen($bytes) > self::MAX_PDF_BYTES) {
            throw new RuntimeException('Ukuran berkas PDF melebihi batas 10 MB.');
        }

        $nama = $this->namaFileAman($namaFile, $nisn);
        $path = sprintf('%s/%s/%s.pdf', self::DIR_STAGING, $inbox->uuid, $nisn);

        if (! Storage::disk('local')->put($path, $bytes)) {
            throw new RuntimeException('Gagal menyimpan berkas PDF ke storage.');
        }

        return ErapPdfStaging::query()->updateOrCreate(
            ['inbox_uuid' => $inbox->uuid, 'nisn' => $nisn],
            [
                'semester_id' => $inbox->semester_id,
                'nama_file' => $nama,
                'path' => $path,
                'ukuran_bytes' => strlen($bytes),
            ]
        );
    }

    public function hapusStaging(string $inboxUuid): int
    {
        $rows = ErapPdfStaging::query()->where('inbox_uuid', $inboxUuid)->get();
        $disk = Storage::disk('local');
        foreach ($rows as $row) {
            if ($disk->exists($row->path)) {
                $disk->delete($row->path);
            }
        }
        ErapPdfStaging::query()->where('inbox_uuid', $inboxUuid)->delete();
        $disk->deleteDirectory(self::DIR_STAGING.'/'.$inboxUuid);

        return $rows->count();
    }

    public function jumlahStaging(string $inboxUuid): int
    {
        return ErapPdfStaging::query()->where('inbox_uuid', $inboxUuid)->count();
    }

    /**
     * @param  list<array<string, mixed>>  $kandidat
     * @param  list<array<string, mixed>>  $semuaSiap
     * @return array{jumlah_arsip: int, jumlah_siswa: int, tidak_tersedia: int, pesan: list<string>}
     */
    private function arsipkanDariBridge(
        array $kandidat,
        array $semuaSiap,
        string $semesterId,
        int $tahunAjaranId,
        string $semester,
        ?int $userId,
    ): array {
        $pesan = [];
        $tempDir = $this->buatTempDir();
        $pdfPerNisn = [];

        try {
            $nisns = [];
            foreach ($kandidat as $row) {
                $nisn = $this->normalisasiNisn((string) ($row['nisn'] ?? ''));
                if ($nisn !== '') {
                    $nisns[$nisn] = true;
                }
            }
            $nisns = array_keys($nisns);

            foreach (array_chunk($nisns, self::CHUNK_PDF) as $chunk) {
                try {
                    $respon = $this->client->raporPdf($semesterId, $chunk);
                } catch (Throwable $e) {
                    $pesan[] = 'Gagal mengambil PDF dari Bridge e-Rapor: '.$e->getMessage();
                    break;
                }

                foreach ($respon['items'] as $nisn => $item) {
                    $bytes = (string) ($item['bytes'] ?? '');
                    if (! str_starts_with($bytes, '%PDF-')) {
                        continue;
                    }
                    $path = $tempDir.DIRECTORY_SEPARATOR.$nisn.'.pdf';
                    if (@file_put_contents($path, $bytes) !== false) {
                        $pdfPerNisn[$nisn] = $path;
                    }
                }
            }

            return $this->arsipkanPerKelas(
                $semuaSiap,
                fn (array $row): ?string => $pdfPerNisn[$this->normalisasiNisn((string) ($row['nisn'] ?? ''))] ?? null,
                $tahunAjaranId,
                $semester,
                $userId,
                $tempDir,
                $pesan,
            );
        } finally {
            $this->hapusTempDir($tempDir);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $siap
     * @return array{jumlah_arsip: int, jumlah_siswa: int, tidak_tersedia: int, pesan: list<string>}
     */
    private function arsipkanDariStaging(
        array $siap,
        string $inboxUuid,
        int $tahunAjaranId,
        string $semester,
        ?int $userId,
    ): array {
        $staging = ErapPdfStaging::query()
            ->where('inbox_uuid', $inboxUuid)
            ->get()
            ->keyBy(fn (ErapPdfStaging $row): string => $this->normalisasiNisn($row->nisn));

        if ($staging->isEmpty()) {
            return $this->ringkasanKosong(count($siap));
        }

        $pesan = [];
        $tempDir = $this->buatTempDir();
        $disk = Storage::disk('local');

        try {
            return $this->arsipkanPerKelas(
                $siap,
                function (array $row) use ($staging, $disk): ?string {
                    $nisn = $this->normalisasiNisn((string) ($row['nisn'] ?? ''));
                    $item = $staging->get($nisn);
                    if (! $item || ! $disk->exists($item->path)) {
                        return null;
                    }
                    $path = $disk->path($item->path);

                    return is_file($path) ? $path : null;
                },
                $tahunAjaranId,
                $semester,
                $userId,
                $tempDir,
                $pesan,
            );
        } finally {
            $this->hapusTempDir($tempDir);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $siap
     * @param  callable(array<string, mixed>): ?string  $pathUntuk
     * @param  list<string>  $pesan
     * @return array{jumlah_arsip: int, jumlah_siswa: int, tidak_tersedia: int, pesan: list<string>}
     */
    private function arsipkanPerKelas(
        array $siap,
        callable $pathUntuk,
        int $tahunAjaranId,
        string $semester,
        ?int $userId,
        string $tempDir,
        array $pesan,
    ): array {
        $kelompok = [];
        foreach ($siap as $row) {
            $kelasId = (int) ($row['kelas_id'] ?? 0);
            if ($kelasId <= 0) {
                continue;
            }
            $kelompok[$kelasId][] = $row;
        }

        $jumlahArsip = 0;
        $jumlahSiswa = 0;
        $gagalFile = [];

        foreach ($kelompok as $kelasId => $rows) {
            $files = [];
            $dipakaiNisn = [];
            foreach ($rows as $row) {
                $nisn = $this->normalisasiNisn((string) ($row['nisn'] ?? ''));
                if ($nisn === '' || isset($dipakaiNisn[$nisn])) {
                    continue;
                }
                $path = $pathUntuk($row);
                if ($path === null) {
                    continue;
                }
                $dipakaiNisn[$nisn] = true;
                $files[] = $path;
            }
            if ($files === []) {
                continue;
            }

            try {
                $gabung = $this->merger->gabung($files);
                foreach ($gabung['gagal'] as $g) {
                    $gagalFile[] = $g;
                }
                if ($gabung['jumlah'] < 1) {
                    continue;
                }

                $mergedPath = $tempDir.DIRECTORY_SEPARATOR.'gabungan-'.$kelasId.'.pdf';
                if (@file_put_contents($mergedPath, $gabung['content']) === false) {
                    throw new RuntimeException('Gagal menulis PDF gabungan sementara.');
                }

                $tahunAjaran = TahunAjaran::query()->find($tahunAjaranId);
                $kelas = Kelas::query()->find($kelasId);
                $namaFile = sprintf(
                    'Rapor_%s_%s_%s_erapor.pdf',
                    Str::slug($kelas?->labelLengkap() ?? 'Kelas', '-') ?: 'kelas',
                    $semester,
                    Str::slug($tahunAjaran?->tahun_ajaran ?? 'TA', '-') ?: 'ta'
                );

                $this->arsip->simpanBerkas(
                    $tahunAjaranId,
                    $semester,
                    $kelasId,
                    $namaFile,
                    $mergedPath,
                    $gabung['jumlah'],
                    $userId,
                    'erapor',
                    true,
                );
                $jumlahArsip++;
                $jumlahSiswa += $gabung['jumlah'];
            } catch (Throwable $e) {
                $pesan[] = 'Gagal mengarsipkan PDF kelas: '.$e->getMessage();
            }
        }

        if ($gagalFile !== []) {
            $pesan[] = 'Sebagian berkas PDF dilewati: '.implode(', ', array_slice(array_unique($gagalFile), 0, 5));
        }

        return [
            'jumlah_arsip' => $jumlahArsip,
            'jumlah_siswa' => $jumlahSiswa,
            'tidak_tersedia' => max(0, count($siap) - $jumlahSiswa),
            'pesan' => array_values(array_unique($pesan)),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $baris
     * @return list<array<string, mixed>>
     */
    private function barisSiap(array $baris): array
    {
        $hasil = [];
        foreach ($baris as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (! empty($row['lewati']) || empty($row['ditemukan']) || empty($row['siswa_id'])) {
                continue;
            }
            if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                continue;
            }
            if ((int) ($row['kelas_id'] ?? 0) <= 0 || empty($row['nilai'])) {
                continue;
            }
            $hasil[] = $row;
        }

        return $hasil;
    }

    /** @return array{jumlah_arsip: int, jumlah_siswa: int, tidak_tersedia: int, pesan: list<string>} */
    private function ringkasanKosong(int $tidakTersedia = 0): array
    {
        return [
            'jumlah_arsip' => 0,
            'jumlah_siswa' => 0,
            'tidak_tersedia' => max(0, $tidakTersedia),
            'pesan' => [],
        ];
    }

    private function normalisasiNisn(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';
        if ($digits === '') {
            return '';
        }
        if (strlen($digits) < 10) {
            $digits = str_pad($digits, 10, '0', STR_PAD_LEFT);
        }

        return substr($digits, 0, 10);
    }

    private function namaFileAman(?string $nama, string $nisn): string
    {
        $nama = basename(str_replace('\\', '/', trim((string) $nama)));
        $nama = preg_replace('/[^A-Za-z0-9._ -]/', '_', $nama) ?? '';
        $nama = trim($nama, '. _');
        if ($nama === '') {
            return 'rapor_'.$nisn.'.pdf';
        }
        if (! str_ends_with(strtolower($nama), '.pdf')) {
            $nama .= '.pdf';
        }

        return mb_substr($nama, 0, 150);
    }

    private function buatTempDir(): string
    {
        $dir = rtrim(sys_get_temp_dir(), '\\/').DIRECTORY_SEPARATOR.'siskedo-erapor-'.bin2hex(random_bytes(6));
        if (! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('Gagal membuat folder sementara untuk PDF.');
        }

        return $dir;
    }

    private function hapusTempDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach ((array) glob($dir.DIRECTORY_SEPARATOR.'*') as $file) {
            if (is_string($file) && is_file($file)) {
                @unlink($file);
            }
        }
        @rmdir($dir);
    }
}
