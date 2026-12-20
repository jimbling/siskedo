<?php

namespace Tests\Feature;

use App\Livewire\Bantuan\BantuanLainnyaIndex;
use App\Models\Kelas;
use App\Models\OrangTuaWali;
use App\Models\ProgramBantuan;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use App\Models\SiswaProgramBantuan;
use App\Models\SiswaRombel;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\BantuanSuratService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BantuanLainnyaSuratTest extends TestCase
{
    use RefreshDatabase;

    private function buatUserDenganIzin(array $permissions = ['bantuan.view']): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    private function buatSekolah(): SchoolIdentity
    {
        $sekolah = SchoolIdentity::instance();
        $sekolah->update([
            'nama_satuan_pendidikan' => 'SD Negeri Kedudukan',
            'npsn' => '20400001',
            'nama_kepala_sekolah' => 'Kepala Sekolah Dummy',
            'nip_kepala_sekolah' => '198001012005011001',
        ]);

        return $sekolah;
    }

    private function buatProgram(string $kode = 'BSM', ?string $label = null): ProgramBantuan
    {
        return ProgramBantuan::query()->create([
            'kode' => $kode,
            'label' => $label ?? 'Bantuan '.$kode,
            'alias' => $kode,
        ]);
    }

    /**
     * @return array{0: SchoolIdentity, 1: Siswa, 2: ProgramBantuan, 3: SiswaProgramBantuan}
     */
    private function buatBantuanLainnya(string $kodeProgram = 'BSM', array $bantuanOverride = []): array
    {
        $sekolah = $this->buatSekolah();
        $program = $this->buatProgram($kodeProgram);

        $siswa = Siswa::factory()->create([
            'nama_lengkap' => 'Siswa Dummy Bantuan',
            'nisn' => '7000000011',
            'tempat_lahir' => 'Kulon Progo',
            'tanggal_lahir' => '2015-07-15',
        ]);

        OrangTuaWali::create([
            'siswa_id' => $siswa->id,
            'hubungan' => 'ayah',
            'nama' => 'Ayah Dummy',
        ]);
        OrangTuaWali::create([
            'siswa_id' => $siswa->id,
            'hubungan' => 'ibu',
            'nama' => 'Ibu Dummy',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => '2026/2027',
            'semester_aktif' => 'Ganjil',
            'aktif' => true,
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);
        $kelas = Kelas::create([
            'tingkat' => 4,
            'nama' => 'Kelas 4',
            'urutan' => 4,
            'is_active' => true,
        ]);
        SiswaRombel::create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'status' => SiswaRombel::STATUS_AKTIF,
        ]);

        $bantuan = SiswaProgramBantuan::create(array_merge([
            'siswa_id' => $siswa->id,
            'program_bantuan_id' => $program->id,
            'tahun_terima' => '2026',
            'tahap' => null,
            'status' => 'aktif',
            'kelas' => null,
            'no_rekening' => null,
            'virtual_acc' => null,
            'nama_ayah' => null,
            'nama_ibu' => null,
        ], $bantuanOverride));

        return [$sekolah, $siswa, $program, $bantuan];
    }

    private function nilaiBaris(string $html, string $label, int $kemunculan = 0): string
    {
        $pola = '/<td style="width:52mm; padding:2px 0; vertical-align:top;">'
            .preg_quote($label, '/')
            .'<\/td>\s*<td[^>]*>:<\/td>\s*<td style="padding:2px 0; vertical-align:top;">(.*?)<\/td>/s';

        preg_match_all($pola, $html, $semua);

        if (! isset($semua[1][$kemunculan])) {
            $this->fail('Baris "'.$label.'" ke-'.($kemunculan + 1).' tidak ditemukan pada surat.');
        }

        return html_entity_decode($semua[1][$kemunculan], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function test_surat_keterangan_memakai_nama_bantuan_dan_identitas_data_induk(): void
    {
        [, $siswa, , $bantuan] = $this->buatBantuanLainnya('BSM');

        $html = BantuanSuratService::renderHtml($bantuan);

        $this->assertStringContainsString('masuk dalam daftar Siswa Penerima BSM Tahun 2026', $html);
        $this->assertSame('Kepala Sekolah Dummy', $this->nilaiBaris($html, 'Nama'));
        $this->assertSame('Siswa Dummy Bantuan', $this->nilaiBaris($html, 'Nama', 1));
        $this->assertSame('7000000011', $this->nilaiBaris($html, 'NISN'));
        $this->assertSame('Kulon Progo, 15 Juli 2015', $this->nilaiBaris($html, 'Tempat, Tgl. Lahir'));
        $this->assertSame('Kelas 4', $this->nilaiBaris($html, 'Kelas'));
        $this->assertSame('-', $this->nilaiBaris($html, 'No. Rekening'));
        $this->assertSame('-', $this->nilaiBaris($html, 'Virtual Account'));
        $this->assertSame('Ayah Dummy', $this->nilaiBaris($html, 'Nama Ayah'));
        $this->assertSame('Ibu Dummy', $this->nilaiBaris($html, 'Nama Ibu'));
        $this->assertStringContainsString('No. 400.3.5.6/'.$siswa->id.'/-', $html);
    }

    public function test_nama_bantuan_mengikuti_entrian_database(): void
    {
        [, , , $bsm] = $this->buatBantuanLainnya('BSM');
        $this->assertStringContainsString(
            'masuk dalam daftar Siswa Penerima BSM Tahun 2026',
            BantuanSuratService::renderHtml($bsm),
        );

        $programSiabaz = $this->buatProgram('SIABAZKu', 'Bantuan SIABAZKu');
        $siabaz = SiswaProgramBantuan::create([
            'siswa_id' => $bsm->siswa_id,
            'program_bantuan_id' => $programSiabaz->id,
            'tahun_terima' => '2026',
            'status' => 'aktif',
        ]);

        $this->assertStringContainsString(
            'masuk dalam daftar Siswa Penerima SIABAZKu Tahun 2026',
            BantuanSuratService::renderHtml($siabaz),
        );
    }

    public function test_generate_menyimpan_pdf_dan_menandai_sudah_dicetak(): void
    {
        Storage::fake('r2');
        [$sekolah, $siswa, , $bantuan] = $this->buatBantuanLainnya('BSM');

        $path = BantuanSuratService::generate($bantuan, $sekolah);

        Storage::disk('r2')->assertExists($path);
        $this->assertStringStartsWith('%PDF', Storage::disk('r2')->get($path));
        $bantuan->refresh();
        $this->assertTrue($bantuan->sudah_dicetak);
        $this->assertSame($path, $bantuan->file_surat_keterangan);
        $this->assertStringContainsString($siswa->uuid, $path);
    }

    public function test_livewire_bantuan_lainnya_mencetak_surat_record(): void
    {
        Storage::fake('r2');
        [, , , $bantuan] = $this->buatBantuanLainnya('BSM');
        $user = $this->buatUserDenganIzin(['bantuan.view']);

        Livewire::actingAs($user)
            ->test(BantuanLainnyaIndex::class)
            ->call('cetakSurat', $bantuan->id)
            ->assertRedirect(route('bantuan.surat.download', ['bantuan' => $bantuan->uuid]));

        $bantuan->refresh();
        $this->assertTrue($bantuan->sudah_dicetak);
        $this->assertNotNull($bantuan->file_surat_keterangan);
    }

    public function test_livewire_cetak_masal_membuat_pdf_gabungan(): void
    {
        Storage::fake('r2');
        $this->buatBantuanLainnya('BSM');

        $programSiabaz = $this->buatProgram('SIABAZKu', 'Bantuan SIABAZKu');
        $siswaKedua = Siswa::factory()->create([
            'nama_lengkap' => 'Siswa Dummy Kedua',
            'nisn' => '7000000012',
        ]);
        $bantuanKedua = SiswaProgramBantuan::create([
            'siswa_id' => $siswaKedua->id,
            'program_bantuan_id' => $programSiabaz->id,
            'tahun_terima' => '2026',
            'status' => 'aktif',
            'no_rekening' => '1234567890',
            'virtual_acc' => '8800123456',
        ]);

        $user = $this->buatUserDenganIzin(['bantuan.view']);

        $komponen = Livewire::actingAs($user)
            ->test(BantuanLainnyaIndex::class)
            ->call('cetakMasal')
            ->assertRedirectContains('bantuan/cetak-masal/download/');

        $redirect = $komponen->effects['redirect'] ?? null;
        $this->assertNotNull($redirect);
        $filename = basename((string) parse_url((string) $redirect, PHP_URL_PATH));
        Storage::disk('r2')->assertExists('bantuan/surat-masal/'.$filename);
        $this->assertTrue((bool) $bantuanKedua->fresh()->sudah_dicetak);
    }

    public function test_tanpa_izin_tidak_boleh_mencetak_surat(): void
    {
        Storage::fake('r2');
        [, , , $bantuan] = $this->buatBantuanLainnya('BSM');
        $user = $this->buatUserDenganIzin([]);

        Livewire::actingAs($user)
            ->test(BantuanLainnyaIndex::class)
            ->call('cetakSurat', $bantuan->id)
            ->assertForbidden();
    }
}
