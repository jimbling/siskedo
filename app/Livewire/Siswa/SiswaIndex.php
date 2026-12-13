<?php

declare(strict_types=1);

namespace App\Livewire\Siswa;

use App\Models\Kelas;
use App\Models\Siswa;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Component;
use Livewire\WithPagination;

class SiswaIndex extends Component
{
    use WithPagination;

    public string $q = '';

    public string $status = 'aktif';

    public ?int $kelasId = null;

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedKelasId(): void
    {
        $this->resetPage();
    }

    public function mount(): void
    {
        if (session('status')) {
            Flux::toast(
                text: session('status'),
                variant: 'success',
                duration: 4000,
                position: 'bottom-end',
            );
        }
    }

    public function render(): View
    {
        $query = Siswa::query()
            ->with(['orangTuaWali', 'rombelAktif.kelas'])
            ->latest('updated_at');

        if ($this->status !== 'semua') {
            $query->where('status', $this->status);
        }

        if (! empty($this->q)) {
            $query->cari($this->q);
        }

        if (! empty($this->kelasId)) {
            $query->whereHas('rombelAktif', fn ($q) => $q->where('kelas_id', $this->kelasId));
        }

        /** @var LengthAwarePaginator $siswas */
        $siswas = $query->paginate(15);

        return view('livewire.siswa.siswa-index', [
            'siswas' => $siswas,
            'kelasOptions' => Kelas::query()->where('is_active', true)->orderBy('urutan')->orderBy('nama')->get(),
        ])->layout('layouts.app');
    }
}