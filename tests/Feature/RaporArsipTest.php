<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Akademik\RaporArsipIndex;
use App\Livewire\Akademik\RaporIndex;
use App\Models\Kelas;
use App\Models\RaporArsip;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Rapor\RaporArsipService;
use App\Services\Rapor\RaporImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RaporArsipTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(array $permissions = ['rapor.view']): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    public function test_arsip_rapor_dibuat_otomatis_saat_impor_pdf(): void
    {
        Storage::fake('local');
        $admin = $this->buatUser(['rapor.view', 'rapor.import', 'rapor.manage']);

        $ta = TahunAjaran::factory()->create(['tahun_ajaran' => '2026/2027', 'semester_aktif' => 'Ganjil']);
        $kelas = Kelas::factory()->create(['nama' => '1', 'tingkat' => 1]);
        $siswa = Siswa::factory()->create(['nisn' => '7000000001']);

        $baris = [[
            'siswa_id' => $siswa->id,
            'nisn' => '7000000001',
            'nama' => $siswa->nama_lengkap,
            'nilai' => [['mata_pelajaran_id' => 1, 'nilai' => 85]],
            'sumber' => 'pdf',
            'ditemukan' => true,
        ]];

        $tempFile = tempnam(sys_get_temp_dir(), 'rapor_test_');
        file_put_contents($tempFile, 'konten pdf dummy');

        $service = new RaporImportService;
        $hasil = $service->simpan(
            $baris,
            $ta->id,
            'Ganjil',
            $kelas->id,
            'pdf',
            $tempFile,
            'rapor_asli.pdf',
            $admin->id
        );

        $this->assertEquals(1, $hasil['baru']);
        $this->assertDatabaseHas('rapor_arsip', [
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'Ganjil',
            'kelas_id' => $kelas->id,
            'nama_file_asli' => 'rapor_asli.pdf',
        ]);

        $arsip = RaporArsip::first();
        Storage::disk('local')->assertExists($arsip->path);
        $this->assertEquals('konten pdf dummy', Storage::disk('local')->get($arsip->path));

        @unlink($tempFile);
    }

    public function test_hapus_arsip_oleh_admin(): void
    {
        Storage::fake('local');
        $admin = $this->buatUser(['rapor.view', 'rapor.manage']);
        $arsip = RaporArsip::factory()->create(['path' => 'to-delete.pdf']);
        Storage::disk('local')->put('to-delete.pdf', 'some content');

        $service = new RaporArsipService;
        $service->hapus($arsip);

        $this->assertDatabaseMissing('rapor_arsip', ['id' => $arsip->id]);
        Storage::disk('local')->assertMissing('to-delete.pdf');
    }

    public function test_tab_arsip_pdf_dan_halaman_arsip_menampilkan_berkas_tersimpan(): void
    {
        $user = $this->buatUser(['rapor.view', 'rapor.manage']);
        $arsip = RaporArsip::factory()->create(['nama_file_asli' => 'Rapor Kelas1.pdf']);

        Livewire::actingAs($user)
            ->test(RaporIndex::class)
            ->call('setTab', 'arsip-pdf')
            ->assertOk()
            ->assertSee('Rapor Kelas1.pdf')
            ->assertSee($arsip->tahunAjaran->tahun_ajaran)
            ->assertSee($arsip->ukuranLabel());

        Livewire::actingAs($user)
            ->test(RaporArsipIndex::class)
            ->assertOk()
            ->assertSee('Rapor Kelas1.pdf');

        $this->actingAs($user)
            ->get(route('akademik.rapor.arsip'))
            ->assertOk();
    }

    public function test_unduh_satu_dan_massal_arsip_pdf(): void
    {
        Storage::fake('local');
        $user = $this->buatUser(['rapor.view']);
        $arsip = RaporArsip::factory()->create([
            'nama_file_asli' => 'Rapor Kelas1.pdf',
            'path' => 'siskedo/rapor-arsip/20262027/Ganjil/kelas-1.pdf',
        ]);
        Storage::disk('local')->put($arsip->path, '%PDF-1.4 konten dummy');

        $single = $this->actingAs($user)->get(route('rapor.arsip.download', $arsip));
        $single->assertOk();
        $single->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('Rapor_', (string) $single->headers->get('content-disposition'));
        $this->assertSame('%PDF-1.4 konten dummy', $single->streamedContent());

        $massal = $this->actingAs($user)->post(route('rapor.arsip.download-massal'));
        $massal->assertOk();
        $massal->assertHeader('content-type', 'application/zip');
        $zipBytes = $massal->streamedContent();
        $this->assertStringStartsWith('PK', $zipBytes);

        $tmpZip = tempnam(sys_get_temp_dir(), 'uji_zip_');
        file_put_contents($tmpZip, $zipBytes);
        $cek = new \ZipArchive;
        $this->assertTrue($cek->open($tmpZip) === true);
        $this->assertSame(1, $cek->numFiles);
        $this->assertStringContainsString('Rapor_', (string) $cek->getNameIndex(0));
        $cek->close();
        @unlink($tmpZip);
    }
}
