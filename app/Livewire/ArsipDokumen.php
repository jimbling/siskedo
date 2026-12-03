<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\DokumenSiswa;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ArsipDokumen extends Component
{
    public string $q = '';
    public string $jenis_filter = '';
    public bool $show_verified_only = false;

    public function render(): View
    {
        $query = DokumenSiswa::query()
            ->with(['siswa' => fn($q) => $q->select('id', 'nama_lengkap', 'nipd')]);

        if (! empty($this->q)) {
            $query->whereHas('siswa', fn($q) =>
                $q->where('nama_lengkap', 'like', "%{$this->q}%")
                    ->orWhere('nipd', 'like', "%{$this->q}%")
            );
        }

        if (! empty($this->jenis_filter)) {
            $query->where('jenis', $this->jenis_filter);
        }

        if ($this->show_verified_only) {
            $query->where('is_verified', true);
        }

        $dokumens = $query
            ->latest('created_at')
            ->paginate(25);

        return view('livewire.arsip-dokumen', [
            'dokumens' => $dokumens,
        ])->layout('layouts.app');
    }
}