<?php

declare(strict_types=1);

namespace App\Livewire\Bantuan;

use App\Models\ProgramBantuan;
use App\Models\SiswaProgramBantuan;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class RekapBantuanIndex extends Component
{
    public string $tahun = '';

    public function mount(): void
    {
        $latest = SiswaProgramBantuan::query()
            ->select('tahun_terima')
            ->whereNotNull('tahun_terima')
            ->orderByDesc('tahun_terima')
            ->value('tahun_terima');
        $this->tahun = $latest ? (string) $latest : '';
    }

    public function updatedTahun(): void
    {
        $this->resetPage();
    }

    /** Arahkan ke download PDF rekap setelah generate */
    public function cetakRekap(): \Illuminate\Http\RedirectResponse
    {
        abort_unless(auth()->user()?->can('bantuan.view'), 403);
        if ($this->tahun === '') {
            Flux::toast(
                text: 'Pilih tahun terlebih dahulu.',
                variant: 'danger',
                duration: 4000,
                position: 'bottom-end',
            );
            return redirect()->back();
        }
        // Generate + download langsung
        return redirect()->route('bantuan.rekap.download', ['tahun' => $this->tahun]);
    }

    /** Daftar tahun dari database (murni ambil, tidak manual) */
    private function tahunOptions(): array
    {
        return SiswaProgramBantuan::query()
            ->select('tahun_terima')
            ->whereNotNull('tahun_terima')
            ->where('tahun_terima', '!=', '')
            ->distinct()
            ->orderByDesc('tahun_terima')
            ->pluck('tahun_terima')
            ->values()
            ->all();
    }

    public function render(): View
    {
        $tahunOptions = $this->tahunOptions();

        // Reset jika tahun tidak valid
        if ($this->tahun !== '' && !in_array($this->tahun, $tahunOptions, true)) {
            $this->tahun = $tahunOptions[0] ?? '';
        }

        // Filter data per tahun
        $base = SiswaProgramBantuan::query();
        if ($this->tahun !== '') {
            $base->where('tahun_terima', $this->tahun);
        }

        // Statistik umum
        $totalPenerima = (clone $base)->count();
        $totalDana = (clone $base)->sum('besaran_dana') ?? 0;
        $totalCair = (clone $base)->where('status', 'cair')->count();
        $totalSudahDiambil = (clone $base)->where('sudah_diambil', true)->count();
        $totalBelumDiambil = (clone $base)->where('sudah_diambil', false)->count();
        $totalSudahDicetak = (clone $base)->where('sudah_dicetak', true)->count();
        $totalBelumDicetak = (clone $base)->where('sudah_dicetak', false)->count();

        // Agregasi per program bantuan (DB-driven)
        $grouped = (clone $base)
            ->selectRaw('program_bantuan_id, count(*) as jml, sum(besaran_dana) as total_dana,
                sum(case when sudah_diambil = 1 then 1 else 0 end) as sudah_diambil,
                sum(case when sudah_dicetak = 1 then 1 else 0 end) as sudah_dicetak,
                sum(case when status = \'cair\' then 1 else 0 end) as cair')
            ->groupBy('program_bantuan_id')
            ->get()
            ->keyBy('program_bantuan_id');

        // Daftar program dari DB + kategori wajib (PIP, BSM, SIABAZKu) selalu tampil
        $programs = ProgramBantuan::where('is_active', true)->orderBy('sort')->get();
        foreach (['PIP', 'BSM', 'SIABAZKu'] as $kode) {
            if (!$programs->contains(fn($p) => strtoupper(trim((string) $p->kode)) === strtoupper($kode))) {
                $programs->push(new ProgramBantuan(['kode' => $kode, 'label' => $kode, 'sort' => 10]));
            }
        }
        $programs = $programs->sortBy('sort')->values();

        $perProgram = $programs->map(function ($prog) use ($grouped) {
            $row = $grouped->get($prog->id);
            return (object) [
                'program_bantuan_id' => $prog->id,
                'kode' => $prog->kode ?? '-',
                'label' => $prog->label ?? $prog->kode,
                'jml' => (int) ($row->jml ?? 0),
                'total_dana' => (float) ($row->total_dana ?? 0),
                'sudah_diambil' => (int) ($row->sudah_diambil ?? 0),
                'sudah_dicetak' => (int) ($row->sudah_dicetak ?? 0),
                'cair' => (int) ($row->cair ?? 0),
            ];
        });

        // Record yang programnya tidak dikenal / null
        $knownIds = $programs->pluck('id')->toArray();
        $unknown = $grouped->filter(function ($row) use ($knownIds) {
            return $row->program_bantuan_id !== null && !in_array($row->program_bantuan_id, $knownIds);
        })->values();

        if ($unknown->isNotEmpty()) {
            $perProgram->push((object) [
                'program_bantuan_id' => null,
                'kode' => '-',
                'label' => 'Lainnya',
                'jml' => (int) $unknown->sum('jml'),
                'total_dana' => (float) $unknown->sum('total_dana'),
                'sudah_diambil' => (int) $unknown->sum('sudah_diambil'),
                'sudah_dicetak' => (int) $unknown->sum('sudah_dicetak'),
                'cair' => (int) $unknown->sum('cair'),
            ]);
        }

        $perProgram = $perProgram->values();

        // Chart: bar program (jumlah penerima)
        $programChart = $perProgram->map(function ($row) {
            return [
                'label' => $row->label,
                'value' => (int) $row->jml,
            ];
        })->all();

        // Chart: trend per tahun
        $perTahun = SiswaProgramBantuan::query()
            ->selectRaw('tahun_terima, count(*) as jml, sum(besaran_dana) as total_dana')
            ->whereNotNull('tahun_terima')
            ->groupBy('tahun_terima')
            ->orderBy('tahun_terima')
            ->get()
            ->map(fn($r) => [
                'label' => (string) $r->tahun_terima,
                'value' => (int) $r->jml,
                'dana' => (float) $r->total_dana,
            ])->all();

        // Tahun-tahun yang tersedia (seluruh DB, untuk grafik tren)
        $tahunSemua = SiswaProgramBantuan::select('tahun_terima')
            ->whereNotNull('tahun_terima')
            ->distinct()
            ->orderByDesc('tahun_terima')
            ->pluck('tahun_terima')
            ->values()
            ->all();

        return view('livewire.bantuan.rekap-bantuan-index', [
            'tahunOptions' => $tahunOptions,
            'tahunSemua' => $tahunSemua,
            'tahunDipilih' => $this->tahun !== '',
            'totalPenerima' => $totalPenerima,
            'totalDana' => number_format($totalDana, 0, ',', '.'),
            'totalCair' => $totalCair,
            'totalSudahDiambil' => $totalSudahDiambil,
            'totalBelumDiambil' => $totalBelumDiambil,
            'totalSudahDicetak' => $totalSudahDicetak,
            'totalBelumDicetak' => $totalBelumDicetak,
            'perProgram' => $perProgram,
            'programChart' => $programChart,
            'perTahun' => $perTahun,
            'tahunDariDB' => $tahunSemua, // untuk grafik seluruh sejarah
        ])->layout('layouts.app', ['title' => 'Rekap Bantuan']);
    }
}
