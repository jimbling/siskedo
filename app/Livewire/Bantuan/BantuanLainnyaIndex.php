<?php

declare(strict_types=1);

namespace App\Livewire\Bantuan;

use App\Models\ProgramBantuan;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use App\Models\SiswaProgramBantuan;
use App\Services\BantuanSuratService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Manajemen bantuan non-PIP (BSM, SIABAZKu, KIP, PKH, dll) secara manual.
 *
 * Menggunakan tabel yang sama dengan bantuan PIP (`siswa_program_bantuan`)
 * dan hanya berbeda di `program_bantuan_id`. Semua jenis PIP diatur di
 * halaman `/bantuan` (import SIPINTAR); halaman ini untuk jenis lain.
 */
class BantuanLainnyaIndex extends Component
{
    use WithPagination;

    public string $q = '';
    public string $siswaQ = '';
    public ?int $programFilter = null;
    public string $tahunFilter = '';
    public string $statusFilter = 'semua';
    public int $perPage = 25;

    /** Modal form */
    public bool $showFormModal = false;
    public ?int $editingId = null;

    /** Form fields */
    public ?int $formSiswaId = null;
    public ?int $formProgramId = null;
    public string $formTahun = '';
    public string $formTahap = '';
    public float $formBesaran = 0;
    public string $formStatus = 'aktif';
    public string $formStatusCair = 'aktif';
    public string $formNoRekening = '';
    public string $formNamaRekening = '';
    public string $formNomorSk = '';
    public ?string $formTanggalSk = null;
    public string $formKeteranganPencairan = '';

    /** Hapus confirm */
    public ?int $deleteId = null;
    public ?array $deleteInfo = null;

    public function mount(): void
    {
        $pipId = $this->pipProgramId();
        $q = SiswaProgramBantuan::query();
        if ($pipId) {
            $q->where('program_bantuan_id', '!=', $pipId);
        }
        $latest = $q->select('tahun_terima')
            ->whereNotNull('tahun_terima')
            ->orderByDesc('tahun_terima')
            ->value('tahun_terima');
        $this->tahunFilter = $latest ? (string) $latest : date('Y');
    }

    /** ------------------------------
     *  Query: record bantuan non-PIP
     * ------------------------------ */
    private function buildQuery()
    {
        $pipId = $this->pipProgramId();
        $query = SiswaProgramBantuan::query()
            ->with(['siswa', 'programBantuan']);
        if ($pipId) {
            $query->where('program_bantuan_id', '!=', $pipId);
        }

        if ($this->programFilter !== null) {
            $query->where('program_bantuan_id', $this->programFilter);
        }

        if ($this->tahunFilter !== '') {
            $query->where('tahun_terima', $this->tahunFilter);
        }

        if ($this->statusFilter !== 'semua' && $this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->q !== '') {
            $qStr = $this->q;
            $query->whereHas('siswa', function ($q) use ($qStr) {
                $q->where('nisn', 'like', "%{$qStr}%")
                    ->orWhere('nipd', 'like', "%{$qStr}%")
                    ->orWhere('nama_lengkap', 'like', "%{$qStr}%");
            });
        }

        return $query->orderByDesc('tahun_terima')->orderBy('tahap')->orderBy('id');
    }

    private function pipProgramId(): ?int
    {
        $id = ProgramBantuan::query()
            ->whereRaw('UPPER(kode) = ?', ['PIP'])
            ->value('id');
        return $id ? (int) $id : null;
    }

    /** Opsi program non-PIP untuk filter */
    public function nonPipPrograms(): \Illuminate\Database\Eloquent\Collection
    {
        return ProgramBantuan::query()
            ->whereRaw('UPPER(kode) != ?', ['PIP'])
            ->orderBy('sort')
            ->orderBy('label')
            ->get();
    }

    public function updatedSiswaQ(): void
    {
        // Jika user mengetik ulang setelah memilih, reset pilihan agar harus pilih dari data induk
        if ($this->formSiswaId) {
            $siswa = Siswa::find($this->formSiswaId);
            $label = $siswa
                ? $siswa->nama_lengkap . ' (' . ($siswa->nisn ?? $siswa->nipd ?? '-') . ')'
                : null;
            if (!$siswa || $label !== $this->siswaQ) {
                $this->formSiswaId = null;
            }
        }
    }

    public function pilihSiswa(int $id): void
    {
        $siswa = Siswa::find($id);
        if ($siswa) {
            $this->formSiswaId = $id;
            $this->siswaQ = $siswa->nama_lengkap . ' (' . ($siswa->nisn ?? $siswa->nipd ?? '-') . ')';
        }
    }

    public function batalPilihSiswa(): void
    {
        $this->formSiswaId = null;
        $this->siswaQ = '';
    }

    public function bukaForm(?int $id = null): void
    {
        $this->resetFormState();
        $this->editingId = $id;

        if ($id) {
            $rec = SiswaProgramBantuan::with('siswa')->find($id);
            if ($rec) {
                $this->formSiswaId = $rec->siswa_id;
                $this->siswaQ = $rec->siswa?->nama_lengkap ?? '';
                $this->formProgramId = $rec->program_bantuan_id;
                $this->formTahun = (string) ($rec->tahun_terima ?? date('Y'));
                $this->formTahap = (string) ($rec->tahap ?? '');
                $this->formBesaran = (float) ($rec->besaran_dana ?? 0);
                $this->formStatus = (string) ($rec->status ?? 'aktif');
                $this->formStatusCair = (string) ($rec->status_cair ?? 'aktif');
                $this->formNoRekening = (string) ($rec->no_rekening ?? '');
                $this->formNamaRekening = (string) ($rec->nama_rekening ?? '');
                $this->formNomorSk = (string) ($rec->nomor_sk ?? '');
                $this->formTanggalSk = $rec->tanggal_sk?->format('Y-m-d');
                $this->formKeteranganPencairan = (string) ($rec->keterangan_pencairan ?? '');
            }
        }

        $this->showFormModal = true;
    }

    public function tutupForm(): void
    {
        $this->showFormModal = false;
        $this->resetFormState();
    }

    private function resetFormState(): void
    {
        $this->formSiswaId = null;
        $this->formProgramId = null;
        $this->formTahun = $this->tahunFilter !== '' ? $this->tahunFilter : date('Y');
        $this->formTahap = '';
        $this->formBesaran = 0;
        $this->formStatus = 'aktif';
        $this->formStatusCair = 'aktif';
        $this->formNoRekening = '';
        $this->formNamaRekening = '';
        $this->formNomorSk = '';
        $this->formTanggalSk = null;
        $this->formKeteranganPencairan = '';
        $this->resetValidation();
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('bantuan.verify'), 403);
        $this->validate([
            'formSiswaId' => ['required', 'exists:siswa,id'],
            'formProgramId' => ['required', 'exists:program_bantuan,id'],
            'formTahun' => ['required', 'digits:4'],
            'formTahap' => ['nullable', 'string', 'max:50'],
            'formBesaran' => ['nullable', 'numeric', 'min:0'],
            'formStatus' => ['nullable', 'string', 'max:30'],
            'formStatusCair' => ['nullable', 'string', 'max:30'],
            'formNoRekening' => ['nullable', 'string', 'max:50'],
            'formNamaRekening' => ['nullable', 'string', 'max:100'],
            'formNomorSk' => ['nullable', 'string', 'max:100'],
            'formTanggalSk' => ['nullable', 'date'],
        ], [
            'formSiswaId.required' => 'Siswa wajib dipilih dari data induk.',
            'formSiswaId.exists' => 'Siswa tidak ditemukan di data induk.',
            'formProgramId.required' => 'Jenis bantuan wajib dipilih.',
            'formTahun.required' => 'Tahun terima wajib diisi.',
            'formTahun.digits' => 'Tahun terima harus 4 digit.',
        ]);

        // Cegah duplikat penerima untuk jenis + tahun + tahap yang sama
        $duplikat = SiswaProgramBantuan::query()
            ->where('siswa_id', $this->formSiswaId)
            ->where('program_bantuan_id', $this->formProgramId)
            ->where('tahun_terima', $this->formTahun)
            ->where('tahap', $this->formTahap ?: null)
            ->when($this->editingId, fn ($q) => $q->whereKeyNot($this->editingId))
            ->exists();

        if ($duplikat) {
            Flux::toast(
                text: 'Penerima dengan jenis, tahun, dan tahap yang sama sudah ada.',
                variant: 'danger',
                duration: 5000,
                position: 'bottom-end',
            );
            return;
        }

        $data = [
            'siswa_id' => $this->formSiswaId,
            'program_bantuan_id' => $this->formProgramId,
            'tahun_terima' => $this->formTahun,
            'besaran_dana' => (float) $this->formBesaran,
            'status' => $this->formStatus ?: 'aktif',
            'status_cair' => $this->formStatusCair ?: 'aktif',
            'tahap' => $this->formTahap ?: null,
            'no_rekening' => $this->formNoRekening ?: null,
            'nama_rekening' => $this->formNamaRekening ?: null,
            'nomor_sk' => $this->formNomorSk ?: null,
            'tanggal_sk' => $this->formTanggalSk ?: null,
            'keterangan_pencairan' => $this->formKeteranganPencairan ?: null,
        ];

        if ($this->editingId) {
            SiswaProgramBantuan::findOrFail($this->editingId)->update($data);
            Flux::toast(text: 'Data bantuan diperbarui.', variant: 'success', position: 'bottom-end');
        } else {
            SiswaProgramBantuan::create($data);
            Flux::toast(text: 'Data bantuan baru disimpan.', variant: 'success', position: 'bottom-end');
        }

        $this->tutupForm();
    }

    public function toggleSudahDiambil(int $bantuanId): void
    {
        abort_unless(auth()->user()?->can('bantuan.verify'), 403);

        $record = SiswaProgramBantuan::with('siswa')->find($bantuanId);
        if (!$record) {
            Flux::toast(text: 'Data bantuan tidak ditemukan.', variant: 'danger', duration: 4000, position: 'bottom-end');
            return;
        }

        $record->sudah_diambil = !$record->sudah_diambil;
        $record->save();

        $nama = $record->siswa?->nama_lengkap ?? '-';
        $statusBaru = $record->sudah_diambil ? 'sudah diambil' : 'belum diambil';
        Flux::toast(
            text: 'Siswa ' . $nama . ' ' . $statusBaru . '.',
            variant: $record->sudah_diambil ? 'success' : 'info',
            duration: 3000,
            position: 'bottom-end',
        );
    }

    /** Cetak surat keterangan per record bantuan lainnya (generate + download). */
    public function cetakSurat(int $bantuanId)
    {
        abort_unless(auth()->user()?->can('bantuan.view'), 403);

        $bantuan = SiswaProgramBantuan::with(['siswa.orangTuaWali', 'programBantuan'])->find($bantuanId);
        if (!$bantuan || !$bantuan->siswa) {
            Flux::toast(text: 'Data siswa tidak ditemukan.', variant: 'danger', duration: 4000, position: 'bottom-end');
            return;
        }

        try {
            BantuanSuratService::generate($bantuan, SchoolIdentity::instance());

            return redirect()->route('bantuan.surat.download', ['bantuan' => $bantuan->uuid]);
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

    /** Cetak masal surat keterangan sesuai filter aktif (jenis, tahun, status, cari). */
    public function cetakMasal()
    {
        abort_unless(auth()->user()?->can('bantuan.view'), 403);

        $records = $this->buildQuery()->get();

        if ($records->isEmpty()) {
            Flux::toast(
                text: 'Tidak ada data penerima bantuan untuk filter yang dipilih.',
                variant: 'info',
                duration: 5000,
                position: 'bottom-end',
            );
            return;
        }

        try {
            $pdfPath = BantuanSuratService::generateMasal($records, SchoolIdentity::instance());

            return redirect()->route('bantuan.cetak-masal-download', ['filename' => basename($pdfPath)]);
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

    public function konfirmasiHapus(int $bantuanId): void
    {
        abort_unless(auth()->user()?->can('bantuan.verify'), 403);

        $record = SiswaProgramBantuan::with('siswa', 'programBantuan')->find($bantuanId);
        if (!$record) {
            Flux::toast(text: 'Data bantuan tidak ditemukan.', variant: 'danger', duration: 4000, position: 'bottom-end');
            return;
        }

        $this->deleteId = $bantuanId;
        $this->deleteInfo = [
            'nama'   => $record->siswa?->nama_lengkap ?? '-',
            'jenis'  => $record->programBantuan?->label ?? '-',
            'tahun'  => $record->tahun_terima ?? '-',
            'tahap'  => $record->tahap ?? '-',
        ];

        Flux::modal('konfirmasi-hapus-lainnya')->show();
    }

    public function hapus(): void
    {
        abort_unless(auth()->user()?->can('bantuan.verify'), 403);

        $record = SiswaProgramBantuan::find($this->deleteId);
        if ($record) {
            $record->delete();
            Flux::toast(text: 'Data bantuan berhasil dihapus.', variant: 'success', duration: 5000, position: 'bottom-end');
        } else {
            Flux::toast(text: 'Data bantuan tidak ditemukan.', variant: 'danger', duration: 4000, position: 'bottom-end');
        }

        Flux::modal('konfirmasi-hapus-lainnya')->close();
        $this->deleteId = null;
        $this->deleteInfo = null;
    }

    public function render(): View
    {
        $tahunOptions = SiswaProgramBantuan::query()
            ->where('program_bantuan_id', '!=', $this->pipProgramId())
            ->select('tahun_terima')
            ->whereNotNull('tahun_terima')
            ->distinct()
            ->orderByDesc('tahun_terima')
            ->pluck('tahun_terima')->values()->all();

        // Compute siswa options for form search
        $siswaOptions = [];
        if ($this->siswaQ !== '' && !$this->formSiswaId) {
            $siswaOptions = Siswa::query()
                ->where(function ($q) {
                    $q->where('nisn', 'like', "%{$this->siswaQ}%")
                        ->orWhere('nis', 'like', "%{$this->siswaQ}%")
                        ->orWhere('nipd', 'like', "%{$this->siswaQ}%")
                        ->orWhere('nama_lengkap', 'like', "%{$this->siswaQ}%");
                })
                ->orderBy('nama_lengkap')
                ->limit(15)
                ->get()
                ->map(fn($s) => [
                    'id' => $s->id,
                    'label' => $s->nama_lengkap . ' (' . ($s->nisn ?? $s->nipd ?? '-') . ')',
                ])
                ->toArray();
        }

        $siswaTerpilih = null;
        if ($this->formSiswaId) {
            $siswaTerpilih = Siswa::find($this->formSiswaId);
        }

        $query = $this->buildQuery();
        $records = $query->paginate($this->perPage);

        $programs = $this->nonPipPrograms();

        $perJenis = [];
        foreach ($programs as $prog) {
            $n = SiswaProgramBantuan::query()
                ->where('program_bantuan_id', $prog->id)
                ->when($this->tahunFilter !== '', fn($q) => $q->where('tahun_terima', $this->tahunFilter))
                ->count();
            if ($n > 0) {
                $perJenis[$prog->id] = ['label' => $prog->label, 'kode' => $prog->kode, 'n' => $n];
            }
        }

        return view('livewire.bantuan.bantuan-lainnya-index', [
            'records' => $records,
            'programs' => $programs,
            'tahunOptions' => $tahunOptions,
            'perJenis' => $perJenis,
            'siswaOptions' => $siswaOptions,
        ])->layout('layouts.app', ['title' => 'Bantuan Lainnya']);
    }
}
