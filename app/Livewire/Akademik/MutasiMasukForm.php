<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\MutasiMasuk;
use App\Models\TahunAjaran;
use App\Services\MutasiMasukService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Form Mutasi Masuk')]
class MutasiMasukForm extends Component
{
    public ?MutasiMasuk $mutasi = null;

    public string $nisn = '';
    public string $nama_lengkap = '';
    public string $jenis_kelamin = 'L';
    public string $tempat_lahir = '';
    public string $tanggal_lahir = '';
    public string $nama_ayah = '';
    public string $nama_ibu = '';
    public string $sekolah_asal = '';
    public string $npsn_sekolah_asal = '';
    public string $alamat_sekolah_asal = '';
    public string $nomor_surat = '';
    public string $tanggal_surat = '';
    public string $tahun_ajaran_id = '';
    public string $keterangan = '';

    public function mount(?MutasiMasuk $mutasiMasuk = null): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.manage'), 403);

        if ($mutasiMasuk && $mutasiMasuk->exists) {
            if ($mutasiMasuk->isDibatalkan()) {
                abort(403, 'Mutasi masuk yang sudah dibatalkan tidak dapat diubah.');
            }

            if ($mutasiMasuk->isCocok()) {
                abort(403, 'Mutasi masuk yang sudah cocok dengan data siswa terkunci. Perubahan data siswa dilakukan melalui menu Data Siswa.');
            }

            $this->mutasi = $mutasiMasuk;
            $this->nisn = (string) $mutasiMasuk->nisn;
            $this->nama_lengkap = (string) $mutasiMasuk->nama_lengkap;
            $this->jenis_kelamin = (string) ($mutasiMasuk->jenis_kelamin ?: 'L');
            $this->tempat_lahir = (string) $mutasiMasuk->tempat_lahir;
            $this->tanggal_lahir = $mutasiMasuk->tanggal_lahir?->toDateString() ?? '';
            $this->nama_ayah = (string) $mutasiMasuk->nama_ayah;
            $this->nama_ibu = (string) $mutasiMasuk->nama_ibu;
            $this->sekolah_asal = (string) $mutasiMasuk->sekolah_asal;
            $this->npsn_sekolah_asal = (string) $mutasiMasuk->npsn_sekolah_asal;
            $this->alamat_sekolah_asal = (string) $mutasiMasuk->alamat_sekolah_asal;
            $this->nomor_surat = (string) $mutasiMasuk->nomor_surat;
            $this->tanggal_surat = $mutasiMasuk->tanggal_surat?->toDateString() ?? '';
            $this->tahun_ajaran_id = (string) $mutasiMasuk->tahun_ajaran_id;
            $this->keterangan = (string) ($mutasiMasuk->keterangan ?? '');

            return;
        }

        $this->tanggal_surat = now()->toDateString();
        $aktif = TahunAjaran::query()->where('aktif', true)->orderByDesc('id')->first();
        $this->tahun_ajaran_id = $aktif ? (string) $aktif->id : '';
    }

    public function simpan(MutasiMasukService $service): void
    {
        abort_unless(auth()->user()?->can('mutasi_masuk.manage'), 403);

        $data = [
            'nisn' => trim($this->nisn),
            'nama_lengkap' => trim($this->nama_lengkap),
            'jenis_kelamin' => $this->jenis_kelamin,
            'tempat_lahir' => trim($this->tempat_lahir),
            'tanggal_lahir' => $this->tanggal_lahir,
            'nama_ayah' => trim($this->nama_ayah),
            'nama_ibu' => trim($this->nama_ibu),
            'sekolah_asal' => trim($this->sekolah_asal),
            'npsn_sekolah_asal' => trim($this->npsn_sekolah_asal),
            'alamat_sekolah_asal' => trim($this->alamat_sekolah_asal),
            'nomor_surat' => trim($this->nomor_surat),
            'tanggal_surat' => $this->tanggal_surat,
            'tahun_ajaran_id' => $this->tahun_ajaran_id !== '' ? (int) $this->tahun_ajaran_id : null,
            'keterangan' => trim($this->keterangan) !== '' ? trim($this->keterangan) : null,
        ];

        if ($this->mutasi && $this->mutasi->exists) {
            $hasil = $service->ubah($this->mutasi, $data, auth()->id());
            Flux::toast(text: 'Data mutasi masuk berhasil diperbarui.', variant: 'success', position: 'bottom-end');
        } else {
            $hasil = $service->catat($data, auth()->id());
            Flux::toast(
                text: $hasil->isCocok()
                    ? 'Mutasi masuk dicatat dan langsung dicocokkan dengan data siswa.'
                    : 'Mutasi masuk berhasil dicatat.',
                variant: 'success',
                position: 'bottom-end',
            );
        }

        $this->redirectRoute('akademik.mutasi-masuk.show', ['mutasiMasuk' => $hasil->uuid], navigate: true);
    }

    public function render(): View
    {
        return view('livewire.akademik.mutasi-masuk-form', [
            'tahunAjaranOptions' => TahunAjaran::query()->orderByDesc('aktif')->orderByDesc('tahun_ajaran')->get(),
            'isEdit' => $this->mutasi && $this->mutasi->exists,
        ])->layout('layouts.app');
    }
}
