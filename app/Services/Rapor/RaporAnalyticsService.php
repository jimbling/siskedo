<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use App\Models\Rapor;
use Illuminate\Support\Collection;

class RaporAnalyticsService
{
    public function nilaiMin(Rapor $rapor): ?float
    {
        $values = $rapor->nilai
            ->map(fn ($n) => $n->nilai)
            ->filter(fn ($v) => $v !== null)
            ->map(fn ($v) => (float) $v);

        return $values->isEmpty() ? null : round((float) $values->min(), 2);
    }

    public function nilaiMaks(Rapor $rapor): ?float
    {
        $values = $rapor->nilai
            ->map(fn ($n) => $n->nilai)
            ->filter(fn ($v) => $v !== null)
            ->map(fn ($v) => (float) $v);

        return $values->isEmpty() ? null : round((float) $values->max(), 2);
    }

    /**
     * Mapel yang nilainya di bawah ambang "perlu perhatian".
     *
     * @return Collection<int, \App\Models\RaporNilai>
     */
    public function mapelPerluPerhatian(Rapor $rapor, ?float $ambang = null): Collection
    {
        $ambang ??= RaporThreshold::ambang();

        return $rapor->nilai
            ->filter(fn ($n) => $n->nilai !== null && (float) $n->nilai < $ambang)
            ->sortBy('nilai')
            ->values();
    }

    public function perluPerhatian(Rapor $rapor, ?float $ambang = null): bool
    {
        return $this->mapelPerluPerhatian($rapor, $ambang)->isNotEmpty();
    }

    /**
     * @param  Collection<int, Rapor>  $rapors
     * @return array{total_rapor: int, rata_rata: ?float, perlu_perhatian: int, mapel_terendah: array{nama: ?string, rata_rata: ?float}}
     */
    public function ringkasan(Collection $rapors, float $ambang): array
    {
        $totalNilai = 0;
        $jumlahNilai = 0;
        $perluPerhatian = 0;
        $perMapel = [];

        foreach ($rapors as $rapor) {
            $adaDiBawah = false;
            foreach ($rapor->nilai as $nilai) {
                if ($nilai->nilai === null) {
                    continue;
                }
                $angka = (float) $nilai->nilai;
                $totalNilai += $angka;
                $jumlahNilai++;
                if ($angka < $ambang) {
                    $adaDiBawah = true;
                }
                $nama = $nilai->mataPelajaran?->nama ?? 'Mapel #'.$nilai->mata_pelajaran_id;
                if (! isset($perMapel[$nama])) {
                    $perMapel[$nama] = ['total' => 0.0, 'jumlah' => 0];
                }
                $perMapel[$nama]['total'] += $angka;
                $perMapel[$nama]['jumlah']++;
            }
            if ($adaDiBawah) {
                $perluPerhatian++;
            }
        }

        $terendah = ['nama' => null, 'rata_rata' => null];
        $min = null;
        foreach ($perMapel as $nama => $data) {
            $avg = $data['jumlah'] > 0 ? $data['total'] / $data['jumlah'] : null;
            if ($avg !== null && ($min === null || $avg < $min)) {
                $min = $avg;
                $terendah = ['nama' => $nama, 'rata_rata' => round($avg, 2)];
            }
        }

        return [
            'total_rapor' => $rapors->count(),
            'rata_rata' => $jumlahNilai > 0 ? round($totalNilai / $jumlahNilai, 2) : null,
            'perlu_perhatian' => $perluPerhatian,
            'mapel_terendah' => $terendah,
        ];
    }

    /**
     * Distribusi rata-rata rapor per rentang nilai.
     *
     * @param  Collection<int, Rapor>  $rapors
     * @return list<array{label: string, jumlah: int, warna: string}>
     */
    public function distribusi(Collection $rapors): array
    {
        $buckets = [
            ['label' => '< 70', 'min' => 0, 'max' => 69.999, 'jumlah' => 0, 'warna' => 'bg-rose-500'],
            ['label' => '70 – 74,99', 'min' => 70, 'max' => 74.999, 'jumlah' => 0, 'warna' => 'bg-orange-500'],
            ['label' => '75 – 79,99', 'min' => 75, 'max' => 79.999, 'jumlah' => 0, 'warna' => 'bg-amber-500'],
            ['label' => '80 – 84,99', 'min' => 80, 'max' => 84.999, 'jumlah' => 0, 'warna' => 'bg-emerald-500'],
            ['label' => '85 – 89,99', 'min' => 85, 'max' => 89.999, 'jumlah' => 0, 'warna' => 'bg-teal-500'],
            ['label' => '≥ 90', 'min' => 90, 'max' => 100, 'jumlah' => 0, 'warna' => 'bg-brand-600'],
        ];

        foreach ($rapors as $rapor) {
            $rata = $rapor->rataRata();
            if ($rata === null) {
                continue;
            }
            foreach ($buckets as $i => $bucket) {
                if ($rata >= $bucket['min'] && $rata <= $bucket['max']) {
                    $buckets[$i]['jumlah']++;
                    break;
                }
            }
        }

        return array_map(fn (array $b) => [
            'label' => $b['label'],
            'jumlah' => $b['jumlah'],
            'warna' => $b['warna'],
        ], $buckets);
    }

    /**
     * Rata-rata nilai per mapel, diurutkan dari terendah.
     *
     * @param  Collection<int, Rapor>  $rapors
     * @return Collection<int, array{kode: string, nama: string, rata_rata: float, jumlah: int, di_bawah_ambang: int}>
     */
    public function rataRataPerMapel(Collection $rapors, float $ambang): Collection
    {
        $rows = [];

        foreach ($rapors as $rapor) {
            foreach ($rapor->nilai as $nilai) {
                if ($nilai->nilai === null) {
                    continue;
                }
                $key = (string) $nilai->mata_pelajaran_id;
                if (! isset($rows[$key])) {
                    $rows[$key] = [
                        'kode' => $nilai->mataPelajaran?->kode ?? '?',
                        'nama' => $nilai->mataPelajaran?->nama ?? 'Mapel #'.$key,
                        'total' => 0.0,
                        'jumlah' => 0,
                        'di_bawah_ambang' => 0,
                    ];
                }
                $angka = (float) $nilai->nilai;
                $rows[$key]['total'] += $angka;
                $rows[$key]['jumlah']++;
                if ($angka < $ambang) {
                    $rows[$key]['di_bawah_ambang']++;
                }
            }
        }

        return collect($rows)
            ->map(fn (array $row) => [
                'kode' => $row['kode'],
                'nama' => $row['nama'],
                'rata_rata' => $row['jumlah'] > 0 ? round($row['total'] / $row['jumlah'], 2) : 0.0,
                'jumlah' => $row['jumlah'],
                'di_bawah_ambang' => $row['di_bawah_ambang'],
            ])
            ->sortBy('rata_rata')
            ->values();
    }

    /**
     * Tren rata-rata seluruh mapel per tahun ajaran + semester.
     *
     * @param  Collection<int, Rapor>  $rapors
     * @return Collection<int, array{label: string, rata_rata: float, jumlah_rapor: int}>
     */
    public function trenSemester(Collection $rapors): Collection
    {
        $groups = [];

        foreach ($rapors as $rapor) {
            $label = ($rapor->tahunAjaran?->tahun_ajaran ?? '-').' '.$rapor->semester;
            $key = ($rapor->tahun_ajaran_id ?? 0).'|'.($rapor->semester === 'Genap' ? 2 : 1);
            if (! isset($groups[$key])) {
                $groups[$key] = ['label' => $label, 'total' => 0.0, 'jumlah' => 0, 'jumlah_rapor' => 0];
            }
            $groups[$key]['jumlah_rapor']++;
            foreach ($rapor->nilai as $nilai) {
                if ($nilai->nilai !== null) {
                    $groups[$key]['total'] += (float) $nilai->nilai;
                    $groups[$key]['jumlah']++;
                }
            }
        }

        return collect($groups)
            ->sortBy(fn (array $row, string $key) => $key)
            ->map(fn (array $row) => [
                'label' => $row['label'],
                'rata_rata' => $row['jumlah'] > 0 ? round($row['total'] / $row['jumlah'], 2) : 0.0,
                'jumlah_rapor' => $row['jumlah_rapor'],
            ])
            ->values();
    }

    /**
     * @param  Collection<int, Rapor>  $rapors
     * @return Collection<int, array{label: string, jumlah: int, rata_rata: ?float, perlu_perhatian: int}>
     */
    public function ringkasanKelas(Collection $rapors, float $ambang): Collection
    {
        $groups = [];

        foreach ($rapors as $rapor) {
            $label = $rapor->kelas?->labelLengkap() ?? ('Tingkat '.$rapor->tingkat);
            if (! isset($groups[$label])) {
                $groups[$label] = ['label' => $label, 'jumlah' => 0, 'total' => 0.0, 'nilai' => 0, 'perlu_perhatian' => 0];
            }
            $groups[$label]['jumlah']++;
            $adaBawah = false;
            foreach ($rapor->nilai as $nilai) {
                if ($nilai->nilai === null) {
                    continue;
                }
                $angka = (float) $nilai->nilai;
                $groups[$label]['total'] += $angka;
                $groups[$label]['nilai']++;
                if ($angka < $ambang) {
                    $adaBawah = true;
                }
            }
            if ($adaBawah) {
                $groups[$label]['perlu_perhatian']++;
            }
        }

        return collect($groups)
            ->sortBy('label')
            ->map(fn (array $row) => [
                'label' => $row['label'],
                'jumlah' => $row['jumlah'],
                'rata_rata' => $row['nilai'] > 0 ? round($row['total'] / $row['nilai'], 2) : null,
                'perlu_perhatian' => $row['perlu_perhatian'],
            ])
            ->values();
    }

    /**
     * Siswa dengan jumlah mapel di bawah ambang terbanyak (atau nilai terendah).
     *
     * @param  Collection<int, Rapor>  $rapors
     * @return Collection<int, Rapor>
     */
    public function siswaPerluPerhatian(Collection $rapors, float $ambang, int $limit = 20): Collection
    {
        return $rapors
            ->filter(fn (Rapor $rapor) => $this->perluPerhatian($rapor, $ambang))
            ->sortBy(fn (Rapor $rapor) => [
                -$this->mapelPerluPerhatian($rapor, $ambang)->count(),
                $this->nilaiMin($rapor) ?? 0,
            ])
            ->take($limit)
            ->values();
    }
}
