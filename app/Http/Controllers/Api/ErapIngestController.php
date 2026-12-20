<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ErapInbox;
use App\Services\Rapor\ErapInboxService;
use App\Services\Rapor\ErapRaporSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Penerima push data rapor dari Bridge e-Rapor (laptop/sekolah).
 * Stateless: tanpa session/CSRF, diautentikasi HMAC oleh middleware.
 */
final class ErapIngestController extends Controller
{
    public function __invoke(Request $request, ErapInboxService $inbox, ErapRaporSyncService $sync): JsonResponse
    {
        $requestId = (string) $request->attributes->get('erapor_request_id', 'siskedo-'.bin2hex(random_bytes(6)));
        $clientId = (string) $request->attributes->get('erapor_client_id', '');

        $payload = json_decode((string) $request->getContent(), true);
        if (! is_array($payload)) {
            return $this->gagal('invalid_json', 'Body permintaan harus JSON yang valid.', 400, $requestId);
        }

        $mode = strtolower(trim((string) ($payload['mode'] ?? 'queue')));
        if (! in_array($mode, ['ping', 'preview', 'queue'], true)) {
            return $this->gagal('invalid_mode', 'Mode harus ping, preview, atau queue.', 422, $requestId);
        }

        if ($mode === 'ping') {
            return $this->sukses([
                'status' => 'ok',
                'app' => (string) config('app.name'),
                'time' => now()->toIso8601String(),
                'push_enabled' => true,
                'client_id' => $clientId,
            ], $requestId);
        }

        try {
            if ($mode === 'preview') {
                return $this->preview($payload, $inbox, $sync, $requestId);
            }

            return $this->antre($payload, $clientId, $inbox, $requestId);
        } catch (InvalidArgumentException $e) {
            return $this->gagal('invalid_payload', $e->getMessage(), 422, $requestId);
        } catch (Throwable $e) {
            Log::error('Gagal memproses push e-Rapor.', [
                'client_id' => $clientId,
                'mode' => $mode,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return $this->gagal('server_error', 'Terjadi kesalahan saat memproses data.', 500, $requestId);
        }
    }

    /**
     * Validasi payload tanpa menyimpan apa pun.
     *
     * @param  array<string, mixed>  $payload
     */
    private function preview(array $payload, ErapInboxService $inbox, ErapRaporSyncService $sync, string $requestId): JsonResponse
    {
        $semesterId = trim((string) ($payload['semester_id'] ?? ''));
        $items = $payload['items'] ?? null;
        if ($semesterId === '' || ! is_array($items) || $items === []) {
            throw new InvalidArgumentException('semester_id dan items wajib diisi.');
        }

        $semesterInfo = is_array($payload['semester'] ?? null) ? $payload['semester'] : null;
        $target = $inbox->targetUntuk($semesterInfo);
        if (! $target['tahun_ajaran_id']) {
            throw new InvalidArgumentException('Tahun ajaran SISKEDO belum tersedia. Tambahkan tahun ajaran terlebih dahulu.');
        }

        $hasil = $sync->pratinjauItems(
            array_values(array_filter($items, 'is_array')),
            $semesterId,
            $semesterInfo,
            (int) $target['tahun_ajaran_id'],
            $target['semester'],
            ['sumber_data' => 'push']
        );

        return $this->sukses([
            'mode' => 'preview',
            'semester_id' => $semesterId,
            'target' => [
                'tahun_ajaran_id' => $target['tahun_ajaran_id'],
                'tahun_ajaran' => $target['tahun_ajaran'],
                'semester' => $target['semester'],
            ],
            'ringkasan' => $inbox->ringkasanBaris($hasil['baris']),
            'peringatan' => array_values(array_unique(array_merge($target['peringatan'], $hasil['peringatan']))),
        ], $requestId);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function antre(array $payload, string $clientId, ErapInboxService $inbox, string $requestId): JsonResponse
    {
        $diterima = $inbox->terima($payload, $clientId);
        /** @var ErapInbox $item */
        $item = $diterima['inbox'];

        $peringatan = [];
        $ringkasan = null;

        if ($item->tahun_ajaran_id) {
            $hasil = $inbox->pratinjau($item, (int) $item->tahun_ajaran_id, (string) $item->semester);
            $ringkasan = $inbox->ringkasanBaris($hasil['baris']);
            $peringatan = $hasil['peringatan'];
        }

        return $this->sukses([
            'mode' => 'queue',
            'inbox_id' => $item->uuid,
            'status' => $item->status,
            'duplikat' => $diterima['duplikat'],
            'semester_id' => $item->semester_id,
            'jumlah_siswa' => $item->jumlah_siswa,
            'target' => [
                'tahun_ajaran_id' => $item->tahun_ajaran_id,
                'semester' => $item->semester,
            ],
            'ringkasan' => $ringkasan,
            'peringatan' => $peringatan,
        ], $requestId);
    }

    /** @param array<string, mixed> $data */
    private function sukses(array $data, string $requestId): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
            'request_id' => $requestId,
        ]);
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
