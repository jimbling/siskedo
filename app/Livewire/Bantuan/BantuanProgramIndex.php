<?php

declare(strict_types=1);

namespace App\Livewire\Bantuan;

use App\Models\ProgramBantuan;
use App\Models\Siswa;
use App\Models\SiswaProgramBantuan;
use App\Services\Import\PipImportService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class BantuanProgramIndex extends Component
{
    use WithFileUploads, WithPagination;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $file = null;

    public string $q = '';
    public string $tahun = '';
    public string $program = 'pip'; // pip|semua
    public string $tahap = '';
    public string $kelas = '';
    public string $statusCair = 'semua'; // semua|aktif|verifikasi|cair|tolak
    public string $statusAmbil = 'semua'; // semua|sudah|belum
    public string $statusCetak = 'semua'; // semua|sudah|belum
    public int $perPage = 10;

    /** PIP saat ini (source of truth via kode program_bantuan) */
    private ?int $pipProgramId = null;

    /** Modal import */
    public bool $showImportModal = false;
    public ?string $importErrorLog = null;
    public string $importResultFilename = '';

    /** @var int|null id record bantuan yang akan dihapus */
    public ?int $bantuanHapusId = null;

    /** @var array|null info ringkas untuk modal konfirmasi hapus */
    public ?array $bantuanHapusInfo = null;

    /** @var bool */
    public bool $isImporting = false;

    /** @var array hasil import terakhir */
    public array $importResult = [];

    public function mount(): void
    {
        $query = request()->query();

        if (is_string($query['program'] ?? null) && $query['program'] === 'semua') {
            $this->program = 'semua';
        }
        if (is_string($query['statusCair'] ?? null) && in_array($query['statusCair'], ['aktif', 'verifikasi', 'cair', 'tolak'], true)) {
            $this->statusCair = $query['statusCair'];
        }
        if (is_string($query['statusAmbil'] ?? null) && in_array($query['statusAmbil'], ['sudah', 'belum'], true)) {
            $this->statusAmbil = $query['statusAmbil'];
        }
        if (is_string($query['q'] ?? null)) {
            $this->q = $query['q'];
        }

        $requestedTahun = $query['tahun'] ?? null;
        if ($requestedTahun === 'semua') {
            $this->tahun = 'semua';

            return;
        }
        if (is_string($requestedTahun) && $requestedTahun !== '') {
            $this->tahun = $requestedTahun;

            return;
        }

        // Default ke tahun terbaru yang ada datanya (jika ada)
        $latestYear = SiswaProgramBantuan::query()
            ->select('tahun_terima')
            ->distinct()
            ->orderByDesc('tahun_terima')
            ->value('tahun_terima');

        $this->tahun = $latestYear ? (string) $latestYear : '';
    }

    private function isAllPrograms(): bool
    {
        return $this->program === 'semua';
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedTahun(): void
    {
        // Tahap & kelas bergantung pada tahun → reset
        $this->tahap = '';
        $this->kelas = '';
        $this->resetPage();
    }

    public function updatedTahap(): void
    {
        $this->resetPage();
    }

    public function updatedKelas(): void
    {
        $this->resetPage();
    }

    public function updatedStatusCair(): void
    {
        $this->resetPage();
    }

    public function updatedStatusAmbil(): void
    {
        $this->resetPage();
    }

    public function updatedStatusCetak(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array((int) $this->perPage, [10, 25, 50, 100], true)) {
            $this->perPage = 10;
        }
        $this->resetPage();
    }

    private function pipProgramId(): ?int
    {
        if ($this->pipProgramId !== null) {
            return $this->pipProgramId;
        }
        $this->pipProgramId = ProgramBantuan::query()
            ->whereRaw('UPPER(kode) = ?', ['PIP'])
            ->value('id');
        return $this->pipProgramId ? (int) $this->pipProgramId : null;
    }

    /** ------------------------------
     *  Query builder: hanya record bantuan PIP sesuai filter.
     *  Tahun wajib dipilih; kolom tahap baru muncul setelah tahun dipilih.
     * ------------------------------ */
    private function buildQuery()
    {
        if ($this->tahun === '') {
            return null;
        }

        $query = SiswaProgramBantuan::query()
            ->with(['siswa.rombelAktif.kelas', 'programBantuan'])
            ->when($this->tahun !== 'semua', fn ($q) => $q->where('tahun_terima', $this->tahun));

        $pipId = $this->pipProgramId();
        if ($pipId && ! $this->isAllPrograms()) {
            $query->where('program_bantuan_id', $pipId);
        }

        if ($this->tahap !== '' && $this->tahap !== 'semua') {
            $query->where('tahap', $this->tahap);
        }

        if ($this->statusCair !== 'semua') {
            $query->where('status', $this->statusCair);
        }

        if ($this->statusAmbil === 'sudah') {
            $query->where('sudah_diambil', true);
        } elseif ($this->statusAmbil === 'belum') {
            $query->where('sudah_diambil', false);
        }

        if ($this->statusCetak === 'sudah') {
            $query->where('sudah_dicetak', true);
        } elseif ($this->statusCetak === 'belum') {
            $query->where('sudah_dicetak', false);
        }

        if (!empty($this->q)) {
            $qStr = $this->q;
            $query->whereHas('siswa', function ($q) use ($qStr) {
                $q->where('nisn', 'like', "%{$qStr}%")
                    ->orWhere('nama_lengkap', 'like', "%{$qStr}%")
                    ->orWhere('nipd', 'like', "%{$qStr}%");
            });
        }

        if ($this->kelas !== '') {
            $this->applyKelasFilter($query);
        }

        return $query->orderBy('tahun_terima')->orderBy('tahap')->orderBy('id');
    }

    /**
     * Saring query berdasarkan label kelas siswa (snapshot bantuan → rombel aktif → rapor terbaru).
     */
    private function applyKelasFilter($query): void
    {
        $target = SiswaProgramBantuan::normalizeKelas($this->kelas);
        if ($target === null) {
            return;
        }

        $ids = (clone $query)
            ->with(['siswa.rombelAktif.kelas'])
            ->get()
            ->filter(fn (SiswaProgramBantuan $rec) => SiswaProgramBantuan::normalizeKelas($rec->kelasLabel()) === $target)
            ->pluck('id')
            ->all();

        $query->whereIn('id', $ids !== [] ? $ids : [0]);
    }

    /** Opsi kelas untuk filter (khusus PIP tahun terpilih) */
    private function kelasOptions(): array
    {
        if ($this->tahun === '') {
            return [];
        }

        $query = SiswaProgramBantuan::query()
            ->with(['siswa.rombelAktif.kelas'])
            ->when($this->tahun !== 'semua', fn ($q) => $q->where('tahun_terima', $this->tahun));

        $pipId = $this->pipProgramId();
        if ($pipId && ! $this->isAllPrograms()) {
            $query->where('program_bantuan_id', $pipId);
        }

        $opsi = [];
        foreach ($query->get() as $rec) {
            $label = $rec->kelasLabel();
            $kunci = SiswaProgramBantuan::normalizeKelas($label);
            if ($kunci === null || $label === '-') {
                continue;
            }
            $opsi[$kunci] = preg_match('/^\d+$/', $label) === 1 ? 'Kelas '.(int) $label : $label;
        }

        uksort($opsi, function (string $a, string $b): int {
            if (ctype_digit($a) && ctype_digit($b)) {
                return (int) $a <=> (int) $b;
            }

            return strcmp($a, $b);
        });

        return $opsi;
    }

    /** ------------------------------
     *  Modal import
     * ------------------------------ */
    public function bukaModalImport(): void
    {
        $this->resetValidation();
        $this->showImportModal = true;
    }

    public function tutupModalImport(): void
    {
        $this->showImportModal = false;
        $this->resetValidation();
        $this->importResultFilename = '';
        $this->importErrorLog = null;
        $this->file = null;
    }

    public function prosesImport(): void
    {
        abort_unless(auth()->user()?->can('bantuan.verify'), 403);

        $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $this->isImporting = true;
        $this->importResult = [];

        $tempPath = null;
        try {
            $stored = $this->file->store('siskedo/import-temp', 'local');
            $tempPath = Storage::disk('local')->path($stored);

            $service = new PipImportService($tempPath);
            $result = $service->import();

            $this->importResult = [
                'success'      => $result['success'] ?? 0,
                'errors'       => $result['errors'] ?? 0,
                'totalRows'    => $result['totalRows'] ?? 0,
                'skippedEmpty' => $result['skippedEmpty'] ?? 0,
                'errorLogFilename' => basename($result['errorLogPath'] ?? ''),
            ];
            $this->importErrorLog = $result['errorLogPath'] ?? null;
            $this->importResultFilename = $result['errorLogFilename'] ?? '';

            if (($result['errors'] ?? 0) > 0) {
                Flux::toast(
                    text: "Import selesai: {$result['success']} berhasil, {$result['errors']} baris dilewati/gagal.",
                    variant: 'warning',
                    duration: 8000,
                    position: 'bottom-end',
                );
            } else {
                Flux::toast(
                    text: "Import berhasil! {$result['success']} record diterima.",
                    variant: 'success',
                    duration: 5000,
                    position: 'bottom-end',
                );
            }

            // Refresh tahun ke tahun terbaru setelah import (khusus PIP)
            $latestYear = SiswaProgramBantuan::query()
                ->select('tahun_terima')
                ->where('program_bantuan_id', $this->pipProgramId())
                ->distinct()
                ->orderByDesc('tahun_terima')
                ->value('tahun_terima');
            if ($latestYear) {
                $this->tahun = (string) $latestYear;
                $this->tahap = '';
            }

            $this->file = null;
        } catch (\Throwable $e) {
            report($e);
            Flux::toast(
                text: 'Gagal import: ' . $e->getMessage(),
                variant: 'danger',
                duration: 8000,
                position: 'bottom-end',
            );
        } finally {
            $this->isImporting = false;
            if ($tempPath && is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    /** Mengganti status sudah diambil/belum diambil per record */
    public function toggleSudahDiambil(int $bantuanId): void
    {
        abort_unless(auth()->user()?->can('bantuan.verify'), 403);

        $record = SiswaProgramBantuan::with('siswa', 'programBantuan')->find($bantuanId);
        if (!$record) {
            Flux::toast(text: 'Data bantuan tidak ditemukan.', variant: 'danger', duration: 4000, position: 'bottom-end');
            return;
        }

        $record->sudah_diambil = !$record->sudah_diambil;
        $record->save();

        $nama = optional($record->siswa)->nama_lengkap ?? '-';
        $statusBaru = $record->sudah_diambil ? 'sudah diambil' : 'belum diambil';
        $variant = $record->sudah_diambil ? 'success' : 'info';

        Flux::toast(
            text: 'Siswa ' . $nama . ' ' . $statusBaru . '.',
            variant: $variant,
            duration: 3000,
            position: 'bottom-end',
        );
    }

    /** Mengganti status sudah dicetak/belum dicetak per record (untuk manual) */
    public function toggleSudahDicetak(int $bantuanId): void
    {
        abort_unless(auth()->user()?->can('bantuan.verify'), 403);

        $record = SiswaProgramBantuan::find($bantuanId);
        if (!$record) {
            Flux::toast(text: 'Data bantuan tidak ditemukan.', variant: 'danger', duration: 4000, position: 'bottom-end');
            return;
        }

        $record->sudah_dicetak = !$record->sudah_dicetak;
        $record->save();

        $nama = optional($record->siswa)->nama_lengkap ?? '-';
        $statusBaru = $record->sudah_dicetak ? 'tandai sudah dicetak' : 'tandai belum dicetak';
        $variant = $record->sudah_dicetak ? 'success' : 'info';

        Flux::toast(
            text: 'Surat ' . $nama . ' ' . $statusBaru . '.',
            variant: $variant,
            duration: 3000,
            position: 'bottom-end',
        );
    }

    /** Konfirmasi hapus data bantuan (hapus record pivot, siswa tidak terpengaruh) */
    public function konfirmasiHapusBantuan(int $bantuanId): void
    {
        abort_unless(auth()->user()?->can('bantuan.verify'), 403);

        $record = SiswaProgramBantuan::with('siswa', 'programBantuan')->find($bantuanId);
        if (!$record) {
            Flux::toast(text: 'Data bantuan tidak ditemukan.', variant: 'danger', duration: 4000, position: 'bottom-end');
            return;
        }

        $this->bantuanHapusId = $bantuanId;
        $this->bantuanHapusInfo = [
            'nama'   => $record->siswa?->nama_lengkap ?? '-',
            'jenis'  => $record->programBantuan?->kode ?? 'PIP',
            'tahun'  => $record->tahun_terima ?? '-',
            'tahap'  => $record->tahap ?? '-',
        ];

        Flux::modal('konfirmasi-hapus-bantuan')->show();
    }

    /** Hapus record bantuan (DELETE pada siswa_program_bantuan only) */
    public function hapusBantuan(): void
    {
        abort_unless(auth()->user()?->can('bantuan.verify'), 403);

        $id = $this->bantuanHapusId;
        if (!$id) {
            Flux::modal('konfirmasi-hapus-bantuan')->close();
            $this->resetHapusState();
            return;
        }

        $record = SiswaProgramBantuan::find($id);
        if ($record) {
            $nama = optional($record->siswa)->nama_lengkap ?? '-';
            $record->delete(); // hapus pivot ONLY, siswa tetap utuh
            Flux::toast(
                text: 'Data bantuan "' . $nama . '" berhasil dihapus dari daftar penerima.',
                variant: 'success',
                duration: 5000,
                position: 'bottom-end',
            );
        } else {
            Flux::toast(text: 'Data bantuan tidak ditemukan.', variant: 'danger', duration: 4000, position: 'bottom-end');
        }

        Flux::modal('konfirmasi-hapus-bantuan')->close();
        $this->resetHapusState();
    }

    private function resetHapusState(): void
    {
        $this->bantuanHapusId = null;
        $this->bantuanHapusInfo = null;
    }

    /** Cetak surat per record bantuan (generate + download) */
    public function cetakSurat(int $bantuanId)
    {
        abort_unless(auth()->user()?->can('siswa.view'), 403);

        $bantuan = SiswaProgramBantuan::with(['siswa', 'programBantuan'])->findOrFail($bantuanId);

        if (!$bantuan->siswa) {
            Flux::toast(text: 'Data siswa tidak ditemukan.', variant: 'danger', duration: 4000, position: 'bottom-end');
            return;
        }

        $sekolah = \App\Models\SchoolIdentity::instance();

        try {
            \App\Services\BantuanSuratService::generate($bantuan, $sekolah);
            // Redirect ke route download sesuai jenis surat (nominasi punya jalur sendiri)
            $route = $bantuan->isNominasi() ? 'bantuan.surat.download_aktivasi' : 'bantuan.surat.download';
            return redirect()->route($route, ['bantuan' => $bantuan->uuid]);
        } catch (\Throwable $e) {
            report($e);
            Flux::toast(
                text: 'Gagal mencetak surat: ' . $e->getMessage(),
                variant: 'danger',
                duration: 6000,
                position: 'bottom-end',
            );
        }
    }

    /** Cetak masal semua record sesuai filter Tahun + Tahap */
    public function cetakMasal()
    {
        abort_unless(auth()->user()?->can('siswa.view'), 403);

        if ($this->tahun === '' || $this->tahap === '' || $this->tahap === 'semua') {
            Flux::toast(
                text: 'Pilih terlebih dahulu Tahun dan Tahap (bukan "Semua Tahap") untuk cetak masal.',
                variant: 'warning',
                duration: 5000,
                position: 'bottom-end',
            );
            return;
        }

        // Ambil semua record sesuai filter (tanpa paginasi)
        $query = SiswaProgramBantuan::query()
            ->with('siswa')
            ->where('tahun_terima', $this->tahun);

        if ($this->tahap !== 'semua' && $this->tahap !== '') {
            $query->where('tahap', $this->tahap);
        }

        $records = $query->get();

        if ($records->isEmpty()) {
            Flux::toast(
                text: 'Tidak ada data bantuan untuk filter Tahun ' . $this->tahun . ' dan Tahap ' . $this->tahap . '.',
                variant: 'info',
                duration: 5000,
                position: 'bottom-end',
            );
            return;
        }

        // Generate batch PDF (service menyimpan ke R2 dan mengembalikan path relativ)
        try {
            $sekolah = \App\Models\SchoolIdentity::instance();
            $pdfPath = \App\Services\BantuanSuratService::generateMasal($records, $sekolah);

            // Redirect ke route download massal (signed URL R2)
            $filename = basename($pdfPath);
            return redirect()->route('bantuan.cetak-masal-download', ['filename' => $filename]);
        } catch (\Throwable $e) {
            report($e);
            Flux::toast(
                text: 'Gagal generate cetak masal: ' . $e->getMessage(),
                variant: 'danger',
                duration: 8000,
                position: 'bottom-end',
            );
        }
    }
    /** Opsi tahun dari DB (khusus PIP) */
    private function tahunOptions(): array
    {
        $query = SiswaProgramBantuan::query()
            ->select('tahun_terima')
            ->whereNotNull('tahun_terima')
            ->where('tahun_terima', '!=', '')
            ->distinct()
            ->orderByDesc('tahun_terima');

        $pipId = $this->pipProgramId();
        if ($pipId && ! $this->isAllPrograms()) {
            $query->where('program_bantuan_id', $pipId);
        }

        return $query->pluck('tahun_terima')->values()->all();
    }

    /** Opsi tahap untuk tahun terpilih (khusus PIP) */
    private function tahapOptions(string $tahun): array
    {
        if ($tahun === '' || $tahun === 'semua') {
            return [];
        }

        $query = SiswaProgramBantuan::query()
            ->where('tahun_terima', $tahun)
            ->whereNotNull('tahap')
            ->where('tahap', '!=', '')
            ->select('tahap')
            ->distinct()
            ->orderBy('tahap');

        $pipId = $this->pipProgramId();
        if ($pipId && ! $this->isAllPrograms()) {
            $query->where('program_bantuan_id', $pipId);
        }

        return $query->pluck('tahap')->values()->all();
    }

    public function render(): View
    {
        $tahunOptions = $this->tahunOptions();

        // Jika tahun aktif tidak ada di opsi, reset ke opsi terbaru
        if ($this->tahun !== '' && $this->tahun !== 'semua' && !in_array($this->tahun, $tahunOptions, true)) {
            $this->tahun = $tahunOptions[0] ?? '';
            $this->tahap = '';
        }

        $tahapOptions = $this->tahapOptions($this->tahun);
        $kelasOptions = $this->kelasOptions();

        // Jika tahap aktif tidak ada di opsi tahun ini, reset
        if ($this->tahap !== '' && $this->tahap !== 'semua' && !in_array($this->tahap, $tahapOptions, true)) {
            $this->tahap = '';
        }

        // Jika kelas aktif tidak ada di opsi tahun ini, reset
        if ($this->kelas !== '' && ! array_key_exists($this->kelas, $kelasOptions)) {
            $this->kelas = '';
        }

        $query = $this->buildQuery();
        $records = $query ? $query->paginate($this->perPage) : null;

        // Statistik berdasarkan filter aktif (khusus PIP)
        $statsBase = SiswaProgramBantuan::query()
            ->with(['siswa.rombelAktif.kelas']);
        $pipId = $this->pipProgramId();
        if ($pipId && ! $this->isAllPrograms()) {
            $statsBase->where('program_bantuan_id', $pipId);
        }
        if ($this->tahun !== '' && $this->tahun !== 'semua') {
            $statsBase->where('tahun_terima', $this->tahun);
        }
        if ($this->tahap !== '' && $this->tahap !== 'semua') {
            $statsBase->where('tahap', $this->tahap);
        }
        if ($this->kelas !== '') {
            $this->applyKelasFilter($statsBase);
        }

        $totalPenerima = (clone $statsBase)->count();
        $totalCair = (clone $statsBase)->where('status', 'cair')->count();
        $totalDana = (clone $statsBase)->where('status', 'cair')->sum('besaran_dana') ?? 0;
        $totalSudahDiambil = (clone $statsBase)->where('sudah_diambil', true)->count();
        $totalBelumDiambil = (clone $statsBase)->where('sudah_diambil', false)->count();
        $totalSudahDicetak = (clone $statsBase)->where('sudah_dicetak', true)->count();
        $totalBelumDicetak = (clone $statsBase)->where('sudah_dicetak', false)->count();

        return view('livewire.bantuan.bantuan-program-index', [
            'records' => $records,
            'tahunOptions' => $tahunOptions,
            'tahapOptions' => $tahapOptions,
            'kelasOptions' => $kelasOptions,
            'totalPenerima' => $totalPenerima,
            'totalCair' => $totalCair,
            'totalDana' => number_format($totalDana, 2, ',', '.'),
            'totalSudahDiambil' => $totalSudahDiambil,
            'totalBelumDiambil' => $totalBelumDiambil,
            'totalSudahDicetak' => $totalSudahDicetak,
            'totalBelumDicetak' => $totalBelumDicetak,
            'tahunDipilih' => $this->tahun !== '',
            'programSemua' => $this->isAllPrograms(),
            'cetakMasalEnabled' => ($this->tahun !== '' && $this->tahun !== 'semua' && $this->tahap !== '' && $this->tahap !== 'semua'),
            'tahapDipilih' => $this->tahap,
        ])->layout('layouts.app');
    }
}
