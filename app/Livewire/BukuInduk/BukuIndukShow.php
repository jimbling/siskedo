<?php

declare(strict_types=1);

namespace App\Livewire\BukuInduk;

use App\Models\Agama;
use App\Models\Beasiswa;
use App\Models\DokumenSiswa;
use App\Models\OrangTuaWali;
use App\Models\PengukuranPeriodik;
use App\Models\Prestasi;
use App\Models\Siswa;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class BukuIndukShow extends Component
{
    use WithFileUploads;

    public ?Siswa $siswa = null;

    public bool $showFotoModal = false;

    public bool $fotoUploaded = false;

    public bool $fotoUploadError = false;

    public string $fileDokumen = '';

    public string $jenisDokumen = '';

    public string $nomorDokumen = '';

    public string $tanggalDokumen = '';

    public bool $showDokumenModal = false;

    public function mount(?Siswa $siswa): void
    {
        $this->siswa = $siswa;
    }

    public function render(): View
    {
        $siswa = $this->siswa;
        if (! $siswa) {
            return abort(404);
        }

        $agama = $siswa->agama;
        $ortuWali = $siswa->orangTuaWali;
        // Relasi sudah diurutkan terbaru (latest) di model, ambil yang pertama.
        $periodik = $siswa->pengukuranPeriodik->first();
        $prestasi = $siswa->prestasi->first();
        $beasiswa = $siswa->beasiswa->first();

        // Dokumen wajib & sudah ada
        $akta = $siswa->dokumenSiswa()->where('jenis', 'akta_kelahiran')->first();
        $kk = $siswa->dokumenSiswa()->where('jenis', 'kk')->first();

        $aktaTerisi = ! empty($akta);
        $kkTerisi = ! empty($kk);

        // Dokumen dokumen: ambil yang belum diverifikasi / semua
        $dokumens = DokumenSiswa::where('siswa_id', $siswa->id)
            ->with('siswa')
            ->latest('created_at')
            ->get();

        // Cek kelengkapan total per siswa
        $dokumenTerisiCount = $siswa->dokumenSiswa()->whereNotNull('file_path')->count();
        $dokumenWajib = 2; // akta + kk

        return view('livewire.buku-induk.buku-induk-show', [
            'siswa' => $siswa,
            'agama' => $agama,
            'ortuWali' => $ortuWali,
            'periodik' => $periodik,
            'prestasi' => $prestasi,
            'beasiswa' => $beasiswa,
            'akta' => $akta,
            'kk' => $kk,
            'aktaTerisi' => $aktaTerisi,
            'kkTerisi' => $kkTerisi,
            'dokumens' => $dokumens,
            'dokumenTerisiCount' => $dokumenTerisiCount,
            'dokumenWajib' => $dokumenWajib,
            'fotoUploaded' => $this->fotoUploaded,
            'fotoUploadError' => $this->fotoUploadError,
        ])->layout('layouts.app');
    }

    public function bukaModalFoto(): void
    {
        $this->showFotoModal = true;
        $this->fotoUploaded = false;
        $this->fotoUploadError = false;
    }

    public function tutupModalFoto(): void
    {
        $this->showFotoModal = false;
    }

    public function uploadFoto(): void
    {
        $this->validate([
            'foto' => ['required', 'image', 'mimes:jpeg,png,jpeg', 'max:2048'],
        ]);

        try {
            $siswa = $this->siswa;
            $extension = $this->foto->extension();
            $filename = 'foto/' . $siswa->uuid . '.' . $extension;

            // Simpan ke storage privat 'local' disk
            $path = $this->foto->storeAs('private', $filename, 'local');

            // Update kolom foto_path di tabel siswa
            $siswa->foto_path = $path;
            $siswa->save();

            $this->fotoUploaded = true;
            $this->fotoUploadError = false;
        } catch (\Exception $e) {
            $this->fotoUploadError = true;
        }
    }

    public function bukaModalDokumen(): void
    {
        $this->showDokumenModal = true;
        $this->resetInputFields();
    }

    public function tutupModalDokumen(): void
    {
        $this->showDokumenModal = false;
        $this->resetInputFields();
    }

    private function resetInputFields(): void
    {
        $this->fileDokumen = '';
        $this->jenisDokumen = '';
        $this->nomorDokumen = '';
        $this->tanggalDokumen = '';
    }

    public function uploadDokumen(): void
    {
        $this->validate([
            'fileDokumen' => ['required', 'file', 'mimes:pdf,doc,docx,jpeg,png,jpg', 'max:5120'],
            'jenisDokumen' => ['required'],
            'nomorDokumen' => ['nullable', 'string', 'max:100'],
            'tanggalDokumen' => ['nullable', 'date'],
        ]);

        try {
            $siswa = $this->siswa;
            $extension = $this->fileDokumen->extension();
            $filename = 'dokumen/' . $siswa->uuid . '/' . str_replace('_', '-', $this->jenisDokumen) . '.' . $extension;

            // Simpan ke storage privat 'local' disk
            $path = $this->fileDokumen->storeAs('private', $filename, 'local');

            // Buat entri DokumenSiswa dengan UUID (HasUuids)
            $dokumen = new DokumenSiswa();
            $dokumen->siswa_id = $siswa->id;
            $dokumen->jenis = $this->jenisDokumen;
            $dokumen->nomor = $this->nomorDokumen;
            $dokumen->tanggal_terbit = $this->tanggalDokumen ? \Carbon\Carbon::parse($this->tanggalDokumen)->format('Y-m-d') : null;
            $dokumen->file_path = $path;
            $dokumen->mime = $this->fileDokumen->getMimeType();
            $dokumen->ukuran = $this->fileDokumen->getSize();
            $dokumen->is_verified = false; // default: belum diverifikasi admin
            $dokumen->uploaded_by = null; // bisa diisi user auth jika perlu
            $dokumen->save();

            $this->tutupModalDokumen();

            // Flash info (Livewire redirect back, bisa pakai session)
            session()->flash('status', 'Dokumen berhasil diunggah. Menunggu verifikasi admin.');
        } catch (\Exception $e) {
            // Log error untuk debugging
            \Log::error('Gagal unggah dokumen: ' . $e->getMessage());
            session()->flash('error', 'Gagal mengunggah dokumen. Silakan cek format file dan ukuran.');
        }
    }

    public function hapusDokumen(DokumenSiswa $dokumen): void
    {
        // Hanya boleh jika dokumen dimiliki siswa ini
        abort_unless($dokumen->siswa_id === $this->siswa->id, 403);

        // Hapus file dari storage
        if (! empty($dokumen->file_path) && Storage::disk('local')->exists($dokumen->file_path)) {
            Storage::disk('local')->delete($dokumen->file_path);
        }

        // Hapus entri dari database
        $dokumen->delete();

        // Flash info
        session()->flash('status', 'Dokumen berhasil dihapus.');
    }
}