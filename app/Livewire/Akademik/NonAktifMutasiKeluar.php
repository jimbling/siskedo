<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\AlasanMutasi;
use App\Models\MutasiSiswa;
use App\Models\Siswa;
use App\Services\MutasiService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Catat Mutasi Keluar')]
class NonAktifMutasiKeluar extends Component
{
    public string $q = '';
    public ?int $siswaId = null;

    public string $tipe = MutasiSiswa::TIPE_PINDAH;
    public ?int $alasanId = null;
    public string $tanggalKejadian = '';
    public string $sekolahTujuan = '';
    public string $noSurat = '';
    public string $tanggalSurat = '';
    public string $keterangan = '';

    public bool $showKonfirmasi = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('nonaktif.manage'), 403);

        $this->tanggalKejadian = now()->toDateString();
    }

    public function updatedQ(): void
    {
        if ($this->siswaId) {
            $this->siswaId = null;
        }
    }

    public function pilihSiswa(int $id): void
    {
        $siswa = Siswa::query()->where('status', 'aktif')->find($id);
        if (! $siswa) {
            Flux::toast(text: 'Siswa tidak ditemukan atau sudah non-aktif.', variant: 'danger', position: 'bottom-end');
            return;
        }

        $this->siswaId = $siswa->id;
    }

    public function batalPilih(): void
    {
        $this->siswaId = null;
        $this->q = '';
    }

    /** @return \Illuminate\Support\Collection<int, AlasanMutasi> */
    public function alasanOptions()
    {
        return AlasanMutasi::query()
            ->where('is_active', true)
            ->where('kode', '!=', '07')
            ->orderBy('sort')
            ->orderBy('label')
            ->get();
    }

    public function bukaKonfirmasi(): void
    {
        abort_unless(auth()->user()?->can('nonaktif.manage'), 403);

        $this->validateForm();
        $this->resetValidation();
        $this->showKonfirmasi = true;
        $this->modal('konfirmasi-mutasi-keluar')->show();
    }

    public function tutupKonfirmasi(): void
    {
        $this->showKonfirmasi = false;
        $this->modal('konfirmasi-mutasi-keluar')->close();
    }

    public function simpan(): MutasiSiswa|RedirectResponse|null
    {
        abort_unless(auth()->user()?->can('nonaktif.manage'), 403);

        $this->validateForm();

        $siswa = Siswa::query()->where('status', 'aktif')->find($this->siswaId);
        if (! $siswa) {
            $this->tutupKonfirmasi();
            $this->addError('siswaId', 'Siswa tidak ditemukan atau sudah non-aktif.');
            return null;
        }

        try {
            $mutasi = app(MutasiService::class)->catatMutasiKeluar($siswa, $this->tipe, [
                'alasan_id' => $this->alasanId,
                'tanggal_kejadian' => $this->tanggalKejadian,
                'sekolah_tujuan' => $this->sekolahTujuan,
                'no_surat' => $this->noSurat,
                'tanggal_surat' => $this->tanggalSurat !== '' ? $this->tanggalSurat : null,
                'keterangan' => $this->keterangan,
            ], auth()->id());
        } catch (ValidationException $e) {
            $this->tutupKonfirmasi();
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
            Flux::toast(text: $e->getMessage(), variant: 'danger', position: 'bottom-end');
            return null;
        }

        $this->tutupKonfirmasi();
        Flux::toast(text: 'Mutasi keluar berhasil dicatat.', variant: 'success', position: 'bottom-end');

        return $this->redirectRoute('akademik.non-aktif.show', ['mutasi' => $mutasi->uuid], navigate: true);
    }

    private function validateForm(): void
    {
        $rules = [
            'siswaId' => ['required', 'integer', 'exists:siswa,id'],
            'tipe' => ['required', 'in:' . MutasiSiswa::TIPE_PINDAH . ',' . MutasiSiswa::TIPE_KELUAR],
            'alasanId' => ['required', 'integer', 'exists:alasan_mutasi,id'],
            'tanggalKejadian' => ['required', 'date'],
            'sekolahTujuan' => ['required_if:tipe,' . MutasiSiswa::TIPE_PINDAH, 'nullable', 'string', 'max:255'],
            'noSurat' => ['nullable', 'string', 'max:150'],
            'tanggalSurat' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];

        $this->validate($rules, [
            'siswaId.required' => 'Pilih siswa terlebih dahulu.',
            'alasanId.required' => 'Alasan mutasi wajib dipilih.',
            'sekolahTujuan.required_if' => 'Sekolah tujuan wajib diisi untuk mutasi pindah.',
            'tanggalKejadian.required' => 'Tanggal kejadian wajib diisi.',
        ]);
    }

    public function render(): View
    {
        $siswa = $this->siswaId
            ? Siswa::query()->with(['rombelAktif.kelas', 'rombelAktif.tahunAjaran'])->find($this->siswaId)
            : null;

        $siswaOptions = collect();
        if (! $siswa) {
            $query = Siswa::query()
                ->where('status', 'aktif')
                ->with(['rombelAktif.kelas'])
                ->orderBy('nama_lengkap')
                ->limit(25);

            $keyword = trim($this->q);
            if ($keyword !== '') {
                $query->where(function ($w) use ($keyword) {
                    $w->where('nama_lengkap', 'like', "%{$keyword}%")
                        ->orWhere('nisn', 'like', "%{$keyword}%")
                        ->orWhere('nipd', 'like', "%{$keyword}%");
                });
            }

            $siswaOptions = $query->get();
        }

        return view('livewire.akademik.non-aktif-mutasi-keluar', [
            'siswa' => $siswa,
            'siswaOptions' => $siswaOptions,
            'alasanOptions' => $this->alasanOptions(),
        ])->layout('layouts.app');
    }
}
