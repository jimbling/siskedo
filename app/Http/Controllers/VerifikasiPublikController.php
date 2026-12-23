<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DocumentVerificationService;
use Illuminate\Http\Request;

class VerifikasiPublikController extends Controller
{
    public function show(Request $request, string $token, DocumentVerificationService $service)
    {
        $verification = $service->findPublicByToken($token);
        $headers = [
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store, max-age=0',
            'Referrer-Policy' => 'no-referrer',
        ];

        if (! $verification) {
            return response()->view('verifikasi.tidak-ditemukan', ['token' => $token], 404)->withHeaders($headers);
        }

        $service->touchVerified($verification);
        $data = $service->publicData($verification);

        return response()->view('verifikasi.show', [
            'data' => $data,
            'verification' => $verification,
        ])->withHeaders($headers);
    }
}
