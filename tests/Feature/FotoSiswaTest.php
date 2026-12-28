<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\BukuInduk\BukuIndukIndex;
use App\Livewire\BukuInduk\BukuIndukShow;
use App\Models\FotoSiswa;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\SiswaRombel;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\BukuIndukPdfService;
use App\Services\FotoSiswaService;
use App\Services\NotificationSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FotoSiswaTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(array $permissions = []): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    private function buatTahunAjaran(string $tahun = '2026/2027', bool $aktif = true): TahunAjaran
    {
        return TahunAjaran::create([
            'tahun_ajaran' => $tahun,
            'semester_aktif' => 'Ganjil',
            'aktif' => $aktif,
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);
    }

    public function test_backfill_migrasi_menebak_jenis_foto_lama(): void
    {
        $ta = $this->buatTahunAjaran('2025/2026');
        $kelas6 = Kelas::factory()->create(['tingkat' => 6, 'nama' => 'Kelas 6']);
        $kelas2 = Kelas::factory()->create(['tingkat' => 2, 'nama' => 'Kelas 2']);

        $pernahKelas6 = Siswa::factory()->create([
            'status' => 'aktif',
            'foto_path' => 'siswa/foto/kelas6-lama.jpg',
        ]);
        SiswaRombel::factory()->create([
            'siswa_id' => $pernahKelas6->id,
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas6->id,
            'status' => SiswaRombel::STATUS_LULUS,
        ]);

        $kelas2Siswa = Siswa::factory()->create([
            'status' => 'aktif',
            'foto_path' => 'siswa/foto/kelas2-lama.jpg',
        ]);
        SiswaRombel::factory()->create([
            'siswa_id' => $kelas2Siswa->id,
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas2->id,
            'status' => SiswaRombel::STATUS_AKTIF,
        ]);

        $berstatusLulus = Siswa::factory()->create([
            'status' => 'lulus',
            'foto_path' => 'siswa/foto/lulus-lama.jpg',
        ]);

        $tanpaFoto = Siswa::factory()->create(['status' => 'aktif', 'foto_path' => null]);

        $migrasi = require database_path('migrations/2027_01_02_000002_backfill_foto_siswa_from_foto_path.php');
        $migrasi->up();
        // Idempoten: dijalankan ulang tidak menggandakan.
        $migrasi->up();

        $fotoKelas6 = FotoSiswa::query()->where('siswa_id', $pernahKelas6->id)->first();
        $this->assertNotNull($fotoKelas6);
        $this->assertSame(FotoSiswa::JENIS_LULUS, $fotoKelas6->jenis);
        $this->assertSame($ta->id, $fotoKelas6->tahun_ajaran_id);
        $this->assertSame('siswa/foto/kelas6-lama.jpg', $fotoKelas6->path);

        $fotoKelas2 = FotoSiswa::query()->where('siswa_id', $kelas2Siswa->id)->first();
        $this->assertNotNull($fotoKelas2);
        $this->assertSame(FotoSiswa::JENIS_MASUK, $fotoKelas2->jenis);
        $this->assertSame($ta->id, $fotoKelas2->tahun_ajaran_id);
        $this->assertSame('siswa/foto/kelas2-lama.jpg', $fotoKelas2->path);

        $fotoLulus = FotoSiswa::query()->where('siswa_id', $berstatusLulus->id)->first();
        $this->assertNotNull($fotoLulus);
        $this->assertSame(FotoSiswa::JENIS_LULUS, $fotoLulus->jenis);
        $this->assertNull($fotoLulus->tahun_ajaran_id);

        $this->assertSame(0, FotoSiswa::query()->where('siswa_id', $tanpaFoto->id)->count());
        $this->assertSame(3, FotoSiswa::query()->count());
    }

    public function test_service_menyimpan_mengganti_dan_menghapus_per_jenis(): void
    {
        Storage::fake('r2');

        $user = $this->buatUser(['siswa.view', 'siswa.uploadFoto']);
        $this->actingAs($user);

        $ta = $this->buatTahunAjaran();
        $siswa = Siswa::factory()->create();
        $service = app(FotoSiswaService::class);

        $masukLama = $service->simpan(
            $siswa,
            FotoSiswa::JENIS_MASUK,
            UploadedFile::fake()->image('masuk-lama.jpg', 300, 400),
            $ta->id
        );
        $this->assertSame(FotoSiswa::JENIS_MASUK, $masukLama->jenis);
        $this->assertSame($ta->id, $masukLama->tahun_ajaran_id);
        $this->assertSame($user->id, $masukLama->uploaded_by);
        $this->assertSame('image/jpeg', $masukLama->mime);
        Storage::disk('r2')->assertExists($masukLama->path);

        $lulus = $service->simpan(
            $siswa,
            FotoSiswa::JENIS_LULUS,
            UploadedFile::fake()->image('lulus.jpg', 300, 400),
            $ta->id
        );
        Storage::disk('r2')->assertExists($lulus->path);

        // Ganti foto masuk: berkas lama jenis ini terhapus, foto lulus tetap.
        $masukBaru = $service->simpan(
            $siswa,
            FotoSiswa::JENIS_MASUK,
            UploadedFile::fake()->image('masuk-baru.png', 300, 400),
            $ta->id
        );
        Storage::disk('r2')->assertMissing($masukLama->path);
        Storage::disk('r2')->assertExists($masukBaru->path);
        Storage::disk('r2')->assertExists($lulus->path);
        $this->assertSame(2, $siswa->fotoSiswa()->count());
        $this->assertSame($masukBaru->id, $siswa->fotoSiswa()->where('jenis', FotoSiswa::JENIS_MASUK)->value('id'));

        // Hapus foto masuk: berkas & record terhapus, foto lulus tetap.
        $this->assertTrue($service->hapus($siswa, FotoSiswa::JENIS_MASUK));
        Storage::disk('r2')->assertMissing($masukBaru->path);
        Storage::disk('r2')->assertExists($lulus->path);
        $this->assertDatabaseMissing('foto_siswa', ['id' => $masukBaru->id]);
        $this->assertDatabaseHas('foto_siswa', ['id' => $lulus->id]);
    }

    public function test_livewire_unggah_dan_hapus_foto_siswa(): void
    {
        Storage::fake('r2');

        $user = $this->buatUser(['siswa.view', 'siswa.uploadFoto', 'siswa.delete']);
        $this->actingAs($user);

        $ta = $this->buatTahunAjaran();
        $siswa = Siswa::factory()->create(['nama_lengkap' => 'Anak Uji Foto']);

        Livewire::actingAs($user)
            ->test(BukuIndukShow::class, ['siswa' => $siswa])
            ->call('bukaModalFoto', FotoSiswa::JENIS_MASUK)
            ->assertSet('showFotoModal', true)
            ->assertSet('fotoJenis', FotoSiswa::JENIS_MASUK)
            ->assertSet('fotoTahunAjaranId', (string) $ta->id)
            ->set('foto', UploadedFile::fake()->image('masuk.jpg', 300, 400))
            ->call('uploadFoto')
            ->assertHasNoErrors();

        $foto = FotoSiswa::query()
            ->where('siswa_id', $siswa->id)
            ->where('jenis', FotoSiswa::JENIS_MASUK)
            ->firstOrFail();
        $this->assertSame($ta->id, $foto->tahun_ajaran_id);
        Storage::disk('r2')->assertExists($foto->path);

        Livewire::actingAs($user)
            ->test(BukuIndukShow::class, ['siswa' => $siswa->fresh()])
            ->call('konfirmasiHapusFoto', FotoSiswa::JENIS_MASUK)
            ->assertSet('hapusFotoJenis', FotoSiswa::JENIS_MASUK)
            ->call('hapusFotoConfirmed');

        $this->assertDatabaseMissing('foto_siswa', ['id' => $foto->id]);
        Storage::disk('r2')->assertMissing($foto->path);
    }

    public function test_otorisasi_unggah_dan_akses_foto(): void
    {
        Storage::fake('local');
        Storage::fake('r2');

        $siswa = Siswa::factory()->create();

        $hanyaLihat = $this->buatUser(['siswa.view']);
        Livewire::actingAs($hanyaLihat)
            ->test(BukuIndukShow::class, ['siswa' => $siswa])
            ->call('bukaModalFoto')
            ->assertForbidden();

        $tanpaIzin = $this->buatUser([]);
        $this->actingAs($tanpaIzin)
            ->get(route('siswa.foto.jenis', [$siswa, FotoSiswa::JENIS_MASUK]))
            ->assertForbidden();
        $this->actingAs($tanpaIzin)
            ->get(route('siswa.foto', $siswa))
            ->assertForbidden();
    }

    public function test_route_foto_menyajikan_jenis_dan_foto_utama(): void
    {
        Storage::fake('local');
        Storage::fake('r2');

        $user = $this->buatUser(['siswa.view']);
        $siswa = Siswa::factory()->create(['foto_path' => null]);

        Storage::disk('local')->put('private/foto/masuk.jpg', 'bytes-masuk');
        Storage::disk('local')->put('private/foto/lulus.jpg', 'bytes-lulus');

        FotoSiswa::create([
            'siswa_id' => $siswa->id,
            'jenis' => FotoSiswa::JENIS_MASUK,
            'path' => 'private/foto/masuk.jpg',
        ]);
        FotoSiswa::create([
            'siswa_id' => $siswa->id,
            'jenis' => FotoSiswa::JENIS_LULUS,
            'path' => 'private/foto/lulus.jpg',
        ]);

        $siswa->load('fotoSiswa');
        $this->assertSame(FotoSiswa::JENIS_LULUS, $siswa->fotoUtama?->jenis);

        $this->actingAs($user)
            ->get(route('siswa.foto.jenis', [$siswa, FotoSiswa::JENIS_MASUK]))
            ->assertOk();
        $this->actingAs($user)
            ->get(route('siswa.foto.jenis', [$siswa, FotoSiswa::JENIS_LULUS]))
            ->assertOk();
        $this->actingAs($user)
            ->get(route('siswa.foto', $siswa))
            ->assertOk();
        $this->actingAs($user)
            ->get('/siswa/' . $siswa->uuid . '/foto/tidak-valid')
            ->assertNotFound();

        // Siswa dengan kolom lama foto_path saja tetap bisa ditampilkan.
        $legacy = Siswa::factory()->create(['foto_path' => 'private/foto/legacy.jpg']);
        Storage::disk('local')->put('private/foto/legacy.jpg', 'bytes-legacy');
        $this->actingAs($user)
            ->get(route('siswa.foto', $legacy))
            ->assertOk();
        $this->actingAs($user)
            ->get(route('siswa.foto.jenis', [$legacy, FotoSiswa::JENIS_MASUK]))
            ->assertNotFound();
    }

    public function test_filter_dan_notifikasi_foto_masuk_dan_lulus(): void
    {
        $ta = $this->buatTahunAjaran();
        $kelas1 = Kelas::factory()->create(['tingkat' => 1, 'nama' => 'Kelas 1']);
        $kelas6 = Kelas::factory()->create(['tingkat' => 6, 'nama' => 'Kelas 6']);

        $kelas1Belum = Siswa::factory()->create(['nama_lengkap' => 'Anak Kelas Satu Belum']);
        $kelas6Belum = Siswa::factory()->create(['nama_lengkap' => 'Anak Kelas Enam Belum']);
        $kelas1Sudah = Siswa::factory()->create(['nama_lengkap' => 'Anak Kelas Satu Sudah']);
        $kelas6Sudah = Siswa::factory()->create(['nama_lengkap' => 'Anak Kelas Enam Sudah']);

        foreach ([
            [$kelas1Belum, $kelas1],
            [$kelas6Belum, $kelas6],
            [$kelas1Sudah, $kelas1],
            [$kelas6Sudah, $kelas6],
        ] as [$siswa, $kelas]) {
            SiswaRombel::factory()->create([
                'siswa_id' => $siswa->id,
                'tahun_ajaran_id' => $ta->id,
                'kelas_id' => $kelas->id,
                'status' => SiswaRombel::STATUS_AKTIF,
            ]);
        }

        FotoSiswa::factory()->masuk()->create([
            'siswa_id' => $kelas1Sudah->id,
            'tahun_ajaran_id' => $ta->id,
        ]);
        FotoSiswa::factory()->lulus()->create([
            'siswa_id' => $kelas6Sudah->id,
            'tahun_ajaran_id' => $ta->id,
        ]);

        $service = app(NotificationSummaryService::class);
        $this->assertSame(2, $service->queryBelumFoto()->count());
        $this->assertSame([$kelas1Belum->id], $service->queryBelumFotoMasuk()->pluck('id')->all());
        $this->assertSame([$kelas6Belum->id], $service->queryBelumFotoLulus()->pluck('id')->all());

        $user = $this->buatUser(['siswa.view']);
        $items = $service->forUser($user, true)->keyBy('key');
        $this->assertSame(1, $items['foto_masuk_belum']['count']);
        $this->assertSame(1, $items['foto_lulus_belum']['count']);
        $this->assertSame(2, $items['foto_belum']['count']);
        $this->assertSame(1, $service->detail($user, 'foto_masuk_belum')['total']);
        $this->assertSame(1, $service->detail($user, 'foto_lulus_belum')['total']);

        Livewire::actingAs($user)
            ->test(BukuIndukIndex::class)
            ->set('filter', 'belum-foto-masuk')
            ->assertSee('Anak Kelas Satu Belum')
            ->assertDontSee('Anak Kelas Enam Belum')
            ->assertDontSee('Anak Kelas Satu Sudah');

        Livewire::actingAs($user)
            ->test(BukuIndukIndex::class)
            ->set('filter', 'belum-foto-lulus')
            ->assertSee('Anak Kelas Enam Belum')
            ->assertDontSee('Anak Kelas Satu Belum')
            ->assertDontSee('Anak Kelas Enam Sudah');
    }

    public function test_pdf_menyusun_dua_foto_berlabel_dan_fallback_legacy(): void
    {
        Storage::fake('r2');
        Storage::fake('local');

        $ta = $this->buatTahunAjaran('2026/2027');
        $siswa = Siswa::factory()->create(['foto_path' => null]);

        $pathMasuk = 'siswa/foto/' . $siswa->uuid . '/masuk.jpg';
        $pathLulus = 'siswa/foto/' . $siswa->uuid . '/lulus.jpg';
        Storage::disk('r2')->put($pathMasuk, 'bytes-masuk');
        Storage::disk('r2')->put($pathLulus, 'bytes-lulus');

        FotoSiswa::create([
            'siswa_id' => $siswa->id,
            'jenis' => FotoSiswa::JENIS_MASUK,
            'tahun_ajaran_id' => $ta->id,
            'path' => $pathMasuk,
        ]);
        FotoSiswa::create([
            'siswa_id' => $siswa->id,
            'jenis' => FotoSiswa::JENIS_LULUS,
            'tahun_ajaran_id' => $ta->id,
            'path' => $pathLulus,
        ]);

        $tampil = BukuIndukPdfService::susunFotoTampil($siswa->fresh());
        $this->assertCount(2, $tampil);
        $this->assertSame('Foto Masuk / Kelas 1', $tampil[0]['label']);
        $this->assertSame($ta->tahun_ajaran, $tampil[0]['tahun']);
        $this->assertStringStartsWith('data:', $tampil[0]['dataUri']);
        $this->assertSame('Foto Lulus / Kelas 6', $tampil[1]['label']);
        $this->assertSame($ta->tahun_ajaran, $tampil[1]['tahun']);
        $this->assertStringStartsWith('data:', $tampil[1]['dataUri']);

        // Fallback legacy foto_path tanpa record foto_siswa.
        $legacy = Siswa::factory()->create(['foto_path' => 'private/foto/legacy.jpg']);
        Storage::disk('local')->put('private/foto/legacy.jpg', 'bytes-legacy');
        $tampilLegacy = BukuIndukPdfService::susunFotoTampil($legacy);
        $this->assertCount(1, $tampilLegacy);
        $this->assertSame('Foto Siswa', $tampilLegacy[0]['label']);
        $this->assertStringStartsWith('data:', $tampilLegacy[0]['dataUri']);
    }
}
