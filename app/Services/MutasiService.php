<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AlasanMutasi;
use App\Models\MutasiSiswa;
use App\Models\Siswa;
use App\Models\SiswaRombel;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MutasiService
{
    /**
     * Catat kelulusan satu siswa.
     */
    public function catatKelulusan(Siswa $siswa, array $data, ?int $userId = null): MutasiSiswa
    {
        if (empty($data['tahun_lulus']) && ! empty($data['tanggal_kejadian'])) {
            $data['tahun_lulus'] = substr((string) $data['tanggal_kejadian'], 0, 4);
        }

        return $this->catatEvent($siswa, MutasiSiswa::TIPE_LULUS, $data, $userId);
    }

    /**
     * Catat mutasi keluar (pindah / keluar) satu siswa.
     */
    public function catatMutasiKeluar(Siswa $siswa, string $tipe, array $data, ?int $userId = null): MutasiSiswa
    {
        if (! in_array($tipe, [MutasiSiswa::TIPE_PINDAH, MutasiSiswa::TIPE_KELUAR], true)) {
            throw ValidationException::withMessages(['tipe' => 'Tipe mutasi keluar tidak valid.']);
        }

        return $this->catatEvent($siswa, $tipe, $data, $userId);
    }

    /**
     * Dipakai oleh RombelService saat aksi massal (alasan tidak dipilih di UI rombel).
     */
    public function catatDariRombel(Siswa $siswa, string $tipe, ?string $tanggal = null, ?int $userId = null): MutasiSiswa
    {
        if (! in_array($tipe, [MutasiSiswa::TIPE_LULUS, MutasiSiswa::TIPE_PINDAH, MutasiSiswa::TIPE_KELUAR], true)) {
            throw ValidationException::withMessages(['tipe' => 'Tipe mutasi tidak valid.']);
        }

        $data = ['tanggal_kejadian' => $tanggal ?? now()->toDateString()];
        if ($tipe === MutasiSiswa::TIPE_LULUS) {
            $data['tahun_lulus'] = substr((string) $data['tanggal_kejadian'], 0, 4);
        }

        return $this->catatEvent($siswa, $tipe, $data, $userId, null, false);
    }

    /**
     * Proses kelulusan massal. Tiap siswa diproses dalam transaksi sendiri
     * sehingga satu kegagalan tidak membatalkan siswa lain.
     *
     * @param  array<int, int|string>  $siswaIds
     * @return array{processed:int, skipped:int, errors:array<int,string>, batch_uuid:string}
     */
    public function prosesKelulusanMassal(array $siswaIds, array $data, ?int $userId = null): array
    {
        $batchUuid = (string) Str::uuid();
        $result = ['processed' => 0, 'skipped' => 0, 'errors' => [], 'batch_uuid' => $batchUuid];

        foreach (array_unique(array_map('intval', $siswaIds)) as $siswaId) {
            if ($siswaId <= 0) {
                $result['skipped']++;
                continue;
            }

            $siswa = Siswa::query()->find($siswaId);
            if (! $siswa) {
                $result['skipped']++;
                $result['errors'][] = "Siswa ID {$siswaId} tidak ditemukan.";
                continue;
            }

            try {
                $this->catatEvent($siswa, MutasiSiswa::TIPE_LULUS, $data, $userId, $batchUuid);
                $result['processed']++;
            } catch (\Throwable $e) {
                $result['skipped']++;
                $result['errors'][] = "{$siswa->nama_lengkap}: {$e->getMessage()}";
            }
        }

        return $result;
    }

    /**
     * Batalkan satu event mutasi secara aman (restore snapshot + audit log).
     */
    public function batalkan(MutasiSiswa $mutasi, string $alasan, ?int $userId = null): MutasiSiswa
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasan_pembatalan' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        $userId ??= auth()->id();

        return DB::transaction(function () use ($mutasi, $alasan, $userId) {
            /** @var MutasiSiswa $record */
            $record = MutasiSiswa::query()->lockForUpdate()->findOrFail($mutasi->id);

            if (! $record->isAktif()) {
                throw ValidationException::withMessages([
                    'mutasi' => 'Mutasi ini sudah dibatalkan sebelumnya.',
                ]);
            }

            // LIFO: hanya event aktif terbaru untuk siswa yang boleh dibatalkan.
            $adaLebihBaru = MutasiSiswa::query()
                ->where('siswa_id', $record->siswa_id)
                ->where('status', MutasiSiswa::STATUS_AKTIF)
                ->where('id', '>', $record->id)
                ->exists();

            if ($adaLebihBaru) {
                throw ValidationException::withMessages([
                    'mutasi' => 'Ada mutasi yang lebih baru untuk siswa ini. Batalkan mutasi terbaru terlebih dahulu.',
                ]);
            }

            $siswa = Siswa::query()->lockForUpdate()->findOrFail($record->siswa_id);
            $before = $this->ambilSnapshot($siswa);

            $snapshot = $record->snapshot_sebelum ?? [];

            // Restore status siswa
            $statusSemula = $snapshot['siswa']['status'] ?? 'aktif';
            $siswa->status = $statusSemula;
            $siswa->save();

            // Restore rombel bila snapshot memiliki rombel
            $snapRombel = $snapshot['rombel'] ?? null;
            if (is_array($snapRombel) && ! empty($snapRombel['id'])) {
                $rombel = SiswaRombel::query()->lockForUpdate()->find($snapRombel['id']);
                if ($rombel) {
                    $rombel->status = (string) ($snapRombel['status'] ?? SiswaRombel::STATUS_AKTIF);
                    $rombel->tanggal_selesai = $snapRombel['tanggal_selesai'] ?? null;
                    $rombel->keterangan = $snapRombel['keterangan'] ?? null;
                    $rombel->save();
                }
            } elseif ($snapshot === []) {
                // Data backfill lama tanpa snapshot: buka kembali rombel terakhir yang ditutup.
                $rombel = SiswaRombel::query()
                    ->where('siswa_id', $record->siswa_id)
                    ->where('status', $record->tipe)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($rombel) {
                    $rombel->status = SiswaRombel::STATUS_AKTIF;
                    $rombel->tanggal_selesai = null;
                    $rombel->save();
                }
            }

            $record->update([
                'status' => MutasiSiswa::STATUS_DIBATALKAN,
                'dibatalkan_at' => now(),
                'dibatalkan_oleh' => $userId,
                'alasan_pembatalan' => $alasan,
                'updated_by' => $userId,
            ]);

            AuditLogger::record(
                'mutasi.dibatalkan',
                $record,
                $before,
                [
                    'mutasi_status' => MutasiSiswa::STATUS_DIBATALKAN,
                    'alasan_pembatalan' => $alasan,
                    'siswa_status_restored' => $statusSemula,
                ],
                $userId ? (string) $userId : null,
            );

            return $record->fresh(['siswa', 'alasan', 'kelasAsal', 'tahunAjaran', 'dibatalkanOleh']);
        });
    }

    /**
     * Batalkan seluruh event aktif dalam satu batch kelulusan massal.
     *
     * @return array{processed:int, skipped:int, errors:array<int,string>}
     */
    public function batalkanBatch(string $batchUuid, string $alasan, ?int $userId = null): array
    {
        $result = ['processed' => 0, 'skipped' => 0, 'errors' => []];

        $items = MutasiSiswa::query()
            ->where('batch_uuid', $batchUuid)
            ->where('status', MutasiSiswa::STATUS_AKTIF)
            ->orderByDesc('id')
            ->get();

        foreach ($items as $item) {
            try {
                $this->batalkan($item, $alasan, $userId);
                $result['processed']++;
            } catch (\Throwable $e) {
                $result['skipped']++;
                $result['errors'][] = "#{$item->id}: {$e->getMessage()}";
            }
        }

        return $result;
    }

    /**
     * Paket transaksi pencatatan event mutasi/kelulusan.
     */
    private function catatEvent(
        Siswa $siswa,
        string $tipe,
        array $data,
        ?int $userId = null,
        ?string $batchUuid = null,
        bool $wajibAlasan = true,
    ): MutasiSiswa {
        $userId ??= auth()->id();

        if (! in_array($tipe, [MutasiSiswa::TIPE_LULUS, MutasiSiswa::TIPE_PINDAH, MutasiSiswa::TIPE_KELUAR], true)) {
            throw ValidationException::withMessages(['tipe' => 'Tipe mutasi tidak valid.']);
        }

        return DB::transaction(function () use ($siswa, $tipe, $data, $userId, $batchUuid, $wajibAlasan) {
            /** @var Siswa $freshSiswa */
            $freshSiswa = Siswa::query()->lockForUpdate()->findOrFail($siswa->id);

            if ($freshSiswa->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'siswa' => "Status siswa saat ini '{$freshSiswa->status}', hanya siswa aktif yang dapat diproses.",
                ]);
            }

            $sudahAda = MutasiSiswa::query()
                ->where('siswa_id', $freshSiswa->id)
                ->where('status', MutasiSiswa::STATUS_AKTIF)
                ->exists();

            if ($sudahAda) {
                throw ValidationException::withMessages([
                    'siswa' => 'Siswa sudah memiliki catatan mutasi aktif.',
                ]);
            }

            $alasanId = isset($data['alasan_id']) && $data['alasan_id'] !== '' ? (int) $data['alasan_id'] : null;
            if ($tipe === MutasiSiswa::TIPE_LULUS && ! $alasanId) {
                // Auto-tautkan alasan "Lulus" jika tersedia di referensi.
                $alasanId = AlasanMutasi::query()->where('kode', '07')->value('id');
                $alasanId = $alasanId ? (int) $alasanId : null;
            }
            if ($wajibAlasan && $tipe !== MutasiSiswa::TIPE_LULUS) {
                if (! $alasanId || ! AlasanMutasi::query()->whereKey($alasanId)->where('is_active', true)->exists()) {
                    throw ValidationException::withMessages([
                        'alasan_id' => 'Alasan mutasi wajib dipilih dan valid.',
                    ]);
                }
            } elseif ($alasanId && ! AlasanMutasi::query()->whereKey($alasanId)->exists()) {
                throw ValidationException::withMessages([
                    'alasan_id' => 'Alasan mutasi tidak valid.',
                ]);
            }

            $before = $this->ambilSnapshot($freshSiswa);

            $statusBaru = match ($tipe) {
                MutasiSiswa::TIPE_LULUS => 'lulus',
                MutasiSiswa::TIPE_PINDAH => 'pindah',
                default => 'keluar',
            };

            $tanggal = $data['tanggal_kejadian'] ?? now()->toDateString();

            $freshSiswa->status = $statusBaru;
            $freshSiswa->save();

            // Tutup rombel aktif (jika ada)
            $rombel = SiswaRombel::query()
                ->where('siswa_id', $freshSiswa->id)
                ->where('status', SiswaRombel::STATUS_AKTIF)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($rombel) {
                $rombel->status = $tipe;
                $rombel->tanggal_selesai = $tanggal;
                $rombel->save();
            }

            $tahunAjaranId = $data['tahun_ajaran_id'] ?? $rombel?->tahun_ajaran_id;
            if (! $tahunAjaranId) {
                $tahunAjaranId = TahunAjaran::query()->where('aktif', true)->orderByDesc('tahun_ajaran')->value('id');
            }

            $kelasAsalId = $data['kelas_asal_id'] ?? $rombel?->kelas_id;

            $record = MutasiSiswa::query()->create([
                'siswa_id' => $freshSiswa->id,
                'tipe' => $tipe,
                'alasan_id' => $alasanId,
                'tanggal_kejadian' => $tanggal,
                'tahun_ajaran_id' => $tahunAjaranId,
                'kelas_asal_id' => $kelasAsalId,
                'sekolah_tujuan' => $this->nullIfEmpty($data['sekolah_tujuan'] ?? null),
                'sekolah_asal' => $this->nullIfEmpty($data['sekolah_asal'] ?? null),
                'no_surat' => $this->nullIfEmpty($data['no_surat'] ?? null),
                'tanggal_surat' => $this->nullIfEmpty($data['tanggal_surat'] ?? null),
                'tahun_lulus' => $this->nullIfEmpty($data['tahun_lulus'] ?? null),
                'no_ijazah' => $this->nullIfEmpty($data['no_ijazah'] ?? null),
                'tanggal_ijazah' => $this->nullIfEmpty($data['tanggal_ijazah'] ?? null),
                'no_skhun' => $this->nullIfEmpty($data['no_skhun'] ?? null),
                'keterangan' => $this->nullIfEmpty($data['keterangan'] ?? null),
                'status' => MutasiSiswa::STATUS_AKTIF,
                'batch_uuid' => $batchUuid,
                'snapshot_sebelum' => $before,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $after = $this->ambilSnapshot($freshSiswa);
            $record->update(['snapshot_sesudah' => $after]);

            AuditLogger::record(
                'mutasi.dicatat',
                $record,
                $before,
                $after + ['tipe' => $tipe, 'mutasi_id' => $record->id],
                $userId ? (string) $userId : null,
            );

            return $record;
        });
    }

    /**
     * Snapshot kondisi siswa + rombel aktif untuk rollback.
     *
     * @return array{siswa:array{status:string}, rombel:array{id:int,status:string,tanggal_selesai:?string,keterangan:?string}|null}
     */
    private function ambilSnapshot(Siswa $siswa): array
    {
        $rombel = SiswaRombel::query()
            ->where('siswa_id', $siswa->id)
            ->where('status', SiswaRombel::STATUS_AKTIF)
            ->orderByDesc('id')
            ->first();

        return [
            'siswa' => ['status' => (string) $siswa->status],
            'rombel' => $rombel ? [
                'id' => (int) $rombel->id,
                'status' => (string) $rombel->status,
                'tanggal_selesai' => $rombel->tanggal_selesai?->toDateString(),
                'keterangan' => $rombel->keterangan,
            ] : null,
        ];
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
