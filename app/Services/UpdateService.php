<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\UpdateLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

/**
 * Pembaruan aplikasi lewat paket ZIP bertanda tangan.
 *
 * Alur: verifikasi tanda tangan & manifest -> cadangkan DB (BackupService),
 * berkas & .env -> mode pemeliharaan -> salin berkas -> tambah kunci .env baru
 * -> migrasi -> bersihkan cache -> cek kesehatan. Gagal di tengah jalan =
 * rollback penuh (berkas, .env, database).
 */
class UpdateService
{
    private const ROOT_DIRS = ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'vendor'];

    private const ROOT_FILES = ['artisan', 'composer.json', 'composer.lock', 'VERSION', 'package.json', 'vite.config.js', '.env.example'];

    private const PROTECTED_PREFIXES = ['storage/', '.git/', 'node_modules/', 'bootstrap/cache/'];

    /** @var resource|null */
    private $lockHandle = null;

    public function currentVersion(): string
    {
        $file = base_path('VERSION');
        if (is_file($file)) {
            $version = trim((string) file_get_contents($file));
            if ($version !== '') {
                return $version;
            }
        }

        return '0.0.0';
    }

    public function workDir(?string $uuid = null): string
    {
        $dir = rtrim((string) config('update.work_dir', storage_path('app/private/siskedo/updates')), '/\\');

        return $uuid ? $dir.DIRECTORY_SEPARATOR.$uuid : $dir;
    }

    /** @return array<int, array{label: string, ok: bool, detail: string, fix_command?: string}> */
    public function preflight(): array
    {
        $checks = [];
        $add = static function (string $label, bool $ok, string $detail = '', ?string $fix = null) use (&$checks): void {
            $checks[] = ['label' => $label, 'ok' => $ok, 'detail' => $detail, 'fix_command' => $fix];
        };

        $webUser = function_exists('posix_getpwuid') && function_exists('posix_geteuid')
            ? @posix_getpwuid(posix_geteuid())['name'] ?? null
            : null;

        $add('Ekstensi ZipArchive', class_exists(ZipArchive::class), class_exists(ZipArchive::class) ? 'Tersedia' : 'Tidak tersedia');
        $add('Ekstensi OpenSSL', extension_loaded('openssl'), extension_loaded('openssl') ? 'Tersedia' : 'Tidak tersedia');
        $add('Versi PHP', version_compare(PHP_VERSION, (string) config('update.min_php', '8.2.0'), '>='), PHP_VERSION);

        $checks_app = is_writable(base_path()) ? true : false;
        $fixApp = $checks_app === false
            ? ($webUser
                ? "sudo chown -R {$webUser}:{$webUser} " . base_path() . " (atau jalankan di terminal: 'sudo chown -R www-data:www-data " . base_path() . "')"
                : "sudo chown -R www-data:www-data " . base_path())
            : null;
        $add('Direktori aplikasi dapat ditulis', $checks_app, $checks_app ? base_path() : 'TIDAK TULIS', $fixApp);

        // Cek bahwa berkas yang akan ditimpa (sudah ada di target) juga bisa ditulis.
        $probeFiles = ['artisan', 'composer.json', 'VERSION', '.env.example'];
        $notWritable = [];
        foreach ($probeFiles as $probe) {
            $full = base_path($probe);
            if (is_file($full) && ! is_writable($full)) {
                $notWritable[] = $probe;
            }
        }
        $checksProbe = $notWritable === [];
        $fixProbe = $checksProbe
            ? null
            : ($webUser
                ? "sudo chown -R {$webUser}:{$webUser} " . base_path()
                : "sudo chown -R www-data:www-data " . base_path());
        $add('Berkas aplikasi dapat ditimpa', $checksProbe, $checksProbe ? 'Aman (berkas dapat ditimpa)' : 'Beberapa berkas tidak dapat ditimpa: '.implode(', ', $notWritable), $fixProbe);

        $checks_db = is_writable(database_path()) ? true : false;
        $fixDb = $checks_db === false
            ? ($webUser
                ? "sudo chown -R {$webUser}:{$webUser} " . database_path()
                : "sudo chown -R www-data:www-data " . database_path())
            : null;
        $add('Direktori database dapat ditulis', $checks_db, $checks_db ? database_path() : 'TIDAK TULIS', $fixDb);

        $checks_storage = is_writable(storage_path()) ? true : false;
        $fixStorage = $checks_storage === false
            ? ($webUser
                ? "sudo chown -R {$webUser}:{$webUser} " . storage_path()
                : "sudo chown -R www-data:www-data " . storage_path())
            : null;
        $add('Penyimpanan dapat ditulis', $checks_storage, $checks_storage ? storage_path() : 'TIDAK TULIS', $fixStorage);

        $free = @disk_free_space(base_path());
        $okDisk = $free === false || $free > 200 * 1024 * 1024;
        $add('Ruang disk', $okDisk, $free === false ? 'Tidak diketahui' : number_format($free / 1048576, 0).' MB tersedia');
        $add('Kunci publik pembaruan', $this->publicKey() !== null, $this->publicKey() !== null ? 'Terkonfigurasi' : 'Belum diatur (UPDATE_PUBLIC_KEY)');

        return $checks;
    }

    /**
     * Ringkasan paket untuk ditampilkan di modal konfirmasi (tanpa ekstraksi).
     */
    public function inspectPackage(string $zipPath): array
    {
        $manifest = $this->readManifest($zipPath);

        return [
            'version' => $manifest['version'],
            'commit' => $manifest['commit'] ?? null,
            'includes_vendor' => (bool) ($manifest['includes_vendor'] ?? false),
            'files_count' => count($manifest['files']),
            'deletes_count' => count($manifest['deletes'] ?? []),
            'migrations_count' => count($manifest['migrations'] ?? []),
            'env_keys' => array_keys($manifest['env_additions'] ?? []),
            'package_bytes' => (int) filesize($zipPath),
        ];
    }

    /**
     * Pasang paket pembaruan. Tidak pernah melempar exception untuk kegagalan
     * pembaruan: kegagalan tercatat di log (status failed/rolled_back).
     */
    public function install(string $zipPath, ?string $filename = null): UpdateLog
    {
        // ponytail: instalasi satu request; bila hosting membatasi max_execution_time,
        // pecah tahap (backup/apply/migrate) menjadi step polling seperti BackupService.
        @set_time_limit(0);
        $this->acquireLock();

        $log = UpdateLog::create([
            'uuid' => (string) Str::uuid(),
            'from_version' => $this->currentVersion(),
            'status' => 'running',
            'package_filename' => $filename ? basename($filename) : basename($zipPath),
            'package_sha256' => is_file($zipPath) ? hash_file('sha256', $zipPath) : null,
            'created_by' => auth()->id(),
        ]);

        $workDir = $this->workDir($log->uuid);
        $maintenance = false;
        $snapshot = null;

        try {
            $log->appendStep('Memeriksa tanda tangan dan manifest paket');
            $manifest = $this->readManifest($zipPath);
            $log->to_version = $manifest['version'];
            $log->commit = $manifest['commit'] ?? null;
            $log->manifest = [
                'version' => $manifest['version'],
                'commit' => $manifest['commit'] ?? null,
                'includes_vendor' => (bool) $manifest['includes_vendor'],
                'files' => count($manifest['files']),
                'deletes' => count($manifest['deletes'] ?? []),
                'migrations' => count($manifest['migrations'] ?? []),
                'env_keys' => array_keys($manifest['env_additions'] ?? []),
            ];
            $log->save();

            $log->appendStep('Mengekstrak dan memverifikasi checksum berkas');
            $payload = $this->extractPayload($zipPath, $manifest, $workDir.DIRECTORY_SEPARATOR.'staging');

            $snapshotDir = $workDir.DIRECTORY_SEPARATOR.'snapshot';
            $log->appendStep('Membuat cadangan database');
            $dbArchive = $this->snapshotDatabase($snapshotDir);

            $log->appendStep('Mencadangkan berkas aplikasi dan .env');
            $snapshot = $this->backupFiles($manifest, $snapshotDir, $dbArchive);
            $log->snapshot = $snapshot;
            $log->save();

            $log->appendStep('Mengaktifkan mode pemeliharaan');
            Artisan::call('down');
            $maintenance = true;

            $log->appendStep('Menyalin berkas pembaruan ('.count($manifest['files']).' berkas)');
            $this->applyFiles($manifest, $payload);

            $log->appendStep('Memperbarui .env (hanya kunci baru)');
            $this->applyEnv($manifest['env_additions'] ?? []);

            $log->appendStep('Menjalankan migrasi database');
            $this->runMigrations();

            $log->appendStep('Membersihkan cache aplikasi');
            Artisan::call('optimize:clear');

            $log->appendStep('Pemeriksaan kesehatan aplikasi');
            $this->healthCheck();

            $log->appendStep('Pembaruan selesai');
            $log->finish('success');
            $this->pruneSnapshots();
            AuditLogger::record('update.completed', $log, ['version' => $log->from_version], ['version' => $log->to_version]);
        } catch (\Throwable $e) {
            $log->appendStep('Gagal: '.$e->getMessage());
            if ($snapshot !== null) {
                try {
                    $this->restoreSnapshot($snapshot);
                    $log->finish('rolled_back', $e->getMessage());
                    $log->appendStep('Rollback otomatis berhasil; aplikasi kembali ke versi '.$log->from_version);
                    AuditLogger::record('update.rolled_back', $log, [], ['version' => $log->to_version, 'error' => $e->getMessage(), 'mode' => 'auto']);
                } catch (\Throwable $re) {
                    $log->appendStep('Rollback otomatis gagal: '.$re->getMessage());
                    $log->finish('failed', $e->getMessage().' | Rollback gagal: '.$re->getMessage());
                    AuditLogger::record('update.failed', $log, [], ['version' => $log->to_version, 'error' => $e->getMessage()]);
                }
            } else {
                $log->finish('failed', $e->getMessage());
                AuditLogger::record('update.failed', $log, [], ['version' => $log->to_version, 'error' => $e->getMessage()]);
            }
        } finally {
            if ($maintenance) {
                try {
                    Artisan::call('up');
                } catch (\Throwable) {
                }
            }
            $this->releaseLock();
        }

        return $log->fresh() ?? $log;
    }

    /**
     * Rollback manual ke snapshot yang dibuat sebelum pembaruan.
     */
    public function rollback(UpdateLog $log): UpdateLog
    {
        @set_time_limit(0);
        if (! $log->canRollback()) {
            throw new \RuntimeException('Pembaruan ini tidak memiliki snapshot yang dapat dipulihkan.');
        }

        $this->acquireLock();
        $maintenance = false;

        try {
            $log->appendStep('Rollback manual dimulai');
            Artisan::call('down');
            $maintenance = true;
            $this->restoreSnapshot($log->snapshot);
            Artisan::call('optimize:clear');
            $this->healthCheck();
            $log->finish('rolled_back');
            $log->appendStep('Rollback manual selesai; aplikasi kembali ke versi '.$log->from_version);
            AuditLogger::record('update.rolled_back', $log, [], ['version' => $log->to_version, 'mode' => 'manual']);
        } catch (\Throwable $e) {
            $log->appendStep('Rollback manual gagal: '.$e->getMessage());
            $log->finish('failed', $e->getMessage());
            AuditLogger::record('update.failed', $log, [], ['version' => $log->to_version, 'error' => $e->getMessage(), 'mode' => 'rollback']);
            throw new \RuntimeException('Rollback gagal: '.$e->getMessage(), 0, $e);
        } finally {
            if ($maintenance) {
                try {
                    Artisan::call('up');
                } catch (\Throwable) {
                }
            }
            $this->releaseLock();
        }

        return $log->fresh() ?? $log;
    }

    /** ═══════════════════ VERIFIKASI PAKET ═══════════════════ */
    private function readManifest(string $zipPath): array
    {
        if (! is_file($zipPath)) {
            throw new \RuntimeException('Berkas paket tidak ditemukan.');
        }
        if (filesize($zipPath) > (int) config('update.max_package_bytes', 1073741824)) {
            throw new \RuntimeException('Ukuran paket melebihi batas.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('Berkas ZIP tidak dapat dibuka.');
        }

        try {
            $json = $zip->getFromName('manifest.json');
            $signature = $zip->getFromName('signature.txt');
            if ($json === false || $signature === false) {
                throw new \RuntimeException('Paket tidak memiliki manifest.json atau signature.txt.');
            }

            $publicKey = $this->publicKey();
            if ($publicKey === null) {
                throw new \RuntimeException('Kunci publik pembaruan belum dikonfigurasi.');
            }
            $rawSignature = base64_decode(trim($signature), true);
            if ($rawSignature === false || openssl_verify($json, $rawSignature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
                throw new \RuntimeException('Tanda tangan paket tidak valid.');
            }

            $manifest = json_decode($json, true);
            if (! is_array($manifest) || (int) ($manifest['schema'] ?? 0) !== 1) {
                throw new \RuntimeException('Format manifest tidak didukung.');
            }

            $version = (string) ($manifest['version'] ?? '');
            if (preg_match('/^[0-9A-Za-z][0-9A-Za-z.\-+]{0,49}$/', $version) !== 1) {
                throw new \RuntimeException('Versi paket tidak valid.');
            }
            if (version_compare($version, $this->currentVersion(), '<=')) {
                throw new \RuntimeException("Paket versi {$version} bukan versi yang lebih baru dari versi terpasang {$this->currentVersion()}.");
            }

            if (! is_array($manifest['files'] ?? null) || $manifest['files'] === []) {
                throw new \RuntimeException('Daftar berkas manifest tidak valid.');
            }
            foreach ($manifest['files'] as $path => $hash) {
                $this->assertSafePath((string) $path);
                if (! is_string($hash) || preg_match('/^[a-f0-9]{64}$/', $hash) !== 1) {
                    throw new \RuntimeException('Hash berkas manifest tidak valid: '.$path);
                }
            }
            foreach (($manifest['deletes'] ?? []) as $path) {
                $this->assertSafePath((string) $path);
                if (isset($manifest['files'][$path])) {
                    throw new \RuntimeException('Berkas tidak boleh ada di daftar salin dan hapus sekaligus: '.$path);
                }
            }
            foreach (($manifest['migrations'] ?? []) as $path) {
                $this->assertSafePath((string) $path);
            }
            foreach (($manifest['env_additions'] ?? []) as $key => $value) {
                if (preg_match('/^[A-Z][A-Z0-9_]*$/', (string) $key) !== 1 || ! is_string($value) || preg_match('/[\r\n]/', $value) === 1) {
                    throw new \RuntimeException('Entri .env manifest tidak valid: '.$key);
                }
            }

            if (version_compare(PHP_VERSION, (string) ($manifest['min_php'] ?? '8.2.0'), '<')) {
                throw new \RuntimeException('Paket membutuhkan PHP '.$manifest['min_php']);
            }

            if (! (bool) ($manifest['includes_vendor'] ?? false)) {
                $currentLock = is_file(base_path('composer.lock')) ? hash_file('sha256', base_path('composer.lock')) : null;
                if ($currentLock === null || $currentLock !== ($manifest['composer_lock_sha256'] ?? null)) {
                    throw new \RuntimeException('Paket slim ditolak: composer.lock berubah. Gunakan paket lengkap dengan vendor.');
                }
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name !== false) {
                    $this->assertZipEntryAllowed($name, $manifest['files']);
                }
            }

            return $manifest;
        } finally {
            $zip->close();
        }
    }

    private function assertZipEntryAllowed(string $name, array $files): void
    {
        $name = str_replace('\\', '/', $name);
        if ($name === 'manifest.json' || $name === 'signature.txt') {
            return;
        }
        if ($name === '' || str_starts_with($name, '/') || str_contains($name, '..') || str_contains($name, "\0") || preg_match('/^[A-Za-z]:/', $name) === 1) {
            throw new \RuntimeException('Entri ZIP tidak aman: '.$name);
        }
        if (! str_starts_with($name, 'payload/')) {
            throw new \RuntimeException('Entri ZIP tidak dikenal: '.$name);
        }
        $relative = substr($name, 8);
        $this->assertSafePath($relative);
        if (! isset($files[$relative])) {
            throw new \RuntimeException('Entri ZIP tidak terdaftar di manifest: '.$relative);
        }
    }

    private function assertSafePath(string $path): void
    {
        if (
            $path === ''
            || str_contains($path, '\\')
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:/', $path) === 1
        ) {
            throw new \RuntimeException('Path paket tidak aman: '.$path);
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new \RuntimeException('Path paket tidak aman: '.$path);
            }
        }
        foreach (self::PROTECTED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                throw new \RuntimeException('Path paket dilindungi: '.$path);
            }
        }
        if (str_starts_with($path, '.env') && $path !== '.env.example') {
            throw new \RuntimeException('Path paket dilindungi: '.$path);
        }
        if (str_starts_with($path, 'database/') && preg_match('/\.sqlite([.\-]|$)/', $path) === 1) {
            throw new \RuntimeException('Path paket dilindungi: '.$path);
        }
        if ($path === 'public/storage' || str_starts_with($path, 'public/storage/') || $path === 'public/hot') {
            throw new \RuntimeException('Path paket dilindungi: '.$path);
        }
        if (in_array($path, self::ROOT_FILES, true)) {
            return;
        }
        if (! in_array(explode('/', $path)[0], self::ROOT_DIRS, true)) {
            throw new \RuntimeException('Path paket di luar area aplikasi: '.$path);
        }
    }

    private function extractPayload(string $zipPath, array $manifest, string $staging): string
    {
        File::deleteDirectory($staging);
        if (! @mkdir($staging, 0755, true) && ! is_dir($staging)) {
            throw new \RuntimeException('Gagal membuat direktori sementara.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('Berkas ZIP tidak dapat dibuka.');
        }
        try {
            if (! $zip->extractTo($staging)) {
                throw new \RuntimeException('Gagal mengekstrak paket.');
            }
        } finally {
            $zip->close();
        }

        $payload = $staging.DIRECTORY_SEPARATOR.'payload';
        if (! is_dir($payload)) {
            throw new \RuntimeException('Payload paket tidak ditemukan.');
        }

        $actual = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($payload, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($payload) + 1));
            $actual[$relative] = true;
        }

        foreach ($manifest['files'] as $path => $hash) {
            if (! isset($actual[$path])) {
                throw new \RuntimeException('Berkas paket hilang: '.$path);
            }
            $full = $payload.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
            if (hash_file('sha256', $full) !== $hash) {
                throw new \RuntimeException('Checksum tidak cocok: '.$path);
            }
        }

        $extra = array_values(array_diff(array_keys($actual), array_keys($manifest['files'])));
        if ($extra !== []) {
            throw new \RuntimeException('Berkas tidak terdaftar dalam paket: '.$extra[0]);
        }

        return $payload;
    }

    private function publicKey(): ?\OpenSSLAsymmetricKey
    {
        $configured = trim((string) config('update.public_key', ''));
        if ($configured === '') {
            return null;
        }
        $pem = str_contains($configured, 'BEGIN PUBLIC KEY')
            ? $configured
            : base64_decode($configured, true);
        if ($pem === false) {
            return null;
        }
        $key = @openssl_pkey_get_public($pem);

        return $key === false ? null : $key;
    }

    /** ═══════════════════ SNAPSHOT & ROLLBACK ═══════════════════ */
    protected function snapshotDatabase(string $snapshotDir): string
    {
        $backup = app(BackupService::class);
        $backupLog = $backup->run();
        $guard = 0;
        while ($backupLog->status === 'running' && $guard++ < 5000) {
            $backup->processStep($backupLog);
            $backupLog->refresh();
        }
        if ($backupLog->status !== 'success' || ! $backupLog->disk_path) {
            throw new \RuntimeException('Gagal membuat cadangan database: '.($backupLog->error_message ?? 'tidak diketahui'));
        }

        return storage_path('app/private/'.$backupLog->disk_path);
    }

    protected function restoreDatabase(string $archivePath): void
    {
        if (! is_file($archivePath)) {
            throw new \RuntimeException('Arsip cadangan database tidak ditemukan.');
        }
        $result = app(BackupService::class)->restoreFromArchive($archivePath);
        if (($result['status'] ?? '') !== 'success') {
            throw new \RuntimeException('Gagal memulihkan database: '.($result['error'] ?? 'tidak diketahui'));
        }
    }

    private function backupFiles(array $manifest, string $snapshotDir, string $dbArchive): array
    {
        $filesDir = $snapshotDir.DIRECTORY_SEPARATOR.'files';
        if (! is_dir($filesDir) && ! @mkdir($filesDir, 0755, true) && ! is_dir($filesDir)) {
            throw new \RuntimeException('Gagal membuat direktori cadangan berkas.');
        }

        $snapshot = [
            'dir' => $snapshotDir,
            'db' => $dbArchive,
            'env' => null,
            'overwritten' => [],
            'created' => [],
            'deleted' => [],
        ];

        $env = base_path('.env');
        if (is_file($env)) {
            $snapshot['env'] = $snapshotDir.DIRECTORY_SEPARATOR.'.env';
            if (! @copy($env, $snapshot['env'])) {
                throw new \RuntimeException('Gagal mencadangkan .env.');
            }
        }

        $backupOne = static function (string $path) use ($filesDir): void {
            $source = base_path($path);
            $target = $filesDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
            if (! is_dir(dirname($target))) {
                @mkdir(dirname($target), 0755, true);
            }
            if (! @copy($source, $target)) {
                throw new \RuntimeException('Gagal mencadangkan berkas: '.$path);
            }
        };

        foreach ($manifest['files'] as $path => $hash) {
            $full = base_path($path);
            if (is_file($full)) {
                $backupOne($path);
                $snapshot['overwritten'][] = $path;
            } elseif (is_dir($full)) {
                throw new \RuntimeException('Path paket bertabrakan dengan direktori: '.$path);
            } else {
                $snapshot['created'][] = $path;
            }
        }
        foreach (($manifest['deletes'] ?? []) as $path) {
            if (is_file(base_path($path))) {
                $backupOne($path);
                $snapshot['deleted'][] = $path;
            }
        }

        return $snapshot;
    }

    private function applyFiles(array $manifest, string $payload): void
    {
        foreach ($manifest['files'] as $path => $hash) {
            $source = $payload.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
            $target = base_path($path);
            $dir = dirname($target);
            if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
                throw new \RuntimeException('Gagal membuat direktori: '.$dir);
            }
            if (! @copy($source, $target)) {
                throw new \RuntimeException('Gagal menyalin berkas: '.$path);
            }
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($target, true);
            }
        }

        foreach (($manifest['deletes'] ?? []) as $path) {
            $full = base_path($path);
            if (is_file($full) && ! @unlink($full)) {
                throw new \RuntimeException('Gagal menghapus berkas lama: '.$path);
            }
        }
    }

    private function applyEnv(array $additions): void
    {
        if ($additions === []) {
            return;
        }
        $file = base_path('.env');
        if (! is_file($file)) {
            throw new \RuntimeException('Berkas .env tidak ditemukan.');
        }

        $content = (string) file_get_contents($file);
        $existing = [];
        if (preg_match_all('/^([A-Z][A-Z0-9_]*)=/m', $content, $matches)) {
            $existing = array_flip($matches[1]);
        }

        $lines = [];
        foreach ($additions as $key => $value) {
            if (isset($existing[$key])) {
                continue;
            }
            $lines[] = $key.'='.$value;
        }
        if ($lines === []) {
            return;
        }

        $prefix = ($content !== '' && ! str_ends_with($content, "\n")) ? "\n" : '';
        if (@file_put_contents($file, $content.$prefix.implode("\n", $lines)."\n", LOCK_EX) === false) {
            throw new \RuntimeException('Gagal memperbarui .env.');
        }
    }

    private function restoreSnapshot(array $snapshot): void
    {
        $filesDir = ($snapshot['dir'] ?? '').DIRECTORY_SEPARATOR.'files';

        foreach (($snapshot['created'] ?? []) as $path) {
            $full = base_path($path);
            if (is_file($full)) {
                @unlink($full);
            }
        }

        foreach (array_merge($snapshot['overwritten'] ?? [], $snapshot['deleted'] ?? []) as $path) {
            $source = $filesDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
            $target = base_path($path);
            if (! is_file($source)) {
                throw new \RuntimeException('Cadangan berkas hilang: '.$path);
            }
            if (! is_dir(dirname($target))) {
                @mkdir(dirname($target), 0755, true);
            }
            if (! @copy($source, $target)) {
                throw new \RuntimeException('Gagal memulihkan berkas: '.$path);
            }
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($target, true);
            }
        }

        if (! empty($snapshot['env']) && is_file($snapshot['env'])) {
            if (! @copy($snapshot['env'], base_path('.env'))) {
                throw new \RuntimeException('Gagal memulihkan .env.');
            }
        }

        if (! empty($snapshot['db'])) {
            $this->restoreDatabase((string) $snapshot['db']);
        }
    }

    protected function runMigrations(): void
    {
        $exitCode = Artisan::call('migrate', ['--force' => true]);
        if ($exitCode !== 0) {
            throw new \RuntimeException('Migrasi database gagal: '.trim(Artisan::output()));
        }
    }

    protected function healthCheck(): void
    {
        if (! is_file(base_path('artisan')) || ! is_file(base_path('vendor/autoload.php'))) {
            throw new \RuntimeException('Berkas inti aplikasi tidak lengkap setelah pembaruan.');
        }
        DB::connection()->getPdo();
    }

    private function pruneSnapshots(): void
    {
        $keep = max(1, (int) config('update.snapshot_keep', 3));
        $logs = UpdateLog::query()->whereNotNull('snapshot')->orderByDesc('id')->get();
        $kept = 0;
        $keptFailed = false;

        foreach ($logs as $log) {
            $isFailed = $log->status === 'failed';
            if ($kept < $keep || ($isFailed && ! $keptFailed)) {
                if ($isFailed) {
                    $keptFailed = true;
                }
                $kept++;

                continue;
            }
            File::deleteDirectory($this->workDir($log->uuid));
            $log->snapshot = null;
            $log->save();
        }
    }

    private function acquireLock(): void
    {
        $dir = $this->workDir();
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $handle = @fopen($dir.DIRECTORY_SEPARATOR.'.lock', 'c');
        if ($handle === false || ! flock($handle, LOCK_EX | LOCK_NB)) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            throw new \RuntimeException('Pembaruan lain sedang berjalan. Coba lagi beberapa saat lagi.');
        }
        $this->lockHandle = $handle;
    }

    private function releaseLock(): void
    {
        if (is_resource($this->lockHandle)) {
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
        }
        $this->lockHandle = null;
    }
}
