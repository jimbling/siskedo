<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\DokumenSiswa;
use App\Models\Siswa;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ArsipDokumen extends Component
{
    use WithPagination, WithFileUploads;

    /** Default state saat halaman dimuat */
    public function mount(): void
    {
        $this->q = '';
        $this->statusFilter = '';
        $this->selectedUuid = null;
        abort_unless(auth()->user()?->can('dokumen.view'), 403);

        $query = request()->query();

        if (is_string($query['status'] ?? null) && in_array($query['status'], ['lengkap', 'belum'], true)) {
            $this->statusFilter = $query['status'];
        }
        if (is_string($query['cakupan'] ?? null) && $query['cakupan'] === 'aktif') {
            $this->cakupan = 'aktif';
        }
        if (is_string($query['verifikasi'] ?? null) && $query['verifikasi'] === 'menunggu') {
            $this->verifikasi = 'menunggu';
        }
        if (is_string($query['q'] ?? null)) {
            $this->q = $query['q'];
        }
    }

    /** Pencarian siswa (nama, NIPD, NISN) */
    public string $q = '';

    /** Filter kelengkapan: '' | 'lengkap' | 'belum' */
    public string $statusFilter = '';

    /** Cakupan siswa: '' (semua) | 'aktif' */
    public string $cakupan = '';

    /** Filter verifikasi: '' | 'menunggu' */
    public string $verifikasi = '';

    /** UUID siswa yang dipilih di panel kiri */
    public ?string $selectedUuid = null;

    /** Modal unggah dokumen */
    public bool $showDokumenModal = false;
    public ?TemporaryUploadedFile $fileDokumen = null;
    public string $jenisDokumen = 'akta_kelahiran';
    public string $nomorDokumen = '';
    public ?string $tanggalDokumen = null;

    /** Modal hapus konfirmasi */
    public ?string $dokumenHapusId = null;

    /** Modal verifikasi konfirmasi (opsional) */
    public ?string $dokumenVerifikasiId = null;

    public int $perPage = 12;

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function pilihSiswa(string $uuid): void
    {
        $this->selectedUuid = $uuid;
    }

    public function clearSelection(): void
    {
        $this->selectedUuid = null;
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function updatedCakupan(): void
    {
        $this->resetPage();
    }

    public function updatedVerifikasi(): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset(['q', 'statusFilter', 'cakupan', 'verifikasi']);
        $this->resetPage();
    }

    private function baseSiswaQuery()
    {
        return Siswa::query()->when(
            $this->cakupan === 'aktif',
            fn ($q) => $q->where('status', 'aktif')
        );
    }

    /**
     * Hitung ID siswa yang sudah lengkap dokumen wajibnya.
     * Satu query agregasi, dipakai ulang untuk filter & statistik.
     */
    private function lengkapIds(): array
    {
        $required = DokumenSiswa::JENIS_WAJIB;
        $requiredCount = count($required);

        if ($requiredCount === 0) {
            return Siswa::query()->pluck('id')->all();
        }

        return DokumenSiswa::query()
            ->select('siswa_id')
            ->whereNotNull('file_path')
            ->whereIn('jenis', $required)
            ->when(
                $this->cakupan === 'aktif',
                fn ($q) => $q->whereIn('siswa_id', Siswa::query()->where('status', 'aktif')->select('id'))
            )
            ->groupBy('siswa_id')
            ->havingRaw('COUNT(DISTINCT jenis) >= ?', [$requiredCount])
            ->pluck('siswa_id')
            ->all();
    }

    /**
     * Buka modal unggah dokumen.
     */
    public function bukaModalDokumen(): void
    {
        $this->resetValidation();
        $this->resetDokumenForm();
        $this->showDokumenModal = true;
    }

    /**
     * Tutup modal unggah dokumen.
     */
    public function tutupModalDokumen(): void
    {
        $this->showDokumenModal = false;
        $this->resetDokumenForm();
        $this->resetValidation();
    }

    /**
     * Reset form unggah dokumen.
     */
    private function resetDokumenForm(): void
    {
        $this->fileDokumen = null;
        $this->jenisDokumen = 'akta_kelahiran';
        $this->nomorDokumen = '';
        $this->tanggalDokumen = null;
    }

    /**
     * Proses unggah dokumen.
     */
    public function uploadDokumen(): void
    {
        abort_unless(Auth::user()?->can('dokumen.upload'), 403);

        $this->validate([
            'fileDokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'jenisDokumen' => ['required', 'string', 'in:' . implode(',', array_keys(DokumenSiswa::JENIS))],
            'nomorDokumen' => ['nullable', 'string', 'max:100'],
            'tanggalDokumen' => ['nullable', 'date'],
        ], [
            'fileDokumen.required' => 'Pilih file dokumen.',
            'fileDokumen.mimes' => 'Format dokumen harus PDF, JPG, PNG, atau WebP.',
            'fileDokumen.max' => 'Ukuran dokumen maksimal 5 MB.',
            'jenisDokumen.required' => 'Pilih jenis dokumen.',
            'jenisDokumen.in' => 'Jenis dokumen tidak valid.',
        ]);

        $siswa = Siswa::query()
            ->where('uuid', $this->selectedUuid)
            ->first();

        abort_unless($siswa, 404);

        $ext = $this->fileDokumen->getClientOriginalExtension();
        $safeJenis = str_replace('_', '-', $this->jenisDokumen);
        $path = $this->fileDokumen->storeAs(
            'dokumen/siswa/' . $siswa->uuid,
            $safeJenis . '-' . now()->format('YmdHis') . '.' . $ext,
            'r2'
        );

        DokumenSiswa::create([
            'siswa_id' => $siswa->id,
            'jenis' => $this->jenisDokumen,
            'nomor' => $this->nomorDokumen ?: null,
            'tanggal_terbit' => $this->tanggalDokumen ?: null,
            'file_path' => $path,
            'mime' => $this->fileDokumen->getMimeType(),
            'ukuran' => $this->fileDokumen->getSize(),
            'is_verified' => false,
            'uploaded_by' => Auth::id(),
        ]);

        $this->tutupModalDokumen();
        Flux::toast(text: 'Dokumen berhasil diunggah. Menunggu verifikasi admin.', variant: 'success');
    }

    /**
     * Hapus dokumen (dibuka melalui Flux modal konfirmasi).
     */
    public function bukaModalHapus(string $dokumenId): void
    {
        $this->dokumenHapusId = $dokumenId;
        $this->modal('hapus-dokumen')->show();
    }

    /**
     * Tutup modal hapus konfirmasi.
     */
    public function tutupModalHapus(): void
    {
        $this->dokumenHapusId = null;
        $this->modal('hapus-dokumen')->close();
    }

    /**
     * Eksekusi hapus dokumen setelah user konfirmasi.
     */
    public function hapusDokumenConfirmed(): void
    {
        abort_unless(Auth::user()?->can('dokumen.delete'), 403);

        $this->modal('hapus-dokumen')->close();

        $siswa = Siswa::query()
            ->where('uuid', $this->selectedUuid ?? '')
            ->first();

        abort_unless($siswa, 404);

        $dokumen = DokumenSiswa::where('id', $this->dokumenHapusId)
            ->where('siswa_id', $siswa->id)
            ->firstOrFail();

        if ($dokumen->file_path) {
            // Path baru: dokumen/siswa/... disimpan di R2
            if (str_starts_with($dokumen->file_path, 'dokumen/siswa/')) {
                $disk = Storage::disk('r2');
                if ($disk->exists($dokumen->file_path)) {
                    $disk->delete($dokumen->file_path);
                }
            } else {
                // Legacy: private/dokumen/... di disk local
                if (Storage::disk('local')->exists($dokumen->file_path)) {
                    Storage::disk('local')->delete($dokumen->file_path);
                }
            }
        }

        $dokumen->delete();
        $this->tutupModalHapus();
        Flux::toast(text: 'Dokumen berhasil dihapus.', variant: 'success');
    }

    /**
     * Verifikasi dokumen.
     */
    public function verifikasi(string $dokumenId): void
    {
        $user = Auth::user();
        abort_unless($user && $user->can('dokumen.verify'), 403);

        $key = 'dokumen.verify:' . $user->id . ':' . $dokumenId;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw new \Exception('Terlalu banyak verifikasi. Coba lagi dalam ' . RateLimiter::availableIn($key) . ' detik.');
        }
        RateLimiter::hit($key);

        $dokumen = DokumenSiswa::findOrFail($dokumenId);
        $dokumen->update([
            'is_verified' => true,
            'verified_at' => now(),
            'verified_by' => $user->id,
        ]);

        Flux::toast(text: 'Dokumen ditandai terverifikasi.', variant: 'success');
    }

    /**
     * Batal verifikasi dokumen.
     */
    public function batalkanVerifikasi(string $dokumenId): void
    {
        $user = Auth::user();
        abort_unless($user && $user->can('dokumen.verify'), 403);

        $key = 'dokumen.batalkan_verify:' . $user->id . ':' . $dokumenId;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw new \Exception('Terlalu banyak aksi. Coba lagi dalam ' . RateLimiter::availableIn($key) . ' detik.');
        }
        RateLimiter::hit($key);

        $dokumen = DokumenSiswa::findOrFail($dokumenId);
        $dokumen->update([
            'is_verified' => false,
            'verified_at' => null,
            'verified_by' => null,
        ]);

        Flux::toast(text: 'Verifikasi dokumen dibatalkan.', variant: 'success');
    }

    public function render(): View
    {
        $required = DokumenSiswa::JENIS_WAJIB;
        $requiredCount = count($required);
        $lengkapIds = $this->lengkapIds();

        $totalSiswa = $this->baseSiswaQuery()->count();
        $lengkapCount = count($lengkapIds);
        $belumCount = max($totalSiswa - $lengkapCount, 0);

        // Statistik per siswa (jumlah dokumen wajib yang sudah diupload)
        $uploadedStats = DokumenSiswa::query()
            ->selectRaw('siswa_id, COUNT(DISTINCT jenis) as uploaded_count')
            ->whereNotNull('file_path')
            ->whereIn('jenis', $required)
            ->groupBy('siswa_id')
            ->pluck('uploaded_count', 'siswa_id');

        $siswaQuery = $this->baseSiswaQuery()
            ->select(['id', 'uuid', 'nama_lengkap', 'nipd', 'nisn', 'status'])
            ->orderBy('nama_lengkap');

        if ($this->q !== '') {
            $q = trim($this->q);
            $siswaQuery->where(function ($sub) use ($q) {
                $sub->where('nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('nipd', 'like', "%{$q}%")
                    ->orWhere('nisn', 'like', "%{$q}%");
            });
        }

        if ($this->statusFilter === 'lengkap') {
            $siswaQuery->whereIn('id', $lengkapIds ?: [-1]);
        } elseif ($this->statusFilter === 'belum') {
            $siswaQuery->whereNotIn('id', $lengkapIds ?: [-1]);
        }

        if ($this->verifikasi === 'menunggu') {
            $siswaQuery->whereHas('dokumenSiswa', function ($sub) {
                $sub->whereNotNull('file_path')->where('is_verified', false);
            });
        }

        $siswas = $siswaQuery->paginate($this->perPage)->through(function (Siswa $s) use ($uploadedStats, $requiredCount) {
            $uploaded = (int) ($uploadedStats[$s->id] ?? 0);
            $uploaded = min($uploaded, $requiredCount);

            return [
                'id' => $s->id,
                'uuid' => $s->uuid,
                'nama' => $s->nama_lengkap,
                'nipd' => $s->nipd ?: '-',
                'nisn' => $s->nisn ?: '-',
                'status' => $s->status ?? 'aktif',
                'uploaded' => $uploaded,
                'required' => $requiredCount,
                'persen' => $requiredCount > 0 ? (int) round(($uploaded / $requiredCount) * 100) : 100,
                'lengkap' => $uploaded >= $requiredCount,
            ];
        });

        // Detail siswa terpilih
        $selected = null;
        $selectedDocs = collect();
        $selectedUploaded = 0;

        if ($this->selectedUuid) {
            $selected = Siswa::query()
                ->select(['id', 'uuid', 'nama_lengkap', 'nipd', 'nisn', 'status', 'foto_path'])
                ->where('uuid', $this->selectedUuid)
                ->first();

            if ($selected) {
                $selectedDocs = DokumenSiswa::query()
                    ->where('siswa_id', $selected->id)
                    ->latest()
                    ->get();
                $selectedUploaded = $selectedDocs
                    ->whereNotNull('file_path')
                    ->pluck('jenis')
                    ->intersect($required)
                    ->unique()
                    ->count();
            } else {
                $this->selectedUuid = null;
            }
        }

        return view('livewire.arsip-dokumen', [
            'siswas' => $siswas,
            'required' => $required,
            'requiredCount' => $requiredCount,
            'jenisLabels' => DokumenSiswa::JENIS,
            'totalSiswa' => $totalSiswa,
            'lengkapCount' => $lengkapCount,
            'belumCount' => $belumCount,
            'selected' => $selected,
            'selectedDocs' => $selectedDocs,
            'selectedUploaded' => min($selectedUploaded, $requiredCount),
        ])->layout('layouts.app');
    }
}