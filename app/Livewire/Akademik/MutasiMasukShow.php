<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\AuditLog;
use App\Models\MutasiMasuk;
use App\Services\MutasiMasukService;
use App\Services\MutasiMasukSuratService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Detail Mutasi Masuk')]
class MutasiMasukShow extends Component
{
    use WithFileUploads;

    public MutasiMasuk $mutasi;
    public ?TemporaryUploadedFile $fileSuratPindah = null;
    public string $alasanPembatalan = '';
    public string $alignAudit = 'informal';

    public function mount(MutasiMasuk $mutasiMasuk): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.view'), 403);
        $this->loadMutasi($mutasiMasuk->id);
    }

    private function loadMutasi(int $id): void
    {
        $this->mutasi = MutasiMasuk::query()
            ->with(['tahunAjaran', 'siswa', 'pencocok', 'pembuat', 'pembatal'])
            ->findOrFail($id);
    }

    public function cocokkan(MutasiMasukService $service): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.manage'), 403);

        if (! $this->mutasi->isMenunggu()) {
            Flux::toast(text: 'Hanya mutasi berstatus menunggu yang dapat dicocokkan.', variant: 'warning', position: 'bottom-end');
            return;
        }

        $hasil = $service->cocokkan($this->mutasi, Auth::id());

        if ($hasil?->isCocok()) {
            $this->loadMutasi($this->mutasi->id);
            Flux::toast(text: 'Berhasil dicocokkan dengan data siswa. Jenis pendaftaran siswa ditandai Pindah.', variant: 'success', position: 'bottom-end');
        } else {
            Flux::toast(text: "Siswa dengan NISN {$this->mutasi->nisn} belum ditemukan di database. Import Dapodik terlebih dahulu.", variant: 'warning', duration: 7000, position: 'bottom-end');
        }
    }

    public function bukaModalUpload(): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.manage'), 403);
        $this->resetValidation();
        $this->fileSuratPindah = null;
        $this->modal('unggah-surat-pindah')->show();
    }

    public function tutupModalUpload(): void
    {
        $this->fileSuratPindah = null;
        $this->resetValidation();
        $this->modal('unggah-surat-pindah')->close();
    }

    public function unggahSuratPindah(MutasiMasukService $service): void
    {
        $user = Auth::user();
        abort_unless($user?->can('mutasi_masuk.manage'), 403);

        $this->validate([
            'fileSuratPindah' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'fileSuratPindah.required' => 'Pilih file surat pindah terlebih dahulu.',
            'fileSuratPindah.mimes' => 'Format file harus PDF, JPG, PNG, atau WebP.',
            'fileSuratPindah.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $service->unggahSuratPindah($this->mutasi, $this->fileSuratPindah, $user->id);

        $this->loadMutasi($this->mutasi->id);
        $this->tutupModalUpload();
        Flux::toast(text: 'Surat pindah Dapodik berhasil diunggah.', variant: 'success', position: 'bottom-end');
    }

    public function bukaHapusSuratPindah(): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.manage'), 403);
        $this->modal('hapus-surat-pindah')->show();
    }

    public function tutupHapusSuratPindah(): void
    {
        $this->modal('hapus-surat-pindah')->close();
    }

    public function hapusSuratPindah(MutasiMasukService $service): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.manage'), 403);

        $service->hapusSuratPindah($this->mutasi, Auth::id());
        $this->loadMutasi($this->mutasi->id);
        $this->tutupHapusSuratPindah();
        Flux::toast(text: 'Surat pindah Dapodik berhasil dihapus.', variant: 'success', position: 'bottom-end');
    }

    public function bukaBatal(): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.manage'), 403);

        if ($this->mutasi->isDibatalkan()) {
            Flux::toast(text: 'Mutasi masuk ini sudah dibatalkan.', variant: 'warning', position: 'bottom-end');
            return;
        }

        if ($this->mutasi->isCocok()) {
            Flux::toast(text: 'Mutasi yang sudah cocok dengan data siswa terkunci. Kelola data melalui menu Data Siswa.', variant: 'warning', position: 'bottom-end');
            return;
        }

        $this->resetValidation();
        $this->alasanPembatalan = '';
        $this->modal('batalkan-mutasi-masuk')->show();
    }

    public function tutupBatal(): void
    {
        $this->alasanPembatalan = '';
        $this->resetValidation();
        $this->modal('batalkan-mutasi-masuk')->close();
    }

    public function batalkan(MutasiMasukService $service): void
    {
        $user = Auth::user();
        abort_unless($user?->can('mutasi_masuk.manage'), 403);

        $this->validate([
            'alasanPembatalan' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'alasanPembatalan.required' => 'Alasan pembatalan wajib diisi.',
            'alasanPembatalan.min' => 'Alasan pembatalan terlalu singkat.',
        ]);

        try {
            $service->batalkan($this->mutasi, $this->alasanPembatalan, $user->id);
        } catch (ValidationException $e) {
            $this->tutupBatal();
            Flux::toast(text: $e->getMessage(), variant: 'danger', position: 'bottom-end');
            $this->loadMutasi($this->mutasi->id);
            return;
        }

        $this->tutupBatal();
        $this->loadMutasi($this->mutasi->id);
        Flux::toast(text: 'Mutasi masuk dibatalkan. Data tidak dihapus dan tetap tercatat di riwayat.', variant: 'success', position: 'bottom-end');
    }

    public function cetakSurat(MutasiMasukSuratService $service)
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.view'), 403);

        if ($this->mutasi->isDibatalkan()) {
            Flux::toast(text: 'Surat rekomendasi tidak dapat dicetak untuk mutasi yang sudah dibatalkan.', variant: 'danger', position: 'bottom-end');
            return null;
        }

        $kurang = $service->identitasKurang();
        if ($kurang !== []) {
            Flux::toast(
                text: 'Lengkapi identitas sekolah di Pengaturan → Identitas Sekolah: '.implode(', ', $kurang).'.',
                variant: 'warning',
                duration: 9000,
                position: 'bottom-end',
            );
            return null;
        }

        return $this->redirectRoute('akademik.mutasi-masuk.surat', ['mutasiMasuk' => $this->mutasi->uuid]);
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.view'), 403);

        $auditLogs = collect();
        if (auth()->user()?->can('audit.view') || auth()->user()?->can('mutasi_masuk.manage')) {
            $auditLogs = AuditLog::query()
                ->where('auditable_type', MutasiMasuk::class)
                ->where('auditable_id', $this->mutasi->id)
                ->with('user')
                ->orderByDesc('id')
                ->limit(30)
                ->get();
        }

        return view('livewire.akademik.mutasi-masuk-show', [
            'identitasKurang' => app(MutasiMasukSuratService::class)->identitasKurang(),
            'auditLogs' => $auditLogs,
        ])->layout('layouts.app');
    }
}
