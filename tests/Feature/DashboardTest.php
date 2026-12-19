<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\BackupLog;
use App\Models\MataPelajaran;
use App\Models\Rapor;
use App\Models\RaporArsip;
use App\Models\RaporNilai;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_dashboard_menampilkan_statistik_rapor(): void
    {
        $user = $this->buatUser(['rapor.view']);

        $ta = TahunAjaran::factory()->create(['tahun_ajaran' => '2026/2027', 'aktif' => true]);

        $siswa1 = Siswa::factory()->create(['status' => 'aktif']);
        $siswa2 = Siswa::factory()->create(['status' => 'aktif']);
        Siswa::factory()->create(['status' => 'lulus']);

        $rapor1 = Rapor::factory()->create([
            'siswa_id' => $siswa1->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => Rapor::SEMESTER_GANJIL,
            'sumber' => Rapor::SUMBER_PDF,
        ]);

        $mapelMat = MataPelajaran::factory()->create(['kode' => 'MAT', 'nama' => 'Matematika']);
        $mapelInd = MataPelajaran::factory()->create(['kode' => 'IND', 'nama' => 'Bahasa Indonesia']);

        // rapor1: 60 (di bawah ambang 75) dan 80
        RaporNilai::factory()->create(['rapor_id' => $rapor1->id, 'mata_pelajaran_id' => $mapelMat->id, 'nilai' => 60]);
        RaporNilai::factory()->create(['rapor_id' => $rapor1->id, 'mata_pelajaran_id' => $mapelInd->id, 'nilai' => 80]);

        // rapor2: 90
        $rapor2 = Rapor::factory()->create([
            'siswa_id' => $siswa2->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => Rapor::SEMESTER_GANJIL,
        ]);
        RaporNilai::factory()->create(['rapor_id' => $rapor2->id, 'mata_pelajaran_id' => $mapelMat->id, 'nilai' => 90]);

        RaporArsip::factory()->create(['tahun_ajaran_id' => $ta->id]);

        $component = Livewire::actingAs($user)->test(Dashboard::class);

        $component->assertSee('Rapor Peserta Didik')
            ->assertSee('Analitik Nilai Rapor')
            ->assertSet('raporTaLabel', '2026/2027')
            ->assertSet('raporTotal', 2)
            ->assertSet('raporCakupanSudah', 2)
            ->assertSet('raporCakupanTotal', 2)
            ->assertSet('raporPerluPerhatian', 1)
            ->assertSet('raporArsipTotal', 1);

        // Rata-rata: (60 + 80 + 90) / 3 = 76,67
        $this->assertEqualsWithDelta(76.67, $component->get('raporRataRata'), 0.01);
        // Mapel terendah: Matematika (60+90)/2 = 75, Bahasa Indonesia = 80
        $this->assertSame('Matematika', $component->get('mapelTerendahNama'));
    }

    public function test_dashboard_menampilkan_empty_state_saat_belum_ada_rapor(): void
    {
        $user = $this->buatUser(['rapor.view']);

        $ta = TahunAjaran::factory()->create(['tahun_ajaran' => '2026/2027', 'aktif' => true]);
        Siswa::factory()->count(2)->create(['status' => 'aktif']);

        $component = Livewire::actingAs($user)->test(Dashboard::class);

        $component->assertSee('Belum ada rapor')
            ->assertSee('Buka Rapor PD')
            ->assertSet('raporTotal', 0)
            ->assertSet('raporCakupanSudah', 0)
            ->assertSet('raporCakupanTotal', 2)
            ->assertSet('raporTaLabel', '2026/2027');
    }

    public function test_section_rapor_tidak_tampil_tanpa_izin_rapor_view(): void
    {
        $user = $this->buatUser([]);

        $ta = TahunAjaran::factory()->create(['tahun_ajaran' => '2026/2027', 'aktif' => true]);
        $siswa = Siswa::factory()->create(['status' => 'aktif']);
        $rapor = Rapor::factory()->create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => Rapor::SEMESTER_GANJIL,
        ]);
        RaporNilai::factory()->create(['rapor_id' => $rapor->id, 'nilai' => 85]);

        $component = Livewire::actingAs($user)->test(Dashboard::class);

        $component->assertDontSee('Rapor Peserta Didik')
            ->assertSet('raporTotal', 1);
    }

    public function test_dashboard_menampilkan_kartu_siswa_gabungan_dan_riwayat_backup(): void
    {
        $user = $this->buatUser(['rapor.view', 'backup.manage']);

        // 4 siswa: 3 di antaranya penerima KIP / layak PIP (1 siswa keduanya)
        Siswa::factory()->create(['status' => 'aktif', 'penerima_kip' => true, 'layak_pip' => true]);
        Siswa::factory()->create(['status' => 'aktif', 'penerima_kip' => true, 'layak_pip' => false]);
        Siswa::factory()->create(['status' => 'aktif', 'penerima_kip' => false, 'layak_pip' => true]);
        Siswa::factory()->create(['status' => 'aktif', 'penerima_kip' => false, 'layak_pip' => false]);

        BackupLog::create([
            'type' => 'backup',
            'status' => 'success',
            'driver' => 'local',
            'started_at' => now()->subHour(),
            'filename' => 'siskedo-backup.zip',
        ]);

        $component = Livewire::actingAs($user)->test(Dashboard::class);

        // Kartu gabungan: Total+Siswa Aktif menyatu, KIP+PIP menyatu jadi "Siswa Bantuan"
        $component->assertSee('Siswa Aktif')
            ->assertSee('Siswa Bantuan')
            ->assertDontSee('Total Siswa')
            ->assertDontSee('Penerima KIP')
            ->assertDontSee('Layak PIP')
            ->assertSet('siswaBantuan', 3)
            ->assertSet('siswaKip', 2)
            ->assertSet('siswaLayakPip', 2);

        // Kartu Riwayat Backup di kolom kanan
        $component->assertSee('Riwayat Backup')
            ->assertSee('siskedo-backup.zip')
            ->assertSee('Sukses');
    }
}