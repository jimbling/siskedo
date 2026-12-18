<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use App\Models\Settings;

final class RaporThreshold
{
    public const SETTING_KEY = 'rapor.ambang_perhatian';

    public static function ambang(): float
    {
        $value = Settings::get(self::SETTING_KEY);

        if ($value === null || $value === '') {
            $value = config('rapor.ambang_default', 75);
        }

        return is_numeric($value) ? (float) $value : 75.0;
    }

    public static function perluPerhatian(?float $nilai): bool
    {
        return $nilai !== null && $nilai < self::ambang();
    }

    public static function simpan(float $ambang): void
    {
        Settings::put(self::SETTING_KEY, (string) $ambang);
    }
}
