<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Settings\Update;
use App\Models\User;
use App\Services\UpdateService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use ZipArchive;

class UpdateSystemTest extends TestCase
{
    // Kunci uji (BUKAN kunci produksi) — hanya untuk menandatangani paket di test.
    private const TEST_PRIVATE_KEY = <<<'PEM'
-----BEGIN PRIVATE KEY-----
MIIEvAIBADANBgkqhkiG9w0BAQEFAASCBKYwggSiAgEAAoIBAQDYmci5oKRTCf6A
G0sTmMHyWq72WAXTsWIyXmWkFyUsSklTIYuEJlUw4ZhYDjYmbce7cra+aSUDbSbs
npuLUtXvth2H5wT7Tg1HaTUex7yQk9KWBm/TArU9CuC6VG8ww+OpoImzkD7Ce4XU
UDdBSN9TUe+1yM8CmUhdRxgC5Cxck9RKov+K+9gJLXwnCUDydksEBc7FFBYW/Mgh
qcmOpV6O2q2kkN5QSMyuF6mhXSDd4tIrZs0yv42aRr6I1DpLmFR51tySx4zO55Pm
hDMWtOtv9PmkgosSb/xT7kjxbQnjqojY3X7bj0828P1xmLc/ZbKqMw7TKOlSsp2B
JZgnzhEfAgMBAAECggEAAU0TLpeaGmxB8hpiiLtEgaSCeTUC0Uhh0vRMNKsgQbQv
MpJOAzzeYCJ1cXn3C04M2BcSpUbTvmyGbP9wPGsCoU5SaRbofxXzRc2KUHqvVZ2o
XdcAuZ9s3/FTyOq+7D0Q/gYv2DtH6o/RYvrEX4kE27xEmK6ccmM3UxAdQySEZl3z
dnyXgDoN9XE2HOuXT8vD5fT1siUOnwg/aT8x1FxIJqZRo0rbOlqvbLUID0XAP2IK
BFU/Z2eNxOjRxK2q8gV1uMYgzQdcnVfY7MsXuZcxRRov4ykyLPhQ4MKlgXhymd1x
YSk241Li1uW9lr/YHXjwfNosW/RCWphCCk43zIj0QQKBgQDwBdpHgLI/+pIFxdVk
SjyYtIbgyJRXKBzSLvCPWdSyCDh8YXDpmTKK+vKiF6KoSeyiEGy+lZwIYQjI3P3N
L0P096v9y6V9u9vxwAoF+ETvTZIZP9kB2hPEiPpOPJrXFpRPwa5unmUY/7k+zYQA
X/xkcDcze19Vfs0n6mfIo9KKIQKBgQDnBM1+7p0lEKoO5Z86DFIsUD0Kv4gilk2S
kJGCdjS0KEB2A0qJfwBKVP0UWKVSxhCXCzKWUYPeOs9m7sBYEeDJkk5DQUhxBwoo
j9BUIDmq31NGsm1F6jjEbIkoXiUsT8SPZ28xtFDoGqk69mMOBfXLpwVBykVd8rZx
GpVsnUmzPwKBgHlbfDIK8BVJK+ufS3WZ02miXU/qGpa2wVvEP/06/j/FyEmbOuvh
eZyrpWIvcR6Fwg9vHox+OJZD+Z0Vn33PGB0T3PJFtTcNdPeWkXrTPIeCQQxjK+Wz
zarhVy2XlvKJiBOLahakH5m0MoV+g+9smMBvvHlbN6iSpEg6TJ81tY4BAoGAEm+R
rqWAKOsRhyrP8CP3ks28cVUjmg8AlcevtQeV4SKtMj3E/wABl+z8XVlNqDNiM4uT
N+e9bEipMH+xHdYfaDaixD87drmnF+GSMIR51acI0EWA7uloKlS3BV+t+8FJ4F/S
wdav9jXad3geI4paOSxVARERRBQQdyo17nsG3KUCgYAVisfqHaSjheh+Ua574ELI
IjsXVLXGpYEyIe/Hwr5PmzrKtZjrVXWbsQgYb2gTiDQYIX4F6LYPDgA846oKX2ps
iOm668v3ByVaEoU2dulxJmOFTdnDP+gsLAVWNzJJgZ1slKi4LRSmGKf3z5N3Hfrx
5UE9uZbOlWnZaDOPe7+69g==
-----END PRIVATE KEY-----
PEM;

    private const TEST_PUBLIC_KEY = <<<'PEM'
-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA2JnIuaCkUwn+gBtLE5jB
8lqu9lgF07FiMl5lpBclLEpJUyGLhCZVMOGYWA42Jm3Hu3K2vmklA20m7J6bi1LV
77Ydh+cE+04NR2k1Hse8kJPSlgZv0wK1PQrgulRvMMPjqaCJs5A+wnuF1FA3QUjf
U1HvtcjPAplIXUcYAuQsXJPUSqL/ivvYCS18JwlA8nZLBAXOxRQWFvzIIanJjqVe
jtqtpJDeUEjMrhepoV0g3eLSK2bNMr+Nmka+iNQ6S5hUedbckseMzueT5oQzFrTr
b/T5pIKLEm/8U+5I8W0J46qI2N1+249PNvD9cZi3P2WyqjMO0yjpUrKdgSWYJ84R
HwIDAQAB
-----END PUBLIC KEY-----
PEM;

    private string $tmpDir;

    private string $dbPath;

    private string $origEnv;

    private string $origVersion;

    private string $baselineVersion = '1.0.0';

    private array $origBackups = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmpDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'siskedo_update_test_'.uniqid();
        mkdir($this->tmpDir, 0755, true);
        $this->dbPath = $this->tmpDir.DIRECTORY_SEPARATOR.'test.sqlite';
        touch($this->dbPath);

        $this->origEnv = (string) @file_get_contents(base_path('.env'));
        $this->origVersion = (string) @file_get_contents(base_path('VERSION'));
        // Pakai baseline lama untuk simulasi updater; teardown memulihkan versi asli.
        file_put_contents(base_path('VERSION'), '1.0.0');
        $this->baselineVersion = '1.0.0';
        $this->origBackups = glob(storage_path('app/private/siskedo/backups/*.zip')) ?: [];

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->dbPath,
            'update.work_dir' => $this->tmpDir.DIRECTORY_SEPARATOR.'work',
            'update.public_key' => base64_encode(self::TEST_PUBLIC_KEY),
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
    }

    protected function tearDown(): void
    {
        try {
            Artisan::call('up');
        } catch (\Throwable) {
        }

        DB::disconnect();
        DB::purge();

        if ($this->origEnv !== '') {
            file_put_contents(base_path('.env'), $this->origEnv);
        }
        if ($this->origVersion !== '') {
            file_put_contents(base_path('VERSION'), $this->origVersion);
        }

        File::deleteDirectory(base_path('resources'.DIRECTORY_SEPARATOR.'update-probe'));
        foreach (glob(base_path('database/migrations/2099_*.php')) ?: [] as $file) {
            @unlink($file);
        }
        foreach (glob(storage_path('app/private/siskedo/backups/*.zip')) ?: [] as $file) {
            if (! in_array($file, $this->origBackups, true)) {
                @unlink($file);
            }
        }

        File::deleteDirectory($this->tmpDir);

        parent::tearDown();
    }

    public function test_paket_valid_terpasang_dan_migrasi_berhasil(): void
    {
        $zip = $this->buildPackage([
            'VERSION' => "1.1.0\n",
            'resources/update-probe/hello.txt' => 'halo baru',
            'database/migrations/2099_01_01_000001_update_probe_create.php' => $this->createTableMigration(),
        ], [
            'env_additions' => ['UPDATE_TEST_FLAG' => 'aktif'],
        ]);

        $log = app(UpdateService::class)->install($zip, 'siskedo-1.1.0.zip');

        $this->assertSame('success', $log->status, (string) $log->error_message);
        $this->assertSame('1.1.0', $log->to_version);
        $this->assertSame('1.1.0', trim((string) file_get_contents(base_path('VERSION'))));
        $this->assertSame('halo baru', file_get_contents(base_path('resources/update-probe/hello.txt')));
        $this->assertTrue(Schema::hasTable('update_probe'));
        $this->assertStringContainsString('UPDATE_TEST_FLAG=aktif', (string) file_get_contents(base_path('.env')));
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_tanda_tangan_tidak_valid_ditolak(): void
    {
        $zip = $this->buildPackage(
            ['resources/update-probe/a.txt' => 'isi'],
            [],
            base64_encode('tanda-tangan-palsu'),
        );

        $log = app(UpdateService::class)->install($zip);

        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('Tanda tangan paket tidak valid', (string) $log->error_message);
        $this->assertFileDoesNotExist(base_path('resources/update-probe/a.txt'));
    }

    public function test_path_traversal_ditolak(): void
    {
        $zip = $this->buildPackage([
            'resources/update-probe/ok.txt' => 'ok',
        ], [
            'files' => [
                '../evil.txt' => hash('sha256', 'jahat'),
                'resources/update-probe/ok.txt' => hash('sha256', 'ok'),
            ],
        ]);

        $log = app(UpdateService::class)->install($zip);

        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('Path paket tidak aman', (string) $log->error_message);
        $this->assertFileDoesNotExist(base_path('../evil.txt'));
    }

    public function test_migrasi_gagal_rollback_berkas_env_dan_database(): void
    {
        File::ensureDirectoryExists(base_path('resources/update-probe'));
        file_put_contents(base_path('resources/update-probe/existing.txt'), 'lama');

        $zip = $this->buildPackage([
            'VERSION' => "1.1.0\n",
            'resources/update-probe/existing.txt' => 'baru',
            'resources/update-probe/new.txt' => 'baru',
            'database/migrations/2099_01_01_000001_update_probe_create.php' => $this->createTableMigration(),
            'database/migrations/2099_01_01_000002_update_probe_fail.php' => $this->failingMigration(),
        ], [
            'env_additions' => ['UPDATE_TEST_FLAG' => 'aktif'],
        ]);

        $log = app(UpdateService::class)->install($zip);

        $this->assertSame('rolled_back', $log->status, (string) $log->error_message);
        $this->assertStringContainsString('migrasi sengaja gagal', (string) $log->error_message);
        $this->assertSame('lama', file_get_contents(base_path('resources/update-probe/existing.txt')));
        $this->assertFileDoesNotExist(base_path('resources/update-probe/new.txt'));
        $this->assertSame($this->baselineVersion, trim((string) file_get_contents(base_path('VERSION'))));
        $this->assertFalse(Schema::hasTable('update_probe'));
        $this->assertFileDoesNotExist(base_path('database/migrations/2099_01_01_000001_update_probe_create.php'));
        $this->assertFileDoesNotExist(base_path('database/migrations/2099_01_01_000002_update_probe_fail.php'));
        $this->assertStringNotContainsString('UPDATE_TEST_FLAG=aktif', (string) file_get_contents(base_path('.env')));
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_env_tidak_menimpa_kunci_yang_sudah_ada(): void
    {
        file_put_contents(base_path('.env'), rtrim($this->origEnv, "\n")."\nUPDATE_TEST_FLAG=lama\n");

        $zip = $this->buildPackage([
            'resources/update-probe/env.txt' => 'ok',
        ], [
            'env_additions' => ['UPDATE_TEST_FLAG' => 'baru', 'UPDATE_TEST_BARU' => 'ya'],
        ]);

        $log = app(UpdateService::class)->install($zip);

        $this->assertSame('success', $log->status, (string) $log->error_message);
        $env = (string) file_get_contents(base_path('.env'));
        $this->assertStringContainsString('UPDATE_TEST_FLAG=lama', $env);
        $this->assertStringNotContainsString('UPDATE_TEST_FLAG=baru', $env);
        $this->assertStringContainsString('UPDATE_TEST_BARU=ya', $env);
    }

    public function test_paket_slim_ditolak_bila_composer_lock_berubah(): void
    {
        $zip = $this->buildPackage(
            ['resources/update-probe/slim.txt' => 'ok'],
            ['includes_vendor' => false, 'composer_lock_sha256' => str_repeat('0', 64)],
        );

        $log = app(UpdateService::class)->install($zip);

        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('Paket slim ditolak', (string) $log->error_message);

        $validSlim = $this->buildPackage(
            ['resources/update-probe/slim.txt' => 'ok'],
            ['includes_vendor' => false, 'composer_lock_sha256' => hash_file('sha256', base_path('composer.lock'))],
        );
        $summary = app(UpdateService::class)->inspectPackage($validSlim);
        $this->assertFalse($summary['includes_vendor']);
    }

    public function test_rollback_manual_memulihkan_semua(): void
    {
        File::ensureDirectoryExists(base_path('resources/update-probe'));
        file_put_contents(base_path('resources/update-probe/existing.txt'), 'lama');

        $zip = $this->buildPackage([
            'VERSION' => "1.1.0\n",
            'resources/update-probe/existing.txt' => 'baru',
            'resources/update-probe/new.txt' => 'baru',
            'database/migrations/2099_01_01_000001_update_probe_create.php' => $this->createTableMigration(),
        ], [
            'env_additions' => ['UPDATE_TEST_FLAG' => 'aktif'],
        ]);

        $service = app(UpdateService::class);
        $log = $service->install($zip);
        $this->assertSame('success', $log->status, (string) $log->error_message);
        $this->assertTrue(Schema::hasTable('update_probe'));

        $rolledBack = $service->rollback($log->fresh());

        $this->assertSame('rolled_back', $rolledBack->status);
        $this->assertSame('lama', file_get_contents(base_path('resources/update-probe/existing.txt')));
        $this->assertFileDoesNotExist(base_path('resources/update-probe/new.txt'));
        $this->assertSame($this->baselineVersion, trim((string) file_get_contents(base_path('VERSION'))));
        $this->assertFalse(Schema::hasTable('update_probe'));
        $this->assertStringNotContainsString('UPDATE_TEST_FLAG=aktif', (string) file_get_contents(base_path('.env')));
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_deletes_dari_paket_lama_diterapkan_dan_dipulihkan_saat_rollback(): void
    {
        File::ensureDirectoryExists(base_path('resources/update-probe'));
        file_put_contents(base_path('resources/update-probe/old.txt'), 'lama');

        $zip = $this->buildPackage([
            'VERSION' => "1.1.0\n",
            'resources/update-probe/new.txt' => 'baru',
        ], [
            'deletes' => ['resources/update-probe/old.txt'],
        ]);

        $service = app(UpdateService::class);
        $log = $service->install($zip);

        $this->assertSame('success', $log->status, (string) $log->error_message);
        $this->assertFileDoesNotExist(base_path('resources/update-probe/old.txt'));
        $this->assertSame('baru', file_get_contents(base_path('resources/update-probe/new.txt')));

        $rolledBack = $service->rollback($log->fresh());

        $this->assertSame('rolled_back', $rolledBack->status);
        $this->assertSame('lama', file_get_contents(base_path('resources/update-probe/old.txt')));
        $this->assertFileDoesNotExist(base_path('resources/update-probe/new.txt'));
    }

    public function test_build_update_mendeteksi_berkas_dihapus_dari_paket_sebelumnya(): void
    {
        $keyPath = $this->tmpDir.DIRECTORY_SEPARATOR.'private.pem';
        file_put_contents($keyPath, self::TEST_PRIVATE_KEY);

        $previous = $this->tmpDir.DIRECTORY_SEPARATOR.'previous.zip';
        $zip = new ZipArchive;
        $zip->open($previous, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('manifest.json', (string) json_encode([
            'schema' => 1,
            'version' => '0.9.0',
            'files' => [
                'resources/update-probe/removed.txt' => hash('sha256', 'lama'),
                'app/Http/Controllers/Controller.php' => hash('sha256', 'ada'),
                '../evil.txt' => hash('sha256', 'jahat'),
            ],
        ]));
        $zip->close();

        $output = $this->tmpDir.DIRECTORY_SEPARATOR.'built.zip';
        $this->artisan('siskedo:build-update', [
            '--slim' => true,
            '--key' => $keyPath,
            '--previous' => $previous,
            '--output' => $output,
        ])->assertExitCode(0);

        $built = new ZipArchive;
        $this->assertTrue($built->open($output) === true);
        $manifest = json_decode((string) $built->getFromName('manifest.json'), true);
        $this->assertNotFalse($built->getFromName('signature.txt'));
        $built->close();

        $this->assertContains('resources/update-probe/removed.txt', $manifest['deletes']);
        $this->assertNotContains('app/Http/Controllers/Controller.php', $manifest['deletes']);
        $this->assertNotContains('../evil.txt', $manifest['deletes']);
        $this->assertArrayHasKey('app/Http/Controllers/Controller.php', $manifest['files']);
        $this->assertArrayNotHasKey('vendor/autoload.php', $manifest['files']);
    }

    public function test_unggah_potongan_menyusun_paket_dan_halaman_terlindungi_izin(): void
    {
        $user = User::factory()->create();
        Permission::findOrCreate('update.run', 'web');
        $user->givePermissionTo('update.run');

        $this->actingAs($user);
        $uploadId = (string) Str::uuid();

        $first = $this->postJson(route('settings.update.upload'), [
            'upload_id' => $uploadId,
            'index' => 0,
            'total' => 2,
            'chunk' => UploadedFile::fake()->createWithContent('chunk.part', 'abc'),
        ]);
        $first->assertOk()->assertJson(['complete' => false]);

        $second = $this->postJson(route('settings.update.upload'), [
            'upload_id' => $uploadId,
            'index' => 1,
            'total' => 2,
            'chunk' => UploadedFile::fake()->createWithContent('chunk.part', 'def'),
        ]);
        $second->assertOk()->assertJson(['complete' => true]);

        $zip = $this->tmpDir.DIRECTORY_SEPARATOR.'work'.DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.$uploadId.'.zip';
        $this->assertFileExists($zip);
        $this->assertSame('abcdef', file_get_contents($zip));

        $this->get(route('settings.update'))->assertOk();
        Livewire::test(Update::class)->assertOk();

        $noAccess = User::factory()->create();
        $this->actingAs($noAccess)->get(route('settings.update'))->assertForbidden();
    }

    public function test_potongan_tidak_konsisten_ditolak_dan_unggahan_kedaluwarsa_dibersihkan(): void
    {
        $user = User::factory()->create();
        Permission::findOrCreate('update.run', 'web');
        $user->givePermissionTo('update.run');
        $this->actingAs($user);

        $uploads = $this->tmpDir.DIRECTORY_SEPARATOR.'work'.DIRECTORY_SEPARATOR.'uploads';
        File::ensureDirectoryExists($uploads);
        $staleZip = $uploads.DIRECTORY_SEPARATOR.Str::uuid().'.zip';
        file_put_contents($staleZip, 'lama');
        touch($staleZip, time() - 3 * 86400);
        $staleDir = $uploads.DIRECTORY_SEPARATOR.Str::uuid();
        mkdir($staleDir, 0755, true);
        $stalePart = $staleDir.DIRECTORY_SEPARATOR.'00000.part';
        file_put_contents($stalePart, 'x');
        touch($stalePart, time() - 3 * 86400);
        touch($staleDir, time() - 3 * 86400);
        $freshZip = $uploads.DIRECTORY_SEPARATOR.Str::uuid().'.zip';
        file_put_contents($freshZip, 'baru');

        $uploadId = (string) Str::uuid();
        $this->postJson(route('settings.update.upload'), [
            'upload_id' => $uploadId,
            'index' => 0,
            'total' => 1,
            'chunk' => UploadedFile::fake()->createWithContent('chunk.part', 'abc'),
        ])->assertOk()->assertJson(['complete' => true]);

        $this->assertFileDoesNotExist($staleZip);
        $this->assertDirectoryDoesNotExist($staleDir);
        $this->assertFileExists($freshZip);

        $mismatchId = (string) Str::uuid();
        $this->postJson(route('settings.update.upload'), [
            'upload_id' => $mismatchId,
            'index' => 0,
            'total' => 2,
            'chunk' => UploadedFile::fake()->createWithContent('chunk.part', 'abc'),
        ])->assertOk()->assertJson(['complete' => false]);

        $this->postJson(route('settings.update.upload'), [
            'upload_id' => $mismatchId,
            'index' => 1,
            'total' => 3,
            'chunk' => UploadedFile::fake()->createWithContent('chunk.part', 'def'),
        ])->assertStatus(422);
    }

    private function buildPackage(array $files, array $manifestOverrides = [], ?string $signatureOverride = null): string
    {
        $zipPath = $this->tmpDir.DIRECTORY_SEPARATOR.'pkg_'.uniqid().'.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $hashes = [];
        foreach ($files as $path => $content) {
            $zip->addFromString('payload/'.$path, $content);
            $hashes[$path] = hash('sha256', $content);
        }

        $manifest = array_merge([
            'schema' => 1,
            'version' => '1.1.0',
            'commit' => 'testcommit1234567',
            'created_at' => '2026-12-23T00:00:00+00:00',
            'min_php' => '8.2.0',
            'includes_vendor' => true,
            'composer_lock_sha256' => is_file(base_path('composer.lock')) ? hash_file('sha256', base_path('composer.lock')) : null,
            'files' => $hashes,
            'deletes' => [],
            'migrations' => array_values(array_filter(
                array_keys($files),
                static fn (string $p): bool => str_starts_with($p, 'database/migrations/'),
            )),
            'env_additions' => [],
        ], $manifestOverrides);

        $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($signatureOverride === null) {
            openssl_sign($json, $signature, self::TEST_PRIVATE_KEY, OPENSSL_ALGO_SHA256);
            $signatureOverride = base64_encode($signature);
        }
        $zip->addFromString('manifest.json', $json);
        $zip->addFromString('signature.txt', $signatureOverride);
        $zip->close();

        return $zipPath;
    }

    private function createTableMigration(): string
    {
        return <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('update_probe', function (Blueprint $table) {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('update_probe');
    }
};
PHP;
    }

    private function failingMigration(): string
    {
        return <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        throw new \RuntimeException('migrasi sengaja gagal');
    }

    public function down(): void
    {
    }
};
PHP;
    }
}
