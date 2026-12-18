<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\Kelas;
use App\Models\RaporArsip;
use App\Models\TahunAjaran;
use App\Services\Rapor\RaporArsipService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Arsip PDF Rapor')]
class RaporArsipIndex extends Component
{
    public ?int $tahunAjaranId = null;
    public string $semester = '';
    public ?int $kelasId = null;
    public string $search = '';

    public ?string $deleteTarget = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('rapor.view'), 403);
    }

    public function updatedTahunAjaranId(): void {}
    public function updatedSemester(): void {}
    public function updatedKelasId(): void {}

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        $target = $this->deleteTarget;
        if (! $target) {
            return;
        }
        $arsip = RaporArsip::query()->findOrFail($target);
        app(RaporArsipService::class)->hapus($arsip);
        $this->deleteTarget = null;
    }

    public function render(RaporArsipService $service): View
    {
        abort_unless(auth()->user()?->can('rapor.view'), 403);

        $tahunAjarans = TahunAjaran::query()->orderByDesc('tahun_ajaran')->get();
        $kelasOptions = Kelas::query()->where('is_active', true)->orderBy('tingkat')->orderBy('nama')->get();

        $arsipQuery = RaporArsip::query()
            ->with(['tahunAjaran', 'kelas', 'diunggah_oleh'])
            ->when($this->tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $this->tahunAjaranId))
            ->when(! is_null($this->semester) && $this->semester !== '', fn ($q) => $q->where('semester', $this->semester))
            ->when($this->kelasId, fn ($q) => $q->where('kelas_id', $this->kelasId));

        if (trim($this->search) !== '') {
            $s = trim($this->search);
            $arsipQuery->where(function ($q) use ($s) {
                $q->where('nama_file_asli', 'like', '%'.$s.'%')
                    ->orWhereHas('kelas', fn ($sq) => $sq->where('nama', 'like', '%'.$s.'%'))
                    ->orWhereHas('tahunAjaran', fn ($sq) => $sq->where('tahun_ajaran', 'like', '%'.$s.'%'));
            });
        }

        $arsip = $arsipQuery->orderByDesc('tahun_ajaran_id')
            ->orderBy('kelas_id')
            ->orderBy('nama_file_asli')
            ->get();

        return view('livewire.akademik.rapor-arsip-index', [
            'arsip' => $arsip,
            'tahunAjarans' => $tahunAjarans,
            'kelasOptions' => $kelasOptions,
            'deleteTarget' => $this->deleteTarget,
        ])->layout('layouts.app');
    }
}
