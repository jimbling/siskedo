<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Models\SchoolIdentity;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SchoolIdentityComposer
{
    /**
     * Berikan variabel favicon ke layouts.app agar browser pakai .ico dari database
     * (dengan cache-busting berdasarkan updated_at) bukan default Laravel.
     */
    public function compose(View $view): void
    {
        try {
            $school = SchoolIdentity::query()->first();

            $faviconUrl = null;
            if ($school && ! empty($school->favicon_path) && Storage::disk('local')->exists($school->favicon_path)) {
                $version = $school->updated_at?->timestamp ?? time();
                $faviconUrl = route('school-identity.favicon') . '?v=' . $version;
            }

            $view->with('schoolIdentity', $school);
            $view->with('faviconUrl', $faviconUrl);
        } catch (\Throwable $e) {
            $view->with('schoolIdentity', null);
            $view->with('faviconUrl', null);
        }
    }
}
