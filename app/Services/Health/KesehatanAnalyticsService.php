<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Models\PengukuranPeriodik;

class KesehatanAnalyticsService
{
    /**
     * Hitung BMI dari tinggi (cm) dan berat (kg).
     */
    public function hitungBmi(?float $tinggiCm, ?float $beratKg): ?float
    {
        if (! $tinggiCm || ! $beratKg || $tinggiCm <= 0 || $beratKg <= 0) {
            return null;
        }
        $tinggiM = $tinggiCm / 100;
        if ($tinggiM <= 0) {
            return null;
        }
        return round($beratKg / ($tinggiM * $tinggiM), 2);
    }

    /**
     * Kategori indikator BMI sederhana (bukan diagnosis klinis / BMI-for-age WHO).
     *
     * @return array{key:string,label:string,color:string,description:string}|null
     */
    public function kategoriBmi(?float $bmi): ?array
    {
        if ($bmi === null) {
            return null;
        }

        // Ambang indikator sederhana v1 (mudah disesuaikan).
        if ($bmi < 14) {
            return [
                'key' => 'sangat_kurus',
                'label' => 'Sangat Kurus',
                'color' => 'red',
                'description' => 'BMI sangat rendah (indikator sederhana).',
            ];
        }
        if ($bmi < 16) {
            return [
                'key' => 'kurus',
                'label' => 'Kurus',
                'color' => 'amber',
                'description' => 'BMI di bawah rentang normal (indikator sederhana).',
            ];
        }
        if ($bmi < 23) {
            return [
                'key' => 'normal',
                'label' => 'Normal',
                'color' => 'green',
                'description' => 'BMI dalam rentang normal indikator sederhana.',
            ];
        }
        if ($bmi < 27) {
            return [
                'key' => 'gemuk',
                'label' => 'Berisiko Gemuk',
                'color' => 'amber',
                'description' => 'BMI di atas rentang normal (indikator sederhana).',
            ];
        }

        return [
            'key' => 'obesitas',
            'label' => 'Obesitas',
            'color' => 'red',
            'description' => 'BMI sangat tinggi (indikator sederhana).',
        ];
    }

    /**
     * Analisis satu catatan pengukuran.
     *
     * @return array{bmi:?float,kategori:?array}
     */
    public function analisisPengukuran(?PengukuranPeriodik $row): array
    {
        if (! $row) {
            return ['bmi' => null, 'kategori' => null];
        }
        $bmi = $this->hitungBmi(
            $row->tinggi_badan !== null ? (float) $row->tinggi_badan : null,
            $row->berat_badan !== null ? (float) $row->berat_badan : null,
        );

        return ['bmi' => $bmi, 'kategori' => $this->kategoriBmi($bmi)];
    }
}
