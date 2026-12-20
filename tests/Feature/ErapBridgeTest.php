<?php

namespace Tests\Feature;

use App\Livewire\Akademik\RaporIndex;
use App\Models\Kelas;
use App\Models\Rapor;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Rapor\ErapBridgeClient;
use App\Services\Rapor\ErapBridgeException;
use App\Services\Rapor\ErapRaporSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ErapBridgeTest extends TestCase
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

    private function pasangBridgeFake(array $items, string $secret = 'secret-test', bool $invalidSignature = false): object
    {
        config()->set('services.erapor_bridge', [
            'url' => 'http://127.0.0.1:8536',
            'client_id' => 'siskedo',
            'client_secret' => $secret,
            'timeout' => 5,
        ]);

        $state = new \stdClass();
        $state->calls = [];

        Http::fake(function (HttpRequest $request) use ($items, $secret, $state, $invalidSignature) {
            $parts = parse_url($request->url());
            $target = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');

            $header = static function (string $name) use ($request): string {
                $value = $request->header($name);

                return trim((string) (is_array($value) ? ($value[0] ?? '') : $value));
            };

            $canonical = implode("\n", [
                $header('X-Client-Id'),
                $request->method(),
                $target,
                $header('X-Timestamp'),
                $header('X-Nonce'),
                hash('sha256', $request->body()),
            ]);
            $expected = hash_hmac('sha256', $canonical, $secret);

            if ($invalidSignature || ! hash_equals($expected, strtolower($header('X-Signature')))) {
                return Http::response(['success' => false, 'error' => ['code' => 'invalid_signature', 'message' => 'Signature tidak cocok.']], 401);
            }

            $state->calls[] = $target;

            if ($target === '/api/v1/semester') {
                return Http::response(['success' => true, 'data' => [[
                    'semester_id' => '20261',
                    'tahun_ajaran_id' => '2026',
                    'tahun_ajaran' => '2026/2027',
                    'nama_semester' => '2026/2027 Ganjil',
                    'semester' => 1,
                    'semester_label' => 'Ganjil',
                    'periode_aktif' => '1',
                ]]], 200);
            }
            if ($target === '/api/v1/semester/20261/versi') {
                return Http::response(['success' => true, 'data' => [
                    'semester_id' => '20261',
                    'counts' => ['siswa' => count($items)],
                    'last_update' => null,
                    'etag' => 'etag-uji',
                ]], 200);
            }
            if (str_starts_with($target, '/api/v1/semester/20261/rapor?')) {
                return Http::response(['success' => true, 'data' => [
                    'items' => array_values($items),
                    'pagination' => ['page' => 1, 'per_page' => 25, 'total' => count($items), 'total_pages' => 1],
                ]], 200);
            }
            if ($target === '/api/v1/health') {
                return Http::response(['success' => true, 'data' => ['status' => 'ok', 'adapter' => 'sd2025']], 200);
            }
            if ($target === '/api/v1/meta') {
                return Http::response(['success' => true, 'data' => ['adapter' => 'sd2025', 'api_version' => 'v1']], 200);
            }

            return Http::response(['success' => false, 'error' => ['code' => 'not_found', 'message' => 'Endpoint tidak ditemukan.']], 404);
        });

        return $state;
    }

    public function test_klien_bridge_menandatangani_request_dan_menolak_signature_salah(): void
    {
        $state = $this->pasangBridgeFake([]);

        $semesters = app(ErapBridgeClient::class)->semesters();
        $this->assertSame('20261', $semesters[0]['semester_id']);
        $this->assertContains('/api/v1/semester', $state->calls);

        // Secret berbeda dari yang dipakai fake server -> server menolak 401.
        config()->set('services.erapor_bridge.client_secret', 'secret-lain');
        try {
            app(ErapBridgeClient::class)->semesters();
            $this->fail('Seharusnya melempar ErapBridgeException.');
        } catch (ErapBridgeException $e) {
            $this->assertStringContainsString('invalid_signature', $e->getMessage());
        }
    }

    public function test_pratinjau_dan_simpan_rapor_dari_bridge(): void
    {
        $this->pasangBridgeFake([$this->itemRapor()]);

        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);
        $siswa = Siswa::factory()->create(['nisn' => '3193070141', 'nama_lengkap' => 'Adevia Nurindah Putri']);
        $user = $this->buatUser();
        $this->actingAs($user);

        $sync = app(ErapRaporSyncService::class);
        $hasil = $sync->pratinjau('20261', $ta->id, 'Ganjil');

        $this->assertCount(1, $hasil['baris']);
        $row = $hasil['baris'][0];
        $this->assertTrue($row['ditemukan']);
        $this->assertFalse($row['nama_beda']);
        $this->assertFalse($row['lewati']);
        $this->assertSame($kelas->id, $row['kelas_id']);
        $this->assertSame($siswa->id, $row['siswa_id']);
        $this->assertCount(2, $row['nilai']);
        $this->assertSame('Mencapai Kompetensi dengan sangat baik.', $row['nilai'][0]['kekuatan']);
        $this->assertSame('Perlu peningkatan dalam hal memahami.', $row['nilai'][0]['perlu_peningkatan']);
        $this->assertSame('Sekolahku Ramah Lingkungan', $row['kokurikuler_nama']);
        $this->assertSame(1, $row['sakit']);
        $this->assertSame(2, $row['izin']);
        $this->assertSame('Wali Dummy', $row['wali_kelas_nama']);

        $simpan = $sync->simpan($hasil['baris'], $ta->id, 'Ganjil', $user->id);
        $this->assertSame(1, $simpan['baru']);
        $this->assertSame(0, $simpan['ditimpa']);

        $rapor = Rapor::query()->with('nilai', 'ekstrakurikuler')->firstOrFail();
        $this->assertSame(Rapor::SUMBER_API, $rapor->sumber);
        $this->assertSame($siswa->id, $rapor->siswa_id);
        $this->assertSame($kelas->id, $rapor->kelas_id);
        $this->assertSame('Ananda rajin belajar.', $rapor->catatan_wali_kelas);
        $this->assertSame('Sekolahku Ramah Lingkungan', $rapor->kokurikuler_nama);
        $this->assertSame('Capaian P5 dummy.', $rapor->kokurikuler_deskripsi);
        $this->assertSame(1, $rapor->sakit);
        $this->assertSame(2, $rapor->izin);
        $this->assertCount(2, $rapor->nilai);
        $this->assertCount(1, $rapor->ekstrakurikuler);

        $bi = $rapor->nilai->firstWhere('nilai', 80.0);
        $this->assertNotNull($bi);
        $this->assertSame('Mencapai Kompetensi dengan baik.', $bi->kekuatan);
        $this->assertNull($bi->perlu_peningkatan);
        $this->assertDatabaseHas('audit_logs', ['event' => 'rapor.erapor.sync']);

        // Sync ulang: rapor yang sama akan ditimpa.
        $hasil2 = $sync->pratinjau('20261', $ta->id, 'Ganjil');
        $this->assertTrue($hasil2['baris'][0]['akan_menimpa']);
        $simpan2 = $sync->simpan($hasil2['baris'], $ta->id, 'Ganjil', $user->id);
        $this->assertSame(0, $simpan2['baru']);
        $this->assertSame(1, $simpan2['ditimpa']);
        $this->assertSame(1, Rapor::query()->count());
    }

    public function test_siswa_tidak_ditemukan_dan_mapel_tak_dikenal_dilewati(): void
    {
        $this->pasangBridgeFake([$this->itemRapor([
            'siswa' => ['nisn' => '9999999999', 'nama' => 'Siswa Fiktif'],
            'nilai' => [[
                'mata_pelajaran_id' => 1,
                'kode_mapel' => 'XYZ',
                'nama_mapel' => 'Mapel Misterius',
                'nilai' => 90,
            ]],
        ])]);

        $ta = $this->buatTahunAjaran();
        Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);

        $sync = app(ErapRaporSyncService::class);
        $hasil = $sync->pratinjau('20261', $ta->id, 'Ganjil');
        $row = $hasil['baris'][0];

        $this->assertFalse($row['ditemukan']);
        $this->assertTrue($row['lewati']);
        $this->assertContains('Mapel Misterius', $row['mapel_tak_dikenal']);
        $this->assertNotEmpty($row['peringatan']);

        $simpan = $sync->simpan($hasil['baris'], $ta->id, 'Ganjil');
        $this->assertSame(0, $simpan['baru']);
        $this->assertSame(1, $simpan['dilewati']);
        $this->assertSame(0, Rapor::query()->count());
    }

    public function test_livewire_tab_erapor_pratinjau_dan_simpan(): void
    {
        $this->pasangBridgeFake([$this->itemRapor()]);

        $admin = $this->buatUser(['rapor.view', 'rapor.import']);
        $this->actingAs($admin);

        $ta = $this->buatTahunAjaran();
        Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);
        Siswa::factory()->create(['nisn' => '3193070141', 'nama_lengkap' => 'Adevia Nurindah Putri']);

        Livewire::test(RaporIndex::class)
            ->call('bukaErap')
            ->assertSet('tab', 'erapor')
            ->assertSee('Tarik Rapor dari e-Rapor')
            ->assertSet('eraporSemesterId', '20261')
            ->set('eraporTahunAjaranId', $ta->id)
            ->set('eraporSemester', 'Ganjil')
            ->call('pratinjauErap')
            ->assertHasNoErrors()
            ->assertSee('Pratinjau Tarik e-Rapor')
            ->call('simpanErap')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('rapor', [
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'Ganjil',
            'sumber' => 'api',
        ]);
    }

    public function test_command_erapor_cek_dan_tarik_dry_run(): void
    {
        $this->pasangBridgeFake([$this->itemRapor()]);
        $this->buatTahunAjaran();
        Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);
        Siswa::factory()->create(['nisn' => '3193070141', 'nama_lengkap' => 'Adevia Nurindah Putri']);

        $this->artisan('erapor:cek')->assertSuccessful();
        $this->artisan('erapor:tarik', ['semester_id' => '20261', '--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, Rapor::query()->count());
    }
}
