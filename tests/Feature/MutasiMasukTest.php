<?php

namespace Tests\Feature;

use App\Livewire\Akademik\MutasiMasukForm;
use App\Livewire\Akademik\MutasiMasukIndex;
use App\Livewire\Akademik\MutasiMasukShow;
use App\Models\Agama;
use App\Models\AuditLog;
use App\Models\MutasiMasuk;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Import\SiswaImportService;
use App\Services\MutasiMasukService;
use App\Services\MutasiMasukSuratService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MutasiMasukTest extends TestCase
{
    use RefreshDatabase;

    private function buatTahunAjaran(string $nama = '2026/2027', bool $aktif = true): TahunAjaran
    {
        return TahunAjaran::create([
            'tahun_ajaran' => $nama,
            'semester_aktif' => 'Ganjil',
            'aktif' => $aktif,
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);
    }

    private function buatUserDenganIzin(array $permissions = ['mutasi_masuk.view', 'mutasi_masuk.manage']): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    private function dataMutasi(array $override = []): array
    {
        $ta = TahunAjaran::query()->first() ?? $this->buatTahunAjaran();

        return array_merge([
            'nisn' => '0098765432',
            'nama_lengkap' => 'Siswa Pindahan Dummy',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Kulon Progo',
            'tanggal_lahir' => '2016-05-10',
            'nama_ayah' => 'Ayah Dummy',
            'nama_ibu' => 'Ibu Dummy',
            'sekolah_asal' => 'SD Negeri Asal',
            'npsn_sekolah_asal' => '20401234',
            'alamat_sekolah_asal' => 'Jl. Sekolah Asal No. 1',
            'nomor_surat' => '400.3.5/001',
            'tanggal_surat' => '2026-07-15',
            'tahun_ajaran_id' => $ta->id,
            'keterangan' => null,
        ], $override);
    }

    private function buatSekolahLengkap(): SchoolIdentity
    {
        $sekolah = SchoolIdentity::instance();
        $sekolah->update([
            'nama_satuan_pendidikan' => 'SD Negeri Kedungrejo',
            'npsn' => '20403001',
            'alamat' => 'Kedungtangkil',
            'nama_kepala_sekolah' => 'Aris Wibowo, S.Pd.',
            'nip_kepala_sekolah' => '198212222006041005',
            'pangkat_golongan_kepala_sekolah' => 'Penata Muda Tk.1 / IIIb',
            'dusun' => 'Kedungtangkil',
            'kelurahan' => 'Karangsari',
            'kecamatan' => 'Pengasih',
            'kabupaten' => 'Kulon Progo',
            'provinsi' => 'D.I. Yogyakarta',
        ]);

        return $sekolah->fresh();
    }

    public function test_validasi_nisn_angka_maksimal_10_digit_dan_nomor_surat_unik(): void
    {
        $service = app(MutasiMasukService::class);

        foreach (['12A45', '12345678901', ''] as $nisnTidakValid) {
            try {
                $service->catat($this->dataMutasi(['nisn' => $nisnTidakValid]));
                $this->fail("NISN '{$nisnTidakValid}' seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('nisn', $e->errors());
            }
        }

        // NISN tidak selalu 10 digit; angka dengan panjang kurang dari 10 tetap diterima.
        $pendek = $service->catat($this->dataMutasi(['nisn' => '12345']));
        $this->assertSame('12345', $pendek->nisn);

        try {
            $service->catat($this->dataMutasi(['nisn' => '12345', 'nomor_surat' => '400.3.5/002']));
            $this->fail('NISN duplikat seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nisn', $e->errors());
        }

        try {
            $service->catat($this->dataMutasi(['nisn' => '0011223344', 'nomor_surat' => '400.3.5/001']));
            $this->fail('Nomor surat duplikat seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nomor_surat', $e->errors());
        }
    }

    public function test_nisn_kurang_dari_10_digit_tetap_bisa_dicocokkan_dengan_siswa(): void
    {
        $user = $this->buatUserDenganIzin();
        $mutasi = app(MutasiMasukService::class)->catat(
            $this->dataMutasi(['nisn' => '987654']),
            $user->id,
        );
        $this->assertSame(MutasiMasuk::STATUS_MENUNGGU, $mutasi->status);

        $siswa = Siswa::create([
            'nama_lengkap' => 'Siswa Pindahan Dummy',
            'nisn' => '987654',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
            'jenis_pendaftaran' => 'baru',
        ]);

        $hasil = app(MutasiMasukService::class)->cocokkan($mutasi, $user->id);

        $this->assertTrue($hasil->isCocok());
        $this->assertSame($siswa->id, $hasil->siswa_id);
        $this->assertSame('pindah', $siswa->fresh()->jenis_pendaftaran);
    }

    public function test_catat_mutasi_menunggu_lalu_cocok_dengan_siswa_dan_menandai_pindahan(): void
    {
        $user = $this->buatUserDenganIzin();
        $service = app(MutasiMasukService::class);

        $mutasi = $service->catat($this->dataMutasi(), $user->id);
        $this->assertSame(MutasiMasuk::STATUS_MENUNGGU, $mutasi->status);
        $this->assertNull($mutasi->siswa_id);
        $this->assertDatabaseHas('audit_logs', ['event' => 'mutasi_masuk.dicatat']);

        $siswa = Siswa::create([
            'nama_lengkap' => 'Siswa Pindahan Dummy',
            'nisn' => '0098765432',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
            'jenis_pendaftaran' => 'baru',
            'sekolah_asal' => null,
        ]);

        $hasil = $service->cocokkan($mutasi, $user->id);

        $this->assertTrue($hasil->isCocok());
        $this->assertSame($siswa->id, $hasil->siswa_id);
        $this->assertSame('pindah', $siswa->fresh()->jenis_pendaftaran);
        $this->assertSame('SD Negeri Asal', $siswa->fresh()->sekolah_asal);
        $this->assertSame('baru', $hasil->snapshot_siswa['jenis_pendaftaran']);
        $this->assertNull($hasil->snapshot_siswa['sekolah_asal']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'mutasi_masuk.dicocokkan']);
    }

    public function test_catat_mutasi_setelah_siswa_ada_otomatis_cocok(): void
    {
        $user = $this->buatUserDenganIzin();
        $siswa = Siswa::create([
            'nama_lengkap' => 'Siswa Sudah Ada',
            'nisn' => '0098765432',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
            'jenis_pendaftaran' => 'baru',
            'sekolah_asal' => 'SD Lama',
        ]);

        $mutasi = app(MutasiMasukService::class)->catat($this->dataMutasi(), $user->id);

        $this->assertTrue($mutasi->isCocok());
        $this->assertSame($siswa->id, $mutasi->siswa_id);
        $this->assertSame('pindah', $siswa->fresh()->jenis_pendaftaran);
        // sekolah_asal siswa yang sudah terisi tidak ditimpa
        $this->assertSame('SD Lama', $siswa->fresh()->sekolah_asal);
    }

    public function test_batalkan_mutasi_menunggu_tetap_diizinkan(): void
    {
        $user = $this->buatUserDenganIzin();
        $service = app(MutasiMasukService::class);
        $mutasi = $service->catat($this->dataMutasi(), $user->id);

        try {
            $service->batalkan($mutasi, '   ', $user->id);
            $this->fail('Alasan kosong seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('alasanPembatalan', $e->errors());
        }

        $batal = $service->batalkan($mutasi, 'Salah input siswa', $user->id);

        $this->assertTrue($batal->isDibatalkan());
        $this->assertNotNull($batal->alasan_pembatalan);
        $this->assertDatabaseHas('audit_logs', ['event' => 'mutasi_masuk.dibatalkan']);

        $this->expectException(ValidationException::class);
        $service->ubah($batal, $this->dataMutasi(['nomor_surat' => '400.3.5/009']), $user->id);
    }

    public function test_mutasi_yang_sudah_cocok_terkunci_tidak_bisa_diubah_atau_dibatalkan(): void
    {
        $user = $this->buatUserDenganIzin();
        $service = app(MutasiMasukService::class);
        $mutasi = $service->catat($this->dataMutasi(), $user->id);
        $siswa = Siswa::create([
            'nama_lengkap' => 'Siswa Pindahan Dummy',
            'nisn' => '0098765432',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
            'jenis_pendaftaran' => 'baru',
            'sekolah_asal' => null,
        ]);
        $service->cocokkan($mutasi, $user->id);
        $mutasi->refresh();

        try {
            $service->ubah($mutasi, $this->dataMutasi(['nama_lengkap' => 'Nama Diubah']), $user->id);
            $this->fail('Mutasi cocok seharusnya terkunci dari perubahan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('mutasi', $e->errors());
        }

        try {
            $service->batalkan($mutasi, 'Mau dibatalkan', $user->id);
            $this->fail('Mutasi cocok seharusnya terkunci dari pembatalan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('mutasi', $e->errors());
        }

        $mutasi->refresh();
        $this->assertTrue($mutasi->isCocok());
        $this->assertSame($siswa->id, $mutasi->siswa_id);
        $this->assertSame('Siswa Pindahan Dummy', $mutasi->nama_lengkap);
        $this->assertSame('pindah', $siswa->fresh()->jenis_pendaftaran);
        $this->assertSame('SD Negeri Asal', $siswa->fresh()->sekolah_asal);

        $this->actingAs($user);
        $this->get(route('akademik.mutasi-masuk.edit', $mutasi))->assertStatus(403);
    }

    public function test_import_dapodik_otomatis_mencocokkan_mutasi_berdasarkan_nisn(): void
    {
        $user = $this->buatUserDenganIzin();
        $mutasi = app(MutasiMasukService::class)->catat($this->dataMutasi(), $user->id);
        $this->assertTrue($mutasi->isMenunggu());

        Agama::create(['kode' => '01', 'label' => 'Islam', 'alias' => '', 'sort' => 1, 'is_active' => true]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['nama_lengkap', 'nisn', 'nik', 'tempat_lahir', 'tanggal_lahir', 'agama', 'alamat_jalan', 'jenis_kelamin'],
            ['Siswa Pindahan Dummy', '0098765432', '3401010101010001', 'Kulon Progo', '2016-05-10', 'Islam', 'Jl. Dummy', 'L'],
        ]);
        $path = storage_path('framework/testing/import-mutasi-masuk.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        (new Xlsx($spreadsheet))->save($path);

        $this->actingAs($user);

        try {
            $result = (new SiswaImportService($path))->import();
        } finally {
            @unlink($path);
        }

        $this->assertSame(1, $result['success']);
        $this->assertSame(1, $result['mutasiMasukCocok']);

        $siswa = Siswa::query()->where('nisn', '0098765432')->first();
        $this->assertNotNull($siswa);
        $mutasi->refresh();
        $this->assertTrue($mutasi->isCocok());
        $this->assertSame($siswa->id, $mutasi->siswa_id);
        $this->assertSame('pindah', $siswa->jenis_pendaftaran);
        $this->assertSame('SD Negeri Asal', $siswa->sekolah_asal);
    }

    public function test_identitas_sekolah_kurang_diblokir_dan_surat_rekomendasi_pdf_dibuat(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(
            'school/logo.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='),
        );

        $user = $this->buatUserDenganIzin();
        $mutasi = app(MutasiMasukService::class)->catat($this->dataMutasi(), $user->id);
        $suratService = app(MutasiMasukSuratService::class);

        $this->assertNotEmpty($suratService->identitasKurang());

        $this->actingAs($user);
        $this->get(route('akademik.mutasi-masuk.surat', $mutasi))
            ->assertStatus(422);

        $sekolah = $this->buatSekolahLengkap();
        $sekolah->update(['logo_path' => 'school/logo.png']);
        $this->assertSame([], $suratService->identitasKurang());

        $pdf = $suratService->generate($mutasi->fresh());
        $this->assertStringStartsWith('%PDF', $pdf);

        $response = $this->get(route('akademik.mutasi-masuk.surat', $mutasi));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));

        $this->assertDatabaseHas('audit_logs', ['event' => 'mutasi_masuk.surat_dicetak']);
    }

    public function test_unggah_dan_hapus_surat_pindah_privat_serta_validasi_file(): void
    {
        Storage::fake('local');
        $user = $this->buatUserDenganIzin();
        $service = app(MutasiMasukService::class);
        $mutasi = $service->catat($this->dataMutasi(), $user->id);

        $this->actingAs($user);
        $file = UploadedFile::fake()->create('surat-pindah.pdf', 100, 'application/pdf');
        $hasil = $service->unggahSuratPindah($mutasi, $file, $user->id);

        $this->assertTrue($hasil->punyaSuratPindah());
        $this->assertStringStartsWith('private/mutasi-masuk/', $hasil->surat_pindah_path);
        Storage::disk('local')->assertExists($hasil->surat_pindah_path);

        $this->get(route('akademik.mutasi-masuk.surat-pindah', $mutasi))->assertOk();

        $service->hapusSuratPindah($hasil, $user->id);
        $this->assertFalse($hasil->fresh()->punyaSuratPindah());
        Storage::disk('local')->assertMissing($hasil->surat_pindah_path);

        $invalid = UploadedFile::fake()->create('surat.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        try {
            $service->unggahSuratPindah($mutasi, $invalid, $user->id);
            $this->fail('File non PDF/gambar seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('fileSuratPindah', $e->errors());
        }
    }

    public function test_otorisasi_rbac_dan_route_uuid(): void
    {
        $tanpaIzin = User::factory()->create();
        $mutasi = app(MutasiMasukService::class)->catat($this->dataMutasi(), null);

        $this->actingAs($tanpaIzin);
        $this->get(route('akademik.mutasi-masuk'))->assertStatus(403);
        $this->get(route('akademik.mutasi-masuk.show', $mutasi))->assertStatus(403);
        $this->get(route('akademik.mutasi-masuk.surat', $mutasi))->assertStatus(403);

        $this->assertNotSame((string) $mutasi->id, (string) parse_url(route('akademik.mutasi-masuk.show', $mutasi), PHP_URL_PATH));

        $viewer = $this->buatUserDenganIzin(['mutasi_masuk.view']);
        $this->actingAs($viewer);
        $this->get(route('akademik.mutasi-masuk'))->assertOk();
        $this->get(route('akademik.mutasi-masuk.show', $mutasi))->assertOk();
        $this->get(route('akademik.mutasi-masuk.create'))->assertStatus(403);
    }

    public function test_komponen_livewire_form_index_dan_detail_berfungsi(): void
    {
        $user = $this->buatUserDenganIzin();
        $ta = $this->buatTahunAjaran();
        $this->actingAs($user);

        Livewire::test(MutasiMasukForm::class)
            ->set('nisn', '0098765432')
            ->set('nama_lengkap', 'Siswa Pindahan Dummy')
            ->set('jenis_kelamin', 'L')
            ->set('tempat_lahir', 'Kulon Progo')
            ->set('tanggal_lahir', '2016-05-10')
            ->set('nama_ayah', 'Ayah Dummy')
            ->set('nama_ibu', 'Ibu Dummy')
            ->set('sekolah_asal', 'SD Negeri Asal')
            ->set('npsn_sekolah_asal', '20401234')
            ->set('alamat_sekolah_asal', 'Jl. Sekolah Asal No. 1')
            ->set('nomor_surat', '400.3.5/001')
            ->set('tanggal_surat', '2026-07-15')
            ->set('tahun_ajaran_id', (string) $ta->id)
            ->call('simpan')
            ->assertHasNoErrors();

        $mutasi = MutasiMasuk::query()->firstOrFail();
        $this->assertSame('0098765432', $mutasi->nisn);

        Livewire::test(MutasiMasukIndex::class)
            ->assertSee('Siswa Pindahan Dummy')
            ->call('cocokkanSatu', $mutasi->id);

        Livewire::test(MutasiMasukShow::class, ['mutasiMasuk' => $mutasi])
            ->assertSee('Siswa Pindahan Dummy')
            ->call('bukaBatal')
            ->set('alasanPembatalan', 'Salah input')
            ->call('batalkan')
            ->assertHasNoErrors();

        $this->assertTrue($mutasi->fresh()->isDibatalkan());
    }
}
