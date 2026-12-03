<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\DokumenSiswa;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Livewire\WithPagination;

class ArsipDokumen extends Component
{
    use WithPagination;

    public string $q = '';
    public string $jenis_filter = '';
    public bool $show_verified_only = false;

    public bool $showPreviewModal = false;
    public ?string $previewDokumenId = null;

    public function updatedQ(): void { $this->resetPage(); }
    public function updatedJenisFilter(): void { $this->resetPage(); }
    public function updatedShowVerifiedOnly(): void { $this->resetPage(); }

    public function render(): View
    {
        $query = DokumenSiswa::query()
            ->with(['siswa' => fn($q) => $q->select('id', 'nama_lengkap', 'nipd', 'uuid')]);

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

        $previewDokumen = $this->previewDokumenId
            ? DokumenSiswa::with('siswa')->find($this->previewDokumenId)
            : null;

        return view('livewire.arsip-dokumen', [
            'dokumens' => $dokumens,
            'previewDokumen' => $previewDokumen,
        ])->layout('layouts.app');
    }

    public function verifikasi(string $dokumenId): void
    {
        $user = Auth::user();
        abort_unless($user && $user->can('dokumen.verify'), 403);

        $key = 'dokumen.verify:'.$user->id.':'.$dokumenId;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $seconds = RateLimiter::availableIn($key);
            throw new \Exception("Terlalu banyak verifikasi. Coba lagi dalam {$seconds} detik.");
        }
        RateLimiter::hit($key);

        $dokumen = DokumenSiswa::findOrFail($dokumenId);
        $dokumen->update([
            'is_verified' => true,
            'verified_at' => now(),
            'verified_by' => $user->id,
        ]);

        Flux::toast(text: 'Dokumen ditandai terverifikasi.', variant: 'success', duration: 3000, position: 'bottom-end');
    }

    public function batalkanVerifikasi(string $dokumenId): void
    {
        $user = Auth::user();
        abort_unless($user && $user->can('dokumen.verify'), 403);

        $key = 'dokumen.batalkan_verify:'.$user->id.':'.$dokumenId;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $seconds = RateLimiter::availableIn($key);
            throw new \Exception("Terlalu banyak batal verifikasi. Coba lagi dalam {$seconds} detik.");
        }
        RateLimiter::hit($key);

        $dokumen = DokumenSiswa::findOrFail($dokumenId);
        $dokumen->update([
            'is_verified' => false,
            'verified_at' => null,
            'verified_by' => null,
        ]);

        Flux::toast(text: 'Verifikasi dokumen dibatalkan.', variant: 'success', duration: 3000, position: 'bottom-end');
    }

    public function bukaPreview(string $dokumenId): void
    {
        $this->previewDokumenId = $dokumenId;
        $this->showPreviewModal = true;
    }

    public function tutupPreview(): void
    {
        $this->showPreviewModal = false;
        $this->previewDokumenId = null;
    }
}