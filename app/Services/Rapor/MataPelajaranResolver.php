<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use App\Models\MataPelajaran;

class MataPelajaranResolver
{
    public static function normalizeKey(?string $value): string
    {
        $text = mb_strtolower(trim((string) $value));
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '';
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return trim($text);
    }

    public function resolve(?string $value): ?MataPelajaran
    {
        $needle = self::normalizeKey($value);
        if ($needle === '') {
            return null;
        }

        $mapels = MataPelajaran::query()
            ->orderByDesc('is_active')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        foreach ($mapels as $mapel) {
            $candidates = array_merge([$mapel->kode, $mapel->nama], $mapel->aliasList());
            foreach ($candidates as $candidate) {
                if (self::normalizeKey($candidate) === $needle) {
                    return $mapel;
                }
            }
        }

        return null;
    }

    /**
     * Cari mapel berdasarkan kode/alias LEBIH DULU, lalu nama panjang (legenda).
     */
    public function resolveItem(string $kodeAtauAlias, ?string $namaLegenda = null): ?MataPelajaran
    {
        $found = $this->resolve($kodeAtauAlias);
        if ($found) {
            return $found;
        }

        return $namaLegenda ? $this->resolve($namaLegenda) : null;
    }
}
