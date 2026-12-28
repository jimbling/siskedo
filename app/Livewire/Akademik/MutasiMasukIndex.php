<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\MutasiMasuk;
use App\Models\TahunAjaran;
use App\Services\MutasiMasukService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Mutasi Masuk')]
class MutasiMasukIndex extends Component
{
    use WithPagination;

    public string $q = '';
    public string $status = '';
    public string $tahunAjaranId = '';
    public int $perPage = 12;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.view'), 403);

        $status = request()->query('status');
        if (is_string($status) && in_array($status, [
            MutasiMasuk::STATUS_MENUNGGU,
            MutasiMasuk::STATUS_COCOK,
            MutasiMasuk::STATUS_DIBATALKAN,
        ], true)) {
            $this->status = $status;
        }
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedTahunAjaranId(): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset(['q', 'status', 'tahunAjaranId']);
        $this->resetPage();
    }

    public function cocokkanSemua(): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.manage'), 403);

        $jumlah = app(MutasiMasukService::class)->cocokkanSemuaMenunggu(auth()->id());

        if ($jumlah > 0) {
            Flux::toast(text: "{$jumlah} mutasi masuk berhasil dicocokkan dengan data siswa.", variant: 'success', position: 'bottom-end');
        } else {
            Flux::toast(text: 'Belum ada mutasi masuk yang cocok dengan NISN siswa di database.', variant: 'warning', position: 'bottom-end');
        }
    }

    public function cocokkanSatu(int $id): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.manage'), 403);

        $mutasi = MutasiMasuk::query()->findOrFail($id);
        $hasil = app(MutasiMasukService::class)->cocokkan($mutasi, auth()->id());

        if ($hasil?->isCocok()) {
            Flux::toast(text: "Mutasi {$hasil->nama_lengkap} berhasil dicocokkan dengan data siswa.", variant: 'success', position: 'bottom-end');
        } elseif ($hasil?->isDibatalkan()) {
            Flux::toast(text: 'Mutasi yang sudah dibatalkan tidak dapat dicocokkan.', variant: 'warning', position: 'bottom-end');
        } else {
            Flux::toast(text: "Siswa dengan NISN {$mutasi->nisn} belum ditemukan di database. Import Dapodik terlebih dahulu.", variant: 'warning', duration: 7000, position: 'bottom-end');
        }
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.view'), 403);

        $query = MutasiMasuk::query()
            ->with(['tahunAjaran', 'siswa'])
            ->orderByDesc('tanggal_surat')
            ->orderByDesc('id');

        if (trim($this->q) !== '') {
            $keyword = trim($this->q);
            $query->where(function ($w) use ($keyword) {
                $w->where('nama_lengkap', 'like', "%{$keyword}%")
                    ->orWhere('nisn', 'like', "%{$keyword}%")
                    ->orWhere('nomor_surat', 'like', "%{$keyword}%")
                    ->orWhere('sekolah_asal', 'like', "%{$keyword}%");
            });
        }

        if (in_array($this->status, [MutasiMasuk::STATUS_MENUNGGU, MutasiMasuk::STATUS_COCOK, MutasiMasuk::STATUS_DIBATALKAN], true)) {
            $query->where('status', $this->status);
        }

        if ($this->tahunAjaranId !== '' && ctype_digit($this->tahunAjaranId)) {
            $query->where('tahun_ajaran_id', (int) $this->tahunAjaranId);
        }

        $list = $query->paginate($this->perPage);

        $statistik = [
            'total' => MutasiMasuk::query()->count(),
            'menunggu' => MutasiMasuk::query()->where('status', MutasiMasuk::STATUS_MENUNGGU)->count(),
            'cocok' => MutasiMasuk::query()->where('status', MutasiMasuk::STATUS_COCOK)->count(),
            'dibatalkan' => MutasiMasuk::query()->where('status', MutasiMasuk::STATUS_DIBATALKAN)->count(),
        ];

        return view('livewire.akademik.mutasi-masuk-index', [
            'list' => $list,
            'statistik' => $statistik,
            'tahunAjaranOptions' => TahunAjaran::query()->orderByDesc('aktif')->orderByDesc('tahun_ajaran')->get(),
            'adaMenunggu' => $statistik['menunggu'] > 0,
        ])->layout('layouts.app');
    }
}
