<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use App\Models\Settings;
use App\Services\AuditLogger;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Sumber tunggal konfigurasi integrasi e-Rapor (pull & push).
 *
 * Kredensial disimpan di tabel settings dalam keadaan terenkripsi (APP_KEY).
 * Bila belum diisi lewat menu Rapor -> Koneksi e-Rapor, nilai fallback dari
 * config/services.php (.env) tetap dipakai agar instalasi lokal yang sudah
 * berjalan tidak rusak.
 */
final class ErapIntegrationSettings
{
    public const K_PULL_URL = 'erapor.pull.url';
    public const K_PULL_CLIENT_ID = 'erapor.pull.client_id';
    public const K_PULL_CLIENT_SECRET = 'erapor.pull.client_secret';
    public const K_PULL_TIMEOUT = 'erapor.pull.timeout';
    public const K_PULL_ACCESS_ID = 'erapor.pull.access_client_id';
    public const K_PULL_ACCESS_SECRET = 'erapor.pull.access_client_secret';

    public const K_PUSH_ENABLED = 'erapor.push.enabled';
    public const K_PUSH_CLIENT_ID = 'erapor.push.client_id';
    public const K_PUSH_CLIENT_SECRET = 'erapor.push.client_secret';

    public const AUDIT_EVENT = 'rapor.erapor.konfigurasi';

    /**
     * Konfigurasi pull efektif (DB -> .env -> default).
     *
     * @return array{
     *     url: string,
     *     client_id: string,
     *     client_secret: string,
     *     timeout: int,
     *     access_client_id: string,
     *     access_client_secret: string
     * }
     */
    public function pull(): array
    {
        $env = (array) config('services.erapor_bridge', []);

        $url = $this->teks(self::K_PULL_URL) ?? rtrim((string) ($env['url'] ?? ''), '/');
        if ($url === '') {
            $url = 'http://127.0.0.1:8536';
        }

        $timeout = $this->teks(self::K_PULL_TIMEOUT) ?? (string) ($env['timeout'] ?? 30);

        return [
            'url' => rtrim($url, '/'),
            'client_id' => $this->teks(self::K_PULL_CLIENT_ID) ?? trim((string) ($env['client_id'] ?? '')),
            'client_secret' => $this->rahasia(self::K_PULL_CLIENT_SECRET) ?? trim((string) ($env['client_secret'] ?? '')),
            'timeout' => max(1, (int) ($timeout !== '' ? $timeout : 30)),
            'access_client_id' => $this->teks(self::K_PULL_ACCESS_ID) ?? trim((string) ($env['access_client_id'] ?? '')),
            'access_client_secret' => $this->rahasia(self::K_PULL_ACCESS_SECRET) ?? trim((string) ($env['access_client_secret'] ?? '')),
        ];
    }

    /**
     * Status pull tanpa membocorkan nilai rahasia (aman untuk view/Livewire).
     *
     * @return array<string, mixed>
     */
    public function statusPull(): array
    {
        $pull = $this->pull();

        return [
            'url' => $pull['url'],
            'client_id' => $pull['client_id'],
            'timeout' => $pull['timeout'],
            'access_client_id' => $pull['access_client_id'],
            'client_secret_terisi' => $pull['client_secret'] !== '',
            'access_client_secret_terisi' => $pull['access_client_secret'] !== '',
            'sumber' => [
                'url' => $this->sumber(self::K_PULL_URL, (string) ($pull['url'] !== '' ? 'env' : 'default')),
                'client_id' => $this->sumber(self::K_PULL_CLIENT_ID, 'env'),
                'client_secret' => $this->sumber(self::K_PULL_CLIENT_SECRET, 'env'),
                'timeout' => $this->sumber(self::K_PULL_TIMEOUT, 'env'),
                'access_client_id' => $this->sumber(self::K_PULL_ACCESS_ID, 'env'),
                'access_client_secret' => $this->sumber(self::K_PULL_ACCESS_SECRET, 'env'),
            ],
            'lengkap' => $pull['url'] !== '' && $pull['client_id'] !== '' && $pull['client_secret'] !== '',
        ];
    }

    /**
     * Simpan pengaturan pull. Field secret kosong berarti tidak diubah.
     *
     * @param  array<string, mixed>  $input
     * @return list<string> nama field yang berubah
     */
    public function simpanPull(array $input): array
    {
        $berubah = [];

        $url = rtrim(trim((string) ($input['url'] ?? '')), '/');
        if ($url !== '' && $this->putIfChanged(self::K_PULL_URL, $url, false)) {
            $berubah[] = 'pull.url';
        }

        $clientId = trim((string) ($input['client_id'] ?? ''));
        if ($clientId !== '' && $this->putIfChanged(self::K_PULL_CLIENT_ID, $clientId, false)) {
            $berubah[] = 'pull.client_id';
        }

        $timeout = max(1, min(120, (int) ($input['timeout'] ?? 30)));
        if ($this->putIfChanged(self::K_PULL_TIMEOUT, (string) $timeout, false)) {
            $berubah[] = 'pull.timeout';
        }

        $secret = trim((string) ($input['client_secret'] ?? ''));
        if ($secret !== '' && $this->putRahasiaIfChanged(self::K_PULL_CLIENT_SECRET, $secret)) {
            $berubah[] = 'pull.client_secret';
        }

        if (! empty($input['hapus_access'])) {
            if ($this->hapus(self::K_PULL_ACCESS_ID)) {
                $berubah[] = 'pull.access_client_id';
            }
            if ($this->hapus(self::K_PULL_ACCESS_SECRET)) {
                $berubah[] = 'pull.access_client_secret';
            }
        } else {
            $accessId = trim((string) ($input['access_client_id'] ?? ''));
            if ($accessId !== '' && $this->putIfChanged(self::K_PULL_ACCESS_ID, $accessId, false)) {
                $berubah[] = 'pull.access_client_id';
            }
            $accessSecret = trim((string) ($input['access_client_secret'] ?? ''));
            if ($accessSecret !== '' && $this->putRahasiaIfChanged(self::K_PULL_ACCESS_SECRET, $accessSecret)) {
                $berubah[] = 'pull.access_client_secret';
            }
        }

        $this->catatAudit('pull', $berubah);

        return $berubah;
    }

    /**
     * Konfigurasi push efektif (DB -> .env -> default).
     *
     * @return array{enabled: bool, client_id: string, client_secret: string}
     */
    public function push(): array
    {
        $env = (array) config('services.erapor_push', []);

        $enabledDb = $this->teks(self::K_PUSH_ENABLED);
        $enabled = $enabledDb !== null
            ? filter_var($enabledDb, FILTER_VALIDATE_BOOL)
            : (bool) ($env['enabled'] ?? true);

        return [
            'enabled' => $enabled,
            'client_id' => $this->teks(self::K_PUSH_CLIENT_ID) ?? trim((string) ($env['client_id'] ?? '')),
            'client_secret' => $this->rahasia(self::K_PUSH_CLIENT_SECRET) ?? trim((string) ($env['client_secret'] ?? '')),
        ];
    }

    /**
     * Status push tanpa membocorkan secret.
     *
     * @return array<string, mixed>
     */
    public function statusPush(): array
    {
        $push = $this->push();

        return [
            'enabled' => $push['enabled'],
            'client_id' => $push['client_id'],
            'client_secret_terisi' => $push['client_secret'] !== '',
            'sumber' => [
                'enabled' => $this->sumber(self::K_PUSH_ENABLED, 'env'),
                'client_id' => $this->sumber(self::K_PUSH_CLIENT_ID, 'env'),
                'client_secret' => $this->sumber(self::K_PUSH_CLIENT_SECRET, 'env'),
            ],
            'siap' => $push['enabled'] && $push['client_id'] !== '' && $push['client_secret'] !== '',
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<string> nama field yang berubah
     */
    public function simpanPush(array $input): array
    {
        $berubah = [];

        if (array_key_exists('enabled', $input)) {
            $enabled = ! empty($input['enabled']) ? '1' : '0';
            if ($this->putIfChanged(self::K_PUSH_ENABLED, $enabled, false)) {
                $berubah[] = 'push.enabled';
            }
        }

        $clientId = trim((string) ($input['client_id'] ?? ''));
        if ($clientId !== '' && $this->putIfChanged(self::K_PUSH_CLIENT_ID, $clientId, false)) {
            $berubah[] = 'push.client_id';
        }

        $secret = trim((string) ($input['client_secret'] ?? ''));
        if ($secret !== '' && $this->putRahasiaIfChanged(self::K_PUSH_CLIENT_SECRET, $secret)) {
            $berubah[] = 'push.client_secret';
        }

        $this->catatAudit('push', $berubah);

        return $berubah;
    }

    /**
     * Buat secret push acak, simpan terenkripsi, dan kembalikan plaintext
     * (hanya untuk ditampilkan sekali ke admin).
     */
    public function buatSecretPush(?string $clientId = null): string
    {
        $berubah = [];

        $clientId = trim((string) $clientId);
        if ($clientId !== '' && $this->putIfChanged(self::K_PUSH_CLIENT_ID, $clientId, false)) {
            $berubah[] = 'push.client_id';
        }

        // Aktifkan penerimaan push secara default saat kredensial pertama dibuat.
        if ($this->teks(self::K_PUSH_ENABLED) === null) {
            Settings::put(self::K_PUSH_ENABLED, '1');
            $berubah[] = 'push.enabled';
        }

        $secret = bin2hex(random_bytes(32));
        Settings::put(self::K_PUSH_CLIENT_SECRET, Crypt::encryptString($secret));
        $berubah[] = 'push.client_secret';

        $this->catatAudit('push', $berubah);

        return $secret;
    }

    private function teks(string $key): ?string
    {
        $nilai = Settings::get($key);
        if (! is_string($nilai)) {
            return null;
        }
        $nilai = trim($nilai);

        return $nilai !== '' ? $nilai : null;
    }

    private function rahasia(string $key): ?string
    {
        $nilai = Settings::get($key);
        if (! is_string($nilai) || $nilai === '') {
            return null;
        }

        try {
            $plain = Crypt::decryptString($nilai);
        } catch (DecryptException) {
            return null;
        }

        return $plain !== '' ? $plain : null;
    }

    private function sumber(string $key, string $fallback): string
    {
        $nilai = Settings::get($key);

        return is_string($nilai) && trim($nilai) !== '' ? 'db' : $fallback;
    }

    private function putIfChanged(string $key, string $value, bool $rahasia): bool
    {
        $lama = Settings::get($key);
        if (is_string($lama) && $lama === $value) {
            return false;
        }

        Settings::put($key, $rahasia ? Crypt::encryptString($value) : $value);

        return true;
    }

    private function putRahasiaIfChanged(string $key, string $plain): bool
    {
        $lama = $this->rahasia($key);
        if ($lama !== null && hash_equals($lama, $plain)) {
            return false;
        }

        Settings::put($key, Crypt::encryptString($plain));

        return true;
    }

    private function hapus(string $key): bool
    {
        $lama = Settings::get($key);
        if ($lama === null) {
            return false;
        }

        Settings::query()->where('key', $key)->delete();

        return true;
    }

    /**
     * Audit hanya mencatat nama field yang berubah, tanpa nilai rahasia.
     *
     * @param  list<string>  $berubah
     */
    private function catatAudit(string $bagian, array $berubah): void
    {
        if ($berubah === []) {
            return;
        }

        AuditLogger::record(
            self::AUDIT_EVENT,
            null,
            [],
            ['bagian' => $bagian, 'field' => array_values(array_unique($berubah))]
        );
    }
}
