<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ErapInbox;
use App\Models\ErapPdfStaging;
use App\Models\Kelas;
use App\Models\Rapor;
use App\Models\RaporArsip;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Rapor\ErapInboxService;
use App\Services\Rapor\ErapIntegrationSettings;
use App\Services\Rapor\ErapRaporSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Mpdf\Mpdf;
use Tests\TestCase;

class ErapRaporPdfTest extends TestCase
{
    use RefreshDatabase;

    private static ?string $pdfSatuHalaman = null;

    private function pdfDummy(): string
    {
        if (self::$pdfSatuHalaman === null) {
            $dir = storage_path('framework/cache/mpdf-test');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $mpdf = new Mpdf(['tempDir' => $dir]);
            $mpdf->WriteHTML('<p>Halaman rapor dummy untuk pengujian.</p>');
            self::$pdfSatuHalaman = $mpdf->Output('', 'S');
        }

        return self::$pdfSatuHalaman;
    }

    private function buatTahunAjaran(): TahunAjaran
    {
        return TahunAjaran::create([
            'tahun_ajaran' => '2026/2027',
            'semester_aktif' => 'Ganjil',
            'aktif' => true,
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);
    }

    private function buatSiswa(string $nisn, string $nama): Siswa
    {
        return Siswa::factory()->create(['nisn' => $nisn, 'nama_lengkap' => $nama]);
    }

    private function itemRapor(string $nisn, string $nama, array $overrides = []): array
    {
        return array_replace_recursive([
            'semester' => ['semester_id' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 1, 'semester_label' => 'Ganjil'],
            'sekolah' => ['nama' => 'SD Negeri Kedungrejo', 'npsn' => '20403001', 'nm_kepsek' => 'Kepala Dummy', 'nip_kepsek' => '123456'],
            'siswa' => [
                'peserta_didik_id' => 'pd-'.$nisn,
                'nis' => '1001',
                'nisn' => $nisn,
                'nama' => $nama,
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
            'nilai' => [[
                'mata_pelajaran_id' => 100011070,
                'kode_mapel' => 'PAIDBP',
                'nama_mapel' => 'Pendidikan Agama dan Budi Pekerti',
                'nilai' => 85.0,
                'capaian_kompetensi' => 'Mencapai Kompetensi dengan sangat baik.',
                'kekuatan' => 'Mencapai Kompetensi dengan sangat baik.',
                'perlu_peningkatan' => null,
            ]],
            'kehadiran' => ['sakit' => 1, 'izin' => 0, 'alpa' => 0, 'tanpa_keterangan' => 0],
            'catatan_wali' => ['catatan_wali_kelas' => 'Ananda rajin belajar.'],
            'ekstrakurikuler' => [],
            'kokurikuler' => ['kelompok' => ['nama_kelompok' => 'Kelas 1'], 'deskripsi' => 'Capaian P5 dummy.', 'kegiatan' => []],
            'tanggal_rapor' => ['tanggal' => '2026-12-18'],
            'pdf' => ['url' => 'pdf/20261/R_Kelas1/Rapor_KM_20261_'.$nisn.'-1.pdf', 'publish' => '1'],
        ], $overrides);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function pasangBridgeFake(array $items, ?callable $pdfHandler = null): object
    {
        config()->set('services.erapor_bridge', [
            'url' => 'http://127.0.0.1:8536',
            'client_id' => 'siskedo',
            'client_secret' => 'secret-test',
            'timeout' => 5,
            'access_client_id' => '',
            'access_client_secret' => '',
        ]);

        $state = new \stdClass;
        $state->pdfCalls = 0;

        Http::fake(function (HttpRequest $request) use ($items, $state, $pdfHandler) {
            $parts = parse_url($request->url());
            $path = (string) ($parts['path'] ?? '/');
            parse_str((string) ($parts['query'] ?? ''), $query);

            if ($path === '/api/v1/semester') {
                return Http::response(['success' => true, 'data' => [[
                    'semester_id' => '20261',
                    'tahun_ajaran' => '2026/2027',
                    'semester' => 1,
                    'semester_label' => 'Ganjil',
                    'nama_semester' => '2026/2027 Ganjil',
                    'periode_aktif' => '1',
                ]]], 200);
            }
            if ($path === '/api/v1/semester/20261/versi') {
                return Http::response(['success' => true, 'data' => [
                    'semester_id' => '20261',
                    'counts' => ['siswa' => count($items)],
                ]], 200);
            }
            if ($path === '/api/v1/semester/20261/rapor') {
                return Http::response(['success' => true, 'data' => [
                    'items' => array_values($items),
                    'pagination' => ['page' => 1, 'per_page' => 25, 'total' => count($items), 'total_pages' => 1],
                ]], 200);
            }
            if ($path === '/api/v1/semester/20261/pdf') {
                $state->pdfCalls++;
                if ($pdfHandler !== null) {
                    return $pdfHandler($query);
                }
                $pdf = $this->pdfDummy();
                $nisns = array_filter(explode(',', (string) ($query['nisn'] ?? '')));
                $dataItems = [];
                foreach ($nisns as $nisn) {
                    $dataItems[] = [
                        'nisn' => $nisn,
                        'nama_file' => 'Rapor_KM_20261_'.$nisn.'-1.pdf',
                        'ukuran_bytes' => strlen($pdf),
                        'content_base64' => base64_encode($pdf),
                    ];
                }

                return Http::response(['success' => true, 'data' => [
                    'semester_id' => '20261',
                    'items' => $dataItems,
                    'tidak_ada' => [],
                    'pdf_dir_terkonfigurasi' => true,
                ]], 200);
            }

            return Http::response(['success' => false, 'error' => ['code' => 'not_found', 'message' => 'Endpoint tidak ditemukan.']], 404);
        });

        return $state;
    }

    private function siapkanPush(): void
    {
        app(ErapIntegrationSettings::class)->simpanPush([
            'enabled' => true,
            'client_id' => 'siskedo-laptop',
            'client_secret' => 'push-secret-uji',
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: array<string, string>, 2: string}
     */
    private function signedJson(array $payload, string $target = '/api/erapor/ingest'): array
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $headers = $this->signedHeaders('POST', $target, $body, 'application/json');

        return [$body, $headers, $target];
    }

    /** @return array<string, string> */
    private function signedHeaders(string $method, string $target, string $body, string $contentType): array
    {
        $clientId = 'siskedo-laptop';
        $secret = 'push-secret-uji';
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $canonical = implode("\n", [$clientId, $method, $target, $timestamp, $nonce, hash('sha256', $body)]);

        return [
            'CONTENT_TYPE' => $contentType,
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CLIENT_ID' => $clientId,
            'HTTP_X_TIMESTAMP' => $timestamp,
            'HTTP_X_NONCE' => $nonce,
            'HTTP_X_SIGNATURE' => hash_hmac('sha256', $canonical, $secret),
            'HTTP_X_REQUEST_ID' => 'uji-'.bin2hex(random_bytes(4)),
        ];
    }

    /** @param array<string, mixed> $payload */
    private function kirimJson(array $payload): TestResponse
    {
        [$body, $server] = $this->signedJson($payload);

        return $this->call('POST', '/api/erapor/ingest', [], [], [], $server, $body);
    }

    private function kirimPdf(string $inboxUuid, string $nisn, string $body, string $filename = 'rapor.pdf'): TestResponse
    {
        $target = '/api/erapor/pdf?inbox_id='.rawurlencode($inboxUuid).'&nisn='.rawurlencode($nisn);
        $server = $this->signedHeaders('POST', $target, $body, 'application/pdf');
        $server['HTTP_X_PDF_FILENAME'] = $filename;

        return $this->call('POST', $target, [], [], [], $server, $body);
    }

    public function test_tarik_bridge_mengarsipkan_pdf_per_kelas_dan_memperbarui_arsip(): void
    {
        Storage::fake('local');
        $this->pasangBridgeFake([
            $this->itemRapor('3193070141', 'Siswa Dummy Satu'),
            $this->itemRapor('3193070142', 'Siswa Dummy Dua'),
        ]);

        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);
        $this->buatSiswa('3193070141', 'Siswa Dummy Satu');
        $this->buatSiswa('3193070142', 'Siswa Dummy Dua');
        $user = User::factory()->create();

        $sync = app(ErapRaporSyncService::class);
        $pratinjau = $sync->pratinjau('20261', $ta->id, 'Ganjil');

        $this->assertCount(2, $pratinjau['baris']);
        $this->assertTrue($pratinjau['baris'][0]['pdf_tersedia']);
        $this->assertSame('20261', $pratinjau['baris'][0]['erapor_semester_id']);

        $hasil = $sync->simpan($pratinjau['baris'], $ta->id, 'Ganjil', $user->id, '20261');

        $this->assertSame(2, $hasil['baru']);
        $this->assertSame(1, $hasil['arsip']['jumlah_arsip']);
        $this->assertSame(2, $hasil['arsip']['jumlah_siswa']);
        $this->assertSame(0, $hasil['arsip']['tidak_tersedia']);

        $arsip = RaporArsip::query()->firstOrFail();
        $this->assertSame('erapor', $arsip->sumber);
        $this->assertSame($kelas->id, $arsip->kelas_id);
        $this->assertSame($ta->id, $arsip->tahun_ajaran_id);
        $this->assertSame('Ganjil', $arsip->semester);
        $this->assertSame(2, $arsip->jumlah_siswa);
        Storage::disk('local')->assertExists($arsip->path);
        $bytes = Storage::disk('local')->get($arsip->path);
        $this->assertStringStartsWith('%PDF-', $bytes);

        $cek = new Mpdf(['tempDir' => storage_path('framework/cache/mpdf-test')]);
        $this->assertSame(2, $cek->setSourceFile(Storage::disk('local')->path($arsip->path)));
        unset($cek);
        gc_collect_cycles();

        // Sync ulang: arsip yang sama diperbarui, tidak membuat baris ganda.
        $pratinjau2 = $sync->pratinjau('20261', $ta->id, 'Ganjil');
        $hasil2 = $sync->simpan($pratinjau2['baris'], $ta->id, 'Ganjil', $user->id, '20261');
        $this->assertSame(2, $hasil2['ditimpa']);
        $this->assertSame(1, $hasil2['arsip']['jumlah_arsip']);
        $this->assertSame(1, RaporArsip::query()->count());
        $this->assertSame(2, Rapor::query()->count());
    }

    public function test_gagal_ambil_pdf_tidak_menggagalkan_simpan_data_rapor(): void
    {
        Storage::fake('local');
        $this->pasangBridgeFake(
            [$this->itemRapor('3193070141', 'Siswa Dummy Satu')],
            fn (): Response => Http::response([
                'success' => false,
                'error' => ['code' => 'not_found', 'message' => 'Endpoint PDF belum ada.'],
            ], 404)
        );

        $ta = $this->buatTahunAjaran();
        Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);
        $this->buatSiswa('3193070141', 'Siswa Dummy Satu');
        $user = User::factory()->create();

        $sync = app(ErapRaporSyncService::class);
        $pratinjau = $sync->pratinjau('20261', $ta->id, 'Ganjil');
        $hasil = $sync->simpan($pratinjau['baris'], $ta->id, 'Ganjil', $user->id, '20261');

        $this->assertSame(1, $hasil['baru']);
        $this->assertSame(0, $hasil['arsip']['jumlah_arsip']);
        $this->assertNotEmpty($hasil['arsip']['pesan']);
        $this->assertSame(1, Rapor::query()->count());
        $this->assertSame(0, RaporArsip::query()->count());
    }

    public function test_push_mengunggah_pdf_staging_lalu_commit_mengarsipkan_dan_menolak_antrean_bersih(): void
    {
        Storage::fake('local');
        $this->siapkanPush();

        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);
        $this->buatSiswa('3193070141', 'Siswa Dummy Satu');
        $admin = User::factory()->create();

        $payload = [
            'mode' => 'queue',
            'semester_id' => '20261',
            'semester' => ['semester_id' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 1, 'semester_label' => 'Ganjil'],
            'items' => [$this->itemRapor('3193070141', 'Siswa Dummy Satu')],
        ];

        $queue = $this->kirimJson($payload);
        $queue->assertOk()->assertJsonPath('success', true);
        $inboxUuid = (string) $queue->json('data.inbox_id');

        $pdf = $this->pdfDummy();
        $upload = $this->kirimPdf($inboxUuid, '3193070141', $pdf, 'Rapor_3193070141.pdf');
        $upload->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nisn', '3193070141')
            ->assertJsonPath('data.pdf_staging_total', 1);

        $staging = ErapPdfStaging::query()->firstOrFail();
        $this->assertSame($inboxUuid, $staging->inbox_uuid);
        Storage::disk('local')->assertExists($staging->path);

        // Validasi endpoint unggah PDF.
        $this->kirimPdf($inboxUuid, '3193070142', $pdf)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'nisn_not_in_inbox');
        $this->kirimPdf('00000000-0000-0000-0000-000000000000', '3193070141', $pdf)
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'inbox_not_found');
        $this->kirimPdf($inboxUuid, '3193070141', 'bukan pdf')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'invalid_pdf');

        $tanpaAuth = $this->call('POST', '/api/erapor/pdf?inbox_id='.$inboxUuid.'&nisn=3193070141', [], [], [], [
            'CONTENT_TYPE' => 'application/pdf',
            'HTTP_ACCEPT' => 'application/json',
        ], $pdf);
        $tanpaAuth->assertStatus(401)->assertJsonPath('error.code', 'missing_auth');

        // Commit antrean -> PDF digabung per kelas ke arsip, staging dibersihkan.
        $inbox = ErapInbox::query()->where('uuid', $inboxUuid)->firstOrFail();
        $service = app(ErapInboxService::class);
        $pratinjau = $service->pratinjau($inbox, $ta->id, 'Ganjil');
        $hasil = $service->commit($inbox, $pratinjau['baris'], $ta->id, 'Ganjil', $admin->id);

        $this->assertSame(1, $hasil['baru']);
        $this->assertSame(1, $hasil['arsip']['jumlah_arsip']);
        $this->assertSame(1, $hasil['arsip']['jumlah_siswa']);

        $arsip = RaporArsip::query()->firstOrFail();
        $this->assertSame('erapor', $arsip->sumber);
        $this->assertSame($kelas->id, $arsip->kelas_id);
        $this->assertSame(1, $arsip->jumlah_siswa);
        Storage::disk('local')->assertExists($arsip->path);
        Storage::disk('local')->assertMissing($staging->path);
        $this->assertSame(0, ErapPdfStaging::query()->count());
        $this->assertSame(ErapInbox::STATUS_COMMITTED, $inbox->fresh()->status);

        // Antrean baru lalu ditolak -> staging PDF ikut dibersihkan.
        $queue2 = $this->kirimJson($payload);
        $queue2->assertOk();
        $inbox2Uuid = (string) $queue2->json('data.inbox_id');
        $upload2 = $this->kirimPdf($inbox2Uuid, '3193070141', $pdf);
        $upload2->assertOk();
        $staging2 = ErapPdfStaging::query()->firstOrFail();

        $inbox2 = ErapInbox::query()->where('uuid', $inbox2Uuid)->firstOrFail();
        $service->tolak($inbox2, $admin->id);

        $this->assertSame(ErapInbox::STATUS_REJECTED, $inbox2->fresh()->status);
        $this->assertSame(0, ErapPdfStaging::query()->count());
        Storage::disk('local')->assertMissing($staging2->path);
        $this->assertSame(1, Rapor::query()->count());
    }
}
