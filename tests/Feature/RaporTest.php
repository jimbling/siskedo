<?php

namespace Tests\Feature;

use App\Livewire\Akademik\RaporIndex;
use App\Livewire\Akademik\RaporPengaturan;
use App\Livewire\Akademik\RaporShow;
use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Rapor;
use App\Models\RaporNilai;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Rapor\RaporImportService;
use App\Services\Rapor\RaporThreshold;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RaporTest extends TestCase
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

    private function buatSiswa(string $nisn, string $nama): Siswa
    {
        return Siswa::factory()->create([
            'nisn' => $nisn,
            'nama_lengkap' => $nama,
        ]);
    }

    /**
     * Buat file leger Excel sintetis (data dummy) dengan struktur seperti leger sekolah.
     */
    private function buatLegerDummy(array $siswa, array $kodeMapel = ['PAIDBP', 'PPDK', 'BI', 'MU', 'PJODK', 'SB', 'MLBD', 'GKS']): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'LEGER NILAI SINTETIS');
        $sheet->setCellValue('A2', 'Kelas 1 - Semester Ganjil - Tahun Ajaran 2026/2027');

        // Header baris 4-5.
        $sheet->setCellValue('A4', 'NO');
        $sheet->setCellValue('B4', 'NAMA SISWA');
        $sheet->setCellValue('C4', 'NISN');
        $sheet->setCellValue('D4', 'NIS');
        $sheet->setCellValue('E4', 'Mata Pelajaran');
        $sheet->setCellValue('N4', 'Ketidakhadiran');
        $sheet->setCellValue('Q4', 'Ekstrakurikuler');

        $sheet->setCellValue('E5', $kodeMapel[0]);
        $col = 'F';
        foreach (array_slice($kodeMapel, 1) as $kode) {
            $sheet->setCellValue($col.'5', $kode);
            $col++;
        }
        // Kolom ketidakhadiran & ekskul pada baris 5.
        $sheet->setCellValue('N5', 'Sakit');
        $sheet->setCellValue('O5', 'Izin');
        $sheet->setCellValue('P5', 'Alpa');
        $sheet->setCellValue('Q5', 'TBTQ');

        $row = 6;
        $no = 1;
        foreach ($siswa as $item) {
            $sheet->setCellValue('A'.$row, $no);
            $sheet->setCellValue('B'.$row, $item['nama']);
            $sheet->setCellValue('C'.$row, $item['nisn']);
            $sheet->setCellValue('D'.$row, $item['nis'] ?? '100'.$no);
            $col = 'E';
            foreach ($item['nilai'] as $nilai) {
                $sheet->setCellValue($col.$row, $nilai);
                $col++;
            }
            $sheet->setCellValue('N'.$row, $item['sakit'] ?? 1);
            $sheet->setCellValue('O'.$row, $item['izin'] ?? 0);
            $sheet->setCellValue('P'.$row, $item['alpa'] ?? 0);
            $sheet->setCellValue('Q'.$row, $item['ekskul'] ?? 'B');
            $row++;
            $no++;
        }

        // Legenda mapel setelah data siswa.
        $legend = [
            'PAIDBP' => 'Pendidikan Agama dan Budi Pekerti',
            'PPDK' => 'Pendidikan Pancasila',
            'BI' => 'Bahasa Indonesia',
            'MU' => 'Matematika',
            'PJODK' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)',
            'SB' => 'Seni Budaya',
            'MLBD' => 'Bahasa Jawa',
            'GKS' => 'Guru Kelas SD/MI/SLB',
        ];
        foreach ($legend as $kode => $nama) {
            $sheet->setCellValue('A'.$row, $kode.' : '.$nama);
            $row++;
        }

        $path = tempnam(sys_get_temp_dir(), 'leger_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    public function test_mapel_default_dan_permission_rapor_tersedia(): void
    {
        $this->assertGreaterThanOrEqual(9, MataPelajaran::query()->count());
        foreach (['rapor.view', 'rapor.import', 'rapor.manage'] as $perm) {
            $this->assertDatabaseHas('permissions', ['name' => $perm, 'guard_name' => 'web']);
        }

        $bi = MataPelajaran::query()->where('kode', 'BI')->first();
        $this->assertNotNull($bi);
        $this->assertSame('Bahasa Indonesia', $bi->nama);
        $this->assertContains('BI', $bi->aliasList());

        $this->assertDatabaseHas('mata_pelajaran', ['kode' => 'IPAS', 'nama' => 'Ilmu Pengetahuan Alam dan Sosial (IPAS)']);
        $this->assertDatabaseHas('mata_pelajaran', ['kode' => 'BING', 'nama' => 'Bahasa Inggris']);
    }

    public function test_pratinjau_pdf_mengenali_mapel_ipas_dan_bahasa_inggris(): void
    {
        $ta = $this->buatTahunAjaran();
        $this->buatSiswa('7000000001', 'Siswa PDF Dummy');

        $service = new RaporImportService();
        $parsed = [
            'meta' => ['sumber' => 'pdf'],
            'siswa' => [[
                'nama' => 'SISWA PDF DUMMY',
                'nisn' => '7000000001',
                'nis' => '1001',
                'kelas' => 'Kelas 3',
                'tingkat' => 3,
                'fase' => 'B',
                'semester' => 'Ganjil',
                'tahun_ajaran' => '2026/2027',
                'nilai' => [
                    ['nama_mapel' => 'Pendidikan Agama dan Budi Pekerti', 'nilai' => 85, 'capaian_kompetensi' => 'Baik'],
                    ['nama_mapel' => 'Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'nilai' => 80, 'capaian_kompetensi' => 'Baik'],
                    ['nama_mapel' => 'Bahasa Inggris', 'nilai' => 84, 'capaian_kompetensi' => 'Baik'],
                ],
                'ekstrakurikuler' => [['nama' => 'Karate', 'keterangan' => 'Baik']],
                'sakit' => 0,
                'izin' => 0,
                'alpa' => 0,
            ]],
        ];

        $pratinjau = $service->siapkanPratinjau($parsed, $ta->id, 'Ganjil');
        $row = $pratinjau['baris'][0];

        $this->assertTrue($row['ditemukan']);
        $this->assertFalse($row['nama_beda']);
        $this->assertFalse($row['lewati']);
        $this->assertSame([], $row['mapel_tak_dikenal']);
        $this->assertCount(3, $row['nilai']);
        $this->assertSame(['PAIDBP', 'IPAS', 'BING'], array_column($row['nilai'], 'kode'));
        $this->assertSame('Karate', $row['ekstrakurikuler'][0]['nama']);
    }

    public function test_threshold_default_dan_batas_perlu_perhatian(): void
    {
        $this->assertSame(75.0, RaporThreshold::ambang());
        $this->assertTrue(RaporThreshold::perluPerhatian(74.99));
        $this->assertFalse(RaporThreshold::perluPerhatian(75.0));
        $this->assertFalse(RaporThreshold::perluPerhatian(null));

        RaporThreshold::simpan(80);
        $this->assertSame(80.0, RaporThreshold::ambang());
        $this->assertTrue(RaporThreshold::perluPerhatian(79.5));
        $this->assertFalse(RaporThreshold::perluPerhatian(80.0));
        $this->assertDatabaseHas('settings', ['key' => RaporThreshold::SETTING_KEY, 'value' => '80']);
    }

    public function test_parse_leger_excel_dummy_dan_pratinjau_pencocokan(): void
    {
        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 1]);
        $this->buatSiswa('1000000001', 'Siti Dummy Aminah');
        $this->buatSiswa('1000000002', 'Budi Dummy Santoso');
        // Tidak ada di database: 1000000003.

        $path = $this->buatLegerDummy([
            // Nama di berkas beda kapitalisasi/spasi -> tetap cocok, bukan konflik.
            ['nama' => 'siti  dummy aminah', 'nisn' => '1000000001', 'nilai' => [85, 80, 78, 70, 82, 88, 76, '']],
            // Nama berbeda -> konflik nama_beda.
            ['nama' => 'Nama Berbeda Dummy', 'nisn' => '1000000002', 'nilai' => [75, 74, 60, 75, 80, 90, 70, '']],
            // NISN tidak terdaftar -> tidak ditemukan.
            ['nama' => 'Siswa Hantu Dummy', 'nisn' => '1000000003', 'nilai' => [80, 80, 80, 80, 80, 80, 80, '']],
        ]);

        try {
            $service = new RaporImportService();
            $parsed = $service->parseExcel($path);

            $this->assertSame('excel', $parsed['meta']['sumber']);
            $this->assertCount(3, $parsed['siswa']);
            // Kolom GKS kosong tidak dianggap mapel (hanya 7 mapel bernilai).
            $this->assertCount(7, $parsed['siswa'][0]['nilai']);

            $pratinjau = $service->siapkanPratinjau($parsed, $ta->id, 'Ganjil');
            $this->assertCount(3, $pratinjau['baris']);

            $baris1 = $pratinjau['baris'][0];
            $this->assertTrue($baris1['ditemukan']);
            $this->assertFalse($baris1['nama_beda']);
            $this->assertFalse($baris1['lewati']);
            $this->assertFalse($baris1['akan_menimpa']);
            $this->assertCount(7, $baris1['nilai']);
            $biId = MataPelajaran::query()->where('kode', 'BI')->value('id');
            $bi = collect($baris1['nilai'])->firstWhere('mata_pelajaran_id', $biId);
            $this->assertNotNull($bi);
            $this->assertEquals(78.0, $bi['nilai']);
            $this->assertSame(1, $baris1['sakit']);
            $this->assertSame('B', $baris1['ekstrakurikuler'][0]['nilai'] ?? null);

            $baris2 = $pratinjau['baris'][1];
            $this->assertTrue($baris2['ditemukan']);
            $this->assertTrue($baris2['nama_beda']);
            $this->assertFalse($baris2['lewati']);
            // Tanpa konfirmasi nama beda, baris tidak disimpan.
            $baris3 = $pratinjau['baris'][2];
            $this->assertFalse($baris3['ditemukan']);
            $this->assertTrue($baris3['lewati']);
            $this->assertNull($baris3['siswa_id']);

            // Simpan: baris 1 & 2 (dengan terima nama beda), baris 3 unknown tidak tersimpan.
            $pratinjau['baris'][1]['terima_nama_beda'] = true;
            $hasil = $service->simpan($pratinjau['baris'], $ta->id, 'Ganjil', $kelas->id, 'excel');

            $this->assertSame(2, $hasil['baru']);
            $this->assertSame(0, $hasil['ditimpa']);
            $this->assertSame(1, $hasil['dilewati']);
            $this->assertDatabaseCount('rapor', 2);
            $this->assertDatabaseCount('rapor_nilai', 14);
            $this->assertDatabaseHas('rapor', ['siswa_id' => $baris1['siswa_id'], 'tahun_ajaran_id' => $ta->id, 'semester' => 'Ganjil', 'sumber' => 'excel', 'kelas_id' => $kelas->id, 'tingkat' => 1, 'fase' => 'A']);
            $this->assertDatabaseHas('audit_logs', ['event' => 'rapor.import']);
            $this->assertSame(2, AuditLog::query()->where('event', 'rapor.import')->count());
        } finally {
            @unlink($path);
        }
    }

    public function test_konflik_nama_beda_tidak_disimpan_tanpa_konfirmasi_dan_overwrite_menimpa(): void
    {
        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 2]);
        $siswa = $this->buatSiswa('2000000001', 'Dewi Dummy Lestari');
        $bi = MataPelajaran::query()->where('kode', 'BI')->firstOrFail();

        $existing = Rapor::factory()->create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas->id,
            'tingkat' => 2,
            'semester' => 'Ganjil',
            'sumber' => 'manual',
        ]);
        RaporNilai::query()->create([
            'rapor_id' => $existing->id,
            'mata_pelajaran_id' => $bi->id,
            'nilai' => 55,
        ]);

        $path = $this->buatLegerDummy([
            ['nama' => 'Nama Salah Dummy', 'nisn' => '2000000001', 'nilai' => [90, 90, 92, 90, 90, 90, 90, '']],
        ]);

        try {
            $service = new RaporImportService();
            $parsed = $service->parseExcel($path);
            $pratinjau = $service->siapkanPratinjau($parsed, $ta->id, 'Ganjil');
            $row = $pratinjau['baris'][0];

            $this->assertTrue($row['nama_beda']);
            $this->assertTrue($row['akan_menimpa']);

            $hasil = $service->simpan([$row], $ta->id, 'Ganjil', $kelas->id, 'excel');
            $this->assertSame(0, $hasil['baru']);
            $this->assertSame(0, $hasil['ditimpa']);
            $this->assertSame(1, $hasil['dilewati']);
            $this->assertEquals(55.0, (float) $existing->nilai()->first()->nilai);

            $row['terima_nama_beda'] = true;
            $hasil = $service->simpan([$row], $ta->id, 'Ganjil', $kelas->id, 'excel');
            $this->assertSame(0, $hasil['baru']);
            $this->assertSame(1, $hasil['ditimpa']);
            $this->assertDatabaseCount('rapor', 1);
            $this->assertEquals(92.0, (float) $existing->nilai()->where('mata_pelajaran_id', $bi->id)->first()->nilai);
            $this->assertDatabaseHas('audit_logs', ['event' => 'rapor.import.timpa']);

            // Pratinjau ulang kini menandai akan_menimpa.
            $pratinjau2 = $service->siapkanPratinjau($parsed, $ta->id, 'Ganjil');
            $this->assertTrue($pratinjau2['baris'][0]['akan_menimpa']);
        } finally {
            @unlink($path);
        }
    }

    public function test_cocokkan_ulang_nisn_manual_di_pratinjau(): void
    {
        $ta = $this->buatTahunAjaran();
        $siswa = $this->buatSiswa('3000000001', 'Andi Dummy');
        $service = new RaporImportService();

        $row = [
            'nama' => 'Andi Dummy',
            'nisn_input' => '3000000999',
            'nilai' => [['mata_pelajaran_id' => 1, 'nilai' => 80]],
            'mapel_tak_dikenal' => [],
            'lewati' => true,
        ];
        $row = $service->cocokkanUlangBaris($row, $ta->id, 'Ganjil');
        $this->assertFalse($row['ditemukan']);
        $this->assertTrue($row['lewati']);

        $row['nisn_input'] = '3000000001';
        $row = $service->cocokkanUlangBaris($row, $ta->id, 'Ganjil');
        $this->assertTrue($row['ditemukan']);
        $this->assertSame($siswa->id, $row['siswa_id']);
        $this->assertFalse($row['nama_beda']);
        $this->assertFalse($row['lewati']);
    }

    public function test_halaman_rapor_memerlukan_permission(): void
    {
        $this->buatTahunAjaran();

        $tanpaIzin = $this->buatUser([]);
        $this->actingAs($tanpaIzin)->get(route('akademik.rapor'))->assertForbidden();

        $viewer = $this->buatUser(['rapor.view']);
        $this->actingAs($viewer)->get(route('akademik.rapor'))->assertOk();
        $this->actingAs($viewer)->get(route('akademik.rapor.pengaturan'))->assertForbidden();
    }

    public function test_pengaturan_ambang_dan_mapel_livewire(): void
    {
        $admin = $this->buatUser(['rapor.view', 'rapor.manage']);
        $this->actingAs($admin);

        Livewire::test(RaporPengaturan::class)
            ->set('ambang', '78')
            ->call('simpanAmbang')
            ->assertHasNoErrors();

        $this->assertSame(78.0, RaporThreshold::ambang());
        $this->assertDatabaseHas('audit_logs', ['event' => 'rapor.settings.threshold']);

        Livewire::test(RaporPengaturan::class)
            ->set('kode', 'baru')
            ->set('nama', 'Mapel Baru Dummy')
            ->set('alias', 'MB, Mapel Baru')
            ->set('urutan', 80)
            ->set('isAktif', true)
            ->call('simpanMapel')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mata_pelajaran', ['kode' => 'BARU', 'nama' => 'Mapel Baru Dummy']);
    }

    public function test_index_dan_detail_rapor_livewire_termasuk_edit_dengan_audit(): void
    {
        $admin = $this->buatUser(['rapor.view', 'rapor.import', 'rapor.manage']);
        $this->actingAs($admin);

        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 1]);
        $siswa = $this->buatSiswa('4000000001', 'Rina Dummy');
        $bi = MataPelajaran::query()->where('kode', 'BI')->firstOrFail();

        $rapor = Rapor::factory()->create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas->id,
            'tingkat' => 1,
            'semester' => 'Ganjil',
        ]);
        $nilai = RaporNilai::query()->create([
            'rapor_id' => $rapor->id,
            'mata_pelajaran_id' => $bi->id,
            'nilai' => 70,
            'capaian_kompetensi' => 'Awal',
        ]);

        Livewire::test(RaporIndex::class)
            ->assertOk()
            ->assertSee('Rina Dummy')
            ->set('tab', 'analitik')
            ->assertSee('Distribusi Rata-rata Rapor')
            ->assertSee('Rata-rata per Mata Pelajaran')
            ->set('tab', 'impor')
            ->assertSee('Pratinjau');

        $this->actingAs($admin)
            ->get(route('akademik.rapor.show', $rapor))
            ->assertOk();

        Livewire::test(RaporShow::class, ['rapor' => $rapor])
            ->call('aktifkanEdit')
            ->set("nilaiInput.{$bi->id}.nilai", '85')
            ->set("nilaiInput.{$bi->id}.capaian_kompetensi", 'Sudah diperbaiki')
            ->set('catatanWaliKelas', 'Catatan dummy baru')
            ->call('simpanRapor')
            ->assertHasNoErrors();

        $nilai->refresh();
        $this->assertEquals(85.0, (float) $nilai->nilai);
        $this->assertSame('Sudah diperbaiki', $nilai->capaian_kompetensi);
        $this->assertDatabaseHas('audit_logs', ['event' => 'rapor.update']);
    }

    public function test_view_only_tidak_bisa_mengedit_rapor(): void
    {
        $viewer = $this->buatUser(['rapor.view']);
        $this->actingAs($viewer);

        $rapor = Rapor::factory()->create();
        Livewire::test(RaporShow::class, ['rapor' => $rapor])
            ->call('aktifkanEdit')
            ->assertForbidden();
    }

    public function test_siswa_detail_menampilkan_riwayat_rapor_untuk_pemilik_izin(): void
    {
        $ta = $this->buatTahunAjaran();
        $siswa = $this->buatSiswa('5000000001', 'Tono Dummy');
        $rapor = Rapor::factory()->create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => 'Ganjil',
        ]);
        $bi = MataPelajaran::query()->where('kode', 'BI')->firstOrFail();
        RaporNilai::query()->create([
            'rapor_id' => $rapor->id,
            'mata_pelajaran_id' => $bi->id,
            'nilai' => 68,
        ]);

        $user = $this->buatUser(['siswa.view', 'rapor.view']);
        $this->actingAs($user)
            ->get(route('buku-induk.show', $siswa))
            ->assertOk()
            ->assertSee('Riwayat Rapor')
            ->assertSee('Bahasa Indonesia')
            ->assertSee('68,00');

        $tanpaRapor = $this->buatUser(['siswa.view']);
        $this->actingAs($tanpaRapor)
            ->get(route('buku-induk.show', $siswa))
            ->assertOk()
            ->assertDontSee('Riwayat Rapor');
    }

    public function test_unggah_leger_via_livewire_menghasilkan_pratinjau(): void
    {
        $admin = $this->buatUser(['rapor.view', 'rapor.import', 'rapor.manage']);
        $this->actingAs($admin);

        $ta = $this->buatTahunAjaran();
        $kelas = Kelas::factory()->create(['tingkat' => 1]);
        $this->buatSiswa('6000000001', 'Siswa Unggah Dummy');

        $path = $this->buatLegerDummy([
            ['nama' => 'Siswa Unggah Dummy', 'nisn' => '6000000001', 'nilai' => [80, 80, 80, 80, 80, 80, 80, '']],
        ]);

        try {
            $file = \Illuminate\Http\UploadedFile::fake()->createWithContent(
                'leger.xlsx',
                file_get_contents($path),
            );

            Livewire::test(RaporIndex::class)
                ->set('tab', 'impor')
                ->set('importTahunAjaranId', $ta->id)
                ->set('importSemester', 'Ganjil')
                ->set('importKelasId', $kelas->id)
                ->set('importFile', $file)
                ->call('unggahImport')
                ->assertHasNoErrors()
                ->assertSet('importError', null)
                ->assertCount('pratinjau', 1)
                ->assertSet('importSumber', 'excel')
                ->call('bukaKonfirmasiSimpan')
                ->call('simpanImport')
                ->assertHasNoErrors();

            $this->assertDatabaseHas('rapor', ['siswa_id' => Siswa::query()->where('nisn', '6000000001')->value('id'), 'tahun_ajaran_id' => $ta->id]);
        } finally {
            @unlink($path);
        }
    }

    public function test_parse_pdf_menolak_berkas_tidak_ada_dan_skrip_hilang(): void
    {
        $service = new RaporImportService();
        $this->expectException(\RuntimeException::class);
        $service->parsePdf(sys_get_temp_dir().'/tidak-ada-'.uniqid().'.pdf');
    }
}
