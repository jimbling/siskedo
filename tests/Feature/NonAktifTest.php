<?php

namespace Tests\Feature;

use App\Models\AlasanMutasi;
use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\MutasiSiswa;
use App\Models\Siswa;
use App\Models\SiswaRombel;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\MutasiDashboardService;
use App\Services\MutasiService;
use App\Services\RombelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NonAktifTest extends TestCase
{
    use RefreshDatabase;

    private function buatSiswa(array $attributes = []): Siswa
    {
        return Siswa::create(array_merge([
            'nama_lengkap' => 'Siswa Dummy',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ], $attributes));
    }

    private function buatTahunAjaran(string $nama = '2025/2026', bool $aktif = true): TahunAjaran
    {
        return TahunAjaran::create([
            'tahun_ajaran' => $nama,
            'semester_aktif' => 'Genap',
            'aktif' => $aktif,
            'tanggal_mulai' => '2025-07-01',
            'tanggal_selesai' => '2026-06-30',
        ]);
    }

    private function buatRombel(Siswa $siswa, TahunAjaran $ta, Kelas $kelas, string $status = SiswaRombel::STATUS_AKTIF): SiswaRombel
    {
        return SiswaRombel::create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas->id,
            'status' => $status,
            'tanggal_mulai' => '2025-07-01',
        ]);
    }

    private function buatAlasan(string $kode = '01', string $label = 'Mutasi'): AlasanMutasi
    {
        return AlasanMutasi::create([
            'kode' => $kode,
            'label' => $label,
            'sort' => 1,
            'is_active' => true,
        ]);
    }

    public function test_kelulusan_mencatat_mutasi_menutup_rombel_dan_audit(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa(['nama_lengkap' => 'Budi Lulus']);
        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 6]);
        $rombel = $this->buatRombel($siswa, $ta, $kelas);

        $mutasi = app(MutasiService::class)->catatKelulusan($siswa, [
            'tanggal_kejadian' => '2026-06-12',
            'tahun_lulus' => '2026',
            'no_ijazah' => 'IJZ-001',
        ], $user->id);

        $this->assertSame('lulus', $siswa->fresh()->status);
        $this->assertSame('lulus', $rombel->fresh()->status);
        $this->assertSame('2026-06-12', $rombel->fresh()->tanggal_selesai->toDateString());
        $this->assertSame(MutasiSiswa::STATUS_AKTIF, $mutasi->status);
        $this->assertSame('aktif', $mutasi->snapshot_sebelum['siswa']['status']);
        $this->assertSame('lulus', $mutasi->snapshot_sesudah['siswa']['status']);
        $this->assertSame('2026', $mutasi->tahun_lulus);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'mutasi.dicatat',
            'auditable_type' => MutasiSiswa::class,
            'auditable_id' => $mutasi->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_mutasi_keluar_wajib_alasan_dan_menutup_rombel(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa(['nama_lengkap' => 'Siti Pindah']);
        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 4]);
        $rombel = $this->buatRombel($siswa, $ta, $kelas);

        try {
            app(MutasiService::class)->catatMutasiKeluar($siswa, MutasiSiswa::TIPE_PINDAH, [
                'tanggal_kejadian' => '2026-02-01',
            ], $user->id);
            $this->fail('Seharusnya validasi alasan gagal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('alasan_id', $e->errors());
        }

        $alasan = $this->buatAlasan('01', 'Mutasi');
        $mutasi = app(MutasiService::class)->catatMutasiKeluar($siswa, MutasiSiswa::TIPE_PINDAH, [
            'alasan_id' => $alasan->id,
            'tanggal_kejadian' => '2026-02-01',
            'sekolah_tujuan' => 'SD Negeri Contoh',
            'no_surat' => '421/01/2026',
        ], $user->id);

        $this->assertSame('pindah', $siswa->fresh()->status);
        $this->assertSame('pindah', $rombel->fresh()->status);
        $this->assertSame('2026-02-01', $rombel->fresh()->tanggal_selesai->toDateString());
        $this->assertSame('SD Negeri Contoh', $mutasi->sekolah_tujuan);
        $this->assertSame($alasan->id, $mutasi->alasan_id);
    }

    public function test_pembatalan_mengembalikan_status_rombel_dan_mencatat_audit(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa(['nama_lengkap' => 'Andi Salah Pilih']);
        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 6]);
        $rombel = $this->buatRombel($siswa, $ta, $kelas);

        $svc = app(MutasiService::class);
        $mutasi = $svc->catatKelulusan($siswa, ['tanggal_kejadian' => '2026-06-12'], $user->id);
        $this->assertSame('lulus', $siswa->fresh()->status);

        $dibatalkan = $svc->batalkan($mutasi, 'Salah pilih siswa', $user->id);

        $this->assertSame(MutasiSiswa::STATUS_DIBATALKAN, $dibatalkan->status);
        $this->assertSame('Salah pilih siswa', $dibatalkan->alasan_pembatalan);
        $this->assertSame($user->id, $dibatalkan->dibatalkan_oleh);
        $this->assertNotNull($dibatalkan->dibatalkan_at);

        $this->assertSame('aktif', $siswa->fresh()->status);
        $this->assertSame('aktif', $rombel->fresh()->status);
        $this->assertNull($rombel->fresh()->tanggal_selesai);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'mutasi.dibatalkan',
            'auditable_id' => $mutasi->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_pembatalan_wajib_alasan(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa();
        $mutasi = app(MutasiService::class)->catatKelulusan($siswa, ['tanggal_kejadian' => '2026-06-12'], $user->id);

        $this->expectException(ValidationException::class);
        app(MutasiService::class)->batalkan($mutasi, '   ', $user->id);
    }

    public function test_pembatalan_ditolak_jika_bukan_event_terbaru_atau_sudah_dibatalkan(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa();
        $svc = app(MutasiService::class);
        $mutasi = $svc->catatKelulusan($siswa, ['tanggal_kejadian' => '2026-06-12'], $user->id);

        // Simulasi ada event lebih baru yang masih aktif.
        $lebihBaru = MutasiSiswa::create([
            'siswa_id' => $siswa->id,
            'tipe' => MutasiSiswa::TIPE_LULUS,
            'tanggal_kejadian' => '2026-06-13',
            'status' => MutasiSiswa::STATUS_AKTIF,
        ]);

        try {
            $svc->batalkan($mutasi, 'Salah input', $user->id);
            $this->fail('Seharusnya ditolak karena ada event lebih baru.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('mutasi', $e->errors());
        }

        // Batalkan event terbaru, lalu event lama, lalu coba batalkan ulang.
        $svc->batalkan($lebihBaru, 'Koreksi', $user->id);
        $svc->batalkan($mutasi->fresh(), 'Koreksi', $user->id);

        try {
            $svc->batalkan($mutasi->fresh(), 'Ulangi', $user->id);
            $this->fail('Seharusnya ditolak karena sudah dibatalkan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('mutasi', $e->errors());
        }
    }

    public function test_pembatalan_data_backfill_tanpa_snapshot_membuka_rombel(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa(['status' => 'lulus']);
        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 6]);
        $rombel = $this->buatRombel($siswa, $ta, $kelas, SiswaRombel::STATUS_LULUS);
        $rombel->update(['tanggal_selesai' => '2025-06-20']);

        $mutasi = MutasiSiswa::create([
            'siswa_id' => $siswa->id,
            'tipe' => MutasiSiswa::TIPE_LULUS,
            'tanggal_kejadian' => '2025-06-20',
            'status' => MutasiSiswa::STATUS_AKTIF,
        ]);

        app(MutasiService::class)->batalkan($mutasi, 'Perbaikan data lama', $user->id);

        $this->assertSame('aktif', $siswa->fresh()->status);
        $this->assertSame('aktif', $rombel->fresh()->status);
        $this->assertNull($rombel->fresh()->tanggal_selesai);
    }

    public function test_kelulusan_massal_dan_pembatalan_batch(): void
    {
        $user = User::factory()->create();
        $siswa1 = $this->buatSiswa(['nama_lengkap' => 'Siswa Satu']);
        $siswa2 = $this->buatSiswa(['nama_lengkap' => 'Siswa Dua', 'status' => 'lulus']);
        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 6]);
        $rombel1 = $this->buatRombel($siswa1, $ta, $kelas);

        $svc = app(MutasiService::class);
        $hasil = $svc->prosesKelulusanMassal([$siswa1->id, $siswa2->id], [
            'tanggal_kejadian' => '2026-06-15',
            'tahun_lulus' => '2026',
        ], $user->id);

        $this->assertSame(1, $hasil['processed']);
        $this->assertSame(1, $hasil['skipped']);
        $this->assertNotEmpty($hasil['batch_uuid']);
        $this->assertSame('lulus', $siswa1->fresh()->status);
        $this->assertSame($hasil['batch_uuid'], MutasiSiswa::where('siswa_id', $siswa1->id)->first()->batch_uuid);

        $batal = $svc->batalkanBatch($hasil['batch_uuid'], 'Salah pilih batch', $user->id);
        $this->assertSame(1, $batal['processed']);
        $this->assertSame('aktif', $siswa1->fresh()->status);
        $this->assertSame('aktif', $rombel1->fresh()->status);
    }

    public function test_rombel_service_mendelegasikan_aksi_ke_mutasi_service(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa(['nama_lengkap' => 'Siswa Rombel']);
        $taAsal = $this->buatTahunAjaran('2025/2026', true);
        $taTujuan = $this->buatTahunAjaran('2026/2027', false);
        $kelas = Kelas::factory()->create(['tingkat' => 6]);
        $rombel = $this->buatRombel($siswa, $taAsal, $kelas);

        $hasil = app(RombelService::class)->prosesMassal(
            $taAsal->id,
            $kelas->id,
            $taTujuan->id,
            [['siswa_id' => $siswa->id, 'aksi' => RombelService::AKSI_LULUS]]
        );

        $this->assertSame(1, $hasil['processed']);
        $this->assertSame('lulus', $siswa->fresh()->status);
        $this->assertSame('lulus', $rombel->fresh()->status);

        $this->assertDatabaseHas('mutasi_siswa', [
            'siswa_id' => $siswa->id,
            'tipe' => MutasiSiswa::TIPE_LULUS,
            'status' => MutasiSiswa::STATUS_AKTIF,
        ]);
    }

    public function test_dashboard_service_menghitung_statistik_dan_dokumen(): void
    {
        $user = User::factory()->create();
        $siswa = $this->buatSiswa(['nama_lengkap' => 'Siswa Dashboard']);
        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 6]);
        $this->buatRombel($siswa, $ta, $kelas);
        $alasan = $this->buatAlasan('01', 'Mutasi');

        $svc = app(MutasiService::class);
        $svc->catatKelulusan($this->buatSiswa(['nama_lengkap' => 'Alumni Satu']), [
            'tanggal_kejadian' => '2026-06-10',
            'tahun_lulus' => '2026',
        ], $user->id);
        $svc->catatMutasiKeluar($siswa, MutasiSiswa::TIPE_PINDAH, [
            'alasan_id' => $alasan->id,
            'tanggal_kejadian' => '2026-02-01',
        ], $user->id);

        $dash = app(MutasiDashboardService::class);
        $stat = $dash->statistik();

        $this->assertSame(1, $stat['alumni']);
        $this->assertSame(1, $stat['pindah']);
        $this->assertSame(0, $stat['keluar']);
        $this->assertSame(2, $stat['total']);
        $this->assertSame(2, $stat['dokumen_belum_lengkap']);

        $sebaran = $dash->sebaranAlasan('2026');
        $this->assertContains('Mutasi', $sebaran['labels']);
        $this->assertSame(1, array_sum($sebaran['values']));
    }

    public function test_reference_seeder_menyediakan_tujuh_alasan_mutasi(): void
    {
        $this->seed(\Database\Seeders\ReferenceSeeder::class);

        $this->assertSame(7, AlasanMutasi::count());
        $this->assertDatabaseHas('alasan_mutasi', ['kode' => '01', 'label' => 'Mutasi']);
        $this->assertDatabaseHas('alasan_mutasi', ['kode' => '07', 'label' => 'Lulus']);
    }

    public function test_halaman_nonaktif_menolak_user_tanpa_permission(): void
    {
        \Spatie\Permission\Models\Permission::findOrCreate('nonaktif.view', 'web');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('akademik.non-aktif'));

        $response->assertStatus(403);
    }

    private function buatUserBerizin(array $permissions): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $name) {
            \Spatie\Permission\Models\Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_halaman_livewire_nonaktif_dapat_dirender(): void
    {
        $user = $this->buatUserBerizin([
            'nonaktif.view', 'nonaktif.manage', 'nonaktif.batalkan',
            'siswa.view', 'dokumen.view', 'dokumen.download', 'dokumen.verify', 'audit.view',
        ]);

        $siswa = $this->buatSiswa(['nama_lengkap' => 'Siswa Tampil']);
        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 6]);
        $this->buatRombel($siswa, $ta, $kelas);
        $alasan = $this->buatAlasan('01', 'Mutasi');
        $alasanLulus = $this->buatAlasan('07', 'Lulus');

        $mutasi = app(MutasiService::class)->catatKelulusan($siswa, [
            'tanggal_kejadian' => '2026-06-12',
            'tahun_lulus' => '2026',
        ], $user->id);

        $this->actingAs($user);

        \Livewire\Livewire::test(\App\Livewire\Akademik\NonAktifIndex::class)->assertOk();
        \Livewire\Livewire::test(\App\Livewire\Akademik\NonAktifKelulusan::class)->assertOk();
        \Livewire\Livewire::test(\App\Livewire\Akademik\NonAktifMutasiKeluar::class)->assertOk();
        \Livewire\Livewire::test(\App\Livewire\Akademik\NonAktifShow::class, ['mutasi' => $mutasi])
            ->assertOk()
            ->assertSee('Siswa Tampil')
            ->assertSee('Detail Mutasi');
    }

    public function test_route_detail_memakai_uuid(): void
    {
        $user = $this->buatUserBerizin(['nonaktif.view']);
        $siswa = $this->buatSiswa(['nama_lengkap' => 'Siswa Route']);
        $mutasi = app(MutasiService::class)->catatKelulusan($siswa, [
            'tanggal_kejadian' => '2026-06-12',
        ], $user->id);

        $this->actingAs($user)
            ->get(route('akademik.non-aktif.show', $mutasi))
            ->assertOk()
            ->assertSee('Siswa Route');

        $this->assertStringContainsString($mutasi->uuid, route('akademik.non-aktif.show', $mutasi));
    }
}
