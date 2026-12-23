<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DocumentVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VerifikasiDokumenController extends Controller
{
    private function headers(): array
    {
        return [
            'Cache-Control' => 'no-store, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];
    }

    public function show(string $token, DocumentVerificationService $service): JsonResponse
    {
        $verification = $service->findPublicByToken($token);

        if (! $verification) {
            return response()->json([
                'valid' => false,
                'status' => 'tidak_ditemukan',
                'message' => 'Dokumen tidak ditemukan.',
            ], 404, $this->headers());
        }

        $service->touchVerified($verification);

        return response()->json($service->publicData($verification), 200, $this->headers());
    }

    public function cocokkan(Request $request, string $token, DocumentVerificationService $service): JsonResponse
    {
        $hash = strtolower(trim((string) $request->input('pdf_sha256')));

        if (preg_match('/^[a-f0-9]{64}$/', $hash) !== 1) {
            return response()->json([
                'message' => 'Field pdf_sha256 wajib diisi dengan SHA-256 hex 64 karakter.',
            ], 422, $this->headers());
        }

        $verification = $service->findPublicByToken($token);

        if (! $verification) {
            return response()->json([
                'valid' => false,
                'status' => 'tidak_ditemukan',
                'message' => 'Dokumen tidak ditemukan.',
            ], 404, $this->headers());
        }

        $service->touchVerified($verification);

        $signatureValid = $service->verifySignature($verification);
        $match = is_string($verification->pdf_sha256)
            && $verification->pdf_sha256 !== ''
            && hash_equals(strtolower($verification->pdf_sha256), $hash);

        return response()->json([
            'match' => $match,
            'valid' => $match && $signatureValid && $verification->status === \App\Models\DokumenVerifikasi::STATUS_VALID,
            'status' => $verification->status,
            'serial' => $verification->serial,
            'signature_valid' => $signatureValid,
        ], 200, $this->headers());
    }
}
