<?php

declare(strict_types=1);

namespace App\Livewire\BukuInduk;

use App\Models\Siswa;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class BukuIndukShow extends Component
{
    public ?Siswa $siswa = null;

    public function mount(?Siswa $siswa): void
    {
        $this->siswa = $siswa;
    }

    public function render(): View
    {
        $siswa = $this->siswa;
        if (! $siswa) {
            return abort(404);
        }

        $agama = $siswa->agama;
        $ortuWali = $siswa->orangTuaWali;
        $periodik = $siswa->pengukuranPeriodik->latest()->first();
        $prestasi = $siswa->prestasi->latest()->first();
        $beasiswa = $siswa->beasiswa->latest()->first();

        return view('livewire.buku-induk.buku-induk-show', [
            'siswa' => $siswa,
            'agama' => $agama,
            'ortuWali' => $ortuWali,
            'periodik' => $periodik,
            'prestasi' => $prestasi,
            'beasiswa' => $beasiswa,
        ])->layout('layouts.app');
    }
}