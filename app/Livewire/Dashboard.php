<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Agama;
use App\Models\BackupLog;
use App\Models\DokumenSiswa;
use App\Models\Siswa;
use App\Models\SiswaProgramBantuan;
use App\Models\Settings;
use App\Models\TahunAjaran;
use App\Models\User;
use Livewire\Component;

class Dashboard extends Component
{
    public int $totalUsers = 0;
    public int $totalRoles = 0;
    public bool $isInstalled = false;
    public string $tahunAjaranAktif = 'Belum diatur';

    // --- Statistik peserta didik (real-time dari database) ---
    public int $totalSiswa = 0;
    public int $siswaAktif = 0;
    public int $siswaLulus = 0;
    public int $siswaPindah = 0;
    public int $siswaKeluar = 0;
    public int $siswaLayakPip = 0;
    public int $siswaPenerimaKip = 0;

    // --- Dokumen kelengkapan ---
    public int $dokumenLengkap = 0;
    public int $dokumenBelumLengkap = 0;

    // --- Dokumen (jumlah total berkas) ---
    public int $totalDokumen = 0;

    // --- Persentase kelengkapan dokumen (0-100) ---
    public int $completionRate = 0;

    // --- Backup ---
    public string $backupStatus = 'belum ada';
    public string $lastBackupAt = '---';
    public int $retentionDays = 30;

    // --- Bantuan ringkas ---
    public int $totalBantuanRecords = 0;
    public float $totalBantuanDana = 0;

    // --- Grafik akademik (untuk di-plot di view) ---
    public array $statusDistribution = [];
    public array $genderDistribution = [];
    public array $yearDistribution = [];
    public array $agamaDistribution = [];

    // --- Riwayat terbaru & cek kecil ---
    public array $timelineItems = [];
    public array $systemChecks = [];

    public function mount(): void
    {
        $this->totalUsers = User::count();
        $this->totalRoles = \Spatie\Permission\Models\Role::count();
        $this->isInstalled = file_exists(storage_path('app/installed.lock'));

        // Tahun ajaran aktif
        $tahunAjaran = TahunAjaran::where('aktif', true)->first();
        if ($tahunAjaran) {
            $this->tahunAjaranAktif = $tahunAjaran->tahun_ajaran;
        }

        // ── Statistik siswa ──
        $this->totalSiswa = Siswa::count();
        $this->siswaAktif   = Siswa::aktif()->count();
        $this->siswaLulus   = Siswa::where('status', 'lulus')->count();
        $this->siswaPindah  = Siswa::where('status', 'pindah')->count();
        $this->siswaKeluar  = Siswa::where('status', 'keluar')->count();
        $this->siswaLayakPip   = Siswa::where('layak_pip', true)->count();
        $this->siswaPenerimaKip = Siswa::where('penerima_kip', true)->count();

        // ── Grafik distribusi status ──
        $rows = Siswa::select('status', \Illuminate\Support\Facades\DB::raw('count(*) as c'))
            ->groupBy('status')
            ->pluck('c', 'status')
            ->toArray();
        $statusLabels = ['aktif' => 'Aktif', 'lulus' => 'Lulus', 'pindah' => 'Pindah', 'keluar' => 'Keluar'];
        foreach ($statusLabels as $key => $label) {
            $this->statusDistribution[] = [
                'label' => $label,
                'value' => (int) ($rows[$key] ?? 0),
                'bar' => match ($key) {
                    'aktif' => 'var(--color-brand-500)',
                    'lulus' => 'var(--color-sky-500, #0ea5e9)',
                    'pindah' => 'var(--color-amber-500, #f59e0b)',
                    default => 'var(--color-red-500, #ef4444)',
                },
            ];
        }

        // ── Grafik jenis kelamin ──
        $rows = Siswa::select('jenis_kelamin', \Illuminate\Support\Facades\DB::raw('count(*) as c'))
            ->groupBy('jenis_kelamin')
            ->pluck('c', 'jenis_kelamin')
            ->toArray();
        foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $key => $label) {
            $this->genderDistribution[] = [
                'label' => $label,
                'value' => (int) ($rows[$key] ?? 0),
                'bar' => $key === 'L' ? 'var(--color-sky-500, #0ea5e9)' : 'var(--color-rose-500, #f43f5e)',
            ];
        }

        // ── Grafik tahun masuk ──
        $rows = Siswa::select('tahun_masuk', \Illuminate\Support\Facades\DB::raw('count(*) as c'))
            ->whereNotNull('tahun_masuk')
            ->groupBy('tahun_masuk')
            ->orderByDesc('tahun_masuk')
            ->pluck('c', 'tahun_masuk')
            ->toArray();
        foreach ($rows as $year => $count) {
            $this->yearDistribution[] = ['label' => (string) $year, 'value' => (int) $count, 'bar' => 'var(--color-brand-500)'];
        }

        // ── Grafik agama ──
        $agamaIds = Siswa::select('agama_id', \Illuminate\Support\Facades\DB::raw('count(*) as c'))
            ->whereNotNull('agama_id')
            ->groupBy('agama_id')
            ->pluck('c', 'agama_id')
            ->toArray();
        foreach ($agamaIds as $agamaId => $count) {
            $agama = Agama::find($agamaId);
            $this->agamaDistribution[] = [
                'label' => $agama?->label ?: 'Tidak diketahui',
                'value' => (int) $count,
                'bar' => 'var(--color-brand-500)',
            ];
        }

        // ── Dokumen kelengkapan (wajib: akta_kelahiran + kk) ──
        $wajib = DokumenSiswa::JENIS_WAJIB;
        $siswaWithDocs = Siswa::whereHas('dokumenSiswa', function ($q) use ($wajib) {
            $q->whereIn('jenis', $wajib);
        })->get();

        $lengkap = 0;
        foreach ($siswaWithDocs as $s) {
            $jenis = $s->dokumenSiswa->pluck('jenis')->toArray();
            if (count(array_intersect($wajib, $jenis)) === count($wajib)) {
                $lengkap++;
            }
        }
        $this->dokumenLengkap = $lengkap;
        $this->dokumenBelumLengkap = max(0, $this->totalSiswa - $lengkap);

        // ── Dokumen (jumlah total berkas) & Persentase kelengkapan ──
        $this->totalDokumen = DokumenSiswa::count();
        $this->completionRate = $this->totalSiswa > 0 ? (int) round(($this->dokumenLengkap / $this->totalSiswa) * 100) : 0;

        // ── Bantuan info ringkas ──
        $this->totalBantuanRecords = SiswaProgramBantuan::count();
        $this->totalBantuanDana = SiswaProgramBantuan::sum('besaran_dana') ?? 0;

        // ── Backup status ──
        $latestLog = BackupLog::query()
            ->where('type', 'backup')
            ->latest('started_at')
            ->first();
        if ($latestLog) {
            $this->backupStatus = $latestLog->status ?? 'belum ada';
            $this->lastBackupAt = $latestLog->started_at?->format('d/m/Y H:i') ?? '---';
        }
        $this->retentionDays = (int) Settings::get('backup.retention_days', 30);

        // ── Timeline aktivitas ──
        $timeline = [];
        if ($latestLog) {
            $timeline[] = [
                'type' => 'backup',
                'title' => 'Backup Database',
                'time' => $latestLog->started_at?->format('d/m/Y H:i') ?? '',
                'description' => 'Status: '.ucfirst((string) $latestLog->status).'. '.
                    ($latestLog->status === 'success'
                        ? 'File: '.($latestLog->filename ?: '-').' ('.number_format((int) ($latestLog->size_bytes ?? 0)).' byte)'
                        : ($latestLog->error_message ?: 'Proses gagal.')),
            ];
        }
        $latestSiswa = Siswa::latest('created_at')->first();
        if ($latestSiswa) {
            $timeline[] = [
                'type' => 'siswa',
                'title' => 'Data Siswa Terbaru',
                'time' => $latestSiswa->created_at?->format('d/m/Y H:i') ?? '',
                'description' => $latestSiswa->nama_lengkap.' (NISN: '.($latestSiswa->nisn ?: '-').')',
            ];
        }
        if (empty($timeline)) {
            $timeline[] = [
                'type' => 'lainnya',
                'title' => 'Belum ada aktivitas',
                'time' => '',
                'description' => 'Data aktivitas akan muncul di sini.',
            ];
        }
        $this->timelineItems = $timeline;

        // ── Cek sistem kecil (hanya 2-3 item) ──
        $this->systemChecks = [
            ['label' => 'Database terhubung', 'ok' => true],
            ['label' => 'Tahun ajaran aktif', 'ok' => $this->tahunAjaranAktif !== 'Belum diatur'],
            ['label' => 'Backup tersedia', 'ok' => $this->backupStatus === 'success'],
        ];
    }

    public function render()
    {
        return view('livewire.dashboard')
            ->layout('layouts.app', [
                'title' => 'Dashboard',
            ]);
    }
}