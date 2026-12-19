<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\BackupLog;
use App\Models\DokumenSiswa;
use App\Models\Kelas;
use App\Models\PengukuranPeriodik;
use App\Models\Rapor;
use App\Models\RaporArsip;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use App\Models\SiswaProgramBantuan;
use App\Models\Settings;
use App\Models\TahunAjaran;
use App\Services\Health\KesehatanAnalyticsService;
use App\Services\Rapor\RaporAnalyticsService;
use App\Services\Rapor\RaporThreshold;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Dashboard extends Component
{
    // Banner / identitas
    public string $sapaan = 'Selamat Datang';
    public string $namaPengguna = 'Administrator';
    public string $namaSekolah = 'SD Negeri Kedungrejo';
    public string $subSekolah = 'Kec. Pengasih, Kab. Kulon Progo, D.I. Yogyakarta';
    public string $tahunAjaranAktif = 'Belum diatur';
    public string $nowTime = '';
    public string $quote = '';
    public string $quoteAuthor = 'Catatan Pendidikan';

    // Statistik siswa (real)
    public int $totalSiswa = 0;
    public int $siswaAktif = 0;
    public int $siswaLaki = 0;
    public int $siswaPerempuan = 0;
    public int $siswaLulus = 0;
    public int $siswaPindah = 0;
    public int $siswaKeluar = 0;
    public int $siswaKip = 0;
    public int $siswaLayakPip = 0;
    public int $siswaBantuan = 0;

    // Akademik & perhatian kesehatan
    public int $totalKelas = 0;
    public int $totalDokumen = 0;
    public int $totalBantuanRecords = 0;
    public int $bmiKurus = 0;
    public int $bmiGemuk = 0;

    // Rapor peserta didik (TA aktif, fallback TA terakhir berdata)
    public string $raporTaLabel = '';
    public int $raporTotal = 0;
    public int $raporArsipTotal = 0;
    public int $raporCakupanSudah = 0;
    public int $raporCakupanTotal = 0;
    public ?float $raporRataRata = null;
    public int $raporPerluPerhatian = 0;
    public ?string $mapelTerendahNama = null;
    public ?float $mapelTerendahRata = null;
    public array $trenRapor = [];
    public array $distribusiRapor = [];
    public array $ringkasanKelasRapor = [];
    public array $mapelPerluPerhatianRapor = [];
    public array $siswaPerluPerhatianRapor = [];

    // Dokumen kelengkapan
    public int $dokumenLengkap = 0;
    public int $dokumenBelumLengkap = 0;
    public int $completionRate = 0;

    // Aktivitas
    public array $aktivitas = [];

    // Riwayat backup singkat (kartu kanan)
    public array $riwayatBackup = [];

    // Backward-compat properties (dipakai view lama / komponen lama jika masih ada)
    public bool $isInstalled = false;
    public int $totalRolesCount = 0;
    public string $backupStatus = 'belum ada';
    public string $lastBackupAt = '---';
    public int $retentionDays = 30;
    public float $totalBantuanDana = 0;
    public array $statusDistribution = [];
    public array $genderDistribution = [];
    public array $yearDistribution = [];
    public array $agamaDistribution = [];
    public array $timelineItems = [];
    public array $systemChecks = [];

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $now = Carbon::now('Asia/Jakarta');
        $this->nowTime = $now->format('H.i.s') . ' WIB';
        $hour = (int) $now->format('H');
        $this->sapaan = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat Pagi',
            $hour >= 11 && $hour < 15 => 'Selamat Siang',
            $hour >= 15 && $hour < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };

        $this->setDailyQuote($now);

        $user = auth()->user();
        $this->namaPengguna = $user?->name ?: 'Administrator';

        $sekolah = SchoolIdentity::query()->first();
        if ($sekolah) {
            $this->namaSekolah = $sekolah->nama_satuan_pendidikan ?: $this->namaSekolah;
            $alamat = trim((string) ($sekolah->alamat ?? ''));
            $this->subSekolah = $alamat !== '' ? $alamat : $this->subSekolah;
        }

        $ta = TahunAjaran::where('aktif', true)->first();
        $this->tahunAjaranAktif = $ta?->tahun_ajaran ? ('T.A. ' . $ta->tahun_ajaran) : 'Belum diatur';

        // Statistik siswa
        $this->totalSiswa = Siswa::count();
        $this->siswaAktif = Siswa::aktif()->count();
        $this->siswaLaki = Siswa::where('jenis_kelamin', 'L')->count();
        $this->siswaPerempuan = Siswa::where('jenis_kelamin', 'P')->count();
        $this->siswaLulus = Siswa::where('status', 'lulus')->count();
        $this->siswaPindah = Siswa::where('status', 'pindah')->count();
        $this->siswaKeluar = Siswa::where('status', 'keluar')->count();
        $this->siswaKip = Siswa::where('penerima_kip', true)->count();
        $this->siswaLayakPip = Siswa::where('layak_pip', true)->count();
        // Gabungan penerima KIP / layak PIP (satu kartu "Bantuan") — hindari hitung ganda siswa
        $this->siswaBantuan = Siswa::where(function ($q) {
            $q->where('penerima_kip', true)->orWhere('layak_pip', true);
        })->count();

        // Akademik
        $this->totalKelas = Kelas::where('is_active', true)->count();
        $this->totalDokumen = DokumenSiswa::count();
        $this->totalBantuanRecords = SiswaProgramBantuan::count();

        // Perhatian kesehatan (BMI indikator sederhana, pengukuran terakhir per siswa)
        $this->hitungPerhatianKesehatan();

        // Rapor peserta didik
        $this->hitungRapor();

        // Kelengkapan dokumen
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
        $this->completionRate = $this->totalSiswa > 0 ? (int) round(($this->dokumenLengkap / $this->totalSiswa) * 100) : 0;

        // Backward compat
        $this->isInstalled = file_exists(storage_path('app/installed.lock'));
        $this->totalUsers = \App\Models\User::count();
        $this->totalRoles = \Spatie\Permission\Models\Role::count();
        $this->totalRolesCount = $this->totalRoles;
        $this->totalBantuanDana = (float) (SiswaProgramBantuan::sum('besaran_dana') ?? 0);
        $latestLog = BackupLog::query()->where('type', 'backup')->latest('started_at')->first();
        $this->backupStatus = $latestLog?->status ?? 'belum ada';
        $this->lastBackupAt = $latestLog?->started_at?->format('d/m/Y H:i') ?? '---';
        $this->retentionDays = (int) Settings::get('backup.retention_days', 30);

        $this->buildAktivitas();
        $this->buildRiwayatBackup();
    }

    private function setDailyQuote(Carbon $now): void
    {
        $quotes = [
            ['q' => 'Pendidikan bukan sekadar mengisi wadah, tetapi menyalakan api.', 'a' => 'W.B. Yeats'],
            ['q' => 'Setiap anak adalah hidup yang unik, dan pendidikan membantu menumbuhkan potensinya.', 'a' => 'Ki Hadjar Dewantara'],
            ['q' => 'Mengajar adalah menyentuh kehidupan selamanya.', 'a' => 'Anonim'],
            ['q' => 'Data yang rapi hari ini adalah layanan pendidikan yang lebih baik esok hari.', 'a' => 'Tim SISKEDO'],
            ['q' => 'Pendidikan adalah senjata paling ampuh untuk mengubah dunia.', 'a' => 'Nelson Mandela'],
            ['q' => 'Guru yang baik menginspirasi harapan, menyalakan imajinasi, dan menanamkan cinta belajar.', 'a' => 'Brad Henry'],
            ['q' => 'Hal besar sering dimulai dari perhatian kecil yang dilakukan dengan konsisten.', 'a' => 'Catatan Sekolah'],
            ['q' => 'Tujuan pendidikan adalah memampukan anak agar mampu mengembangkan dirinya sendiri.', 'a' => 'Ki Hadjar Dewantara'],
            ['q' => 'Murid yang sehat dan bahagia akan lebih siap belajar dengan baik.', 'a' => 'Prinsip Layanan Sekolah'],
            ['q' => 'Satu langkah kecil mendata dengan benar, satu lompatan besar untuk layanan siswa.', 'a' => 'Tim SISKEDO'],
        ];

        $pick = $quotes[$now->dayOfYear % count($quotes)];
        $this->quote = $pick['q'];
        $this->quoteAuthor = $pick['a'];
    }

    private function hitungPerhatianKesehatan(): void
    {
        $analytics = new KesehatanAnalyticsService();
        $tahunAjaranAktif = TahunAjaran::where('aktif', true)->first();

        // Samakan scope dengan halaman Akademik > Kesehatan (default TA aktif): pengukuran terakhir per siswa.
        $latestSub = PengukuranPeriodik::query()
            ->select('siswa_id', DB::raw('MAX(tanggal_periode) as max_tanggal'))
            ->when($tahunAjaranAktif, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
            ->groupBy('siswa_id');

        $latest = PengukuranPeriodik::query()
            ->select('pengukuran_periodik.*')
            ->joinSub($latestSub, 'latest', function ($join) {
                $join->on('pengukuran_periodik.siswa_id', '=', 'latest.siswa_id')
                    ->on('pengukuran_periodik.tanggal_periode', '=', 'latest.max_tanggal');
            })
            ->join('siswa', 'siswa.id', '=', 'pengukuran_periodik.siswa_id')
            ->where('siswa.status', 'aktif')
            ->when($tahunAjaranAktif, fn ($q) => $q->where('pengukuran_periodik.tahun_ajaran_id', $tahunAjaranAktif->id))
            ->whereNotNull('pengukuran_periodik.tinggi_badan')
            ->whereNotNull('pengukuran_periodik.berat_badan')
            ->where('pengukuran_periodik.tinggi_badan', '>', 0)
            ->get(['pengukuran_periodik.siswa_id', 'pengukuran_periodik.tinggi_badan', 'pengukuran_periodik.berat_badan']);

        $kurus = 0;
        $gemuk = 0;

        foreach ($latest as $row) {
            $hasil = $analytics->analisisPengukuran($row);
            $key = $hasil['kategori']['key'] ?? null;

            if (in_array($key, ['sangat_kurus', 'kurus'], true)) {
                $kurus++;
            } elseif (in_array($key, ['gemuk', 'obesitas'], true)) {
                $gemuk++;
            }
        }

        $this->bmiKurus = $kurus;
        $this->bmiGemuk = $gemuk;
    }

    private function hitungRapor(): void
    {
        $ta = TahunAjaran::where('aktif', true)->first()
            ?? TahunAjaran::orderBy('id', 'desc')->first();

        $rapor = $ta
            ? Rapor::with(['nilai.mataPelajaran', 'kelas', 'siswa', 'tahunAjaran'])
                ->where('tahun_ajaran_id', $ta->id)
                ->get()
            : collect();

        $this->raporTaLabel = $ta?->tahun_ajaran ?: '-';
        $this->raporTotal = $rapor->count();
        $this->raporArsipTotal = RaporArsip::count();
        $this->raporCakupanSudah = $rapor->pluck('siswa_id')->unique()->count();
        $this->raporCakupanTotal = Siswa::aktif()->count();

        $analytics = new RaporAnalyticsService();
        $ambang = RaporThreshold::ambang();

        $ringkasan = $analytics->ringkasan($rapor, $ambang);
        $this->raporRataRata = $ringkasan['rata_rata'];
        $this->raporPerluPerhatian = $ringkasan['perlu_perhatian'];
        $this->mapelTerendahNama = $ringkasan['mapel_terendah']['nama'];
        $this->mapelTerendahRata = $ringkasan['mapel_terendah']['rata_rata'];

        $this->trenRapor = $analytics->trenSemester($rapor)
            ->map(fn (array $row) => [
                'label' => $row['label'],
                'rata_rata' => $row['rata_rata'],
            ])
            ->values()
            ->all();

        $this->distribusiRapor = $analytics->distribusi($rapor);

        $this->ringkasanKelasRapor = $analytics->ringkasanKelas($rapor, $ambang)
            ->map(fn (array $row) => [
                'label' => $row['label'],
                'jumlah' => $row['jumlah'],
                'rata_rata' => $row['rata_rata'],
                'perlu_perhatian' => $row['perlu_perhatian'],
            ])
            ->values()
            ->all();

        $this->mapelPerluPerhatianRapor = $analytics->rataRataPerMapel($rapor, $ambang)
            ->take(5)
            ->map(fn (array $row) => [
                'nama' => $row['nama'],
                'rata_rata' => $row['rata_rata'],
                'di_bawah_ambang' => $row['di_bawah_ambang'],
            ])
            ->values()
            ->all();

        $this->siswaPerluPerhatianRapor = $analytics->siswaPerluPerhatian($rapor, $ambang, 5)
            ->map(fn (Rapor $r) => [
                'uuid' => $r->uuid,
                'nama' => $r->siswa?->nama_lengkap ?? 'Siswa',
                'kelas' => $r->kelas?->labelLengkap() ?? 'Tingkat '.$r->tingkat,
                'jumlah_mapel_rendah' => $analytics->mapelPerluPerhatian($r, $ambang)->count(),
                'nilai_min' => $analytics->nilaiMin($r),
            ])
            ->values()
            ->all();
    }

    private function buildAktivitas(): void
    {
        $items = collect();

        $latestSiswa = Siswa::latest('updated_at')->limit(5)->get(['nama_lengkap', 'status', 'updated_at', 'created_at']);
        foreach ($latestSiswa as $s) {
            $isNew = $s->created_at && $s->updated_at && $s->created_at->eq($s->updated_at);
            $items->push([
                'icon' => 'user',
                'name' => $s->nama_lengkap,
                'time' => $s->updated_at?->diffForHumans() ?? '-',
                'time_raw' => $s->updated_at,
                'role' => 'Siswa',
                'action' => $isNew ? 'Data Baru' : 'Diperbarui',
                'action_color' => $isNew ? 'emerald' : 'blue',
                'location' => 'Status: ' . ucfirst((string) $s->status),
            ]);
        }

        $latestDocs = DokumenSiswa::with('siswa:id,nama_lengkap')->latest('created_at')->limit(4)->get();
        foreach ($latestDocs as $d) {
            $items->push([
                'icon' => 'document',
                'name' => $d->siswa?->nama_lengkap ?? 'Siswa',
                'time' => $d->created_at?->diffForHumans() ?? '-',
                'time_raw' => $d->created_at,
                'role' => 'Dokumen',
                'action' => 'Unggah',
                'action_color' => 'emerald',
                'location' => $d->jenis_label ?? ($d->jenis ?? 'Arsip'),
            ]);
        }

        $latestBantuan = SiswaProgramBantuan::with(['siswa:id,nama_lengkap', 'programBantuan:id,label'])
            ->latest('updated_at')->limit(3)->get();
        foreach ($latestBantuan as $b) {
            $items->push([
                'icon' => 'gift',
                'name' => $b->siswa?->nama_lengkap ?? 'Siswa',
                'time' => $b->updated_at?->diffForHumans() ?? '-',
                'time_raw' => $b->updated_at,
                'role' => 'Bantuan',
                'action' => 'Pembaruan',
                'action_color' => 'amber',
                'location' => $b->programBantuan?->label ?? 'Program Bantuan',
            ]);
        }

        $latestRapor = Rapor::with(['siswa:id,nama_lengkap', 'tahunAjaran:id,tahun_ajaran'])
            ->latest('updated_at')->limit(2)->get();
        foreach ($latestRapor as $r) {
            $items->push([
                'icon' => 'rapor',
                'name' => $r->siswa?->nama_lengkap ?? 'Siswa',
                'time' => $r->updated_at?->diffForHumans() ?? '-',
                'time_raw' => $r->updated_at,
                'role' => 'Rapor',
                'action' => match ($r->sumber) {
                    Rapor::SUMBER_EXCEL => 'Impor Excel',
                    Rapor::SUMBER_PDF => 'Impor PDF',
                    default => 'Input Manual',
                },
                'action_color' => 'emerald',
                'location' => ($r->tahunAjaran?->tahun_ajaran ?? '-') . ' · ' . $r->semester,
            ]);
        }

        $latestArsip = RaporArsip::with(['tahunAjaran:id,tahun_ajaran', 'kelas:id,label'])
            ->latest('created_at')->limit(1)->get();
        foreach ($latestArsip as $a) {
            $items->push([
                'icon' => 'rapor',
                'name' => $a->nama_file_asli ?: 'Arsip Rapor',
                'time' => $a->created_at?->diffForHumans() ?? '-',
                'time_raw' => $a->created_at,
                'role' => 'Arsip Rapor',
                'action' => 'Unggah PDF',
                'action_color' => 'blue',
                'location' => ($a->tahunAjaran?->tahun_ajaran ?? '-') . ' · ' . ($a->kelas?->labelLengkap() ?? 'Umum'),
            ]);
        }

        $latestBackup = BackupLog::query()->latest('started_at')->limit(2)->get();
        foreach ($latestBackup as $log) {
            $items->push([
                'icon' => 'backup',
                'name' => 'Backup ' . strtoupper((string) $log->type),
                'time' => $log->started_at?->diffForHumans() ?? '-',
                'time_raw' => $log->started_at,
                'role' => 'Sistem',
                'action' => ucfirst((string) $log->status),
                'action_color' => $log->status === 'success' ? 'emerald' : 'red',
                'location' => $log->filename ?: 'Database',
            ]);
        }

        $this->aktivitas = $items
            ->sortByDesc(fn ($i) => $i['time_raw']?->timestamp ?? 0)
            ->take(10)
            ->values()
            ->map(function ($i) {
                unset($i['time_raw']);
                return $i;
            })
            ->all();
    }

    /**
     * Riwayat backup singkat untuk kartu di kolom kanan dashboard.
     *
     * @return void
     */
    private function buildRiwayatBackup(): void
    {
        $this->riwayatBackup = BackupLog::query()
            ->latest('started_at')
            ->limit(4)
            ->get()
            ->map(fn (BackupLog $log) => [
                'label' => $log->typeLabel(),
                'status' => $log->statusLabel(),
                'color' => $log->statusColor(),
                'time' => $log->started_at?->diffForHumans() ?? '-',
                'filename' => $log->filename,
            ])
            ->all();
    }

    public function render()
    {
        return view('livewire.dashboard')
            ->layout('layouts.app', [
                'title' => 'Dashboard',
            ]);
    }
}
