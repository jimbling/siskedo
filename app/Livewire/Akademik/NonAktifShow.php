<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\AuditLog;
use App\Models\DokumenSiswa;
use App\Models\MutasiSiswa;
use App\Services\AuditLogger;
use App\Services\MutasiService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Detail Peserta Didik Non-Aktif')]
class NonAktifShow extends Component
{
    use WithFileUploads;

    public MutasiSiswa $mutasi;

    // Unggah dokumen
    public bool $showUploadModal = false;
    public ?TemporaryUploadedFile $fileDokumen = null;
    public string $jenisDokumen = 'ijazah';
    public string $nomorDokumen = '';
    public string $tanggalDokumen = '';

    // Hapus dokumen
    public ?string $dokumenHapusId = null;

    // Pembatalan (undo) event mutasi
    public bool $showUndoModal = false;
    public string $alasanPembatalan = '';

    public function mount(MutasiSiswa $mutasi): void
    {
        abort_unless(auth()->user()?->can('nonaktif.view'), 403);

        $this->loadMutasi($mutasi->id);
        $this->tanggalDokumen = now()->toDateString();
        $this->jenisDokumen = $this->mutasi->tipe === MutasiSiswa::TIPE_LULUS ? 'ijazah' : 'surat_keterangan_pindah';
    }

    private function loadMutasi(int $id): void
    {
        $this->mutasi = MutasiSiswa::query()
            ->with(['siswa.fotoSiswa.tahunAjaran', 'alasan', 'kelasAsal', 'tahunAjaran', 'pembuat', 'dibatalkanOleh'])
            ->findOrFail($id);
    }

    public function bukaModalUpload(): void
    {
        abort_unless(auth()->user()?->can('nonaktif.manage'), 403);
        $this->resetValidation();
        $this->reset(['fileDokumen', 'nomorDokumen']);
        $this->tanggalDokumen = now()->toDateString();
        $this->showUploadModal = true;
        $this->modal('unggah-dokumen')->show();
    }

    public function tutupModalUpload(): void
    {
        $this->showUploadModal = false;
        $this->reset(['fileDokumen', 'nomorDokumen']);
        $this->resetValidation();
        $this->modal('unggah-dokumen')->close();
    }

    public function unggahDokumen(): void
    {
        $user = Auth::user();
        abort_unless($user?->can('nonaktif.manage'), 403);

        $this->validate([
            'fileDokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'jenisDokumen' => ['required', 'string', 'in:' . implode(',', array_keys(DokumenSiswa::JENIS))],
            'nomorDokumen' => ['nullable', 'string', 'max:100'],
            'tanggalDokumen' => ['nullable', 'date'],
        ], [
            'fileDokumen.required' => 'Pilih file dokumen.',
            'fileDokumen.mimes' => 'Format dokumen harus PDF, JPG, PNG, atau WebP.',
            'fileDokumen.max' => 'Ukuran dokumen maksimal 5 MB.',
            'jenisDokumen.in' => 'Jenis dokumen tidak valid.',
        ]);

        $siswa = $this->mutasi->siswa;
        abort_unless($siswa, 404);

        $ext = $this->fileDokumen->getClientOriginalExtension();
        $safeJenis = str_replace('_', '-', $this->jenisDokumen);
        $path = $this->fileDokumen->storeAs(
            'dokumen/siswa/' . $siswa->uuid,
            $safeJenis . '-' . now()->format('YmdHis') . '.' . $ext,
            'r2'
        );

        $dokumen = DokumenSiswa::create([
            'siswa_id' => $siswa->id,
            'jenis' => $this->jenisDokumen,
            'nomor' => $this->nomorDokumen !== '' ? $this->nomorDokumen : null,
            'tanggal_terbit' => $this->tanggalDokumen !== '' ? $this->tanggalDokumen : null,
            'file_path' => $path,
            'mime' => $this->fileDokumen->getMimeType(),
            'ukuran' => $this->fileDokumen->getSize(),
            'is_verified' => false,
            'uploaded_by' => $user->id,
        ]);

        AuditLogger::record(
            'dokumen.diunggah',
            $dokumen,
            [],
            [
                'siswa_id' => $siswa->id,
                'jenis' => $dokumen->jenis,
                'nomor' => $dokumen->nomor,
                'konteks' => 'nonaktif',
            ],
            (string) $user->id,
        );

        $this->tutupModalUpload();
        Flux::toast(text: 'Dokumen berhasil diunggah.', variant: 'success', position: 'bottom-end');
    }

    public function konfirmasiHapusDokumen(string $dokumenId): void
    {
        abort_unless(auth()->user()?->can('nonaktif.manage'), 403);

        $dokumen = DokumenSiswa::query()
            ->where('siswa_id', $this->mutasi->siswa_id)
            ->find($dokumenId);

        if (! $dokumen) {
            Flux::toast(text: 'Dokumen tidak ditemukan.', variant: 'danger', position: 'bottom-end');
            return;
        }

        $this->dokumenHapusId = $dokumen->id;
        $this->modal('hapus-dokumen')->show();
    }

    public function tutupModalHapus(): void
    {
        $this->dokumenHapusId = null;
        $this->modal('hapus-dokumen')->close();
    }

    public function hapusDokumen(): void
    {
        $user = Auth::user();
        abort_unless($user?->can('nonaktif.manage'), 403);

        if (! $this->dokumenHapusId) {
            return;
        }

        $dokumen = DokumenSiswa::query()
            ->where('siswa_id', $this->mutasi->siswa_id)
            ->findOrFail($this->dokumenHapusId);

        if ($dokumen->file_path) {
            if (str_starts_with($dokumen->file_path, 'dokumen/siswa/')) {
                $disk = Storage::disk('r2');
                if ($disk->exists($dokumen->file_path)) {
                    $disk->delete($dokumen->file_path);
                }
            } elseif (Storage::disk('local')->exists($dokumen->file_path)) {
                Storage::disk('local')->delete($dokumen->file_path);
            }
        }

        AuditLogger::record(
            'dokumen.dihapus',
            $dokumen,
            ['jenis' => $dokumen->jenis, 'nomor' => $dokumen->nomor],
            [],
            (string) $user->id,
        );

        $dokumen->delete();
        $this->tutupModalHapus();
        Flux::toast(text: 'Dokumen berhasil dihapus.', variant: 'success', position: 'bottom-end');
    }

    public function verifikasiDokumen(string $dokumenId): void
    {
        $user = Auth::user();
        abort_unless($user?->can('dokumen.verify'), 403);

        $dokumen = DokumenSiswa::query()
            ->where('siswa_id', $this->mutasi->siswa_id)
            ->findOrFail($dokumenId);

        $dokumen->update([
            'is_verified' => true,
            'verified_at' => now(),
            'verified_by' => $user->id,
        ]);

        AuditLogger::record(
            'dokumen.diverifikasi',
            $dokumen,
            ['is_verified' => false],
            ['is_verified' => true, 'jenis' => $dokumen->jenis],
            (string) $user->id,
        );

        Flux::toast(text: 'Dokumen ditandai terverifikasi.', variant: 'success', position: 'bottom-end');
    }

    public function batalkanVerifikasi(string $dokumenId): void
    {
        $user = Auth::user();
        abort_unless($user?->can('dokumen.verify'), 403);

        $dokumen = DokumenSiswa::query()
            ->where('siswa_id', $this->mutasi->siswa_id)
            ->findOrFail($dokumenId);

        $dokumen->update([
            'is_verified' => false,
            'verified_at' => null,
            'verified_by' => null,
        ]);

        AuditLogger::record(
            'dokumen.verifikasi_dibatalkan',
            $dokumen,
            ['is_verified' => true],
            ['is_verified' => false, 'jenis' => $dokumen->jenis],
            (string) $user->id,
        );

        Flux::toast(text: 'Verifikasi dokumen dibatalkan.', variant: 'success', position: 'bottom-end');
    }

    public function bisaDibatalkan(): bool
    {
        if (! auth()->user()?->can('nonaktif.batalkan')) {
            return false;
        }

        if (! $this->mutasi->isAktif()) {
            return false;
        }

        return ! MutasiSiswa::query()
            ->where('siswa_id', $this->mutasi->siswa_id)
            ->where('status', MutasiSiswa::STATUS_AKTIF)
            ->where('id', '>', $this->mutasi->id)
            ->exists();
    }

    public function bukaUndo(): void
    {
        abort_unless(auth()->user()?->can('nonaktif.batalkan'), 403);

        if (! $this->mutasi->isAktif()) {
            Flux::toast(text: 'Mutasi ini sudah dibatalkan.', variant: 'danger', position: 'bottom-end');
            return;
        }

        if (! $this->bisaDibatalkan()) {
            Flux::toast(
                text: 'Ada mutasi yang lebih baru untuk siswa ini. Batalkan mutasi terbaru terlebih dahulu.',
                variant: 'danger',
                position: 'bottom-end',
            );
            return;
        }

        $this->resetValidation();
        $this->alasanPembatalan = '';
        $this->showUndoModal = true;
        $this->modal('batalkan-mutasi')->show();
    }

    public function tutupUndo(): void
    {
        $this->showUndoModal = false;
        $this->alasanPembatalan = '';
        $this->resetValidation();
        $this->modal('batalkan-mutasi')->close();
    }

    public function batalkanMutasi(): void
    {
        $user = Auth::user();
        abort_unless($user?->can('nonaktif.batalkan'), 403);

        $this->validate([
            'alasanPembatalan' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'alasanPembatalan.required' => 'Alasan pembatalan wajib diisi.',
            'alasanPembatalan.min' => 'Alasan pembatalan terlalu singkat.',
        ]);

        try {
            app(MutasiService::class)->batalkan($this->mutasi, $this->alasanPembatalan, $user->id);
        } catch (ValidationException $e) {
            $this->tutupUndo();
            Flux::toast(text: $e->getMessage(), variant: 'danger', position: 'bottom-end');
            $this->loadMutasi($this->mutasi->id);
            return;
        }

        $this->tutupUndo();
        $this->loadMutasi($this->mutasi->id);
        Flux::toast(text: 'Mutasi dibatalkan. Status siswa dikembalikan ke kondisi sebelumnya.', variant: 'success', position: 'bottom-end');
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('nonaktif.view'), 403);

        $siswa = $this->mutasi->siswa;
        $wajib = DokumenSiswa::wajibNonaktif((string) $this->mutasi->tipe);

        $dokumens = DokumenSiswa::query()
            ->where('siswa_id', $this->mutasi->siswa_id)
            ->with(['uploader', 'verifier'])
            ->latest('created_at')
            ->get();

        $dokumenPerJenis = $dokumens->groupBy('jenis');
        $checklist = collect($wajib)->map(function (string $jenis) use ($dokumenPerJenis) {
            $docs = $dokumenPerJenis->get($jenis, collect());

            return [
                'jenis' => $jenis,
                'label' => DokumenSiswa::JENIS[$jenis] ?? $jenis,
                'ada' => $docs->isNotEmpty(),
                'terverifikasi' => $docs->contains(fn ($d) => (bool) $d->is_verified),
            ];
        });

        $riwayat = MutasiSiswa::query()
            ->where('siswa_id', $this->mutasi->siswa_id)
            ->with(['alasan', 'tahunAjaran', 'kelasAsal', 'pembuat', 'dibatalkanOleh'])
            ->orderByDesc('id')
            ->get();

        $auditLogs = collect();
        if (auth()->user()?->can('audit.view') || auth()->user()?->can('nonaktif.batalkan')) {
            $auditLogs = AuditLog::query()
                ->whereIn('event', ['mutasi.dicatat', 'mutasi.dibatalkan'])
                ->where('auditable_type', MutasiSiswa::class)
                ->whereIn('auditable_id', $riwayat->pluck('id')->all())
                ->orderByDesc('id')
                ->limit(30)
                ->get();
        }

        return view('livewire.akademik.non-aktif-show', [
            'siswa' => $siswa,
            'wajib' => $wajib,
            'checklist' => $checklist,
            'dokumens' => $dokumens,
            'riwayat' => $riwayat,
            'auditLogs' => $auditLogs,
            'bisaDibatalkan' => $this->bisaDibatalkan(),
        ])->layout('layouts.app');
    }
}
