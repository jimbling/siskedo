<?php

namespace Tests\Feature;

use App\Livewire\Akademik\RaporIndex;
use App\Models\AuditLog;
use App\Models\ErapInbox;
use App\Models\Kelas;
use App\Models\Rapor;
use App\Models\Settings;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Rapor\ErapBridgeClient;
use App\Services\Rapor\ErapIntegrationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ErapPushInboxTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(array $permissions = ['rapor.view', 'rapor.import']): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    private function buatTahunAjaran(string $nama = '2026/2027', string $semester = 'Ganjil'): TahunAjaran
    {
        return TahunAjaran::create([
            'tahun_ajaran' => $nama,
            'semester_aktif' => $semester,
            'aktif' => true,
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);
    }

    private function siapkanPush(string $clientId = 'siskedo-laptop', string $secret = 'push-secret-uji'): void
    {
        app(ErapIntegrationSettings::class)->simpanPush([
            'enabled' => true,
            'client_id' => $clientId,
            'client_secret' => $secret,
        ]);
    }

    private function itemRapor(array $overrides = []): array
    {
        return array_replace_recursive([
            'semester' => ['semester_id' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 1, 'semester_label' => 'Ganjil'],
            'sekolah' => ['nama' => 'SD Negeri Kedungrejo', 'npsn' => '20403001', 'nm_kepsek' => 'Kepala Dummy', 'nip_kepsek' => '123456'],
            'siswa' => [
                'peserta_didik_id' => 'pd-1',
                'nis' => '1001',
                'nisn' => '3193070141',
                'nama' => 'Adevia Nurindah Putri',
                'jenis_kelamin' => 'P',
            ],
            'kelas' => [
                'anggota_rombel_id' => 'ar-1',
                'rombongan_belajar_id' => 'rb-1',
                'nama_kelas' => 'Kelas 1',
                'tingkat' => 1,
                'fase' => 'A',
                'jenis_rombel' => 1,
                'wali_kelas' => ['ptk_id' => 'ptk-1', 'nama' => 'Wali Dummy', 'nip' => '999'],
            ],
            'nilai' => [
                [
                    'mata_pelajaran_id' => 100011070,
                    'kode_mapel' => 'PAIDBP',
                    'nama_mapel' => 'Pendidikan Agama dan Budi Pekerti',
                    'nilai' => 85.0,
                    'capaian_kompetensi' => 'Mencapai Kompetensi dengan sangat baik.',
                    'kekuatan' => 'Mencapai Kompetensi dengan sangat baik.',
                    'perlu_peningkatan' => 'Perlu peningkatan dalam hal memahami.',
                ],
                [
                    'mata_pelajaran_id' => 300110000,
                    'kode_mapel' => 'BI',
                    'nama_mapel' => 'Bahasa Indonesia',
                    'nilai' => 80.0,
                    'capaian_kompetensi' => 'Mencapai Kompetensi dengan baik.',
                    'kekuatan' => 'Mencapai Kompetensi dengan baik.',
                    'perlu_peningkatan' => null,
                ],
            ],
            'kehadiran' => ['sakit' => 1, 'izin' => 2, 'alpa' => 0, 'tanpa_keterangan' => 0],
            'catatan_wali' => ['catatan_wali_kelas' => 'Ananda rajin belajar.'],
            'ekstrakurikuler' => [['nama' => 'Pramuka', 'nilai' => '3', 'keterangan' => 'Baik']],
            'kokurikuler' => [
                'kelompok' => ['nama_kelompok' => 'Kelas 1'],
                'deskripsi' => 'Capaian P5 dummy.',
                'kegiatan' => [['nama_kegiatan' => 'Memilah sampah', 'nama_tema' => 'Sekolahku Ramah Lingkungan']],
            ],
            'tanggal_rapor' => ['tanggal' => '2026-12-18'],
            'pdf' => null,
        ], $overrides);
    }

    /** @param array<string, mixed> $payload */
    private function payloadPush(array $items, string $mode = 'queue', string $semesterId = '20261'): array
    {
        return [
            'mode' => $mode,
            'semester_id' => $semesterId,
            'semester' => [
                'semester_id' => $semesterId,
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'semester_label' => 'Ganjil',
            ],
            'items' => array_values($items),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $override
     * @return array{0: string, 1: array<string, string>}
     */
    private function signedRequest(array $payload, array $override = []): array
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $clientId = (string) ($override['client_id'] ?? 'siskedo-laptop');
        $secret = (string) ($override['secret'] ?? 'push-secret-uji');
        $timestamp = (string) ($override['timestamp'] ?? time());
        $nonce = (string) ($override['nonce'] ?? bin2hex(random_bytes(16)));
        $target = (string) ($override['target'] ?? '/api/erapor/ingest');

        $canonical = implode("\n", [$clientId, 'POST', $target, $timestamp, $nonce, hash('sha256', $body)]);
        $signature = (string) ($override['signature'] ?? hash_hmac('sha256', $canonical, $secret));

        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CLIENT_ID' => $clientId,
            'HTTP_X_TIMESTAMP' => $timestamp,
            'HTTP_X_NONCE' => $nonce,
            'HTTP_X_SIGNATURE' => $signature,
            'HTTP_X_REQUEST_ID' => (string) ($override['request_id'] ?? 'uji-'.bin2hex(random_bytes(4))),
        ];

        return [$body, $server];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $override
     */
    private function kirimPush(array $payload, array $override = []): TestResponse
    {
        [$body, $server] = $this->signedRequest($payload, $override);

        return $this->call('POST', '/api/erapor/ingest', [], [], [], $server, $body);
    }

    public function test_ingest_menolak_tanpa_hmac_valid_dan_mencegah_replay(): void
    {
        $this->buatTahunAjaran();
        $this->siapkanPush();

        // Tanpa header autentikasi.
        $this->postJson('/api/erapor/ingest', ['mode' => 'ping'])
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'missing_auth');

        // Signature salah.
        $this->kirimPush(['mode' => 'ping'], ['secret' => 'secret-salah'])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'invalid_signature');

        // Timestamp kedaluwarsa.
        $this->kirimPush(['mode' => 'ping'], ['timestamp' => time() - 1000])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'timestamp_expired');

        // Client ID salah.
        $this->kirimPush(['mode' => 'ping'], ['client_id' => 'klien-lain'])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'invalid_client');

        // Ping valid.
        $this->kirimPush(['mode' => 'ping'], ['request_id' => 'req-ping-1'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('request_id', 'req-ping-1');

        // Replay nonce yang sama ditolak.
        $nonce = bin2hex(random_bytes(8));
        $this->kirimPush(['mode' => 'ping'], ['nonce' => $nonce])->assertOk();
        $this->kirimPush(['mode' => 'ping'], ['nonce' => $nonce])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'replay_nonce');
    }

    public function test_ingest_menolak_saat_belum_dikonfigurasi_atau_dinonaktifkan(): void
    {
        $this->buatTahunAjaran();

        // Fallback .env kosong -> 503.
        config()->set('services.erapor_push', ['enabled' => true, 'client_id' => '', 'client_secret' => '']);
        $this->kirimPush(['mode' => 'ping'])
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'push_not_configured');

        // Dinonaktifkan admin -> 403.
        app(ErapIntegrationSettings::class)->simpanPush([
            'enabled' => false,
            'client_id' => 'siskedo-laptop',
            'client_secret' => 'push-secret-uji',
        ]);
        $this->kirimPush(['mode' => 'ping'])
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'push_disabled');
    }

    public function test_preview_dan_antrean_push_idempoten(): void
    {
        $ta = $this->buatTahunAjaran();
        Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);
        $siswa = Siswa::factory()->create(['nisn' => '3193070141', 'nama_lengkap' => 'Adevia Nurindah Putri']);
        $this->siapkanPush();

        $payload = $this->payloadPush([$this->itemRapor()]);

        // Preview tidak menyimpan apa pun.
        $preview = $this->kirimPush(array_merge($payload, ['mode' => 'preview']));
        $preview->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.mode', 'preview')
            ->assertJsonPath('data.target.tahun_ajaran_id', $ta->id)
            ->assertJsonPath('data.target.semester', 'Ganjil')
            ->assertJsonPath('data.ringkasan.siap', 1)
            ->assertJsonPath('data.ringkasan.akan_menimpa', 0);
        $this->assertSame(0, ErapInbox::query()->count());

        // Mode antrean menyimpan pending.
        $queue = $this->kirimPush($payload);
        $queue->assertOk()
            ->assertJsonPath('data.mode', 'queue')
            ->assertJsonPath('data.status', ErapInbox::STATUS_PENDING)
            ->assertJsonPath('data.duplikat', false)
            ->assertJsonPath('data.jumlah_siswa', 1)
            ->assertJsonPath('data.ringkasan.siap', 1);

        $inboxUuid = (string) $queue->json('data.inbox_id');
        $inbox = ErapInbox::query()->where('uuid', $inboxUuid)->firstOrFail();
        $this->assertSame('20261', $inbox->semester_id);
        $this->assertSame($ta->id, $inbox->tahun_ajaran_id);
        $this->assertSame('Ganjil', $inbox->semester);
        $this->assertSame('siskedo-laptop', $inbox->client_id);
        $this->assertCount(1, $inbox->items());
        $this->assertNotNull($inbox->diterima_pada);
        $this->assertNotNull($siswa->id);

        // Kiriman identik saat masih pending -> idempoten (tidak digandakan).
        $ulang = $this->kirimPush($payload);
        $ulang->assertOk()
            ->assertJsonPath('data.inbox_id', $inboxUuid)
            ->assertJsonPath('data.duplikat', true);
        $this->assertSame(1, ErapInbox::query()->count());

        // Payload tidak valid (body tetap ditandatangani dengan benar).
        $bodyRusak = '{bukan json';
        $nonceRusak = bin2hex(random_bytes(16));
        $tsRusak = (string) time();
        $kanonikRusak = implode("\n", ['siskedo-laptop', 'POST', '/api/erapor/ingest', $tsRusak, $nonceRusak, hash('sha256', $bodyRusak)]);
        $this->call('POST', '/api/erapor/ingest', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CLIENT_ID' => 'siskedo-laptop',
            'HTTP_X_TIMESTAMP' => $tsRusak,
            'HTTP_X_NONCE' => $nonceRusak,
            'HTTP_X_SIGNATURE' => hash_hmac('sha256', $kanonikRusak, 'push-secret-uji'),
        ], $bodyRusak)
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'invalid_json');

        $this->kirimPush(['mode' => 'mode-aneh'])->assertStatus(422)->assertJsonPath('error.code', 'invalid_mode');
        $this->kirimPush(['mode' => 'queue', 'semester_id' => '20261', 'items' => []])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'invalid_payload');
    }

    public function test_tab_koneksi_menyimpan_kredensial_terenkripsi_dan_uji_koneksi(): void
    {
        // Non-manage tidak boleh membuka tab koneksi.
        $tanpaManage = $this->buatUser(['rapor.view']);
        $this->actingAs($tanpaManage);
        Livewire::test(RaporIndex::class)->call('bukaKoneksi')->assertForbidden();

        // Fallback .env sebagai pembanding.
        config()->set('services.erapor_bridge', [
            'url' => 'http://127.0.0.1:9999',
            'client_id' => 'env-id',
            'client_secret' => 'env-secret',
            'timeout' => 5,
            'access_client_id' => '',
            'access_client_secret' => '',
        ]);

        $admin = $this->buatUser(['rapor.view', 'rapor.import', 'rapor.manage']);
        $this->actingAs($admin);

        Http::fake([
            '*/api/v1/health' => Http::response(['success' => true, 'data' => ['status' => 'ok', 'adapter' => 'sd2025', 'api_version' => 'v1']], 200),
            '*/api/v1/meta' => Http::response(['success' => true, 'data' => ['adapter' => 'sd2025', 'api_version' => 'v1']], 200),
            '*/api/v1/semester' => Http::response(['success' => true, 'data' => [['semester_id' => '20261']]], 200),
        ]);

        $komponen = Livewire::test(RaporIndex::class)
            ->call('bukaKoneksi')
            ->assertSet('tab', 'koneksi')
            ->assertSet('koneksiPullUrl', 'http://127.0.0.1:9999')
            ->assertSet('koneksiPullClientId', 'env-id')
            ->assertSet('koneksiPullSecret', '')
            ->set('koneksiPullUrl', 'https://bridge.contoh.test')
            ->set('koneksiPullClientId', 'siskedo')
            ->set('koneksiPullSecret', 'pull-secret-baru')
            ->set('koneksiPullTimeout', '15')
            ->call('simpanKoneksiPull')
            ->assertHasNoErrors()
            ->assertSet('koneksiPullSecret', '')
            ->assertSet('koneksiPullUrl', 'https://bridge.contoh.test')
            ->assertSet('koneksiPullInfo.client_secret_terisi', true);

        // Secret tersimpan terenkripsi dan tidak bocor di properti publik.
        $tersimpan = (string) Settings::get(ErapIntegrationSettings::K_PULL_CLIENT_SECRET);
        $this->assertNotSame('', $tersimpan);
        $this->assertNotSame('pull-secret-baru', $tersimpan);
        $this->assertSame('pull-secret-baru', Crypt::decryptString($tersimpan));

        $settings = app(ErapIntegrationSettings::class);
        $this->assertSame('https://bridge.contoh.test', $settings->pull()['url']);
        $this->assertSame('pull-secret-baru', $settings->pull()['client_secret']);
        $this->assertSame('https://bridge.contoh.test', (new ErapBridgeClient)->baseUrl());

        // Audit hanya nama field, tanpa nilai rahasia.
        $audit = AuditLog::query()->where('event', ErapIntegrationSettings::AUDIT_EVENT)->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('pull-secret-baru', json_encode($audit->new_values));
        $this->assertContains('pull.client_secret', (array) ($audit->new_values['field'] ?? []));

        // Uji koneksi memakai nilai formulir.
        $komponen->call('ujiKoneksi')
            ->assertSet('koneksiPullUji.ok', true)
            ->assertSet('koneksiPullUji.adapter', 'sd2025')
            ->assertSet('koneksiPullUji.jumlah_semester', 1)
            ->assertSee('Terhubung ke Bridge e-Rapor.');

        // Push: buat secret acak (tampil sekali), lalu nonaktifkan.
        $komponen->set('koneksiPushClientId', 'siskedo-laptop')
            ->call('buatSecretPush')
            ->assertHasNoErrors()
            ->assertSee('Secret push baru');

        $secretBaru = (string) $komponen->get('pushSecretBaru');
        $this->assertSame(64, strlen($secretBaru));
        $this->assertSame($secretBaru, $settings->push()['client_secret']);
        $this->assertSame('siskedo-laptop', $settings->push()['client_id']);
        $this->assertTrue($settings->push()['enabled']);
        $this->assertNotSame($secretBaru, (string) Settings::get(ErapIntegrationSettings::K_PUSH_CLIENT_SECRET));

        $auditPush = AuditLog::query()->where('event', ErapIntegrationSettings::AUDIT_EVENT)->latest('id')->firstOrFail();
        $this->assertStringNotContainsString($secretBaru, json_encode($auditPush->new_values));

        $komponen->set('koneksiPushEnabled', false)
            ->call('simpanKoneksiPush')
            ->assertHasNoErrors()
            ->assertSet('koneksiPushInfo.enabled', false);
        $this->assertFalse($settings->push()['enabled']);
    }

    public function test_antrean_push_ditinjau_lalu_disimpan_atau_ditolak(): void
    {
        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);
        $siswa = Siswa::factory()->create(['nisn' => '3193070141', 'nama_lengkap' => 'Adevia Nurindah Putri']);
        $this->siapkanPush();

        $admin = $this->buatUser(['rapor.view', 'rapor.import']);
        $this->actingAs($admin);

        // Bridge tidak dipakai pada alur antrean; fake agar bukaErap tidak menunggu jaringan.
        Http::fake(['*' => Http::response(['success' => false, 'error' => ['code' => 'unauthorized', 'message' => 'Tidak dipakai di tes ini.']], 401)]);

        $payload = $this->payloadPush([$this->itemRapor()]);
        $queue = $this->kirimPush($payload)->assertOk();
        $inboxUuid = (string) $queue->json('data.inbox_id');

        $komponen = Livewire::test(RaporIndex::class)
            ->call('bukaErap')
            ->assertSet('tab', 'erapor')
            ->assertSee('Antrean dari Laptop')
            ->call('tinjauInbox', $inboxUuid)
            ->assertSet('eraporInboxAktif', $inboxUuid)
            ->assertSet('eraporTahunAjaranId', $ta->id)
            ->assertSet('eraporSemester', 'Ganjil')
            ->assertSee('Tinjau Antrean dari Laptop')
            ->assertSee('Pratinjau Antrean e-Rapor');

        $baris = (array) $komponen->get('eraporPratinjau');
        $this->assertCount(1, $baris);
        $this->assertTrue($baris[0]['ditemukan']);
        $this->assertSame($siswa->id, $baris[0]['siswa_id']);
        $this->assertSame($kelas->id, $baris[0]['kelas_id']);
        $this->assertFalse($baris[0]['akan_menimpa']);
        $this->assertCount(2, $baris[0]['nilai']);

        $komponen->call('simpanErap')->assertHasNoErrors();

        $inbox = ErapInbox::query()->where('uuid', $inboxUuid)->firstOrFail();
        $this->assertSame(ErapInbox::STATUS_COMMITTED, $inbox->status);
        $this->assertSame($admin->id, $inbox->diproses_oleh);
        $this->assertSame(1, $inbox->hasil['baru']);
        $this->assertSame(0, $inbox->hasil['ditimpa']);
        $this->assertSame(0, $inbox->hasil['dilewati']);
        $this->assertSame(0, $inbox->hasil['arsip']['jumlah_arsip']);

        $rapor = Rapor::query()->with('nilai')->firstOrFail();
        $this->assertSame(Rapor::SUMBER_API, $rapor->sumber);
        $this->assertSame($siswa->id, $rapor->siswa_id);
        $this->assertSame($ta->id, $rapor->tahun_ajaran_id);
        $this->assertSame('Ganjil', $rapor->semester);
        $this->assertSame('Ananda rajin belajar.', $rapor->catatan_wali_kelas);
        $this->assertCount(2, $rapor->nilai);

        $this->assertDatabaseHas('audit_logs', ['event' => 'rapor.erapor.sync']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'rapor.erapor.inbox']);

        // Kirim ulang setelah commit -> antrean pending baru; lalu tolak.
        $queue2 = $this->kirimPush($payload)->assertOk()
            ->assertJsonPath('data.duplikat', false);
        $inboxUuid2 = (string) $queue2->json('data.inbox_id');
        $this->assertNotSame($inboxUuid, $inboxUuid2);

        Livewire::test(RaporIndex::class)
            ->call('bukaErap')
            ->call('tinjauInbox', $inboxUuid2)
            ->assertSet('eraporInboxAktif', $inboxUuid2)
            ->call('tolakInbox', $inboxUuid2)
            ->assertSet('eraporInboxAktif', null);

        $inbox2 = ErapInbox::query()->where('uuid', $inboxUuid2)->firstOrFail();
        $this->assertSame(ErapInbox::STATUS_REJECTED, $inbox2->status);
        $this->assertSame(1, Rapor::query()->count());
    }

    public function test_modal_tolak_antrean_menampilkan_ringkasan_dan_menyimpan_catatan(): void
    {
        $this->buatTahunAjaran();
        Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);
        Siswa::factory()->create(['nisn' => '3193070141', 'nama_lengkap' => 'Siswa Dummy']);
        $this->siapkanPush();

        $admin = $this->buatUser(['rapor.view', 'rapor.import']);
        $this->actingAs($admin);

        Http::fake(['*' => Http::response(['success' => false, 'error' => ['code' => 'unauthorized', 'message' => 'Tidak dipakai.']], 401)]);

        $queue = $this->kirimPush($this->payloadPush([$this->itemRapor()]))->assertOk();
        $inboxUuid = (string) $queue->json('data.inbox_id');

        $komponen = Livewire::test(RaporIndex::class)
            ->call('bukaErap')
            ->assertDontSee('wire:confirm', false)
            ->call('bukaTolakInbox', $inboxUuid)
            ->assertSet('tolakInboxUuid', $inboxUuid)
            ->assertSet('tolakInboxInfo.semester_id', '20261')
            ->assertSet('tolakInboxInfo.jumlah_siswa', 1)
            ->assertSet('tolakInboxInfo.pdf', 0)
            ->set('tolakCatatan', 'Data belum final, mohon diperbaiki.')
            ->call('tolakInbox', $inboxUuid)
            ->assertSet('tolakInboxUuid', null)
            ->assertSet('tolakCatatan', '')
            ->assertSet('tolakInboxInfo', []);

        $inbox = ErapInbox::query()->where('uuid', $inboxUuid)->firstOrFail();
        $this->assertSame(ErapInbox::STATUS_REJECTED, $inbox->status);
        $this->assertSame('Data belum final, mohon diperbaiki.', $inbox->catatan);
        $komponen->assertSee('Tolak Antrean e-Rapor?');
    }
}
