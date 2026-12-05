<?php

declare(strict_types=1);

use App\Models\SchoolIdentity;

if (! function_exists('school_identity')) {
    /**
     * Helper untuk mengambil data identitas sekolah (singleton).
     */
    function school_identity(): SchoolIdentity
    {
        return SchoolIdentity::instance();
    }
}
