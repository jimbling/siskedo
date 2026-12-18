<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\Kelas;
use App\Models\Rapor;
use App\Models\RaporArsip;
use App\Models\TahunAjaran;
use App\Services\Rapor\RaporAnalyticsService;
use App\Services\Rapor\RaporArsipService;
use App\Services\Rapor\RaporImportService;
use App\Services\Rapor\RaporThreshold;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Title('Analisa Hasil Belajar')]
class RaporIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $tab = 'rekap';

    // Filter rekap
    public ?int $tahunAjaranId = null;
    public string $semester = '';
    public ?int $kelasId = null;
    public string $search = '';
    public bool $filterPerhatian = false;

    // Impor
    public $importFile = null;
    public ?int $importTahunAjaranId = null;
    public string $importSemester = 'Ganjil';
    public ?int $importKelasId = null;
    public array $pratinjau = [];
    public array $importMeta = [];
    public array $importPeringatan = [];
    public string $importSumber = '';
    public ?string $importError = null;

    // Arsip PDF
    public ?string $deleteTarget = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('rapor.view'), 403);

        $aktif = TahunAjaran::query()->where('aktif', true)->first()
            ?? TahunAjaran::query()->orderByDesc('tahun_ajaran')->first();

        $this->tahunAjaranId = $aktif?->id;
        $this->semester = (string) ($aktif?->semester_aktif ?: '');
        $this->importTahunAjaranId = $aktif?->id;
        $this->importSemester = (string) ($aktif?->semester_aktif ?: 'Ganjil');
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedTahunAjaranId(): void { $this->resetPage(); }
    public function updatedSemester(): void { $this->resetPage(); }
    public function updatedKelasId(): void { $this->resetPage(); }
    public function updatedFilterPerhatian(): void { $this->resetPage(); }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['rekap', 'analitik', 'impor', 'arsip-pdf'], true) ? $tab : 'rekap';
    }

    /** Daftar arsip PDF rapor untuk tab Arsip PDF. */
    private function arsipQuery(): Builder
    {
        return RaporArsip::query()->with(['tahunAjaran', 'kelas']);
    }

    public function konfirmasiHapusArsip(string $uuid): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $arsip = $this->arsipQuery()->where('uuid', $uuid)->first();
        if (! $arsip) {
            Flux::toast(text: 'Arsip tidak ditemukan.', variant: 'warning', position: 'bottom-end');
            return;
        }

        $this->deleteTarget = $arsip->uuid;
        $this->modal('hapus-arsip')->show();
    }

    public function tutupHapusArsip(): void
    {
        $this->deleteTarget = null;
        $this->modal('hapus-arsip')->close();
    }

    public function hapusArsip(RaporArsipService $service): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $arsip = $this->deleteTarget
            ? RaporArsip::query()->where('uuid', $this->deleteTarget)->first()
            : null;

        $this->deleteTarget = null;
        $this->modal('hapus-arsip')->close();

        if (! $arsip) {
            Flux::toast(text: 'Arsip tidak ditemukan atau sudah dihapus.', variant: 'warning', position: 'bottom-end');
            return;
        }

        $service->hapus($arsip);

        Flux::toast(text: 'Arsip PDF "'.$arsip->nama_file_asli.'" berhasil dihapus.', variant: 'success', position: 'bottom-end');
    }

    public function bukaImport(): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);
        $this->tab = 'impor';
        $this->importError = null;
    }

    public function unggahImport(RaporImportService $service): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        $maxKb = (int) config('rapor.max_import_kb', 10240);
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,pdf', 'max:'.$maxKb],
            'importTahunAjaranId' => ['required', 'exists:tahun_ajaran,id'],
            'importSemester' => ['required', 'in:Ganjil,Genap'],
            'importKelasId' => ['required', 'exists:kelas,id'],
        ], [
            'importFile.required' => 'Pilih berkas leger Excel atau rapor PDF.',
            'importFile.mimes' => 'Format berkas harus xlsx, xls, atau pdf.',
            'importFile.max' => 'Ukuran berkas melebihi batas yang diizinkan.',
            'importTahunAjaranId.required' => 'Pilih tahun ajaran.',
            'importSemester.required' => 'Pilih semester.',
            'importKelasId.required' => 'Pilih kelas tujuan.',
        ]);

        $this->importError = null;
        $this->pratinjau = [];
        $this->importMeta = [];
        $this->importPeringatan = [];
        $this->importSumber = '';

        $ext = strtolower((string) $this->importFile->getClientOriginalExtension());
        $tmpBase = tempnam(sys_get_temp_dir(), 'rapor_');
        $tmpPath = $tmpBase.'.'.($ext === 'pdf' ? 'pdf' : 'xlsx');

        try {
            if (! @copy($this->importFile->getRealPath(), $tmpPath)) {
                throw new \RuntimeException('Gagal menyalin berkas unggahan.');
            }

            $parsed = $ext === 'pdf'
                ? $service->parsePdf($tmpPath)
                : $service->parseExcel($tmpPath);

            $hasil = $service->siapkanPratinjau($parsed, (int) $this->importTahunAjaranId, $this->importSemester);
            $this->pratinjau = $hasil['baris'];
            $this->importPeringatan = $hasil['peringatan'];
            $this->importSumber = $hasil['sumber'];
            $this->importMeta = $hasil['meta'] + [
                'file_path' => $tmpPath,
                'original_filename' => $this->importFile->getClientOriginalName(),
            ];
            $this->importFile = null;
        } catch (\Throwable $e) {
            $this->importError = $e->getMessage();
            @unlink($tmpPath); // Cleanup immediately on error
        }
    }

    public function cocokkanUlang(int $index, RaporImportService $service): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);
        if (! isset($this->pratinjau[$index]) || ! $this->importTahunAjaranId) {
            return;
        }

        $this->pratinjau[$index] = $service->cocokkanUlangBaris(
            $this->pratinjau[$index],
            (int) $this->importTahunAjaranId,
            $this->importSemester,
        );
    }

    public function batalPratinjau(): void
    {
        $this->cleanupImportTempFile();
        $this->pratinjau = [];
        $this->importMeta = [];
        $this->importPeringatan = [];
        $this->importSumber = '';
        $this->importError = null;
        $this->resetValidation();
    }

    public function bukaKonfirmasiSimpan(): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        if ($this->jumlahSiapSimpan() === 0) {
            Flux::toast(text: 'Tidak ada baris yang siap disimpan. Periksa konflik atau centang minimal satu baris.', variant: 'warning', position: 'bottom-end');
            return;
        }

        $this->modal('konfirmasi-impor')->show();
    }

    /** Hapus file temp import yang tersimpan di importMeta['file_path'] */
    private function cleanupImportTempFile(): void
    {
        if (! empty($this->importMeta['file_path']) && is_file($this->importMeta['file_path'])) {
            @unlink($this->importMeta['file_path']);
        }
    }

    public function tutupKonfirmasiSimpan(): void
    {
        $this->modal('konfirmasi-impor')->close();
    }

    public function simpanImport(RaporImportService $service): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        $this->validate([
            'importTahunAjaranId' => ['required', 'exists:tahun_ajaran,id'],
            'importSemester' => ['required', 'in:Ganjil,Genap'],
            'importKelasId' => ['required', 'exists:kelas,id'],
        ]);

        if ($this->jumlahSiapSimpan() === 0) {
            $this->tutupKonfirmasiSimpan();
            Flux::toast(text: 'Tidak ada baris yang siap disimpan.', variant: 'warning', position: 'bottom-end');
            return;
        }

        try {
            $hasil = $service->simpan(
                $this->pratinjau,
                (int) $this->importTahunAjaranId,
                $this->importSemester,
                (int) $this->importKelasId,
                $this->importSumber,
                $this->importMeta['file_path'] ?? null,
                $this->importMeta['original_filename'] ?? null,
                (int) auth()->id(),
            );
        } catch (\Throwable $e) {
            $this->tutupKonfirmasiSimpan();
            $this->importError = $e->getMessage();
            return;
        }

        $this->tutupKonfirmasiSimpan();
        $this->cleanupImportTempFile();
        $this->pratinjau = [];
        $this->importMeta = [];
        $this->importPeringatan = [];
        $this->importSumber = '';
        $this->tahunAjaranId = $this->importTahunAjaranId;
        $this->semester = $this->importSemester;
        $this->kelasId = $this->importKelasId;
        $this->tab = 'rekap';
        $this->resetPage();

        Flux::toast(
            text: "Impor selesai: {$hasil['baru']} rapor baru, {$hasil['ditimpa']} ditimpa, {$hasil['dilewati']} dilewati.",
            variant: 'success',
            duration: 8000,
            position: 'bottom-end',
        );
    }

    public function jumlahSiapSimpan(): int
    {
        $count = 0;
        foreach ($this->pratinjau as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (! empty($row['lewati']) || empty($row['ditemukan']) || empty($row['siswa_id'])) {
                continue;
            }
            if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                continue;
            }
            if (empty($row['nilai'])) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    public function jumlahAkanMenimpa(): int
    {
        $count = 0;
        foreach ($this->pratinjau as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (! empty($row['lewati']) || empty($row['akan_menimpa'])) {
                continue;
            }
            if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    /** @return Collection<int, TahunAjaran> */
    public function tahunAjarans(): Collection
    {
        return TahunAjaran::query()->orderByDesc('tahun_ajaran')->get();
    }

    /** @return Collection<int, Kelas> */
    public function kelasOptions(): Collection
    {
        return Kelas::query()->where('is_active', true)->orderBy('tingkat')->orderBy('urutan')->orderBy('nama')->get();
    }

    private function rekapQuery(): Builder
    {
        return Rapor::query()
            ->with(['siswa', 'kelas', 'tahunAjaran', 'nilai.mataPelajaran'])
            ->when($this->tahunAjaranId, fn (Builder $q) => $q->where('tahun_ajaran_id', $this->tahunAjaranId))
            ->when($this->semester !== '', fn (Builder $q) => $q->where('semester', $this->semester))
            ->when($this->kelasId, fn (Builder $q) => $q->where('kelas_id', $this->kelasId))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $s = trim($this->search);
                $q->whereHas('siswa', function (Builder $sq) use ($s) {
                    $sq->where('nama_lengkap', 'like', '%'.$s.'%')
                        ->orWhere('nisn', 'like', '%'.$s.'%')
                        ->orWhere('nis', 'like', '%'.$s.'%');
                });
            })
            ->when($this->filterPerhatian, function (Builder $q) {
                $ambang = RaporThreshold::ambang();
                $q->whereHas('nilai', fn (Builder $nq) => $nq->where('nilai', '<', $ambang));
            });
    }

    public function render(RaporAnalyticsService $analytics): View
    {
        abort_unless(auth()->user()?->can('rapor.view'), 403);

        $ambang = RaporThreshold::ambang();
        $semuaRapor = (clone $this->rekapQuery())->get();
        $stats = $analytics->ringkasan($semuaRapor, $ambang);
        $records = $this->rekapQuery()
            ->orderByDesc('tahun_ajaran_id')
            ->orderByRaw("CASE WHEN semester = 'Genap' THEN 2 ELSE 1 END DESC")
            ->orderBy('tingkat')
            ->orderBy('id')
            ->paginate(25);

        $tahunAjarans = $this->tahunAjarans();
        $kelasOptions = $this->kelasOptions();
        $arsip = $this->arsipQuery()
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('kelas_id')
            ->orderBy('nama_file_asli')
            ->get();
        $arsipTarget = $this->deleteTarget
            ? $arsip->firstWhere('uuid', $this->deleteTarget)
            : null;

        return view('livewire.akademik.rapor-index', [
            'records' => $records,
            'stats' => $stats,
            'ambang' => $ambang,
            'tahunAjarans' => $tahunAjarans,
            'kelasOptions' => $kelasOptions,
            'analytics' => $analytics,
            'arsip' => $arsip,
            'arsipTarget' => $arsipTarget,
            'jumlahSiap' => $this->jumlahSiapSimpan(),
            'jumlahMenimpa' => $this->jumlahAkanMenimpa(),
            'distribusi' => $analytics->distribusi($semuaRapor),
            'perMapel' => $analytics->rataRataPerMapel($semuaRapor, $ambang),
            'trenSemester' => $analytics->trenSemester($semuaRapor),
            'ringkasanKelas' => $analytics->ringkasanKelas($semuaRapor, $ambang),
            'siswaPerhatian' => $analytics->siswaPerluPerhatian($semuaRapor, $ambang, 20),
        ])->layout('layouts.app');
    }
}
