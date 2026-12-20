<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Rapor\ErapIntegrationSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifikasi HMAC-SHA256 untuk endpoint push e-Rapor (Bridge laptop -> SISKEDO).
 *
 * Header: X-Client-Id, X-Timestamp, X-Nonce, X-Signature.
 * Canonical: clientId \n METHOD \n requestTarget \n timestamp \n nonce \n sha256(body).
 */
final class VerifyErapPushSignature
{
    private const MAX_SKEW_SECONDS = 300;
    private const NONCE_TTL_SECONDS = 600;

    public function __construct(
        private readonly ErapIntegrationSettings $settings,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->requestId($request);
        $request->attributes->set('erapor_request_id', $requestId);

        $push = $this->settings->push();
        if (! $push['enabled']) {
            return $this->gagal('push_disabled', 'Penerimaan push e-Rapor sedang dinonaktifkan.', 403, $requestId);
        }
        if ($push['client_id'] === '' || $push['client_secret'] === '') {
            return $this->gagal('push_not_configured', 'Kredensial push e-Rapor belum dikonfigurasi di SISKEDO.', 503, $requestId);
        }

        $clientId = trim((string) $request->header('X-Client-Id', ''));
        $timestamp = trim((string) $request->header('X-Timestamp', ''));
        $nonce = trim((string) $request->header('X-Nonce', ''));
        $signature = strtolower(trim((string) $request->header('X-Signature', '')));

        if ($clientId === '' || $timestamp === '' || $nonce === '' || $signature === '') {
            return $this->gagal('missing_auth', 'Header autentikasi (X-Client-Id, X-Timestamp, X-Nonce, X-Signature) wajib diisi.', 401, $requestId);
        }

        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > self::MAX_SKEW_SECONDS) {
            return $this->gagal('timestamp_expired', 'Timestamp permintaan di luar batas waktu yang diizinkan.', 401, $requestId);
        }

        if (strlen($nonce) < 8 || strlen($nonce) > 128) {
            return $this->gagal('invalid_nonce', 'Format nonce tidak valid.', 401, $requestId);
        }

        if (! hash_equals($push['client_id'], $clientId)) {
            return $this->gagal('invalid_client', 'Client ID tidak dikenali.', 401, $requestId);
        }

        $body = (string) $request->getContent();
        $canonical = implode("\n", [
            $clientId,
            strtoupper($request->method()),
            $request->getRequestUri(),
            $timestamp,
            $nonce,
            hash('sha256', $body),
        ]);
        $expected = hash_hmac('sha256', $canonical, $push['client_secret']);

        if (! hash_equals($expected, $signature)) {
            return $this->gagal('invalid_signature', 'Signature tidak cocok.', 401, $requestId);
        }

        $nonceKey = 'erapor_push_nonce:'.hash('sha256', $nonce);
        if (! Cache::add($nonceKey, 1, now()->addSeconds(self::NONCE_TTL_SECONDS))) {
            return $this->gagal('replay_nonce', 'Nonce sudah pernah dipakai.', 401, $requestId);
        }

        $request->attributes->set('erapor_client_id', $clientId);

        return $next($request);
    }

    private function requestId(Request $request): string
    {
        $dariKlien = trim((string) $request->header('X-Request-Id', ''));
        if ($dariKlien !== '' && preg_match('/^[A-Za-z0-9._-]{1,64}$/', $dariKlien) === 1) {
            return $dariKlien;
        }

        return 'siskedo-'.Str::lower(Str::random(12));
    }

    private function gagal(string $code, string $message, int $status, string $requestId): Response
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => $code, 'message' => $message],
            'request_id' => $requestId,
        ], $status);
    }
}
