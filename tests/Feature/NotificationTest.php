<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Akademik\KesehatanIndex;
use App\Livewire\Akademik\MutasiMasukIndex;
use App\Livewire\Akademik\RaporIndex;
use App\Livewire\ArsipDokumen;
use App\Livewire\Bantuan\BantuanProgramIndex;
use App\Livewire\BukuInduk\BukuIndukIndex;
use App\Livewire\NotificationBell;
use App\Livewire\NotificationCenter;
use App\Models\Agama;
use App\Models\BackupLog;
use App\Models\DokumenSiswa;
use App\Models\ErapInbox;
use App\Models\Kelas;
use App\Models\MutasiMasuk;
use App\Models\OrangTuaWali;
use App\Models\PengukuranPeriodik;
use App\Models\ProgramBantuan;
use App\Models\Rapor;
use App\Models\Siswa;
use App\Models\SiswaProgramBantuan;
use App\Models\SiswaRombel;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\NotificationSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class NotificationTest extends TestCase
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

    private function buatTahunAjaran(bool $aktif = true): TahunAjaran
    {
        return TahunAjaran::create([
            'tahun_ajaran' => '2026/2027',
            'semester_aktif' => 'Ganjil',
            'aktif' => $aktif,
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
        ]);
    }

    private function agama(): Agama
    {
        return Agama::create(['kode' => 'islam', 'label' => 'Islam']);
    }

    private function buatSiswaLengkap(TahunAjaran $ta, Agama $agama): Siswa
    {
        $siswa = Siswa::factory()->create([
            'nama_lengkap' => 'Siswa Lengkap Dummy',
            'status' => 'aktif',
            'foto_path' => 'siswa/foto/dummy.jpg',
            'nik' => '3401010101010001',
            'no_kk' => '3401010101010002',
            'tanggal_lahir' => '2018-01-01',
            'agama_id' => $agama->id,
            'alamat_jalan' => 'Jl. Dummy No. 1',
        ]);

        OrangTuaWali::create(['siswa_id' => $siswa->id, 'hubungan' => 'ayah', 'nama' => 'Ayah Dummy']);
        OrangTuaWali::create(['siswa_id' => $siswa->id, 'hubungan' => 'ibu', 'nama' => 'Ibu Dummy']);

        foreach (DokumenSiswa::JENIS_WAJIB as $jenis) {
            DokumenSiswa::create([
                'siswa_id' => $siswa->id,
                'jenis' => $jenis,
                'file_path' => 'dokumen/siswa/dummy/' . $jenis . '.pdf',
                'is_verified' => true,
                'verified_at' => now(),
            ]);
        }

        // Tingkat 3 agar tidak memicu notifikasi khusus kelas 1/kelas 6.
        $kelas = Kelas::factory()->create(['tingkat' => 3, 'nama' => 'Kelas 3']);
        SiswaRombel::factory()->create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas->id,
            'status' => SiswaRombel::STATUS_AKTIF,
        ]);

        Rapor::factory()->create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas->id,
        ]);

        PengukuranPeriodik::create([
            'siswa_id' => $siswa->id,
            'tanggal_periode' => '2026-09-01',
            'tinggi_badan' => 120,
            'berat_badan' => 25,
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'Ganjil',
        ]);

        return $siswa;
    }

    private function buatSiswaBelumLengkap(string $nama = 'Siswa Kosong Dummy'): Siswa
    {
        return Siswa::factory()->create([
            'nama_lengkap' => $nama,
            'status' => 'aktif',
        ]);
    }

    private function backupSukses(?string $waktu = null): BackupLog
    {
        return BackupLog::create([
            'uuid' => (string) Str::uuid(),
            'type' => 'backup',
            'status' => 'success',
            'started_at' => $waktu ? now()->parse($waktu) : now(),
            'finished_at' => now(),
        ]);
    }

    public function test_service_menghitung_kategori_inti_dan_mengabaikan_siswa_nonaktif(): void
    {
        $ta = $this->buatTahunAjaran();
        $agama = $this->agama();

        $this->buatSiswaLengkap($ta, $agama);
        $this->buatSiswaBelumLengkap();
        // Siswa non-aktif tidak dihitung pada kategori siswa aktif.
        $this->buatSiswaBelumLengkap('Siswa Lulus Dummy')->update(['status' => 'lulus']);

        $this->backupSukses();

        MutasiMasuk::factory()->create(['status' => MutasiMasuk::STATUS_MENUNGGU]);
        MutasiMasuk::factory()->create(['status' => MutasiMasuk::STATUS_COCOK]);

        ErapInbox::create([
            'semester_id' => '20261',
            'tahun_ajaran_erapor' => '2026/2027',
            'semester_label_erapor' => 'Ganjil',
            'payload' => ['items' => []],
            'jumlah_siswa' => 2,
            'checksum' => str_repeat('a', 64),
            'status' => ErapInbox::STATUS_PENDING,
            'diterima_pada' => now(),
        ]);
        ErapInbox::create([
            'semester_id' => '20260',
            'payload' => ['items' => []],
            'jumlah_siswa' => 1,
            'checksum' => str_repeat('b', 64),
            'status' => ErapInbox::STATUS_COMMITTED,
            'diterima_pada' => now(),
        ]);

        $program = ProgramBantuan::create(['kode' => 'PIP', 'label' => 'PIP']);
        $siswaAktif = Siswa::query()->where('nama_lengkap', 'Siswa Lengkap Dummy')->firstOrFail();
        $siswaKosong = Siswa::query()->where('nama_lengkap', 'Siswa Kosong Dummy')->firstOrFail();

        SiswaProgramBantuan::create([
            'siswa_id' => $siswaKosong->id,
            'program_bantuan_id' => $program->id,
            'tahun_terima' => '2026',
            'tahap' => '1',
            'status' => 'verifikasi',
        ]);
        SiswaProgramBantuan::create([
            'siswa_id' => $siswaAktif->id,
            'program_bantuan_id' => $program->id,
            'tahun_terima' => '2026',
            'tahap' => '1',
            'status' => 'cair',
            'sudah_diambil' => false,
        ]);
        SiswaProgramBantuan::create([
            'siswa_id' => $siswaKosong->id,
            'program_bantuan_id' => $program->id,
            'tahun_terima' => '2024',
            'tahap' => '2',
            'status' => 'cair',
            'sudah_diambil' => true,
        ]);

        $user = $this->buatUser([
            'siswa.view', 'dokumen.view', 'dokumen.verify', 'rombel.manage',
            'mutasi_masuk.view', 'bantuan.verify', 'rapor.view', 'rapor.import',
            'kesehatan.manage', 'backup.manage', 'referensi.manage',
        ]);

        $service = app(NotificationSummaryService::class);
        $items = $service->forUser($user, true)->keyBy('key');

        $this->assertSame(1, $items['foto_belum']['count']);
        $this->assertSame(0, $items['foto_masuk_belum']['count']);
        $this->assertSame(0, $items['foto_lulus_belum']['count']);
        $this->assertSame(1, $items['data_pokok_belum']['count']);
        $this->assertSame(1, $items['rombel_belum']['count']);
        $this->assertSame(1, $items['rapor_belum']['count']);
        $this->assertSame(1, $items['dokumen_belum']['count']);
        $this->assertSame(0, $items['dokumen_pending']['count']);
        $this->assertSame(1, $items['mutasi_masuk_menunggu']['count']);
        $this->assertSame(1, $items['erapor_inbox_pending']['count']);
        $this->assertSame(1, $items['kesehatan_belum']['count']);
        $this->assertSame(1, $items['bantuan_verifikasi']['count']);
        $this->assertSame(1, $items['bantuan_cair_belum_diambil']['count']);
        $this->assertSame(0, $items['tahun_ajaran_belum_aktif']['count']);
        $this->assertSame(0, $items['backup_bermasalah']['count']);

        // 10 kategori aktif di atas.
        $this->assertSame(10, $service->badgeCount($user));
    }

    public function test_kelengkapan_dokumen_memakai_definisi_ketat_file_path(): void
    {
        $ta = $this->buatTahunAjaran();
        $agama = $this->agama();

        $lengkap = $this->buatSiswaLengkap($ta, $agama);
        $sebagian = $this->buatSiswaBelumLengkap('Siswa Sebagian Dummy');

        DokumenSiswa::create([
            'siswa_id' => $sebagian->id,
            'jenis' => 'akta_kelahiran',
            'file_path' => 'dokumen/siswa/dummy/akta.pdf',
        ]);
        // Baris KK tanpa berkas tidak dihitung lengkap.
        DokumenSiswa::create([
            'siswa_id' => $sebagian->id,
            'jenis' => 'kk',
            'file_path' => null,
        ]);

        // Siswa non-aktif dengan dokumen lengkap pun tidak menambah lengkap aktif.
        $nonaktif = $this->buatSiswaBelumLengkap('Siswa Pindah Dummy');
        $nonaktif->update(['status' => 'pindah']);
        foreach (DokumenSiswa::JENIS_WAJIB as $jenis) {
            DokumenSiswa::create([
                'siswa_id' => $nonaktif->id,
                'jenis' => $jenis,
                'file_path' => 'dokumen/siswa/dummy/' . $jenis . '.pdf',
            ]);
        }

        $service = app(NotificationSummaryService::class);
        $stats = $service->statistikDokumenAktif();

        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['lengkap']);
        $this->assertSame(1, $stats['belum']);
        $this->assertSame(1, $service->queryDokumenBelumLengkap()->count());
        $this->assertTrue($service->queryDokumenBelumLengkap()->pluck('id')->contains($sebagian->id));
        $this->assertFalse($service->queryDokumenBelumLengkap()->pluck('id')->contains($lengkap->id));
    }

    public function test_item_dibatasi_izin_modul_dan_tidak_membocorkan_angka(): void
    {
        $ta = $this->buatTahunAjaran();
        $this->buatSiswaBelumLengkap();
        $this->backupSukses();

        $service = app(NotificationSummaryService::class);

        $userSiswa = $this->buatUser(['siswa.view']);
        $keys = $service->forUser($userSiswa, true)->pluck('key')->all();
        $this->assertContains('foto_belum', $keys);
        $this->assertContains('data_pokok_belum', $keys);
        $this->assertNotContains('dokumen_belum', $keys);
        $this->assertNotContains('backup_bermasalah', $keys);
        $this->assertNotContains('bantuan_verifikasi', $keys);

        $userTanpaIzin = $this->buatUser([]);
        $this->assertCount(0, $service->forUser($userTanpaIzin, true));
        $this->assertSame(0, $service->badgeCount($userTanpaIzin));

        // Rincian kategori yang tidak diizinkan harus kosong.
        $detail = $service->detail($userSiswa, 'backup_bermasalah', 10);
        $this->assertSame([], $detail['items']);
        $this->assertSame(0, $detail['total']);
    }

    public function test_lonceng_menampilkan_jumlah_kategori_dan_tanpa_nama_siswa(): void
    {
        $ta = $this->buatTahunAjaran();
        $this->buatSiswaBelumLengkap('Rahasia Anak Satu');
        $this->buatSiswaBelumLengkap('Rahasia Anak Dua');
        $this->buatSiswaBelumLengkap('Rahasia Anak Tiga');

        $user = $this->buatUser(['siswa.view']);

        $component = Livewire::actingAs($user)->test(NotificationBell::class);

        $component->assertViewHas('badgeCount', 2)
            ->assertSee('3 peserta didik')
            ->assertSee('Peserta didik belum memiliki foto')
            ->assertDontSee('Rahasia Anak Satu');
    }

    public function test_pusat_notifikasi_menampilkan_rincian_sesuai_izin(): void
    {
        $ta = $this->buatTahunAjaran();
        $this->buatSiswaBelumLengkap('Budi Rincian Dummy');
        $this->backupSukses();

        $user = $this->buatUser(['siswa.view']);

        $component = Livewire::actingAs($user)->test(NotificationCenter::class);
        $component
            ->assertOk()
            ->assertSee('Pusat Notifikasi')
            ->assertSee('Peserta didik belum memiliki foto')
            ->assertSee('Data pokok peserta didik belum lengkap')
            ->assertDontSee('Dokumen wajib peserta didik belum lengkap')
            ->assertDontSee('Backup database perlu perhatian')
            ->call('toggleDetail', 'data_pokok_belum')
            ->assertSee('Budi Rincian Dummy')
            ->assertSee('Belum: NIK, No. KK, Tanggal lahir, Agama, Alamat, Nama ayah, Nama ibu')
            ->call('toggleDetail', 'dokumen_belum')
            ->assertSet('details.dokumen_belum', ['items' => [], 'total' => 0]);
    }

    public function test_halaman_pusat_notifikasi_menolak_akses_tanpa_login(): void
    {
        $this->get('/notifikasi')->assertRedirect();
    }

    public function test_backup_bermasalah_untuk_gagal_belum_ada_dan_kedaluwarsa(): void
    {
        $ta = $this->buatTahunAjaran();
        $user = $this->buatUser(['backup.manage']);
        $service = app(NotificationSummaryService::class);

        $item = fn () => $service->forUser($user, true)->firstWhere('key', 'backup_bermasalah');

        // Belum ada backup sama sekali.
        $this->assertSame(1, $item()['count']);

        // Backup sukses baru.
        $this->backupSukses();
        $this->assertSame(0, $item()['count']);

        // Backup gagal terbaru.
        BackupLog::create([
            'uuid' => (string) Str::uuid(),
            'type' => 'backup',
            'status' => 'failed',
            'started_at' => now()->addMinute(),
            'finished_at' => now()->addMinute(),
            'error_message' => 'Disk penuh',
        ]);
        $this->assertSame(1, $item()['count']);
        $this->assertStringContainsString('gagal', $item()['description']);

        // Backup sukses terakhir lebih dari retensi (30 hari).
        BackupLog::query()->delete();
        $this->backupSukses(now()->subDays(40)->toDateTimeString());
        $this->assertSame(1, $item()['count']);
        $this->assertStringContainsString('lebih dari 30 hari', $item()['description']);
    }

    public function test_tahun_ajaran_aktif_belum_ditetapkan(): void
    {
        $this->buatTahunAjaran(false);
        $user = $this->buatUser(['referensi.manage']);

        $item = app(NotificationSummaryService::class)
            ->forUser($user, true)
            ->firstWhere('key', 'tahun_ajaran_belum_aktif');

        $this->assertSame(1, $item['count']);
    }

    public function test_filter_url_buku_induk_berjalan(): void
    {
        $ta = $this->buatTahunAjaran();
        $agama = $this->agama();
        $this->buatSiswaLengkap($ta, $agama);
        $this->buatSiswaBelumLengkap('Siswa Tanpa Foto Dummy');

        $user = $this->buatUser(['siswa.view']);

        Livewire::withQueryParams(['filter' => 'belum-foto'])
            ->actingAs($user)
            ->test(BukuIndukIndex::class)
            ->assertSet('filter', 'belum-foto')
            ->assertSee('Siswa Tanpa Foto Dummy')
            ->assertDontSee('Siswa Lengkap Dummy');

        Livewire::withQueryParams(['filter' => 'data-belum'])
            ->actingAs($user)
            ->test(BukuIndukIndex::class)
            ->assertSee('Siswa Tanpa Foto Dummy')
            ->assertDontSee('Siswa Lengkap Dummy');

        Livewire::withQueryParams(['filter' => 'belum-rapor'])
            ->actingAs($user)
            ->test(BukuIndukIndex::class)
            ->assertSee('Siswa Tanpa Foto Dummy')
            ->assertDontSee('Siswa Lengkap Dummy');
    }

    public function test_filter_url_arsip_dokumen_dan_mutasi_masuk_berjalan(): void
    {
        $this->buatTahunAjaran();
        $siswa = $this->buatSiswaBelumLengkap('Siswa Arsip Dummy');

        DokumenSiswa::create([
            'siswa_id' => $siswa->id,
            'jenis' => 'akta_kelahiran',
            'file_path' => 'dokumen/siswa/dummy/akta.pdf',
            'is_verified' => false,
        ]);

        $userDokumen = $this->buatUser(['dokumen.view']);
        Livewire::withQueryParams(['status' => 'belum', 'cakupan' => 'aktif', 'verifikasi' => 'menunggu'])
            ->actingAs($userDokumen)
            ->test(ArsipDokumen::class)
            ->assertSet('statusFilter', 'belum')
            ->assertSet('cakupan', 'aktif')
            ->assertSet('verifikasi', 'menunggu')
            ->assertSee('Hanya siswa aktif')
            ->assertSee('Siswa Arsip Dummy');

        $mutasi = MutasiMasuk::factory()->create(['status' => MutasiMasuk::STATUS_MENUNGGU]);
        MutasiMasuk::factory()->create(['status' => MutasiMasuk::STATUS_COCOK, 'nama_lengkap' => 'Mutasi Cocok Dummy']);

        $userMutasi = $this->buatUser(['mutasi_masuk.view']);
        Livewire::withQueryParams(['status' => MutasiMasuk::STATUS_MENUNGGU])
            ->actingAs($userMutasi)
            ->test(MutasiMasukIndex::class)
            ->assertSet('status', MutasiMasuk::STATUS_MENUNGGU)
            ->assertSee($mutasi->nama_lengkap)
            ->assertDontSee('Mutasi Cocok Dummy');
    }

    public function test_filter_url_bantuan_rapor_dan_kesehatan_berjalan(): void
    {
        $ta = $this->buatTahunAjaran();
        $siswa = $this->buatSiswaBelumLengkap('Siswa Bantuan Dummy');
        $program = ProgramBantuan::create(['kode' => 'BSM', 'label' => 'BSM']);

        SiswaProgramBantuan::create([
            'siswa_id' => $siswa->id,
            'program_bantuan_id' => $program->id,
            'tahun_terima' => '2025',
            'tahap' => '1',
            'status' => 'verifikasi',
            'nisn' => '1234567890',
        ]);

        $userBantuan = $this->buatUser(['bantuan.view', 'bantuan.verify']);
        Livewire::withQueryParams([
            'program' => 'semua',
            'tahun' => 'semua',
            'statusCair' => 'verifikasi',
        ])
            ->actingAs($userBantuan)
            ->test(BantuanProgramIndex::class)
            ->assertSet('program', 'semua')
            ->assertSet('tahun', 'semua')
            ->assertSet('statusCair', 'verifikasi')
            ->assertSee('Semua program bantuan')
            ->assertSee('Siswa Bantuan Dummy');

        ErapInbox::create([
            'semester_id' => '20261',
            'tahun_ajaran_erapor' => '2026/2027',
            'semester_label_erapor' => 'Ganjil',
            'payload' => ['items' => []],
            'jumlah_siswa' => 1,
            'checksum' => str_repeat('c', 64),
            'status' => ErapInbox::STATUS_PENDING,
            'diterima_pada' => now(),
        ]);

        $userRapor = $this->buatUser(['rapor.view', 'rapor.import']);
        Livewire::withQueryParams(['tab' => 'erapor'])
            ->actingAs($userRapor)
            ->test(RaporIndex::class)
            ->assertSet('tab', 'erapor')
            ->assertSee('Antrean dari Laptop');

        $userKesehatan = $this->buatUser(['kesehatan.manage']);
        Livewire::withQueryParams(['tab' => 'data'])
            ->actingAs($userKesehatan)
            ->test(KesehatanIndex::class)
            ->assertSet('tab', 'data');
    }
}
