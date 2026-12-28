<?php

declare(strict_types=1);

namespace App\Livewire\BukuInduk;

use App\Models\BukuIndukCetak;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use App\Services\BukuIndukPdfService;
use App\Services\NotificationSummaryService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class BukuIndukIndex extends Component
{
    use WithPagination;

    public string $q = '';

    public string $status = 'aktif';

    /** Tahun angkatan/masuk; kosong berarti semua tahun. */
    public string $tahunMasuk = '';

    /** Filter kondisi data: '' | 'belum-foto' | 'belum-foto-masuk' | 'belum-foto-lulus' | 'data-belum' | 'belum-rapor' */
    public string $filter = '';

    public ?int $perPage = 25;

    /** @var array<int, string> selected siswa UUIDs */
    public array $selected = [];

    public bool $selectAll = false;

    public string $tanggalCetak = '';

    public bool $showGenerateModal = false;

    public function updatedQ(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedTahunMasuk(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selected = $this->currentPageSiswaUuids();
        } else {
            $this->selected = [];
        }
    }

    public function updatedSelected($value): void
    {
        // $value is the array of uuids (Livewire handles array checkbox binding)
        $pageUuids = $this->currentPageSiswaUuids();
        $normalized = array_values(array_filter($value, 'is_string'));
        $this->selectAll = ($normalized === $pageUuids && count($normalized) > 0);
    }

    private function currentPageSiswaUuids(): array
    {
        return $this->buildQuery()->paginate($this->perPage)->pluck('uuid')->all();
    }

    private function buildQuery()
    {
        $query = Siswa::query()->with('fotoSiswa')->latest('nipd');

        if ($this->status !== 'semua') {
            $query->where('status', $this->status);
        }

        if ($this->tahunMasuk !== '') {
            $tahun = $this->tahunMasuk;

            $query->where(function ($q) use ($tahun) {
                $q->where('tahun_masuk', 'like', $tahun.'%')
                    ->orWhereYear('tanggal_masuk', (int) $tahun);
            });
        }

        if ($this->filter !== '') {
            $service = app(NotificationSummaryService::class);
            $query->whereIn('id', match ($this->filter) {
                'belum-foto' => $service->queryBelumFoto()->select('id'),
                'belum-foto-masuk' => $service->queryBelumFotoMasuk()->select('id'),
                'belum-foto-lulus' => $service->queryBelumFotoLulus()->select('id'),
                'data-belum' => $service->queryDataPokokBelum()->select('id'),
                'belum-rapor' => $service->queryBelumRapor()->select('id'),
                default => Siswa::query()->select('id'),
            });
        }

        if (! empty($this->q)) {
            $query->cari($this->q);
        }

        return $query;
    }

    /**
     * Daftar tahun angkatan yang tersedia beserta jumlah siswa.
     *
     * Sumber utama `tahun_masuk` (4 digit pertama, mis. "2026/2027" => 2026),
     * dilengkapi tahun dari `tanggal_masuk` bila kolom tahun kosong.
     *
     * @return array<string, int>
     */
    private function tahunMasukOptions(): array
    {
        $ekspresi = $this->ekspresiTahunAngkatan();

        return Siswa::query()
            ->selectRaw("{$ekspresi} as angkatan, count(*) as jumlah")
            ->groupByRaw($ekspresi)
            ->havingRaw("{$ekspresi} is not null and {$ekspresi} <> ''")
            ->orderByDesc('angkatan')
            ->pluck('jumlah', 'angkatan')
            ->mapWithKeys(fn ($jumlah, $angkatan) => [(string) $angkatan => (int) $jumlah])
            ->all();
    }

    /** Ekspresi SQL lintas database untuk tahun angkatan siswa. */
    private function ekspresiTahunAngkatan(): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "coalesce(nullif(substr(tahun_masuk, 1, 4), ''), strftime('%Y', tanggal_masuk))",
            'pgsql' => "coalesce(nullif(substr(tahun_masuk, 1, 4), ''), to_char(tanggal_masuk, 'YYYY'))",
            default => "coalesce(nullif(substring(tahun_masuk, 1, 4), ''), year(tanggal_masuk))",
        };
    }

    public function mount(): void
    {
        $this->tanggalCetak = now()->format('Y-m-d');

        $filter = request()->query('filter');
        if (is_string($filter) && in_array($filter, ['belum-foto', 'belum-foto-masuk', 'belum-foto-lulus', 'data-belum', 'belum-rapor'], true)) {
            $this->filter = $filter;
        }

        if (session('status')) {
            Flux::toast(
                text: session('status'),
                variant: 'success',
                duration: 4000,
                position: 'bottom-end',
            );
        }
    }

    public function bukaModalGenerate(): void
    {
        if (empty($this->selected)) {
            Flux::toast(text: 'Pilih minimal satu siswa terlebih dahulu.', variant: 'warning', position: 'bottom-end');
            return;
        }

        $this->resetValidation();
        $this->tanggalCetak = $this->tanggalCetak ?: now()->format('Y-m-d');
        $this->showGenerateModal = true;
    }

    public function tutupModalGenerate(): void
    {
        $this->showGenerateModal = false;
        $this->resetValidation();
    }

    public function generateMassal(): void
    {
        abort_unless(auth()->user()?->can('siswa.view'), 403);

        $this->validate([
            'tanggalCetak' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'tanggalCetak.required' => 'Tanggal cetak wajib diisi.',
            'tanggalCetak.date' => 'Format tanggal tidak valid.',
            'tanggalCetak.before_or_equal' => 'Tanggal cetak tidak boleh melebihi hari ini.',
        ]);

        if (empty($this->selected)) {
            Flux::toast(text: 'Tidak ada siswa yang dipilih.', variant: 'warning', position: 'bottom-end');
            return;
        }

        $siswas = Siswa::query()->whereIn('uuid', array_values(array_unique($this->selected)))->get();
        if ($siswas->isEmpty()) {
            Flux::toast(text: 'Siswa terpilih tidak ditemukan.', variant: 'danger', position: 'bottom-end');
            return;
        }

        $sekolah = SchoolIdentity::query()->first();
        $userId = Auth::id() ?? 1;
        $berhasil = 0;
        $gagal = 0;

        foreach ($siswas as $siswa) {
            try {
                BukuIndukPdfService::generate($siswa, $sekolah, $this->tanggalCetak, $userId);
                $berhasil++;
            } catch (\Throwable $e) {
                $gagal++;
            }
        }

        $this->showGenerateModal = false;
        $this->selected = [];
        $this->selectAll = false;
        $this->resetValidation();

        if ($berhasil > 0) {
            Flux::toast(
                text: $gagal > 0
                    ? "Buku induk berhasil di-generate untuk {$berhasil} siswa, {$gagal} siswa gagal."
                    : "Buku induk berhasil di-generate untuk {$berhasil} siswa.",
                variant: $gagal > 0 ? 'danger' : 'success',
                duration: 6000,
                position: 'bottom-end',
            );

            return;
        }

        Flux::toast(
            text: "Semua generate buku induk gagal. Periksa log atau kembali lagi.",
            variant: 'danger',
            duration: 6000,
            position: 'bottom-end',
        );
    }

    public function render(): View
    {
        $query = $this->buildQuery();

        $siswas = $query->paginate($this->perPage);

        // Map cetak records for current page siswa
        $cetakMap = BukuIndukCetak::query()
            ->whereIn('siswa_id', $siswas->pluck('id'))
            ->get()
            ->keyBy('siswa_id');

        return view('livewire.buku-induk.buku-induk-index', [
            'siswas' => $siswas,
            'cetakMap' => $cetakMap,
            'tahunMasukOptions' => $this->tahunMasukOptions(),
        ])->layout('layouts.app');
    }
}
