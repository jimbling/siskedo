<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\SimpleZipWriter;
use Illuminate\Console\Command;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

class BuildUpdateCommand extends Command
{
    protected $signature = 'siskedo:build-update
        {--slim : Kecualikan folder vendor (hanya aman bila composer.lock tidak berubah)}
        {--key= : Path kunci privat RSA untuk menandatangani manifest}
        {--output= : Path berkas ZIP keluaran}
        {--previous= : Path paket ZIP rilis sebelumnya untuk mendeteksi berkas yang dihapus (default: rilis terbaru yang lebih lama di folder releases)}
        {--env-add=* : Kunci .env baru opsional, format KEY=default}';

    protected $description = 'Bangun paket ZIP pembaruan SISKEDO bertanda tangan dari kode lokal';

    private const ROOT_DIRS = ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'vendor'];

    private const ROOT_FILES = ['artisan', 'composer.json', 'composer.lock', 'VERSION', 'package.json', 'vite.config.js', '.env.example'];

    public function handle(): int
    {
        $slim = (bool) $this->option('slim');
        $keyPath = (string) ($this->option('key') ?: config('update.private_key_path'));
        if ($keyPath === '' || ! is_file($keyPath)) {
            $this->error('Kunci privat tidak ditemukan. Gunakan --key=<path> atau set UPDATE_PRIVATE_KEY_PATH.');

            return self::FAILURE;
        }
        $privateKey = @openssl_pkey_get_private((string) file_get_contents($keyPath));
        if ($privateKey === false) {
            $this->error('Kunci privat tidak dapat dibaca.');

            return self::FAILURE;
        }

        $version = trim((string) @file_get_contents(base_path('VERSION')));
        if ($version === '' || preg_match('/^[0-9A-Za-z][0-9A-Za-z.\-+]{0,49}$/', $version) !== 1) {
            $this->error('File VERSION tidak ada atau tidak valid.');

            return self::FAILURE;
        }

        $envAdditions = [];
        foreach ((array) $this->option('env-add') as $item) {
            if (! str_contains((string) $item, '=')) {
                $this->error('Format --env-add harus KEY=value: '.$item);

                return self::FAILURE;
            }
            [$key, $value] = explode('=', (string) $item, 2);
            if (preg_match('/^[A-Z][A-Z0-9_]*$/', $key) !== 1) {
                $this->error('Nama kunci .env tidak valid: '.$key);

                return self::FAILURE;
            }
            $envAdditions[$key] = $value;
        }

        $output = (string) $this->option('output');
        if ($output === '') {
            $dir = storage_path('app/private/siskedo/releases');
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $output = $dir.DIRECTORY_SEPARATOR.'siskedo-'.$version.($slim ? '-slim' : '').'.zip';
        } else {
            if (! is_dir(dirname($output))) {
                @mkdir(dirname($output), 0755, true);
            }
        }

        if (! is_file(public_path('build/manifest.json'))) {
            $this->warn('public/build/manifest.json tidak ditemukan. Jalankan "npm run build" agar aset frontend ikut terpaket.');
        }

        $this->info('Mengumpulkan berkas'.($slim ? ' (mode slim, tanpa vendor)' : ' termasuk vendor').'...');
        $entries = $this->collectFiles($slim);

        $files = [];
        foreach ($entries as $relative => $absolute) {
            $hash = hash_file('sha256', $absolute);
            if ($hash === false) {
                $this->error('Gagal membaca berkas: '.$relative);

                return self::FAILURE;
            }
            $files[$relative] = $hash;
        }

        $migrations = array_values(array_filter(
            array_keys($files),
            static fn (string $path): bool => str_starts_with($path, 'database/migrations/') && str_ends_with($path, '.php'),
        ));

        $deletes = $this->detectDeletes($files, $version, $output);
        if ($deletes !== []) {
            $this->line('Berkas lama yang akan dihapus saat update: '.count($deletes));
        }

        $manifest = [
            'schema' => 1,
            'version' => $version,
            'commit' => $this->gitCommit(),
            'created_at' => now()->toIso8601String(),
            'min_php' => (string) config('update.min_php', '8.2.0'),
            'includes_vendor' => ! $slim,
            'composer_lock_sha256' => is_file(base_path('composer.lock')) ? hash_file('sha256', base_path('composer.lock')) : null,
            'files' => $files,
            'deletes' => $deletes,
            'migrations' => $migrations,
            'env_additions' => $envAdditions,
        ];
        $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $this->error('Gagal menyusun manifest.');

            return self::FAILURE;
        }

        if (! openssl_sign($json, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            $this->error('Gagal menandatangani manifest.');

            return self::FAILURE;
        }

        if (is_file($output)) {
            @unlink($output);
        }

        try {
            $zip = new SimpleZipWriter($output);
            $zip->addString('manifest.json', $json);
            $zip->addString('signature.txt', base64_encode($signature));
            foreach ($entries as $relative => $absolute) {
                $zip->addFile($absolute, 'payload/'.$relative);
            }
            $zip->finish();
        } catch (\Throwable $e) {
            @unlink($output);
            $this->error('Gagal menulis paket: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Paket selesai: '.$output);
        $this->line('Versi: '.$version.' | Berkas: '.count($files).' | Dihapus: '.count($deletes).' | Migrasi: '.count($migrations).' | Ukuran: '.number_format(filesize($output) / 1048576, 1).' MB');

        return self::SUCCESS;
    }

    /**
     * Bandingkan daftar berkas paket sebelumnya dengan paket baru untuk
     * mendeteksi berkas yang sudah tidak ada dan perlu dihapus di server.
     *
     * @param  array<string, string>  $files
     * @return array<int, string>
     */
    private function detectDeletes(array $files, string $version, string $output): array
    {
        $previousPath = trim((string) $this->option('previous'));
        if ($previousPath === '') {
            $previousPath = $this->latestPreviousRelease($version, $output) ?? '';
        }
        if ($previousPath === '') {
            $this->line('Tidak ada paket rilis sebelumnya; daftar berkas yang dihapus kosong.');

            return [];
        }
        if (! is_file($previousPath)) {
            $this->warn('Paket sebelumnya tidak ditemukan: '.$previousPath.' (berkas dihapus tidak dideteksi)');

            return [];
        }

        $previousFiles = $this->readPackageFiles($previousPath);
        if ($previousFiles === null) {
            $this->warn('Manifest paket sebelumnya tidak dapat dibaca: '.$previousPath);

            return [];
        }

        $deletes = [];
        foreach ($previousFiles as $path) {
            if (isset($files[$path]) || ! $this->isDeletablePath($path)) {
                continue;
            }
            $deletes[] = $path;
        }
        sort($deletes);

        $this->line('Membandingkan dengan paket sebelumnya: '.basename($previousPath));

        return $deletes;
    }

    /**
     * Cari paket rilis terbaru di folder releases yang versinya lebih lama
     * dari versi yang sedang dibangun.
     */
    private function latestPreviousRelease(string $version, string $output): ?string
    {
        $dir = storage_path('app/private/siskedo/releases');
        if (! is_dir($dir)) {
            return null;
        }

        $outputReal = realpath($output) ?: $output;
        $bestPath = null;
        $bestVersion = null;

        foreach (glob($dir.DIRECTORY_SEPARATOR.'siskedo-*.zip') ?: [] as $candidate) {
            if ((realpath($candidate) ?: $candidate) === $outputReal) {
                continue;
            }
            $candidateVersion = null;
            $previousFiles = $this->readPackageFiles($candidate, $candidateVersion);
            if ($previousFiles === null || $candidateVersion === null) {
                continue;
            }
            if (version_compare($candidateVersion, $version, '>=')) {
                continue;
            }
            if ($bestVersion === null || version_compare($candidateVersion, $bestVersion, '>')) {
                $bestPath = $candidate;
                $bestVersion = $candidateVersion;
            }
        }

        return $bestPath;
    }

    /**
     * @return array<int, string>|null
     */
    private function readPackageFiles(string $zipPath, ?string &$version = null): ?array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return null;
        }
        try {
            $json = $zip->getFromName('manifest.json');
        } finally {
            $zip->close();
        }
        if ($json === false) {
            return null;
        }
        $manifest = json_decode($json, true);
        if (! is_array($manifest) || ! is_array($manifest['files'] ?? null)) {
            return null;
        }

        $version = is_string($manifest['version'] ?? null) ? $manifest['version'] : null;

        return array_map('strval', array_keys($manifest['files']));
    }

    private function isDeletablePath(string $path): bool
    {
        if ($path === '' || str_contains($path, '\\') || str_contains($path, "\0") || str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path) === 1) {
            return false;
        }
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }
        if (preg_match('#^(storage|\.git|node_modules|bootstrap/cache)/#', $path) === 1) {
            return false;
        }
        if (preg_match('#(^|/)\.env($|\.)#', $path) === 1 && $path !== '.env.example') {
            return false;
        }
        if (str_starts_with($path, 'database/') && preg_match('/\.sqlite([.\-]|$)/', $path) === 1) {
            return false;
        }
        if ($path === 'public/storage' || str_starts_with($path, 'public/storage/') || $path === 'public/hot') {
            return false;
        }
        if (in_array($path, self::ROOT_FILES, true)) {
            return true;
        }

        return in_array(explode('/', $path)[0], self::ROOT_DIRS, true);
    }

    /** @return array<string, string> */
    private function collectFiles(bool $slim): array
    {
        $files = [];

        foreach (self::ROOT_FILES as $file) {
            $full = base_path($file);
            if (is_file($full)) {
                $files[$file] = $full;
            }
        }

        foreach (self::ROOT_DIRS as $dir) {
            if ($dir === 'vendor' && $slim) {
                continue;
            }
            $root = base_path($dir);
            if (! is_dir($root)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
            );
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $absolute = $file->getPathname();
                $relative = str_replace('\\', '/', ltrim(substr($absolute, strlen(base_path())), '/\\'));
                if ($this->isExcluded($relative)) {
                    continue;
                }
                $files[$relative] = $absolute;
            }
        }

        ksort($files);

        return $files;
    }

    private function isExcluded(string $relative): bool
    {
        if (preg_match('#(^|/)(\.git|node_modules|\.DS_Store|Thumbs\.db)(/|$)#i', $relative) === 1) {
            return true;
        }
        if (str_ends_with($relative, '.log') || str_ends_with($relative, '.pyc')) {
            return true;
        }
        if (str_starts_with($relative, 'database/') && preg_match('/\.sqlite([.\-]|$)/', $relative) === 1) {
            return true;
        }
        if (str_starts_with($relative, 'bootstrap/cache/')) {
            return true;
        }
        if (str_starts_with($relative, 'public/storage/') || $relative === 'public/storage' || $relative === 'public/hot') {
            return true;
        }
        if (str_starts_with($relative, 'vendor/') && preg_match('#(^|/)tests?/#', $relative) === 1) {
            return true;
        }
        // .env asli tidak boleh ikut paket; hanya .env.example (sudah di ROOT_FILES).
        if (preg_match('#(^|/)\.env($|\.)#', $relative) === 1 && $relative !== '.env.example') {
            return true;
        }

        return false;
    }

    private function gitCommit(): ?string
    {
        $head = base_path('.git/HEAD');
        if (! is_file($head)) {
            return null;
        }
        $content = trim((string) file_get_contents($head));
        if (str_starts_with($content, 'ref: ')) {
            $ref = trim(substr($content, 5));
            $refFile = base_path('.git/'.$ref);
            if (! is_file($refFile)) {
                return null;
            }
            $content = trim((string) file_get_contents($refFile));
        }

        return preg_match('/^[a-f0-9]{7,64}$/i', $content) === 1 ? $content : null;
    }
}
