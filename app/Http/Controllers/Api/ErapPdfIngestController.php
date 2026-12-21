<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ErapInbox;
use App\Services\Rapor\ErapRaporPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Penerima berkas PDF rapor dari Bridge e-Rapor (push) ke area staging antrean.
 * Stateless: autentikasi HMAC oleh middleware VerifyErapPushSignature.
 */
final class ErapPdfIngestController extends Controller
{
    public function __invoke(Request $request, ErapRaporPdfService $pdf): JsonResponse
    {
        $requestId = (string) $request->attributes->get('erapor_request_id', 'siskedo-'.bin2hex(random_bytes(6)));
        $clientId = (string) $request->attributes->get('erapor_client_id', '');

        $inboxUuid = trim((string) $request->query('inbox_id', ''));
        $nisn = $this->normalisasiNisn((string) $request->query('nisn', ''));

        if ($inboxUuid === '' || $nisn === '') {
            return $this->gagal('invalid_parameter', 'Parameter inbox_id dan nisn wajib diisi.', 422, $requestId);
        }

        $inbox = ErapInbox::query()
            ->where('uuid', $inboxUuid)
            ->where('status', ErapInbox::STATUS_PENDING)
            ->first();
        if (! $inbox) {
            return $this->gagal('inbox_not_found', 'Antrean tidak ditemukan atau sudah diproses.', 404, $requestId);
        }

        if (! $this->nisnAdaDiAntrean($inbox, $nisn)) {
            return $this->gagal('nisn_not_in_inbox', 'NISN tidak ada pada data antrean ini.', 422, $requestId);
        }

        $bytes = (string) $request->getContent();
        if ($bytes === '') {
            return $this->gagal('empty_body', 'Isi permintaan harus berupa berkas PDF.', 422, $requestId);
        }

        $maxBytes = max(1, (int) config('rapor.max_pdf_kb', 10240)) * 1024;
        if (strlen($bytes) > $maxBytes) {
            return $this->gagal('pdf_too_large', 'Ukuran berkas PDF melebihi batas yang diizinkan.', 413, $requestId);
        }

        if (! str_starts_with($bytes, '%PDF-')) {
            return $this->gagal('invalid_pdf', 'Berkas yang dikirim bukan PDF yang valid.', 422, $requestId);
        }

        $namaFile = trim((string) $request->header('X-Pdf-Filename', ''));

        try {
            $staging = $pdf->simpanStaging($inbox, $nisn, $bytes, $namaFile !== '' ? $namaFile : null);
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan PDF rapor e-Rapor ke staging.', [
                'client_id' => $clientId,
                'inbox_id' => $inboxUuid,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return $this->gagal('server_error', 'Terjadi kesalahan saat menyimpan berkas PDF.', 500, $requestId);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'inbox_id' => $inbox->uuid,
                'nisn' => $staging->nisn,
                'nama_file' => $staging->nama_file,
                'ukuran_bytes' => $staging->ukuran_bytes,
                'pdf_staging_total' => $pdf->jumlahStaging($inbox->uuid),
            ],
            'request_id' => $requestId,
        ]);
    }

    private function nisnAdaDiAntrean(ErapInbox $inbox, string $nisn): bool
    {
        foreach ($inbox->items() as $item) {
            $digits = $this->normalisasiNisn((string) (($item['siswa'] ?? [])['nisn'] ?? ''));
            if ($digits !== '' && hash_equals($digits, $nisn)) {
                return true;
            }
        }

        return false;
    }

    private function normalisasiNisn(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';
        if ($digits === '') {
            return '';
        }
        if (strlen($digits) < 10) {
            $digits = str_pad($digits, 10, '0', STR_PAD_LEFT);
        }

        return substr($digits, 0, 10);
    }

    private function gagal(string $code, string $message, int $status, string $requestId): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => $code, 'message' => $message],
            'request_id' => $requestId,
        ], $status);
    }
}
