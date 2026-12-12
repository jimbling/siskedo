<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\SiswaRombel;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class RombelService
{
    public const AKSI_NAIK = 'naik';
    public const AKSI_TINGGAL = 'tinggal';
    public const AKSI_LULUS = 'lulus';
    public const AKSI_PINDAH = 'pindah';
    public const AKSI_KELUAR = 'keluar';

    /** @return Collection<int, Kelas> */
    public function kelasAktif(): Collection
    {
        return Kelas::query()->where('is_active', true)->orderBy('urutan')->orderBy('nama')->get();
    }

    /** @return Collection<int, TahunAjaran> */
    public function tahunAjaranOptions(): Collection
    {
        return TahunAjaran::query()->orderByDesc('tahun_ajaran')->get();
    }

    public function resolveTahunAjaranAktif(): ?TahunAjaran
    {
        return TahunAjaran::query()->where('aktif', true)->orderByDesc('tahun_ajaran')->first()
            ?? TahunAjaran::query()->orderByDesc('tahun_ajaran')->first();
    }

    /** @return Collection<int, Siswa> */
    public function siswaDiRombel(int $tahunAjaranId, int $kelasId): Collection
    {
        return Siswa::query()
            ->where('status', 'aktif')
            ->whereHas('rombelRiwayat', function ($q) use ($tahunAjaranId, $kelasId) {
                $q->where('tahun_ajaran_id', $tahunAjaranId)
                    ->where('kelas_id', $kelasId)
                    ->where('status', SiswaRombel::STATUS_AKTIF);
            })
            ->with(['rombelRiwayat' => function ($q) use ($tahunAjaranId) {
                $q->where('tahun_ajaran_id', $tahunAjaranId)->with(['kelas', 'tahunAjaran']);
            }])
            ->orderBy('nama_lengkap')
            ->get();
    }

    /** @return Collection<int, Siswa> */
    public function siswaBelumDitempatkan(int $tahunAjaranId): Collection
    {
        return Siswa::query()
            ->where('status', 'aktif')
            ->whereDoesntHave('rombelRiwayat', function ($q) use ($tahunAjaranId) {
                $q->where('tahun_ajaran_id', $tahunAjaranId);
            })
            ->orderBy('nama_lengkap')
            ->get();
    }

    /** @return array{processed:int, skipped:int, errors:array} */
    public function prosesMassal(int $tahunAjaranAsalId, int $kelasAsalId, int $tahunAjaranTujuanId, array $assignments): array
    {
        $kelasAsal = Kelas::query()->findOrFail($kelasAsalId);
        $taAsal = TahunAjaran::query()->findOrFail($tahunAjaranAsalId);
        $taTujuan = TahunAjaran::query()->findOrFail($tahunAjaranTujuanId);
        $kelasByTingkat = $this->kelasAktif()->keyBy('tingkat');

        $result = ['processed' => 0, 'skipped' => 0, 'errors' => []];

        DB::transaction(function () use ($assignments, $kelasAsal, $taAsal, $taTujuan, $kelasByTingkat, &$result) {
            foreach ($assignments as $item) {
                $siswaId = (int) ($item['siswa_id'] ?? 0);
                $aksi = (string) ($item['aksi'] ?? '');
                if ($siswaId <= 0 || $aksi === '') {
                    $result['skipped']++;
                    continue;
                }

                $siswa = Siswa::query()->find($siswaId);
                if (! $siswa) {
                    $result['skipped']++;
                    $result['errors'][] = "Siswa ID {$siswaId} tidak ditemukan.";
                    continue;
                }

                $source = SiswaRombel::query()
                    ->where('siswa_id', $siswaId)
                    ->where('tahun_ajaran_id', $taAsal->id)
                    ->first();

                if (! $source) {
                    // Jika belum ada riwayat sumber, buat sebagai penempatan awal aktif lalu proses.
                    $source = SiswaRombel::query()->create([
                        'siswa_id' => $siswaId,
                        'tahun_ajaran_id' => $taAsal->id,
                        'kelas_id' => $kelasAsal->id,
                        'status' => SiswaRombel::STATUS_AKTIF,
                    ]);
                }

                // Hanya proses yang masih aktif di sumber
                if ($source->status !== SiswaRombel::STATUS_AKTIF) {
                    $result['skipped']++;
                    $result['errors'][] = "{$siswa->nama_lengkap}: status rombel sumber bukan aktif.";
                    continue;
                }

                if ($source->kelas_id !== $kelasAsal->id) {
                    $result['skipped']++;
                    $result['errors'][] = "{$siswa->nama_lengkap}: bukan di kelas sumber terpilih.";
                    continue;
                }

                $this->applyAksi($source, $siswa, $aksi, $taTujuan, $kelasAsal, $kelasByTingkat);
                $result['processed']++;
            }
        });

        return $result;
    }

    /** @return array{processed:int, skipped:int, errors:array<int,string>} */
    public function tempatkanMassal(int $tahunAjaranId, int $kelasId, array $siswaIds): array
    {
        $kelas = Kelas::query()->findOrFail($kelasId);
        $ta = TahunAjaran::query()->findOrFail($tahunAjaranId);
        $processed = 0;
        $skipped = 0;

        DB::transaction(function () use ($siswaIds, $ta, $kelas, &$processed, &$skipped) {
            foreach ($siswaIds as $siswaId) {
                $siswaId = (int) $siswaId;
                if ($siswaId <= 0) { $skipped++; continue; }
                $exists = SiswaRombel::query()->where('siswa_id', $siswaId)->where('tahun_ajaran_id', $ta->id)->exists();
                if ($exists) { $skipped++; continue; }
                SiswaRombel::query()->create([
                    'siswa_id' => $siswaId,
                    'tahun_ajaran_id' => $ta->id,
                    'kelas_id' => $kelas->id,
                    'status' => SiswaRombel::STATUS_AKTIF,
                    'tanggal_mulai' => $ta->tanggal_mulai?->toDateString(),
                ]);
                $processed++;
            }
        });

        return ['processed' => $processed, 'skipped' => $skipped, 'errors' => []];
    }

    /**
     * Keluarkan siswa dari rombel pada tahun ajaran tertentu (hapus mapping rombel).
     * Hanya menghapus record rombel TA tsb; tidak mengubah status siswa global.
     *
     * @return array{processed:int, skipped:int, errors:array<int,string>}
     */
    public function keluarkanMassal(int $tahunAjaranId, array $siswaIds, ?int $kelasId = null): array
    {
        $processed = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($tahunAjaranId, $siswaIds, $kelasId, &$processed, &$skipped, &$errors) {
            foreach ($siswaIds as $siswaId) {
                $siswaId = (int) $siswaId;
                if ($siswaId <= 0) { $skipped++; continue; }

                $q = SiswaRombel::query()
                    ->where('siswa_id', $siswaId)
                    ->where('tahun_ajaran_id', $tahunAjaranId);

                if ($kelasId) {
                    $q->where('kelas_id', $kelasId);
                }

                $record = $q->first();
                if (! $record) { $skipped++; continue; }

                $record->delete();
                $processed++;
            }
        });

        return ['processed' => $processed, 'skipped' => $skipped, 'errors' => $errors];
    }

    /** @param Collection<int,Kelas> $kelasByTingkat */
    private function applyAksi(SiswaRombel $source, Siswa $siswa, string $aksi, TahunAjaran $taTujuan, Kelas $kelasAsal, Collection $kelasByTingkat): void
    {
        if ($aksi === self::AKSI_KELUAR) {
            $source->update(['status' => SiswaRombel::STATUS_KELUAR, 'tanggal_selesai' => now()->toDateString()]);
            $siswa->update(['status' => 'keluar']);
            return;
        }

        if ($aksi === self::AKSI_PINDAH) {
            $source->update(['status' => SiswaRombel::STATUS_PINDAH, 'tanggal_selesai' => now()->toDateString()]);
            $siswa->update(['status' => 'pindah']);
            return;
        }

        if ($aksi === self::AKSI_LULUS) {
            $source->update(['status' => SiswaRombel::STATUS_LULUS, 'tanggal_selesai' => now()->toDateString()]);
            $siswa->update(['status' => 'lulus']);
            return;
        }

        if ($aksi === self::AKSI_TINGGAL) {
            $source->update(['status' => SiswaRombel::STATUS_TINGGAL_KELAS, 'tanggal_selesai' => now()->toDateString()]);
            $this->createTargetRecord($siswa, $taTujuan, $kelasAsal);
            return;
        }

        if ($aksi === self::AKSI_NAIK) {
            $isKelas6 = (int) $kelasAsal->tingkat >= 6;
            if ($isKelas6) {
                $source->update(['status' => SiswaRombel::STATUS_LULUS, 'tanggal_selesai' => now()->toDateString()]);
                $siswa->update(['status' => 'lulus']);
                return;
            }

            $next = $kelasByTingkat->get((int) $kelasAsal->tingkat + 1);
            if (! $next) {
                throw ValidationException::withMessages(['kelas' => 'Kelas tujuan tingkat berikutnya tidak ditemukan.']);
            }

            $source->update(['status' => SiswaRombel::STATUS_NAIK_KELAS, 'tanggal_selesai' => now()->toDateString()]);
            $this->createTargetRecord($siswa, $taTujuan, $next);
            return;
        }

        throw ValidationException::withMessages(['aksi' => 'Aksi rombel tidak dikenal.']);
    }

    private function createTargetRecord(Siswa $siswa, TahunAjaran $taTujuan, Kelas $kelas): void
    {
        $existing = SiswaRombel::query()
            ->where('siswa_id', $siswa->id)
            ->where('tahun_ajaran_id', $taTujuan->id)
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'siswa' => "{$siswa->nama_lengkap} sudah memiliki record rombel pada tahun ajaran tujuan.",
            ]);
        }

        SiswaRombel::query()->create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $taTujuan->id,
            'kelas_id' => $kelas->id,
            'status' => SiswaRombel::STATUS_AKTIF,
            'tanggal_mulai' => $taTujuan->tanggal_mulai?->toDateString(),
        ]);
    }
}