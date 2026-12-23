<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DokumenVerifikasi;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use App\Models\User;
use App\Services\BukuIndukPdfService;
use App\Services\DocumentVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifikasiDokumenTest extends TestCase
{
    use RefreshDatabase;

    // Kunci uji khusus test (BUKAN kunci produksi).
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

    private DocumentVerificationService $service;

    private SchoolIdentity $sekolah;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'verification.private_key' => base64_encode(self::TEST_PRIVATE_KEY),
            'verification.public_key' => base64_encode(self::TEST_PUBLIC_KEY),
            'verification.public_url' => null,
        ]);

        $this->service = app(DocumentVerificationService::class);

        $this->sekolah = SchoolIdentity::instance();
        $this->sekolah->update([
            'nama_satuan_pendidikan' => 'SD Negeri Kedungrejo',
            'npsn' => '20401111',
            'nama_kepala_sekolah' => 'Kepala Sekolah Dummy',
            'nip_kepala_sekolah' => '197001011990031001',
        ]);
    }

    private function buatSiswa(array $attributes = []): Siswa
    {
        return Siswa::factory()->create(array_merge([
            'nama_lengkap' => 'Siswa Dummy Verifikasi',
            'nisn' => '0012345678',
            'nipd' => '2024001',
        ], $attributes));
    }

    private function terbitkan(Siswa $siswa, User $user, string $pdf = '%PDF-1.4 dummy verifikasi'): DokumenVerifikasi
    {
        $verification = $this->service->issuePending($siswa, $this->sekolah, '2026-12-23', $user->id);

        return $this->service->finalize($verification, $pdf);
    }

    public function test_generate_pdf_membuat_record_verifikasi_dan_qr_url(): void
    {
        Storage::fake('r2');
        Storage::fake('local');

        $user = User::factory()->create();
        $siswa = $this->buatSiswa();

        $riwayat = BukuIndukPdfService::generate($siswa, $this->sekolah, '2026-12-23', $user->id);

        $verification = DokumenVerifikasi::query()->first();
        $this->assertNotNull($verification);
        $this->assertSame(DokumenVerifikasi::STATUS_VALID, $verification->status);
        $this->assertInstanceOf(\App\Models\BukuIndukCetak::class, $riwayat);
        $this->assertStringStartsWith('BI/2026/', (string) $verification->serial);
        $this->assertSame(64, strlen((string) $verification->content_sha256));
        $this->assertSame(64, strlen((string) $verification->pdf_sha256));
        $this->assertNotEmpty($verification->signature);
        $this->assertTrue($this->service->verifySignature($verification));
        $this->assertStringContainsString('/v/'.$verification->token, $this->service->verificationUrl($verification));

        // QR dan PDF tidak boleh membawa NISN lengkap pada snapshot publik.
        $this->assertSame('00••••••78', $verification->snapshot['dokumen']['nisn_masked']);
        $this->assertStringNotContainsString('0012345678', json_encode($this->service->publicData($verification)));

        $pdfPath = 'buku-induk/'.$siswa->uuid.'.pdf';
        $this->assertTrue(Storage::disk('r2')->exists($pdfPath));
        $this->assertSame(hash('sha256', Storage::disk('r2')->get($pdfPath)), $verification->pdf_sha256);
    }

    public function test_halaman_publik_menampilkan_dokumen_sah_tanpa_nisn_lengkap(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa(['nisn' => '0099887766']);
        $verification = $this->terbitkan($siswa, $user);

        $response = $this->get(route('verifikasi.public', ['token' => $verification->token]));

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Dokumen Sah')
            ->assertSee('SD Negeri Kedungrejo')
            ->assertSee('Kepala Sekolah Dummy')
            ->assertSee('00••••••66')
            ->assertDontSee('0099887766')
            ->assertDontSee('SISKEDO');

        $this->assertNotNull($verification->fresh()->last_verified_at);
    }

    public function test_cetak_ulang_menandai_dokumen_lama_superseded(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa();

        $lama = $this->terbitkan($siswa, $user, '%PDF-1.4 versi lama');
        $baru = $this->terbitkan($siswa, $user, '%PDF-1.4 versi baru');

        $lama->refresh();
        $this->assertSame(DokumenVerifikasi::STATUS_SUPERSEDED, $lama->status);
        $this->assertSame($baru->id, $lama->superseded_by_id);
        $this->assertSame(DokumenVerifikasi::STATUS_VALID, $baru->status);

        $this->get(route('verifikasi.public', ['token' => $lama->token]))
            ->assertOk()
            ->assertSee('Sudah Digantikan')
            ->assertSee($baru->serial)
            ->assertSee('Buka verifikasi versi terbaru');

        $this->get(route('verifikasi.public', ['token' => $baru->token]))
            ->assertOk()
            ->assertSee('Dokumen Sah');
    }

    public function test_api_verifikasi_dan_cocokkan_hash_pdf(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa(['nisn' => '1122334455']);
        $verification = $this->terbitkan($siswa, $user, '%PDF-1.4 isi asli');

        $response = $this->getJson('/api/v1/verifikasi/'.$verification->token);

        $response->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('status', 'valid')
            ->assertJsonPath('dokumen.serial', $verification->serial)
            ->assertJsonPath('siswa.nisn_masked', '11••••••55')
            ->assertJsonPath('tanda_tangan.valid', true)
            ->assertJsonMissing(['nisn' => '1122334455']);

        $hash = hash('sha256', '%PDF-1.4 isi asli');
        $this->postJson('/api/v1/verifikasi/'.$verification->token.'/cocokkan', ['pdf_sha256' => $hash])
            ->assertOk()
            ->assertJsonPath('match', true)
            ->assertJsonPath('valid', true);

        $this->postJson('/api/v1/verifikasi/'.$verification->token.'/cocokkan', ['pdf_sha256' => str_repeat('a', 64)])
            ->assertOk()
            ->assertJsonPath('match', false)
            ->assertJsonPath('valid', false);

        $this->postJson('/api/v1/verifikasi/'.$verification->token.'/cocokkan', ['pdf_sha256' => 'bukan-hash'])
            ->assertStatus(422);

        $this->getJson('/api/v1/verifikasi/'.str_repeat('x', 22))
            ->assertNotFound()
            ->assertJsonPath('valid', false)
            ->assertJsonPath('status', 'tidak_ditemukan');
    }

    public function test_data_diubah_setelah_terbit_membuat_tanda_tangan_tidak_valid(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa();
        $verification = $this->terbitkan($siswa, $user);

        $verification->snapshot = array_merge($verification->snapshot, [
            'dokumen' => array_merge($verification->snapshot['dokumen'], ['nama' => 'Nama Diubah']),
        ]);
        $verification->save();

        $this->assertFalse($this->service->verifySignature($verification->fresh()));

        $this->getJson('/api/v1/verifikasi/'.$verification->token)
            ->assertOk()
            ->assertJsonPath('valid', false)
            ->assertJsonPath('tanda_tangan.valid', false);

        $this->get(route('verifikasi.public', ['token' => $verification->token]))
            ->assertOk()
            ->assertSee('Tanda Tangan Tidak Valid');
    }
}
