<?php

use App\Http\Controllers\Api\ErapIngestController;
use App\Http\Controllers\Api\ErapPdfIngestController;
use App\Http\Controllers\Api\VerifikasiDokumenController;
use App\Http\Middleware\VerifyErapPushSignature;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API e-Rapor (push dari Bridge laptop/sekolah)
|--------------------------------------------------------------------------
| Stateless, tanpa session/CSRF. Diautentikasi HMAC-SHA256 oleh middleware.
*/
Route::middleware(['throttle:60,1', VerifyErapPushSignature::class])
    ->post('/erapor/ingest', ErapIngestController::class)
    ->name('api.erapor.ingest');

// Unggah berkas PDF per siswa (staging antrean); batas lebih longgar karena 1 siswa = 1 request.
Route::middleware(['throttle:300,1', VerifyErapPushSignature::class])
    ->post('/erapor/pdf', ErapPdfIngestController::class)
    ->name('api.erapor.pdf');

/*
|--------------------------------------------------------------------------
| API Verifikasi Keaslian Dokumen (publik, read-only, berbasis token QR)
|--------------------------------------------------------------------------
*/
Route::middleware(['throttle:60,1'])->group(function () {
    Route::get('/v1/verifikasi/{token}', [VerifikasiDokumenController::class, 'show'])
        ->where('token', '[A-Za-z0-9]{16,64}')
        ->name('api.verifikasi.show');

    Route::post('/v1/verifikasi/{token}/cocokkan', [VerifikasiDokumenController::class, 'cocokkan'])
        ->where('token', '[A-Za-z0-9]{16,64}')
        ->name('api.verifikasi.cocokkan');
});
