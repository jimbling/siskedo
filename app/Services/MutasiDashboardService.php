<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AlasanMutasi;
use App\Models\DokumenSiswa;
use App\Models\MutasiSiswa;
use Illuminate\Support\Collection;

class MutasiDashboardService
{
    private const TIPE_NONAKTIF = [
        MutasiSiswa::TIPE_LULUS,
        MutasiSiswa::TIPE_PINDAH,
        MutasiSiswa::TIPE_KELUAR,
    ];

    /**
     * Statistik ringkas peserta didik non-aktif (hanya event aktif).
     *
     * @return array{alumni:int, pindah:int, keluar:int, total:int, dokumen_belum_lengkap:int}
     */
    public function statistik(): array
    {
        $aktif = MutasiSiswa::query()
            ->where('status', MutasiSiswa::STATUS_AKTIF)
            ->whereIn('tipe', self::TIPE_NONAKTIF);

        $byTipe = (clone $aktif)
            ->selectRaw('tipe, count(*) as jumlah')
            ->groupBy('tipe')
            ->pluck('jumlah', 'tipe');

        $alumni = (int) ($byTipe[MutasiSiswa::TIPE_LULUS] ?? 0);
        $pindah = (int) ($byTipe[MutasiSiswa::TIPE_PINDAH] ?? 0);
        $keluar = (int) ($byTipe[MutasiSiswa::TIPE_KELUAR] ?? 0);

        return [
            'alumni' => $alumni,
            'pindah' => $pindah,
            'keluar' => $keluar,
            'total' => $alumni + $pindah + $keluar,
            'dokumen_belum_lengkap' => $this->hitungDokumenBelumLengkap(),
        ];
    }

    /**
     * Jumlah siswa non-aktif yang dokumen wajibnya belum lengkap.
     */
    public function hitungDokumenBelumLengkap(): int
    {
        $mutasis = MutasiSiswa::query()
            ->where('status', MutasiSiswa::STATUS_AKTIF)
            ->whereIn('tipe', self::TIPE_NONAKTIF)
            ->orderByDesc('id')
            ->get()
            ->unique('siswa_id');

        if ($mutasis->isEmpty()) {
            return 0;
        }

        $dokumenPerSiswa = DokumenSiswa::query()
            ->whereIn('siswa_id', $mutasis->pluck('siswa_id')->all())
            ->whereNotNull('file_path')
            ->get(['siswa_id', 'jenis'])
            ->groupBy('siswa_id')
            ->map(fn (Collection $rows) => $rows->pluck('jenis')->unique()->all());

        $belum = 0;
        foreach ($mutasis as $mutasi) {
            $wajib = DokumenSiswa::wajibNonaktif((string) $mutasi->tipe);
            $punya = $dokumenPerSiswa->get($mutasi->siswa_id, []);
            if (array_diff($wajib, $punya) !== []) {
                $belum++;
            }
        }

        return $belum;
    }

    /**
     * Tahun-tahun yang tersedia dari tanggal_kejadian mutasi (DB-driven).
     *
     * @return list<string>
     */
    public function tahunOptions(): array
    {
        return MutasiSiswa::query()
            ->where('status', MutasiSiswa::STATUS_AKTIF)
            ->whereNotNull('tanggal_kejadian')
            ->pluck('tanggal_kejadian')
            ->map(fn ($tanggal) => (string) substr((string) $tanggal, 0, 4))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * Sebaran alasan mutasi keluar per tahun (semua alasan aktif tampil, termasuk 0).
     *
     * @return array{labels:list<string>, values:list<int>}
     */
    public function sebaranAlasan(?string $tahun = null): array
    {
        $alasan = AlasanMutasi::query()
            ->where('is_active', true)
            ->where('kode', '!=', '07')
            ->orderBy('sort')
            ->orderBy('label')
            ->get();

        $query = MutasiSiswa::query()
            ->where('status', MutasiSiswa::STATUS_AKTIF)
            ->whereIn('tipe', [MutasiSiswa::TIPE_PINDAH, MutasiSiswa::TIPE_KELUAR]);

        if ($tahun !== null && $tahun !== '' && ctype_digit($tahun)) {
            $query->whereYear('tanggal_kejadian', (int) $tahun);
        }

        $counts = $query
            ->selectRaw('alasan_id, count(*) as jumlah')
            ->groupBy('alasan_id')
            ->pluck('jumlah', 'alasan_id');

        $labels = [];
        $values = [];
        foreach ($alasan as $item) {
            $labels[] = $item->label;
            $values[] = (int) ($counts[$item->id] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Jumlah lulusan per tahun/angkatan.
     *
     * @return array{labels:list<string>, values:list<int>}
     */
    public function lulusanPerTahun(): array
    {
        $rows = MutasiSiswa::query()
            ->where('status', MutasiSiswa::STATUS_AKTIF)
            ->where('tipe', MutasiSiswa::TIPE_LULUS)
            ->get(['tanggal_kejadian', 'tahun_lulus']);

        $counts = [];
        foreach ($rows as $row) {
            $tahun = $row->tahun_lulus;
            if (! $tahun) {
                $tahun = $row->tanggal_kejadian ? substr((string) $row->tanggal_kejadian, 0, 4) : 'Tanpa tahun';
            }
            $counts[$tahun] = ($counts[$tahun] ?? 0) + 1;
        }

        ksort($counts);

        return [
            'labels' => array_map('strval', array_keys($counts)),
            'values' => array_map('intval', array_values($counts)),
        ];
    }
}
