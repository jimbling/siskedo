<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Rapor;
use App\Models\TahunAjaran;
use App\Services\Rapor\ErapBridgeClient;
use App\Services\Rapor\ErapBridgeException;
use App\Services\Rapor\ErapRaporSyncService;
use Illuminate\Console\Command;

class ErapBridgeSyncCommand extends Command
{
    protected $signature = 'erapor:tarik
        {semester_id? : ID semester e-Rapor (mis. 20261). Kosong = tampilkan daftar semester}
        {--tahun-ajaran= : ID tahun ajaran SISKEDO (opsional; default dicocokkan otomatis)}
        {--semester= : Ganjil|Genap (opsional; default dari semester e-Rapor)}
        {--dry-run : Hanya pratinjau, tidak menyimpan}
        {--force : Simpan tanpa konfirmasi interaktif}';

    protected $description = 'Tarik data rapor dari Bridge e-Rapor ke SISKEDO (pratinjau lalu simpan)';

    public function handle(ErapBridgeClient $client, ErapRaporSyncService $sync): int
    {
        $semesterId = $this->argument('semester_id');

        try {
            $semesters = $client->semesters();
        } catch (ErapBridgeException $e) {
            $this->error('GAGAL: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! $semesterId) {
            $this->info('Daftar semester dari Bridge e-Rapor:');
            $this->table(
                ['Semester ID', 'Nama Semester', 'Tahun Ajaran', 'Semester', 'Aktif'],
                array_map(static fn (array $s): array => [
                    $s['semester_id'] ?? '-',
                    $s['nama_semester'] ?? '-',
                    $s['tahun_ajaran'] ?? '-',
                    $s['semester_label'] ?? '-',
                    (string) (($s['periode_aktif'] ?? '') === '1' ? 'ya' : 'tidak'),
                ], $semesters)
            );
            $this->line('Contoh: php artisan erapor:tarik 20261 --dry-run');

            return self::SUCCESS;
        }

        $semesterInfo = null;
        foreach ($semesters as $s) {
            if ((string) ($s['semester_id'] ?? '') === (string) $semesterId) {
                $semesterInfo = $s;
                break;
            }
        }
        if (! $semesterInfo) {
            $this->error("Semester {$semesterId} tidak ditemukan di Bridge e-Rapor.");

            return self::FAILURE;
        }

        $tahunAjaran = null;
        if ($this->option('tahun-ajaran')) {
            $tahunAjaran = TahunAjaran::query()->find((int) $this->option('tahun-ajaran'));
            if (! $tahunAjaran) {
                $this->error('Tahun ajaran SISKEDO dengan ID '.$this->option('tahun-ajaran').' tidak ditemukan.');

                return self::FAILURE;
            }
        } else {
            $tahunAjaran = $sync->tahunAjaranUntuk($semesterInfo);
            if (! $tahunAjaran) {
                $nama = (string) ($semesterInfo['tahun_ajaran'] ?? '-');
                $this->error("Tahun ajaran {$nama} belum ada di SISKEDO. Tambahkan dulu atau pakai --tahun-ajaran=ID.");

                return self::FAILURE;
            }
        }

        $semester = $this->option('semester') ?: $sync->semesterSiskedo($semesterInfo);
        if (! in_array($semester, Rapor::SEMESTERS, true)) {
            $this->error('Nilai --semester harus Ganjil atau Genap.');

            return self::FAILURE;
        }

        $this->info("Menarik pratinjau rapor e-Rapor {$semesterId} → SISKEDO {$tahunAjaran->tahun_ajaran} {$semester}...");

        try {
            $hasil = $sync->pratinjau((string) $semesterId, (int) $tahunAjaran->id, $semester);
        } catch (ErapBridgeException|\Throwable $e) {
            $this->error('GAGAL: '.$e->getMessage());

            return self::FAILURE;
        }

        $baris = $hasil['baris'];
        $siap = 0;
        $menimpa = 0;
        foreach ($baris as $row) {
            if (! empty($row['lewati']) || empty($row['ditemukan']) || empty($row['siswa_id'])) {
                continue;
            }
            if (! empty($row['nama_beda'])) {
                continue;
            }
            if (empty($row['nilai'])) {
                continue;
            }
            $siap++;
            if (! empty($row['akan_menimpa'])) {
                $menimpa++;
            }
        }

        foreach ($hasil['peringatan'] as $w) {
            $this->warn('- '.$w);
        }

        $this->line('Total siswa e-Rapor: '.count($baris)." | siap disimpan: {$siap} | akan ditimpa: {$menimpa}");

        $tabel = [];
        foreach (array_slice($baris, 0, 30) as $row) {
            $status = 'Siap';
            if (! empty($row['lewati'])) {
                $status = 'Dilewati';
            } elseif (! empty($row['nama_beda'])) {
                $status = 'Nama beda';
            } elseif (! empty($row['akan_menimpa'])) {
                $status = 'Timpa';
            }
            $tabel[] = [
                $row['nisn'] ?? '-',
                $row['nama'] ?? '-',
                $row['kelas'] ?? '-',
                $row['siswa_nama'] ?? '-',
                $status,
                count($row['nilai'] ?? []),
            ];
        }
        if ($tabel !== []) {
            $this->table(['NISN', 'Nama (e-Rapor)', 'Kelas', 'Siswa SISKEDO', 'Status', 'Jumlah Nilai'], $tabel);
            if (count($baris) > 30) {
                $this->line('... dan '.(count($baris) - 30).' baris lainnya (tidak ditampilkan di CLI).');
            }
        }

        if ($this->option('dry-run')) {
            $this->info('Mode --dry-run: tidak ada data yang disimpan.');

            return self::SUCCESS;
        }

        if ($siap === 0) {
            $this->warn('Tidak ada baris yang siap disimpan.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Simpan {$siap} rapor ke SISKEDO?".($menimpa > 0 ? " {$menimpa} akan ditimpa." : ''))) {
            $this->line('Dibatalkan.');

            return self::SUCCESS;
        }

        try {
            $simpan = $sync->simpan($baris, (int) $tahunAjaran->id, $semester, null, (string) $semesterId);
        } catch (\Throwable $e) {
            $this->error('GAGAL menyimpan: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Selesai: {$simpan['baru']} rapor baru, {$simpan['ditimpa']} ditimpa, {$simpan['dilewati']} dilewati.");

        $arsip = (array) ($simpan['arsip'] ?? []);
        if (($arsip['jumlah_arsip'] ?? 0) > 0) {
            $this->info('Arsip PDF: '.$arsip['jumlah_arsip'].' kelas ('.$arsip['jumlah_siswa'].' siswa).');
        }
        foreach ((array) ($arsip['pesan'] ?? []) as $pesan) {
            $this->warn('- '.$pesan);
        }

        return self::SUCCESS;
    }
}
