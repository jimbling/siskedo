<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Klien HTTP untuk Bridge e-Rapor lokal (HMAC-SHA256, read-only).
 */
final class ErapBridgeClient
{
    private readonly string $baseUrl;

    private readonly string $clientId;

    private readonly string $clientSecret;

    private readonly int $timeout;

    private readonly string $accessClientId;

    private readonly string $accessClientSecret;

    /**
     * @param  array<string, mixed>|null  $override  konfigurasi sementara (mis. saat uji koneksi sebelum disimpan)
     */
    public function __construct(?array $override = null)
    {
        $cfg = app(ErapIntegrationSettings::class)->pull();

        if ($override !== null) {
            foreach (['url', 'client_id', 'client_secret', 'timeout', 'access_client_id', 'access_client_secret'] as $key) {
                if (array_key_exists($key, $override) && $override[$key] !== null && $override[$key] !== '') {
                    $cfg[$key] = $override[$key];
                }
            }
        }

        $url = rtrim((string) ($cfg['url'] ?? ''), '/');
        $this->baseUrl = $url !== '' ? $url : 'http://127.0.0.1:8536';
        $this->clientId = trim((string) ($cfg['client_id'] ?? ''));
        $this->clientSecret = trim((string) ($cfg['client_secret'] ?? ''));
        $this->timeout = max(1, (int) ($cfg['timeout'] ?? 30));
        $this->accessClientId = trim((string) ($cfg['access_client_id'] ?? ''));
        $this->accessClientSecret = trim((string) ($cfg['access_client_secret'] ?? ''));
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /** @return array<string, mixed> */
    public function health(): array
    {
        return $this->get('/api/v1/health');
    }

    /** @return array<string, mixed> */
    public function meta(): array
    {
        return $this->get('/api/v1/meta');
    }

    /** @return list<array<string, mixed>> */
    public function semesters(): array
    {
        $data = $this->get('/api/v1/semester');

        return array_values(array_filter($data, 'is_array'));
    }

    /** @return array<string, mixed> */
    public function version(string $semesterId): array
    {
        return $this->get('/api/v1/semester/'.rawurlencode($semesterId).'/versi');
    }

    /**
     * @return array{items: list<array<string, mixed>>, pagination: array<string, mixed>}
     */
    public function siswa(string $semesterId, int $page = 1, int $perPage = 100): array
    {
        $data = $this->get('/api/v1/semester/'.rawurlencode($semesterId).'/siswa', [
            'page' => max(1, $page),
            'per_page' => max(1, $perPage),
        ]);

        return [
            'items' => array_values(array_filter((array) ($data['items'] ?? []), 'is_array')),
            'pagination' => (array) ($data['pagination'] ?? []),
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>, pagination: array<string, mixed>}
     */
    public function rapor(string $semesterId, int $page = 1, int $perPage = 25): array
    {
        $data = $this->get('/api/v1/semester/'.rawurlencode($semesterId).'/rapor', [
            'page' => max(1, $page),
            'per_page' => max(1, $perPage),
        ]);

        return [
            'items' => array_values(array_filter((array) ($data['items'] ?? []), 'is_array')),
            'pagination' => (array) ($data['pagination'] ?? []),
        ];
    }

    /** @return array<string, mixed> */
    public function raporByNisn(string $semesterId, string $nisn): array
    {
        $digits = preg_replace('/\D/', '', $nisn) ?? '';
        if ($digits === '') {
            throw new ErapBridgeException('NISN tidak valid.');
        }

        return $this->get('/api/v1/semester/'.rawurlencode($semesterId).'/rapor/'.$digits);
    }

    /**
     * Unduh isi PDF rapor untuk daftar NISN (dibalas base64 oleh Bridge).
     *
     * @param  list<string>  $nisns
     * @return array{items: array<string, array{nama_file: string, bytes: string}>, tidak_ada: list<string>, pdf_dir_terkonfigurasi: bool}
     */
    public function raporPdf(string $semesterId, array $nisns): array
    {
        $list = [];
        foreach ($nisns as $nisn) {
            $digits = $this->normalisasiNisn((string) $nisn);
            if ($digits !== '') {
                $list[$digits] = true;
            }
        }
        $list = array_keys($list);
        if ($list === []) {
            return ['items' => [], 'tidak_ada' => [], 'pdf_dir_terkonfigurasi' => false];
        }

        $data = $this->get('/api/v1/semester/'.rawurlencode($semesterId).'/pdf', [
            'nisn' => implode(',', $list),
        ], max($this->timeout, 90));

        $items = [];
        foreach ((array) ($data['items'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $nisn = $this->normalisasiNisn((string) ($item['nisn'] ?? ''));
            $raw = $item['content_base64'] ?? null;
            $bytes = is_string($raw) ? base64_decode($raw, true) : false;
            if ($nisn === '' || ! is_string($bytes) || $bytes === '') {
                continue;
            }
            $items[$nisn] = [
                'nama_file' => (string) ($item['nama_file'] ?? ('rapor_'.$nisn.'.pdf')),
                'bytes' => $bytes,
            ];
        }

        $tidakAda = [];
        foreach ((array) ($data['tidak_ada'] ?? []) as $nisn) {
            $digits = $this->normalisasiNisn((string) $nisn);
            if ($digits !== '') {
                $tidakAda[] = $digits;
            }
        }

        return [
            'items' => $items,
            'tidak_ada' => $tidakAda,
            'pdf_dir_terkonfigurasi' => (bool) ($data['pdf_dir_terkonfigurasi'] ?? false),
        ];
    }

    /**
     * Ambil seluruh siswa pada semester (semua halaman).
     *
     * @return list<array<string, mixed>>
     */
    public function semuaSiswa(string $semesterId, int $perPage = 100): array
    {
        return $this->kumpulkanHalaman(
            fn (int $page): array => $this->siswa($semesterId, $page, $perPage)
        );
    }

    /**
     * Ambil seluruh rapor pada semester (semua halaman).
     *
     * @return list<array<string, mixed>>
     */
    public function semuaRapor(string $semesterId, int $perPage = 25): array
    {
        return $this->kumpulkanHalaman(
            fn (int $page): array => $this->rapor($semesterId, $page, $perPage)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = [], ?int $timeout = null): array
    {
        if ($this->baseUrl === '' || $this->clientId === '' || $this->clientSecret === '') {
            throw new ErapBridgeException('Konfigurasi Bridge e-Rapor belum lengkap. Isi URL, Client ID, dan Client Secret di menu Rapor → Koneksi e-Rapor (atau lewat variabel ERAPOR_BRIDGE_* di .env).');
        }

        $target = $path;
        if ($query !== []) {
            $target .= '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        $headers = $this->signedHeaders('GET', $target);
        $url = $this->baseUrl.$target;

        try {
            $response = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout($timeout ?? $this->timeout)
                ->connectTimeout(min(10, $timeout ?? $this->timeout))
                ->get($url);
        } catch (Throwable $e) {
            $safePath = preg_replace('#/rapor/\d+$#', '/rapor/{nisn}', $path) ?? $path;
            Log::warning('Bridge e-Rapor tidak dapat dihubungi.', [
                'path' => $safePath,
                'error' => $e->getMessage(),
            ]);

            throw new ErapBridgeException(
                'Tidak dapat terhubung ke Bridge e-Rapor di '.$this->baseUrl.'. Pastikan API bridge sedang berjalan dan alamat di menu Rapor → Koneksi e-Rapor sudah benar.',
                0,
                $e
            );
        }

        if ($response->failed()) {
            $code = $response->json('error.code');
            $message = $response->json('error.message');
            $code = is_string($code) && $code !== '' ? $code : 'http_'.$response->status();
            $message = is_string($message) && $message !== '' ? $message : 'Permintaan ke Bridge e-Rapor gagal.';

            throw new ErapBridgeException("Bridge e-Rapor menolak permintaan ({$code}): {$message}");
        }

        $json = $response->json();
        if (! is_array($json) || ($json['success'] ?? false) !== true) {
            throw new ErapBridgeException('Respons Bridge e-Rapor tidak valid.');
        }

        $data = $json['data'] ?? [];

        return is_array($data) ? $data : [];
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

    /**
     * @return array<string, string>
     */
    private function signedHeaders(string $method, string $target, string $body = ''): array
    {
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));

        $canonical = implode("\n", [
            $this->clientId,
            strtoupper($method),
            $target,
            $timestamp,
            $nonce,
            hash('sha256', $body),
        ]);

        $headers = [
            'X-Client-Id' => $this->clientId,
            'X-Timestamp' => $timestamp,
            'X-Nonce' => $nonce,
            'X-Signature' => hash_hmac('sha256', $canonical, $this->clientSecret),
            'X-Request-Id' => 'siskedo-'.bin2hex(random_bytes(6)),
        ];

        // Opsional: Cloudflare Access service token (pull lewat tunnel).
        if ($this->accessClientId !== '' && $this->accessClientSecret !== '') {
            $headers['CF-Access-Client-Id'] = $this->accessClientId;
            $headers['CF-Access-Client-Secret'] = $this->accessClientSecret;
        }

        return $headers;
    }

    /**
     * @param  callable(int): array{items: list<array<string, mixed>>, pagination: array<string, mixed>}  $fetch
     * @return list<array<string, mixed>>
     */
    private function kumpulkanHalaman(callable $fetch): array
    {
        $all = [];
        $page = 1;
        $totalPages = 1;

        do {
            $result = $fetch($page);
            foreach ($result['items'] as $item) {
                $all[] = $item;
            }

            $totalPages = max(1, (int) ($result['pagination']['total_pages'] ?? 1));
            $page++;

            if ($page > 1000) {
                break;
            }
        } while ($page <= $totalPages);

        return $all;
    }
}
