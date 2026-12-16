<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\MutasiService;
use App\Services\RombelService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Kelulusan Massal')]
class NonAktifKelulusan extends Component
{
    public ?int $tahunAjaranId = null;
    public ?int $kelasId = null;

    /** @var array<int, int|string> */
    public array $selected = [];

    public string $tanggalKejadian = '';
    public string $tahunLulus = '';
    public string $noIjazah = '';
    public string $tanggalIjazah = '';
    public string $noSkhun = '';
    public string $keterangan = '';

    public bool $showKonfirmasi = false;

    /** @var array{processed:int, skipped:int, errors:array<int,string>, batch_uuid:string}|null */
    public ?array $hasil = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('nonaktif.manage'), 403);

        $this->tanggalKejadian = now()->toDateString();
        $this->tahunLulus = (string) now()->year;

        $svc = app(RombelService::class);
        $this->tahunAjaranId = $svc->resolveTahunAjaranAktif()?->id;

        // Default pilih kelas 6 (tingkat tertinggi) jika tersedia.
        $kelas6 = $svc->kelasAktif()->firstWhere('tingkat', 6);
        $this->kelasId = $kelas6?->id;
    }

    public function updatedTahunAjaranId(): void
    {
        $this->selected = [];
    }

    public function updatedKelasId(): void
    {
        $this->selected = [];
    }

    /** @return Collection<int, Kelas> */
    public function tahunAjarans(): Collection
    {
        return app(RombelService::class)->tahunAjaranOptions();
    }

    /** @return Collection<int, Kelas> */
    public function kelasOptions(): Collection
    {
        return app(RombelService::class)->kelasAktif();
    }

    /** @return Collection<int, Siswa> */
    public function siswaList(): Collection
    {
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            return collect();
        }

        return app(RombelService::class)->siswaDiRombel($this->tahunAjaranId, $this->kelasId)
            ->filter(fn (Siswa $s) => $s->status === 'aktif')
            ->values();
    }

    public function pilihSemua(): void
    {
        $ids = $this->siswaList()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->selected = $ids;
    }

    public function kosongkanPilihan(): void
    {
        $this->selected = [];
    }

    public function bukaKonfirmasi(): void
    {
        abort_unless(auth()->user()?->can('nonaktif.manage'), 403);

        $this->validate([
            'selected' => ['required', 'array', 'min:1'],
            'tanggalKejadian' => ['required', 'date'],
            'tahunLulus' => ['nullable', 'digits:4'],
            'tanggalIjazah' => ['nullable', 'date'],
            'noIjazah' => ['nullable', 'string', 'max:100'],
            'noSkhun' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ], [
            'selected.required' => 'Pilih minimal satu siswa yang lulus.',
            'selected.min' => 'Pilih minimal satu siswa yang lulus.',
            'tanggalKejadian.required' => 'Tanggal kelulusan wajib diisi.',
        ]);

        // Hanya siswa yang memang ada di rombel terpilih yang boleh diproses.
        $validIds = $this->siswaList()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->selected = array_values(array_intersect(
            array_map('intval', $this->selected),
            $validIds
        ));

        if ($this->selected === []) {
            $this->addError('selected', 'Pilih minimal satu siswa yang lulus.');
            return;
        }

        $this->resetValidation();
        $this->showKonfirmasi = true;
        $this->modal('konfirmasi-kelulusan')->show();
    }

    public function tutupKonfirmasi(): void
    {
        $this->showKonfirmasi = false;
        $this->modal('konfirmasi-kelulusan')->close();
    }

    public function proses(): void
    {
        abort_unless(auth()->user()?->can('nonaktif.manage'), 403);

        $this->validate([
            'selected' => ['required', 'array', 'min:1'],
            'tanggalKejadian' => ['required', 'date'],
            'tahunLulus' => ['nullable', 'digits:4'],
            'tanggalIjazah' => ['nullable', 'date'],
            'noIjazah' => ['nullable', 'string', 'max:100'],
            'noSkhun' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);

        $validIds = $this->siswaList()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $ids = array_values(array_intersect(array_map('intval', $this->selected), $validIds));

        if ($ids === []) {
            $this->tutupKonfirmasi();
            $this->addError('selected', 'Tidak ada siswa valid yang dipilih.');
            return;
        }

        $this->hasil = app(MutasiService::class)->prosesKelulusanMassal($ids, [
            'tanggal_kejadian' => $this->tanggalKejadian,
            'tahun_lulus' => $this->tahunLulus !== '' ? $this->tahunLulus : null,
            'tanggal_ijazah' => $this->tanggalIjazah !== '' ? $this->tanggalIjazah : null,
            'no_ijazah' => $this->noIjazah !== '' ? $this->noIjazah : null,
            'no_skhun' => $this->noSkhun !== '' ? $this->noSkhun : null,
            'keterangan' => $this->keterangan !== '' ? $this->keterangan : null,
        ], auth()->id());

        $this->selected = [];
        $this->showKonfirmasi = false;
        $this->modal('konfirmasi-kelulusan')->close();

        Flux::toast(
            text: "Kelulusan diproses: {$this->hasil['processed']} siswa, dilewati {$this->hasil['skipped']}.",
            variant: $this->hasil['processed'] > 0 ? 'success' : 'danger',
            position: 'bottom-end',
        );
    }

    public function render(): View
    {
        return view('livewire.akademik.non-aktif-kelulusan', [
            'tahunAjarans' => $this->tahunAjarans(),
            'kelasOptions' => $this->kelasOptions(),
            'siswas' => $this->siswaList(),
            'selectedSiswas' => $this->siswaList()->whereIn('id', array_map('intval', $this->selected))->values(),
        ])->layout('layouts.app');
    }
}
