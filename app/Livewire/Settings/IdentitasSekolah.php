<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Models\AuditLog;
use App\Models\SchoolIdentity;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class IdentitasSekolah extends Component
{
    use WithFileUploads;

    public ?SchoolIdentity $school = null;

    public string $nama_satuan_pendidikan = '';
    public string $alamat = '';
    public string $npsn = '';
    public string $email = '';
    public string $no_telp = '';
    public string $nama_kepala_sekolah = '';
    public string $nip_kepala_sekolah = '';
    public string $pangkat_golongan_kepala_sekolah = '';
    public string $dusun = '';
    public string $kelurahan = '';
    public string $kecamatan = '';
    public string $kabupaten = '';
    public string $provinsi = '';
    public string $kode_pos = '';

    public $uploadKop = null;
    public $uploadLogo = null;
    public $uploadFavicon = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('settings.manage'), 403);

        $this->school = SchoolIdentity::instance();
        $this->nama_satuan_pendidikan = $this->school->nama_satuan_pendidikan ?? '';
        $this->alamat = $this->school->alamat ?? '';
        $this->npsn = $this->school->npsn ?? '';
        $this->email = $this->school->email ?? '';
        $this->no_telp = $this->school->no_telp ?? '';
        $this->nama_kepala_sekolah = $this->school->nama_kepala_sekolah ?? '';
        $this->nip_kepala_sekolah = $this->school->nip_kepala_sekolah ?? '';
        $this->pangkat_golongan_kepala_sekolah = $this->school->pangkat_golongan_kepala_sekolah ?? '';
        $this->dusun = $this->school->dusun ?? '';
        $this->kelurahan = $this->school->kelurahan ?? '';
        $this->kecamatan = $this->school->kecamatan ?? '';
        $this->kabupaten = $this->school->kabupaten ?? '';
        $this->provinsi = $this->school->provinsi ?? '';
        $this->kode_pos = $this->school->kode_pos ?? '';
    }

    /**
     * Simpan perubahan identitas sekolah.
     */
    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('settings.manage'), 403);

        $this->validate([
            'nama_satuan_pendidikan' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string'],
            'npsn' => ['required', 'string', 'max:20', 'unique:school_identity,npsn,' . optional($this->school)->id],
            'email' => ['required', 'email', 'max:255'],
            'no_telp' => ['required', 'string', 'max:20'],
            'nama_kepala_sekolah' => ['required', 'string', 'max:255'],
            'nip_kepala_sekolah' => ['required', 'string', 'max:50'],
            'pangkat_golongan_kepala_sekolah' => ['nullable', 'string', 'max:100'],
            'dusun' => ['nullable', 'string', 'max:255'],
            'kelurahan' => ['nullable', 'string', 'max:255'],
            'kecamatan' => ['nullable', 'string', 'max:255'],
            'kabupaten' => ['nullable', 'string', 'max:255'],
            'provinsi' => ['nullable', 'string', 'max:255'],
            'kode_pos' => ['nullable', 'digits:5'],
            'uploadKop' => ['nullable', 'file', 'mimes:png', 'max:2048'],
            'uploadLogo' => ['nullable', 'file', 'mimes:png', 'max:2048'],
            'uploadFavicon' => ['nullable', 'file', 'mimes:ico', 'max:2048'],
        ], [
            'nama_satuan_pendidikan.required' => 'Nama satuan pendidikan wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
            'npsn.required' => 'NPSN wajib diisi.',
            'npsn.unique' => 'NPSN sudah terdaftar.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'no_telp.required' => 'Nomor telepon wajib diisi.',
            'nama_kepala_sekolah.required' => 'Nama Kepala Sekolah wajib diisi.',
            'nip_kepala_sekolah.required' => 'NIP Kepala Sekolah wajib diisi.',
            'kode_pos.digits' => 'Kode pos harus terdiri dari 5 digit angka.',
            'uploadKop.mimes' => 'File KOP harus berformat PNG.',
            'uploadLogo.mimes' => 'File Logo harus berformat PNG.',
            'uploadFavicon.mimes' => 'File Favicon harus berformat ICO.',
            'uploadKop.max' => 'Ukuran file KOP maksimal 2 MB.',
            'uploadLogo.max' => 'Ukuran file Logo maksimal 2 MB.',
            'uploadFavicon.max' => 'Ukuran file Favicon maksimal 2 MB.',
        ]);

        $oldValues = $this->school->toArray();

        // Handle file uploads
        if ($this->uploadKop) {
            $this->storeUploadedFile('uploadKop', 'kop_path');
        }
        if ($this->uploadLogo) {
            $this->storeUploadedFile('uploadLogo', 'logo_path');
        }
        if ($this->uploadFavicon) {
            $this->storeUploadedFile('uploadFavicon', 'favicon_path');
        }

        $this->school->update([
            'nama_satuan_pendidikan' => $this->nama_satuan_pendidikan,
            'alamat' => $this->alamat,
            'npsn' => $this->npsn,
            'email' => $this->email,
            'no_telp' => $this->no_telp,
            'nama_kepala_sekolah' => $this->nama_kepala_sekolah,
            'nip_kepala_sekolah' => $this->nip_kepala_sekolah,
            'pangkat_golongan_kepala_sekolah' => $this->pangkat_golongan_kepala_sekolah !== '' ? $this->pangkat_golongan_kepala_sekolah : null,
            'dusun' => $this->dusun !== '' ? $this->dusun : null,
            'kelurahan' => $this->kelurahan !== '' ? $this->kelurahan : null,
            'kecamatan' => $this->kecamatan !== '' ? $this->kecamatan : null,
            'kabupaten' => $this->kabupaten !== '' ? $this->kabupaten : null,
            'provinsi' => $this->provinsi !== '' ? $this->provinsi : null,
            'kode_pos' => $this->kode_pos !== '' ? $this->kode_pos : null,
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'event' => 'school_identity.updated',
            'auditable_type' => SchoolIdentity::class,
            'auditable_id' => $this->school->id,
            'old_values' => $oldValues,
            'new_values' => $this->school->fresh()->toArray(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->mount();
        Flux::toast(text: 'Identitas sekolah berhasil diperbarui.', variant: 'success');
    }

    /**
     * Simpan file upload ke storage privat dan update path di model.
     */
    private function storeUploadedFile(string $property, string $column): void
    {
        $file = $this->{$property};
        if (! $file) {
            return;
        }

        $ext = $file->getClientOriginalExtension();
        $filename = (string) \Illuminate\Support\Str::uuid() . '.' . $ext;
        $uploadPath = 'private/identitas-sekolah/' . $filename;

        // Hapus file lama jika ada
        if (! empty($this->school->{$column}) && Storage::disk('local')->exists($this->school->{$column})) {
            Storage::disk('local')->delete($this->school->{$column});
        }

        $file->storeAs('private/identitas-sekolah', $filename, 'local');

        // Update path di model
        $this->school->update([$column => $uploadPath]);

        $this->{$property} = null;
    }

    public function render(): View
    {
        return view('livewire.settings.identitas-sekolah', [
            'school' => $this->school,
        ]);
    }
}
