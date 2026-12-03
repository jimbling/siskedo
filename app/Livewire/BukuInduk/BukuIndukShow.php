<?php

declare(strict_types=1);

namespace App\Livewire\BukuInduk;

use App\Models\DokumenSiswa;
use App\Models\Siswa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class BukuIndukShow extends Component
{
    use WithFileUploads;

    public ?Siswa $siswa = null;

    // Foto
    public bool $showFotoModal = false;
    public ?TemporaryUploadedFile $foto = null;

    // Dokumen
    public bool $showDokumenModal = false;
    public ?TemporaryUploadedFile $fileDokumen = null;
    public string $jenisDokumen = 'akta_kelahiran';
    public string $nomorDokumen = '';
    public string $tanggalDokumen = '';

    public function mount(?Siswa $siswa): void
    {
        $this->siswa = $siswa;
    }

    public function render(): View
    {
        $siswa = $this->siswa;
        abort_unless($siswa, 404);

        $agama = $siswa->agama;
        $ortuWali = $siswa->orangTuaWali;
        $periodik = $siswa->pengukuranPeriodik->first();
        $prestasi = $siswa->prestasi->first();
        $beasiswa = $siswa->beasiswa->first();

        $aktaTerisi = $siswa->dokumenSiswa()->where('jenis', 'akta_kelahiran')->exists();
        $kkTerisi = $siswa->dokumenSiswa()->where('jenis', 'kk')->exists();

        $dokumens = DokumenSiswa::where('siswa_id', $siswa->id)
            ->with('siswa')
            ->latest('created_at')
            ->get();

        $dokumenWajibTerisi = (int) $aktaTerisi + (int) $kkTerisi;

        return view('livewire.buku-induk.buku-induk-show', [
            'siswa' => $siswa,
            'agama' => $agama,
            'ortuWali' => $ortuWali,
            'periodik' => $periodik,
            'prestasi' => $prestasi,
            'beasiswa' => $beasiswa,
            'aktaTerisi' => $aktaTerisi,
            'kkTerisi' => $kkTerisi,
            'dokumens' => $dokumens,
            'dokumenWajibTerisi' => $dokumenWajibTerisi,
            'dokumenWajibTotal' => count(DokumenSiswa::JENIS_WAJIB),
        ])->layout('layouts.app');
    }

    public function bukaModalFoto(): void
    {
        $this->resetValidation();
        $this->foto = null;
        $this->showFotoModal = true;
    }

    public function tutupModalFoto(): void
    {
        $this->showFotoModal = false;
        $this->foto = null;
        $this->resetValidation();
    }

    public function uploadFoto(): void
    {
        abort_unless(auth()->user()?->can('siswa.uploadFoto'), 403);

        $this->validate([
            'foto' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], [
            'foto.required' => 'Pilih foto terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $siswa = $this->siswa;
        abort_unless($siswa, 404);

        if ($siswa->foto_path && Storage::disk('local')->exists($siswa->foto_path)) {
            Storage::disk('local')->delete($siswa->foto_path);
        }

        $ext = $this->foto->getClientOriginalExtension();
        $path = $this->foto->storeAs('private/foto', $siswa->uuid . '.' . $ext, 'local');

        $siswa->update(['foto_path' => $path]);

        $this->tutupModalFoto();
        session()->flash('status', 'Foto profil berhasil diperbarui.');
    }

    public function hapusFoto(): void
    {
        abort_unless(auth()->user()?->can('siswa.delete'), 403);

        $siswa = $this->siswa;
        abort_unless($siswa, 404);

        if ($siswa->foto_path && Storage::disk('local')->exists($siswa->foto_path)) {
            Storage::disk('local')->delete($siswa->foto_path);
        }

        $siswa->update(['foto_path' => null]);
        $this->tutupModalFoto();
        session()->flash('status', 'Foto profil dihapus.');
    }

    public function bukaModalDokumen(): void
    {
        $this->resetValidation();
        $this->resetDokumenForm();
        $this->showDokumenModal = true;
    }

    public function tutupModalDokumen(): void
    {
        $this->showDokumenModal = false;
        $this->resetDokumenForm();
        $this->resetValidation();
    }

    private function resetDokumenForm(): void
    {
        $this->fileDokumen = null;
        $this->jenisDokumen = 'akta_kelahiran';
        $this->nomorDokumen = '';
        $this->tanggalDokumen = '';
    }

    public function uploadDokumen(): void
    {
        abort_unless(auth()->user()?->can('dokumen.upload'), 403);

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

        $siswa = $this->siswa;
        abort_unless($siswa, 404);

        $ext = $this->fileDokumen->getClientOriginalExtension();
        $safeJenis = str_replace('_', '-', $this->jenisDokumen);
        $path = $this->fileDokumen->storeAs(
            'private/dokumen/' . $siswa->uuid,
            $safeJenis . '-' . now()->format('YmdHis') . '.' . $ext,
            'local'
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
            'uploaded_by' => auth()->id(),
        ]);

        $this->tutupModalDokumen();
        session()->flash('status', 'Dokumen berhasil diunggah. Menunggu verifikasi admin.');
    }

    public function hapusDokumen(string $dokumenId): void
    {
        abort_unless(auth()->user()?->can('dokumen.delete'), 403);

        $siswa = $this->siswa;
        abort_unless($siswa, 404);

        $dokumen = DokumenSiswa::where('id', $dokumenId)
            ->where('siswa_id', $siswa->id)
            ->firstOrFail();

        if ($dokumen->file_path && Storage::disk('local')->exists($dokumen->file_path)) {
            Storage::disk('local')->delete($dokumen->file_path);
        }

        $dokumen->delete();
        session()->flash('status', 'Dokumen berhasil dihapus.');
    }
}