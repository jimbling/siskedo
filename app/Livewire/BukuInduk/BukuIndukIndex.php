<?php

declare(strict_types=1);

namespace App\Livewire\BukuInduk;

use App\Models\Siswa;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class BukuIndukIndex extends Component
{
    use WithPagination;

    public string $q = '';

    public string $status = 'aktif';

    public ?int $perPage = 25;

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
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
            ->latest('nipd')
            ->with(['agama']);

        if ($this->status !== 'semua') {
            $query->where('status', $this->status);
        }

        if (! empty($this->q)) {
            $query->cari($this->q);
        }

        $siswas = $query->paginate($this->perPage);

        return view('livewire.buku-induk.buku-induk-index', [
            'siswas' => $siswas,
        ])->layout('layouts.app');
    }
}