<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use App\Models\ErapInbox;
use App\Models\TahunAjaran;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

/**
 * Antrean payload rapor dari Bridge e-Rapor (push laptop -> SISKEDO).
 *
 * Alur: terima() -> status pending -> admin meninjau pratinjau() -> commit()/tolak().
 */
final class ErapInboxService
{
    public const AUDIT_EVENT = 'rapor.erapor.inbox';

    public function __construct(
        private readonly ErapRaporSyncService $sync,
        private readonly ErapRaporPdfService $pdf,
    ) {}

    /**
     * Tentukan tahun ajaran & semester SISKEDO dari info semester e-Rapor.
     * Bila tahun ajaran belum terdaftar, fallback ke tahun ajaran aktif
     * (admin tetap dapat memilih target lain saat meninjau).
     *
     * @param  array<string, mixed>|null  $semesterInfo
     * @return array{tahun_ajaran_id: int|null, tahun_ajaran: string|null, semester: string, peringatan: list<string>}
     */
    public function targetUntuk(?array $semesterInfo): array
    {
        $ta = $semesterInfo ? $this->sync->tahunAjaranUntuk($semesterInfo) : null;
        $peringatan = [];

        if (! $ta) {
            $ta = TahunAjaran::query()->where('aktif', true)->first()
                ?? TahunAjaran::query()->orderByDesc('tahun_ajaran')->first();

            $nama = trim((string) ($semesterInfo['tahun_ajaran'] ?? ''));
            if ($ta && $nama !== '') {
                $peringatan[] = "Tahun ajaran e-Rapor {$nama} belum terdaftar di SISKEDO; pratinjau memakai tahun ajaran {$ta->tahun_ajaran}. Pilih tahun ajaran tujuan saat meninjau.";
            }
        }

        $semester = $semesterInfo ? $this->sync->semesterSiskedo($semesterInfo) : 'Ganjil';

        return [
            'tahun_ajaran_id' => $ta?->id,
            'tahun_ajaran' => $ta?->tahun_ajaran,
            'semester' => $semester,
            'peringatan' => $peringatan,
        ];
    }

    /**
     * Simpan payload ke antrean (status pending). Kiriman identik yang masih
     * pending tidak digandakan (idempoten).
     *
     * @param  array<string, mixed>  $payload
     * @return array{inbox: ErapInbox, duplikat: bool}
     */
    public function terima(array $payload, string $clientId): array
    {
        $semesterId = trim((string) ($payload['semester_id'] ?? ''));
        if ($semesterId === '' || strlen($semesterId) > 20) {
            throw new InvalidArgumentException('semester_id wajib diisi (maksimal 20 karakter).');
        }

        $items = $payload['items'] ?? null;
        if (! is_array($items) || $items === []) {
            throw new InvalidArgumentException('items wajib berupa daftar rapor yang tidak kosong.');
        }
        if (count($items) > 1000) {
            throw new InvalidArgumentException('Jumlah siswa dalam satu kiriman melebihi batas 1000.');
        }

        $bersih = [];
        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                throw new InvalidArgumentException('Item rapor ke-'.((int) $index + 1).' tidak valid.');
            }
            $bersih[] = $item;
        }

        $semesterInfo = is_array($payload['semester'] ?? null) ? $payload['semester'] : null;
        $jsonItems = json_encode($bersih, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        $checksum = hash('sha256', $semesterId."\n".$jsonItems);

        $ada = ErapInbox::query()
            ->where('semester_id', $semesterId)
            ->where('checksum', $checksum)
            ->where('status', ErapInbox::STATUS_PENDING)
            ->first();

        if ($ada) {
            return ['inbox' => $ada, 'duplikat' => true];
        }

        $target = $this->targetUntuk($semesterInfo);

        $inbox = ErapInbox::create([
            'semester_id' => $semesterId,
            'tahun_ajaran_erapor' => $this->potong($semesterInfo['tahun_ajaran'] ?? null, 30),
            'semester_label_erapor' => $this->potong($semesterInfo['semester_label'] ?? null, 20),
            'tahun_ajaran_id' => $target['tahun_ajaran_id'],
            'semester' => $target['semester'],
            'payload' => [
                'semester_id' => $semesterId,
                'semester' => $semesterInfo,
                'items' => $bersih,
            ],
            'jumlah_siswa' => count($bersih),
            'checksum' => $checksum,
            'status' => ErapInbox::STATUS_PENDING,
            'client_id' => $this->potong($clientId, 100),
            'diterima_pada' => now(),
        ]);

        return ['inbox' => $inbox, 'duplikat' => false];
    }

    /**
     * @return array{
     *     sumber: string,
     *     meta: array<string, mixed>,
     *     peringatan: list<string>,
     *     baris: list<array<string, mixed>>
     * }
     */
    public function pratinjau(ErapInbox $inbox, int $tahunAjaranId, string $semester): array
    {
        return $this->sync->pratinjauItems(
            $inbox->items(),
            $inbox->semester_id,
            $inbox->infoSemester(),
            $tahunAjaranId,
            $semester,
            [
                'sumber_data' => 'push',
                'inbox_uuid' => $inbox->uuid,
                'client_id' => $inbox->client_id,
            ]
        );
    }

    /**
     * Ringkasan baris pratinjau (aturan sama dengan tombol simpan di UI).
     *
     * @param  list<array<string, mixed>>  $baris
     * @return array{total: int, siap: int, akan_menimpa: int, nama_beda: int, tidak_ditemukan: int, dilewati: int, mapel_tak_dikenal: list<string>}
     */
    public function ringkasanBaris(array $baris): array
    {
        $hasil = [
            'total' => count($baris),
            'siap' => 0,
            'akan_menimpa' => 0,
            'nama_beda' => 0,
            'tidak_ditemukan' => 0,
            'dilewati' => 0,
            'mapel_tak_dikenal' => [],
        ];

        foreach ($baris as $row) {
            if (! is_array($row)) {
                $hasil['dilewati']++;

                continue;
            }

            if (empty($row['ditemukan'])) {
                $hasil['tidak_ditemukan']++;
            }
            if (! empty($row['nama_beda'])) {
                $hasil['nama_beda']++;
            }
            foreach ((array) ($row['mapel_tak_dikenal'] ?? []) as $mapel) {
                if (is_string($mapel) && $mapel !== '' && ! in_array($mapel, $hasil['mapel_tak_dikenal'], true)) {
                    $hasil['mapel_tak_dikenal'][] = $mapel;
                }
            }

            if (! empty($row['lewati']) || empty($row['ditemukan']) || empty($row['siswa_id'])) {
                $hasil['dilewati']++;

                continue;
            }
            if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                $hasil['dilewati']++;

                continue;
            }
            if (empty($row['kelas_id']) || empty($row['nilai'])) {
                $hasil['dilewati']++;

                continue;
            }

            $hasil['siap']++;
            if (! empty($row['akan_menimpa'])) {
                $hasil['akan_menimpa']++;
            }
        }

        return $hasil;
    }

    /**
     * Simpan baris pratinjau yang sudah ditinjau admin, arsipkan PDF staging
     * yang ikut diunggah, lalu tandai antrean selesai.
     *
     * @param  list<array<string, mixed>>  $baris
     * @return array{baru: int, ditimpa: int, dilewati: int, arsip: array{jumlah_arsip: int, jumlah_siswa: int, tidak_tersedia: int, pesan: list<string>}}
     */
    public function commit(ErapInbox $inbox, array $baris, int $tahunAjaranId, string $semester, ?int $userId = null): array
    {
        if ($inbox->status !== ErapInbox::STATUS_PENDING) {
            throw new RuntimeException('Antrean ini sudah diproses.');
        }

        $hasil = $this->sync->simpan(
            $baris,
            $tahunAjaranId,
            $semester,
            $userId,
            $inbox->semester_id,
            $inbox->uuid,
        );

        try {
            $this->pdf->hapusStaging($inbox->uuid);
        } catch (\Throwable $e) {
            Log::warning('Gagal membersihkan staging PDF e-Rapor setelah commit.', [
                'inbox_uuid' => $inbox->uuid,
                'message' => $e->getMessage(),
            ]);
        }

        $inbox->forceFill([
            'status' => ErapInbox::STATUS_COMMITTED,
            'tahun_ajaran_id' => $tahunAjaranId,
            'semester' => $semester,
            'hasil' => $hasil,
            'diproses_oleh' => $userId,
            'diproses_pada' => now(),
        ])->save();

        AuditLogger::record(
            self::AUDIT_EVENT,
            $inbox,
            ['status' => ErapInbox::STATUS_PENDING],
            [
                'status' => ErapInbox::STATUS_COMMITTED,
                'semester_id' => $inbox->semester_id,
                'tahun_ajaran_id' => $tahunAjaranId,
                'semester' => $semester,
            ] + $hasil,
            $userId !== null ? (string) $userId : null
        );

        return $hasil;
    }

    public function tolak(ErapInbox $inbox, ?int $userId = null, ?string $catatan = null): void
    {
        if ($inbox->status !== ErapInbox::STATUS_PENDING) {
            throw new RuntimeException('Antrean ini sudah diproses.');
        }

        $catatan = trim((string) $catatan);

        $inbox->forceFill([
            'status' => ErapInbox::STATUS_REJECTED,
            'diproses_oleh' => $userId,
            'diproses_pada' => now(),
            'catatan' => $catatan !== '' ? $catatan : 'Ditolak admin.',
        ])->save();

        try {
            $this->pdf->hapusStaging($inbox->uuid);
        } catch (\Throwable $e) {
            Log::warning('Gagal membersihkan staging PDF e-Rapor setelah penolakan.', [
                'inbox_uuid' => $inbox->uuid,
                'message' => $e->getMessage(),
            ]);
        }

        AuditLogger::record(
            self::AUDIT_EVENT,
            $inbox,
            ['status' => ErapInbox::STATUS_PENDING],
            ['status' => ErapInbox::STATUS_REJECTED, 'semester_id' => $inbox->semester_id],
            $userId !== null ? (string) $userId : null
        );
    }

    private function potong(mixed $value, int $max): ?string
    {
        $teks = trim((string) ($value ?? ''));

        return $teks !== '' ? mb_substr($teks, 0, $max) : null;
    }
}
