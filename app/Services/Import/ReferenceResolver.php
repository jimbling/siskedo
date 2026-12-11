<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Models\Agama;
use App\Models\AlasanLayakPip;
use App\Models\KebutuhanKhusus;
use App\Models\ModaTransportasi;
use App\Models\Pendidikan;
use App\Models\Pekerjaan;
use App\Models\PenghasilanRangkaian;
use App\Models\ProgramBantuan;
use App\Models\TempatTinggal;
use App\Models\TahunAjaran;

/**
 * ReferenceResolver: preload semua tabel referensi ke memory sekali,
 * lalu pakai lookup array (O(1)) untuk menormalkan nilai dari file Excel
 * hasil export Dapodik (kode / label / alias → id DB).
 */
class ReferenceResolver
{
    /** @var array<string, array<string, int>> */
    private array $cache = [];

    /** @var array<int, string> */
    private array $cacheMeta = [];

    public function __construct()
    {
        $this->preload();
    }

    private function preload(): void
    {
        $this->cache['agama'] = $this->loadTable(new Agama());
        $this->cacheMeta['agama'] = $this->labelsFor(new Agama());

        $this->cache['pendidikan'] = $this->loadTable(new Pendidikan());
        $this->cacheMeta['pendidikan'] = $this->labelsFor(new Pendidikan());

        $this->cache['pekerjaan'] = $this->loadTable(new Pekerjaan());
        $this->cacheMeta['pekerjaan'] = $this->labelsFor(new Pekerjaan());

        $this->cache['penghasilan'] = $this->loadTable(new PenghasilanRangkaian());
        $this->cacheMeta['penghasilan'] = $this->labelsFor(new PenghasilanRangkaian());

        $this->cache['kebutuhan_khusus'] = $this->loadTable(new KebutuhanKhusus());
        $this->cacheMeta['kebutuhan_khusus'] = $this->labelsFor(new KebutuhanKhusus());

        $this->cache['tempat_tinggal'] = $this->loadTable(new TempatTinggal());
        $this->cacheMeta['tempat_tinggal'] = $this->labelsFor(new TempatTinggal());

        $this->cache['moda_transportasi'] = $this->loadTable(new ModaTransportasi());
        $this->cacheMeta['moda_transportasi'] = $this->labelsFor(new ModaTransportasi());

        $this->cache['alasan_layak_pip'] = $this->loadTable(new AlasanLayakPip);
        $this->cacheMeta['alasan_layak_pip'] = $this->labelsFor(new AlasanLayakPip);

        $this->cache['program_bantuan'] = $this->loadTable(new ProgramBantuan);
        $this->cacheMeta['program_bantuan'] = $this->labelsFor(new ProgramBantuan);
    }

    /** Load semua baris tabel ke array [normalizedKey => id]. */
    private function loadTable(object $model): array
    {
        $result = [];
        foreach ($model->all() as $row) {
            $key = $this->normalize($row->kode . '|' . $row->label . '|' . $row->alias);
            if (! array_key_exists($key, $result)) {
                $result[$key] = $row->id;
            }
        }
        return $result;
    }

    /** Return list of "label|alias" untuk kebutuhan laporan (fallback / debug). */
    private function labelsFor(object $model): array
    {
        $labels = [];
        foreach ($model->all() as $row) {
            $labels[$row->id] = [
                'kode'   => $row->kode,
                'label'  => $row->label,
                'alias'  => $row->alias,
            ];
        }
        return $labels;
    }

    /** Normalisasi: trim + lowercase + collapse whitespace. */
    private function normalize(string $value): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', $value) ?? ''));
    }

    /** Normalisasi longgar untuk mencocokkan format uang/rentang Dapodik yang beda tanda baca. */
    private function normalizeLoose(string $value): string
    {
        $v = $this->normalize($value);
        // samakan pemisah ribuan/desimal umum: "Rp. 2,000,000 - Rp. 4,999,999" vs "Rp 2.000.000 - Rp 4.999.999"
        $v = str_replace(['rp.', 'rp'], '', $v);
        $v = preg_replace('/[^a-z0-9<>\-]/', '', $v) ?? $v; // sisakan huruf/angka/tanda rentang
        return trim($v);
    }

    /**
     * Pecah kolom alias menjadi daftar sinonim.
     *
     * Konvensi tabel referensi SISKEDO: alias berisi sinonim dipisah koma,
     * mis. "Katolik, Agama Katolik". Pemisah koma atau titik koma diterima.
     *
     * @return array<int, string>
     */
    private function splitAliases(?string $alias): array
    {
        if ($alias === null || trim($alias) === '') {
            return [];
        }

        $parts = preg_split('/\s*[,;]\s*/', $alias) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn ($v) => $v !== ''));
    }

    /**
     * Resolve nilai (kode / label / alias / nama dari Dapodik) ke id DB.
     *
     * @return array{found: bool, id: ?int, reason: string, label?: string}
     */
    public function resolve(string $category, string $value): array
    {
        $normalized = $this->normalize($value);
        if ($normalized === '') {
            return ['found' => false, 'id' => null, 'reason' => 'nilai kosong'];
        }

        $cache = $this->cache[$category] ?? [];

        // 1. Cocokkan kode persis (dengan alias kode juga, mis. "AGM-01")
        foreach ($cache as $key => $id) {
            if ($key === $normalized) {
                return ['found' => true, 'id' => $id, 'reason' => 'kode persis'];
            }
        }

        // 2. Cocokkan label / alias (semua bagian "kode|label|alias").
        //    Alias boleh berisi beberapa sinonim dipisah koma (sesuai konvensi
        //    tabel referensi SISKEDO), jadi tiap sinonim dicocokkan terpisah.
        foreach ($cache as $key => $id) {
            [$kode, $label, $alias] = explode('|', $key . '|', 3);
            $candidates = array_merge(
                [$kode, $label],
                $this->splitAliases($alias)
            );
            foreach (array_filter($candidates, static fn ($v) => $v !== '') as $candidate) {
                if ($this->normalize($candidate) === $normalized) {
                    return ['found' => true, 'id' => $id, 'reason' => 'label/alias'];
                }
            }
        }

        // 2b. Loose match (beda titik/koma/Rp pada format penghasilan Dapodik).
        $loose = $this->normalizeLoose($value);
        if ($loose !== '') {
            foreach ($cache as $key => $id) {
                [$kode, $label, $alias] = explode('|', $key . '|', 3);
                $candidates = array_merge([$kode, $label], $this->splitAliases($alias));
                foreach (array_filter($candidates, static fn ($v) => $v !== '') as $candidate) {
                    if ($this->normalizeLoose($candidate) === $loose) {
                        return ['found' => true, 'id' => $id, 'reason' => 'loose'];
                    }
                }
            }
        }

        // 3. Fuzzy fallback: substring match (mis. "Islam" vs "Islam Nusantara")
        foreach ($cache as $key => $id) {
            [$kode, $label, $alias] = explode('|', $key . '|', 3);
            foreach (array_filter(array_merge([$label], $this->splitAliases($alias))) as $candidate) {
                if ($candidate !== '' && str_contains($this->normalize($candidate), $normalized)) {
                    return ['found' => true, 'id' => $id, 'reason' => 'fuzzy'];
                }
            }
        }

        return ['found' => false, 'id' => null, 'reason' => 'tidak ditemukan di referensi'];
    }

    public function hasCategory(string $category): bool
    {
        return isset($this->cache[$category]) && $this->cache[$category] !== [];
    }

    /** Ambil semua id referensi yang terdaftar (untuk preview dry-run). */
    public function ids(string $category): array
    {
        if (! isset($this->cache[$category])) {
            return [];
        }
        $result = [];
        foreach ($this->cache[$category] as $key => $id) {
            $result[] = ['id' => $id, 'key' => $key];
        }
        return $result;
    }
}
