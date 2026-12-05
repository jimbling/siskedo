<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SchoolIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class SchoolIdentityController extends Controller
{
    /**
     * Serve favicon (public - dipakai di halaman login juga).
     */
    public function favicon(): Response
    {
        $school = SchoolIdentity::query()->first();

        // Jika sudah ada favicon di database, gunakan file tersebut
        if ($school && ! empty($school->favicon_path) && Storage::disk('local')->exists($school->favicon_path)) {
            $path = Storage::disk('local')->path($school->favicon_path);
            $mime = 'image/x-icon';

            return response()->file($path, [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        // Fallback ke favicon default di public
        $defaultPath = public_path('img/favicon-default.ico');
        if (file_exists($defaultPath)) {
            return response()->file($defaultPath, [
                'Content-Type' => 'image/x-icon',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        // Jika tidak ada favicon sama sekali, return 404 (browser akan pakai default)
        abort(404);
    }

    /**
     * Serve logo (auth required).
     */
    public function logo(Request $request): BinaryFileResponse
    {
        abort_unless($request->user() !== null, 403);

        $school = SchoolIdentity::query()->first();
        if (! $school || empty($school->logo_path) || ! Storage::disk('local')->exists($school->logo_path)) {
            abort(404);
        }

        $path = Storage::disk('local')->path($school->logo_path);
        $mime = Storage::disk('local')->mimeType($school->logo_path) ?: 'image/png';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="logo-sekolah.png"',
        ]);
    }

    /**
     * Serve kop surat (auth required).
     */
    public function kop(Request $request): BinaryFileResponse
    {
        abort_unless($request->user() !== null, 403);

        $school = SchoolIdentity::query()->first();
        if (! $school || empty($school->kop_path) || ! Storage::disk('local')->exists($school->kop_path)) {
            abort(404);
        }

        $path = Storage::disk('local')->path($school->kop_path);
        $mime = Storage::disk('local')->mimeType($school->kop_path) ?: 'image/png';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="kop-sekolah.png"',
        ]);
    }
}
