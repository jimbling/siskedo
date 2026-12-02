<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstalled
{
    /**
     * Middleware untuk memastikan aplikasi sudah terinstall.
     * Jika storage/app/installed.lock tidak ada, semua route (kecuali /install) dialihkan ke /install.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! file_exists(storage_path('app/installed.lock'))) {
            if ($request->expectsJson()) {
                abort(404, 'Aplikasi belum terinstall.');
            }

            return redirect()->route('install.index');
        }

        return $next($request);
    }
}
