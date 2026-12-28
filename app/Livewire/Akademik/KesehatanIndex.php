<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\Kelas;
use App\Models\PengukuranPeriodik;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Health\KesehatanAnalyticsService;
use App\Services\Import\KesehatanImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Title('Riwayat Kesehatan')]
class KesehatanIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $tab = 'dashboard';

    public string $search = '';
    public ?int $tahunAjaranId = null;
    public string $semester = '';
    public ?int $kelasId = null;
    public ?int $siswaId = null;
    public string $kategoriBmi = '';

    public $importFile = null;
    public array $importResult = [];
    public ?string $importError = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('kesehatan.manage'), 403);
        $aktif = TahunAjaran::query()->where('aktif', true)->first();
        $this->tahunAjaranId = $aktif?->id;

        $tab = request()->query('tab');
        if (is_string($tab) && in_array($tab, ['dashboard', 'data', 'impor'], true)) {
            $this->tab = $tab;
        }
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatedTahunAjaranId(): void { $this->resetPage(); }
    public function updatedSemester(): void { $this->resetPage(); }
    public function updatedKelasId(): void { $this->resetPage(); }
    public function updatedSiswaId(): void { $this->resetPage(); }
    public function updatedKategoriBmi(): void { $this->resetPage(); }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['dashboard', 'data', 'impor'], true) ? $tab : 'dashboard';
    }

    public function pilihSiswa(int $id): void
    {
        $this->siswaId = $id;
        $this->tab = 'data';
        $this->resetPage();
    }

    public function clearSiswa(): void
    {
        $this->siswaId = null;
        $this->resetPage();
    }

    public function import(): void
    {
        abort_unless(auth()->user()?->can('kesehatan.manage'), 403);
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'importFile.required' => 'Pilih file Excel/CSV.',
            'importFile.mimes' => 'Format file harus xlsx, xls, atau csv.',
            'importFile.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $this->importError = null;
        $this->importResult = [];
        try {
            $path = $this->importFile->getRealPath();
            $service = new KesehatanImportService($path);
            $this->importResult = $service->import();
            $this->importFile = null;
            $this->tab = 'impor';
        } catch (\Throwable $e) {
            $this->importError = $e->getMessage();
        }
    }

    public function tahunAjaranOptions(): Collection
    {
        return TahunAjaran::query()->orderByDesc('tahun_ajaran')->get();
    }

    public function kelasOptions(): Collection
    {
        return Kelas::query()->orderBy('urutan')->orderBy('nama')->get();
    }

    public function siswaOptions(): Collection
    {
        return Siswa::query()
            ->select('id', 'nama_lengkap', 'nisn', 'nipd')
            ->orderBy('nama_lengkap')
            ->limit(500)
            ->get();
    }

    private function basePengukuranQuery()
    {
        $q = PengukuranPeriodik::query()
            ->join('siswa', 'siswa.id', '=', 'pengukuran_periodik.siswa_id')
            ->leftJoin('siswa_rombel', function ($join) {
                $join->on('siswa_rombel.siswa_id', '=', 'siswa.id')
                    ->on('siswa_rombel.tahun_ajaran_id', '=', 'pengukuran_periodik.tahun_ajaran_id');
            })
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa_rombel.kelas_id')
            ->leftJoin('tahun_ajaran', 'tahun_ajaran.id', '=', 'pengukuran_periodik.tahun_ajaran_id');

        if ($this->tahunAjaranId) {
            $q->where('pengukuran_periodik.tahun_ajaran_id', $this->tahunAjaranId);
        }
        if ($this->semester !== '') {
            $q->where('pengukuran_periodik.semester', $this->semester);
        }
        if ($this->kelasId) {
            $q->where('siswa_rombel.kelas_id', $this->kelasId);
        }
        if ($this->siswaId) {
            $q->where('pengukuran_periodik.siswa_id', $this->siswaId);
        }
        $search = trim($this->search);
        if ($search !== '') {
            $q->where(function ($qq) use ($search) {
                $qq->where('siswa.nama_lengkap', 'like', '%' . $search . '%')
                    ->orWhere('siswa.nisn', 'like', '%' . $search . '%')
                    ->orWhere('siswa.nipd', 'like', '%' . $search . '%');
            });
        }

        return $q;
    }

    /**
     * Ambil pengukuran terakhir per siswa (sesuai filter aktif).
     */
    public function latestPerSiswa(KesehatanAnalyticsService $analytics): Collection
    {
        $sub = PengukuranPeriodik::query()
            ->select('siswa_id', DB::raw('MAX(tanggal_periode) as max_tanggal'))
            ->when($this->tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $this->tahunAjaranId))
            ->when($this->semester !== '', fn ($q) => $q->where('semester', $this->semester))
            ->when($this->siswaId, fn ($q) => $q->where('siswa_id', $this->siswaId))
            ->groupBy('siswa_id');

        $rows = PengukuranPeriodik::query()
            ->joinSub($sub, 'latest', function ($join) {
                $join->on('pengukuran_periodik.siswa_id', '=', 'latest.siswa_id')
                    ->on('pengukuran_periodik.tanggal_periode', '=', 'latest.max_tanggal');
            })
            ->join('siswa', 'siswa.id', '=', 'pengukuran_periodik.siswa_id')
            ->leftJoin('siswa_rombel', function ($join) {
                $join->on('siswa_rombel.siswa_id', '=', 'siswa.id');
                if ($this->tahunAjaranId) {
                    $join->where('siswa_rombel.tahun_ajaran_id', '=', (int) $this->tahunAjaranId);
                } else {
                    $join->on('siswa_rombel.tahun_ajaran_id', '=', 'pengukuran_periodik.tahun_ajaran_id');
                }
            })
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa_rombel.kelas_id')
            ->select([
                'pengukuran_periodik.*',
                'siswa.nama_lengkap as siswa_nama',
                'siswa.nisn as siswa_nisn',
                'siswa.uuid as siswa_uuid',
                'kelas.nama as kelas_nama',
                'kelas.kode as rombel',
            ])
            ->when($this->kelasId, fn ($q) => $q->where('siswa_rombel.kelas_id', $this->kelasId))
            ->when(trim($this->search) !== '', function ($q) {
                $s = trim($this->search);
                $q->where(function ($qq) use ($s) {
                    $qq->where('siswa.nama_lengkap', 'like', '%' . $s . '%')
                        ->orWhere('siswa.nisn', 'like', '%' . $s . '%')
                        ->orWhere('siswa.nipd', 'like', '%' . $s . '%');
                });
            })
            ->orderBy('siswa.nama_lengkap')
            ->get();

        $mapped = $rows->map(function ($row) use ($analytics) {
            $a = $analytics->analisisPengukuran($row);
            $row->bmi_nilai = $a['bmi'];
            $row->bmi_kategori = $a['kategori'];
            return $row;
        });

        if ($this->kategoriBmi !== '') {
            $mapped = $mapped->filter(fn ($row) => ($row->bmi_kategori['key'] ?? '') === $this->kategoriBmi)->values();
        }

        return $mapped;
    }

    public function render(KesehatanAnalyticsService $analytics): View
    {
        $latest = $this->latestPerSiswa($analytics);

        $totalSiswaAktif = Siswa::query()->where('status', 'aktif')->count();
        $sudahDiukur = $latest->pluck('siswa_id')->unique()->count();
        $belumDiukur = max($totalSiswaAktif - $sudahDiukur, 0);

        $kurus = $latest->filter(fn ($r) => in_array(($r->bmi_kategori['key'] ?? ''), ['kurus', 'sangat_kurus'], true))->values();
        $gemuk = $latest->filter(fn ($r) => in_array(($r->bmi_kategori['key'] ?? ''), ['gemuk', 'obesitas'], true))->values();
        $normal = $latest->filter(fn ($r) => ($r->bmi_kategori['key'] ?? '') === 'normal')->values();
        $tanpaBmi = $latest->filter(fn ($r) => empty($r->bmi_kategori))->values();

        $tableQuery = $this->basePengukuranQuery()
            ->select([
                'pengukuran_periodik.*',
                'siswa.nama_lengkap as siswa_nama',
                'siswa.nisn as siswa_nisn',
                'siswa.uuid as siswa_uuid',
                'kelas.nama as kelas_nama',
                'kelas.kode as rombel',
                'tahun_ajaran.tahun_ajaran as ta_label',
            ])
            ->orderByDesc('pengukuran_periodik.tanggal_periode')
            ->orderByDesc('pengukuran_periodik.id');

        $records = $tableQuery->paginate(20);

        // attach BMI to paginated items
        $records->getCollection()->transform(function ($row) use ($analytics) {
            $a = $analytics->analisisPengukuran($row);
            $row->bmi_nilai = $a['bmi'];
            $row->bmi_kategori = $a['kategori'];
            return $row;
        });

        $selectedSiswa = $this->siswaId ? Siswa::query()->find($this->siswaId) : null;
        $selectedRiwayat = collect();
        if ($selectedSiswa) {
            $selectedRiwayat = PengukuranPeriodik::query()
                ->with('tahunAjaran')
                ->where('siswa_id', $selectedSiswa->id)
                ->when($this->tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $this->tahunAjaranId))
                ->orderBy('tanggal_periode')
                ->orderBy('id')
                ->get()
                ->map(function ($row) use ($analytics) {
                    $a = $analytics->analisisPengukuran($row);
                    $row->bmi_nilai = $a['bmi'];
                    $row->bmi_kategori = $a['kategori'];
                    return $row;
                });
        }

        return view('livewire.akademik.kesehatan-index', [
            'tahunAjarans' => $this->tahunAjaranOptions(),
            'kelasOptions' => $this->kelasOptions(),
            'siswaOptions' => $this->siswaOptions(),
            'latest' => $latest,
            'totalSiswaAktif' => $totalSiswaAktif,
            'sudahDiukur' => $sudahDiukur,
            'belumDiukur' => $belumDiukur,
            'kurus' => $kurus,
            'gemuk' => $gemuk,
            'normal' => $normal,
            'tanpaBmi' => $tanpaBmi,
            'records' => $records,
            'selectedSiswa' => $selectedSiswa,
            'selectedRiwayat' => $selectedRiwayat,
        ])->layout('layouts.app');
    }
}
