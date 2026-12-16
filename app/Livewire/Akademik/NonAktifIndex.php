<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\DokumenSiswa;
use App\Models\MutasiSiswa;
use App\Services\MutasiDashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Peserta Didik Non-Aktif')]
class NonAktifIndex extends Component
{
    use WithPagination;

    public string $tab = 'ringkasan';

    public string $tahun = '';

    public string $q = '';

    public ?int $alasanId = null;

    public string $statusDokumen = '';

    public int $perPage = 12;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('nonaktif.view'), 403);
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['ringkasan', 'alumni', 'mutasi'], true)) {
            return;
        }

        $this->tab = $tab;
        $this->resetPage();
    }

    public function updatedTahun(): void
    {
        $this->resetPage();
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedAlasanId(): void
    {
        $this->resetPage();
    }

    public function updatedStatusDokumen(): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset(['tahun', 'q', 'alasanId', 'statusDokumen']);
        $this->resetPage();
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('nonaktif.view'), 403);

        /** @var MutasiDashboardService $dash */
        $dash = app(MutasiDashboardService::class);

        $statistik = $dash->statistik();
        $tahunOptions = $dash->tahunOptions();
        $lulusanChart = $dash->lulusanPerTahun();
        $sebaranChart = $dash->sebaranAlasan($this->tahun !== '' ? $this->tahun : null);

        $tipeTab = match ($this->tab) {
            'alumni' => [MutasiSiswa::TIPE_LULUS],
            'mutasi' => [MutasiSiswa::TIPE_PINDAH, MutasiSiswa::TIPE_KELUAR],
            default => [MutasiSiswa::TIPE_LULUS, MutasiSiswa::TIPE_PINDAH, MutasiSiswa::TIPE_KELUAR],
        };

        $query = MutasiSiswa::query()
            ->where('status', MutasiSiswa::STATUS_AKTIF)
            ->whereIn('tipe', $tipeTab)
            ->with(['siswa', 'alasan', 'kelasAsal', 'tahunAjaran'])
            ->orderByDesc('tanggal_kejadian')
            ->orderByDesc('id');

        if ($this->tahun !== '') {
            $query->whereYear('tanggal_kejadian', (int) $this->tahun);
        }

        if (trim($this->q) !== '') {
            $keyword = trim($this->q);
            $query->whereHas('siswa', function ($sub) use ($keyword) {
                $sub->where(function ($w) use ($keyword) {
                    $w->where('nama_lengkap', 'like', "%{$keyword}%")
                        ->orWhere('nisn', 'like', "%{$keyword}%")
                        ->orWhere('nipd', 'like', "%{$keyword}%");
                });
            });
        }

        if ($this->alasanId) {
            $query->where('alasan_id', $this->alasanId);
        }

        // Filter kelengkapan dokumen (dihitung per tipe mutasi).
        if (in_array($this->statusDokumen, ['lengkap', 'belum'], true)) {
            $rows = (clone $query)->get(['siswa_id', 'tipe']);

            $dokMap = DokumenSiswa::query()
                ->whereIn('siswa_id', $rows->pluck('siswa_id')->unique()->all() ?: [-1])
                ->whereNotNull('file_path')
                ->get(['siswa_id', 'jenis'])
                ->groupBy('siswa_id')
                ->map(fn (Collection $items) => $items->pluck('jenis')->unique()->all());

            $matchedIds = $rows->filter(function (MutasiSiswa $row) use ($dokMap) {
                $wajib = DokumenSiswa::wajibNonaktif((string) $row->tipe);
                $punya = $dokMap->get($row->siswa_id, []);
                $lengkap = array_diff($wajib, $punya) === [];

                return $this->statusDokumen === 'lengkap' ? $lengkap : ! $lengkap;
            })->pluck('siswa_id')->unique()->all();

            $query->whereIn('siswa_id', $matchedIds ?: [-1]);
        }

        $list = $query->paginate($this->tab === 'ringkasan' ? 6 : $this->perPage);

        $dokMap = DokumenSiswa::query()
            ->whereIn('siswa_id', $list->getCollection()->pluck('siswa_id')->unique()->all() ?: [-1])
            ->whereNotNull('file_path')
            ->get(['siswa_id', 'jenis'])
            ->groupBy('siswa_id')
            ->map(fn (Collection $items) => $items->pluck('jenis')->unique()->all());

        $list->through(function (MutasiSiswa $mutasi) use ($dokMap) {
            $wajib = DokumenSiswa::wajibNonaktif((string) $mutasi->tipe);
            $punya = $dokMap->get($mutasi->siswa_id, []);
            $terpenuhi = count(array_intersect($wajib, $punya));

            $mutasi->setAttribute('doc_total', count($wajib));
            $mutasi->setAttribute('doc_terpenuhi', $terpenuhi);
            $mutasi->setAttribute(
                'doc_persen',
                count($wajib) > 0 ? (int) round(($terpenuhi / count($wajib)) * 100) : 100
            );
            $mutasi->setAttribute('doc_lengkap', $terpenuhi >= count($wajib));

            return $mutasi;
        });

        $alasanOptions = \App\Models\AlasanMutasi::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('label')
            ->get();

        return view('livewire.akademik.non-aktif-index', [
            'statistik' => $statistik,
            'tahunOptions' => $tahunOptions,
            'alasanOptions' => $alasanOptions,
            'list' => $list,
            'lulusanChart' => $lulusanChart,
            'sebaranChart' => $sebaranChart,
        ])->layout('layouts.app');
    }
}
