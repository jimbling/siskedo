<?php

declare(strict_types=1);

namespace App\Livewire\Siswa;

use App\Models\Agama;
use App\Models\AlasanLayakPip;
use App\Models\KebutuhanKhusus;
use App\Models\ModaTransportasi;
use App\Models\OrangTuaWali;
use App\Models\Pekerjaan;
use App\Models\Pendidikan;
use App\Models\PenghasilanRangkaian;
use App\Models\Siswa;
use App\Models\TempatTinggal;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

class SiswaForm extends Component
{
    use WithFileUploads;

    public ?Siswa $siswa = null;

    public bool $isEdit = false;

    // Field form (dipisah agar mudah di-bind)
    public array $form = [
        'nama_lengkap' => '',
        'nama_panggilan' => '',
        'jenis_kelamin' => 'L',
        'nisn' => '',
        'nipd' => '',
        'nis' => '',
        'nik' => '',
        'no_kk' => '',
        'tempat_lahir' => '',
        'tanggal_lahir' => '',
        'no_registrasi_akta_lahir' => '',
        'agama_id' => null,
        'kewarganegaraan' => 'WNI',
        'nama_negara' => '',
        'alamat_jalan' => '',
        'rt' => '',
        'rw' => '',
        'nama_dusun' => '',
        'kelurahan' => '',
        'kecamatan' => '',
        'kode_pos' => '',
        'lintang' => null,
        'bujur' => null,
        'telepon_rumah' => '',
        'no_hp' => '',
        'email' => '',
        'tempat_tinggal_id' => null,
        'moda_transportasi_id' => null,
        'jarak_rumah_ke_sekolah' => null,
        'waktu_tempuh_jam' => null,
        'waktu_tempuh_menit' => null,
        'jumlah_saudara_kandung' => null,
        'anak_ke_berapa' => null,
        'penerima_kip' => false,
        'nomor_kip' => '',
        'nama_di_kip' => '',
        'penerima_kps' => false,
        'no_kps' => '',
        'nomor_kks' => '',
        'layak_pip' => false,
        'alasan_layak_pip_id' => null,
        'alasan_menolak_pip' => '',
        'jenis_pendaftaran' => 'baru',
        'tahun_masuk' => '',
        'tanggal_masuk' => '',
        'sekolah_asal' => '',
        'no_seri_ijazah' => '',
        'status' => 'aktif',
        'catatan' => '',
    ];

    public array $kebutuhanKhususIds = [];

    /** @var array<int, array<string, mixed>> */
    public array $orangTuaWali = [];

    public function mount(?Siswa $siswa = null): void
    {
        $this->resetOrangTuaWali();

        if ($siswa && $siswa->exists) {
            $this->siswa = $siswa;
            $this->isEdit = true;
            // Load field inti
            $this->form = $siswa->only(array_keys($this->form));
            // Override with orang tua/wali data (keyed by hubungan)
            if ($siswa->orangTuaWali->isNotEmpty()) {
                foreach ($siswa->orangTuaWali as $ortu) {
                    $key = match ($ortu->hubungan) {
                        'ayah' => 0,
                        'ibu' => 1,
                        'wali' => 2,
                        default => 0,
                    };
                    $this->orangTuaWali[$key] = [
                        'hubungan' => $ortu->hubungan,
                        'nama' => $ortu->nama,
                        'nik' => $ortu->nik,
                        'tahun_lahir' => $ortu->tahun_lahir,
                        'pendidikan_id' => $ortu->pendidikan_id,
                        'pekerjaan_id' => $ortu->pekerjaan_id,
                        'penghasilan_id' => $ortu->penghasilan_id,
                        'masih_hidup' => $ortu->masih_hidup,
                        'keterangan' => $ortu->keterangan,
                    ];
                }
            }
            $this->kebutuhanKhususIds = $siswa->kebutuhanKhusus->pluck('id')->toArray();
        }
    }

    /** Slot default: Ayah, Ibu, Wali */
    public function resetOrangTuaWali(): void
    {
        $this->orangTuaWali = [
            ['hubungan' => 'ayah', 'nama' => '', 'nik' => '', 'tahun_lahir' => null, 'pendidikan_id' => null, 'pekerjaan_id' => null, 'penghasilan_id' => null, 'masih_hidup' => true, 'keterangan' => ''],
            ['hubungan' => 'ibu', 'nama' => '', 'nik' => '', 'tahun_lahir' => null, 'pendidikan_id' => null, 'pekerjaan_id' => null, 'penghasilan_id' => null, 'masih_hidup' => true, 'keterangan' => ''],
            ['hubungan' => 'wali', 'nama' => '', 'nik' => '', 'tahun_lahir' => null, 'pendidikan_id' => null, 'pekerjaan_id' => null, 'penghasilan_id' => null, 'masih_hidup' => true, 'keterangan' => ''],
        ];
    }

    public function rules(): array
    {
        $siswaId = $this->siswa?->id;

        return [
            'form.nama_lengkap' => ['required', 'string', 'max:255'],
            'form.jenis_kelamin' => ['required', 'in:L,P'],
            'form.nisn' => ['nullable', 'digits:10', 'unique:siswa,nisn'.($siswaId ? ",{$siswaId}" : '')],
            'form.nipd' => ['nullable', 'string', 'max:20'],
            'form.nik' => ['nullable', 'digits:16'],
            'form.no_kk' => ['nullable', 'digits:16'],
            'form.tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'form.agama_id' => ['nullable', 'exists:agama,id'],
            'form.kewarganegaraan' => ['required', 'in:WNI,WNA'],
            'form.kode_pos' => ['nullable', 'digits:5'],
            'form.email' => ['nullable', 'email', 'max:255'],
            'form.no_hp' => ['nullable', 'string', 'max:20'],
            'form.nama_negara' => ['nullable', 'string', 'max:100'],
            'form.no_registrasi_akta_lahir' => ['nullable', 'string', 'max:100'],
            'form.lintang' => ['nullable', 'numeric', 'between:-90,90'],
            'form.bujur' => ['nullable', 'numeric', 'between:-180,180'],
            'form.status' => ['required', 'in:aktif,lulus,pindah,keluar'],
            'form.layak_pip' => ['boolean'],
            'form.penerima_kip' => ['boolean'],
            'form.penerima_kps' => ['boolean'],
            'kebutuhanKhususIds' => ['array'],
            'kebutuhanKhususIds.*' => ['integer', 'exists:kebutuhan_khusus,id'],

            // Data orang tua/wali (tiap slot opsional, tapi jika nama diisi NIK harus valid)
            'orangTuaWali.*.nama' => ['nullable', 'string', 'max:255'],
            'orangTuaWali.*.nik' => ['nullable', 'digits:16'],
            'orangTuaWali.*.tahun_lahir' => ['nullable', 'integer', 'min:1900', 'max:'.(int) date('Y')],
            'orangTuaWali.*.pendidikan_id' => ['nullable', 'exists:pendidikan,id'],
            'orangTuaWali.*.pekerjaan_id' => ['nullable', 'exists:pekerjaan,id'],
            'orangTuaWali.*.penghasilan_id' => ['nullable', 'exists:penghasilan_rangkaian,id'],
            'orangTuaWali.*.masih_hidup' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'form.nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'form.jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'form.nisn.digits' => 'NISN harus 10 digit angka.',
            'form.nisn.unique' => 'NISN sudah dipakai siswa lain.',
            'form.nik.digits' => 'NIK harus 16 digit angka.',
            'form.no_kk.digits' => 'No. KK harus 16 digit angka.',
            'form.kode_pos.digits' => 'Kode pos harus 5 digit angka.',
            'form.email.email' => 'Format email tidak valid.',
            'form.lintang.numeric' => 'Lintang harus berupa angka desimal.',
            'form.lintang.between' => 'Lintang harus antara -90 sampai 90.',
            'form.bujur.numeric' => 'Bujur harus berupa angka desimal.',
            'form.bujur.between' => 'Bujur harus antara -180 sampai 180.',
            'orangTuaWali.*.nik.digits' => 'NIK orang tua/wali harus 16 digit angka.',
            'orangTuaWali.*.tahun_lahir.integer' => 'Tahun lahir harus berupa angka.',
            'orangTuaWali.*.tahun_lahir.min' => 'Tahun lahir tidak valid.',
            'orangTuaWali.*.tahun_lahir.max' => 'Tahun lahir tidak boleh melebihi tahun sekarang.',
        ];
    }

    public function save(): void
    {
        $this->validate();

        DB::transaction(function () {
            $data = $this->form;

            // Ubah string kosong menjadi null agar kolom terenkripsi null, bukan string kosong
            $clean = [];
            foreach (['nik', 'no_kk', 'nisn', 'nipd', 'nis', 'email', 'kode_pos'] as $field) {
                $clean[$field] = $data[$field] ?? null;
            }

            // Tambahkan sisanya kecuali yang sudah di-handle
            foreach (array_diff(array_keys($data), ['nik', 'no_kk', 'nisn', 'nipd', 'nis', 'email', 'kode_pos']) as $field) {
                $clean[$field] = $data[$field];
            }

            if ($this->siswa && $this->siswa->exists) {
                $this->siswa->update($clean);
                $siswa = $this->siswa;
            } else {
                $siswa = Siswa::create($clean);
            }

            $siswa->kebutuhanKhusus()->sync($this->kebutuhanKhususIds);
            $this->syncOrangTuaWali($siswa);

            $this->siswa = $siswa;
            $this->isEdit = true;
        });

        $this->validate();

        DB::transaction(function () {
            $data = $this->form;

            // Ubah string kosong menjadi null agar kolom terenkripsi null, bukan string kosong
            $clean = [];
            foreach (['nik', 'no_kk', 'nisn', 'nipd', 'nis', 'email', 'kode_pos'] as $field) {
                $clean[$field] = $data[$field] ?? null;
            }

            // Tambahkan sisanya kecuali yang sudah di-handle
            foreach (array_diff(array_keys($data), ['nik', 'no_kk', 'nisn', 'nipd', 'nis', 'email', 'kode_pos']) as $field) {
                $clean[$field] = $data[$field];
            }

            if ($this->siswa && $this->siswa->exists) {
                $this->siswa->update($clean);
                $siswa = $this->siswa;
            } else {
                $siswa = Siswa::create($clean);
            }

            $siswa->kebutuhanKhusus()->sync($this->kebutuhanKhususIds);
            $this->syncOrangTuaWali($siswa);
        });

        Flux::toast('Data siswa berhasil disimpan.', 'Sukses', 4000, 'success');
        $this->redirectRoute('siswa.index', navigate: true);
    }

    /** Simpan ulang data orang tua/wali (satu baris per hubungan) */
    protected function syncOrangTuaWali(Siswa $siswa): void
    {
        // Hapus semua yang lama, baru susun dari form (hubungan unik per siswa)
        $siswa->orangTuaWali()->delete();

        foreach ($this->orangTuaWali as $data) {
            if (blank($data['nama'])) {
                continue; // lewat slot kosong
            }
            $siswa->orangTuaWali()->create([
                'hubungan' => $data['hubungan'],
                'nama' => $data['nama'],
                'nik' => blank($data['nik']) ? null : $data['nik'],
                'tahun_lahir' => $data['tahun_lahir'],
                'pendidikan_id' => $data['pendidikan_id'],
                'pekerjaan_id' => $data['pekerjaan_id'],
                'penghasilan_id' => $data['penghasilan_id'],
                'masih_hidup' => $data['masih_hidup'] ?? true,
                'keterangan' => $data['keterangan'],
            ]);
        }
    }

    public function cancel(): void
    {
        $this->form = [
            'nama_lengkap' => '',
            'nama_panggilan' => '',
            'jenis_kelamin' => 'L',
            'nisn' => '',
            'nipd' => '',
            'nis' => '',
            'nik' => '',
            'no_kk' => '',
            'tempat_lahir' => '',
            'tanggal_lahir' => '',
            'no_registrasi_akta_lahir' => '',
            'agama_id' => null,
            'kewarganegaraan' => 'WNI',
            'nama_negara' => '',
            'alamat_jalan' => '',
            'rt' => '',
            'rw' => '',
            'nama_dusun' => '',
            'kelurahan' => '',
            'kecamatan' => '',
            'kode_pos' => '',
            'lintang' => null,
            'bujur' => null,
            'telepon_rumah' => '',
            'no_hp' => '',
            'email' => '',
            'tempat_tinggal_id' => null,
            'moda_transportasi_id' => null,
            'jarak_rumah_ke_sekolah' => null,
            'waktu_tempuh_jam' => null,
            'waktu_tempuh_menit' => null,
            'jumlah_saudara_kandung' => null,
            'anak_ke_berapa' => null,
            'penerima_kip' => false,
            'nomor_kip' => '',
            'nama_di_kip' => '',
            'penerima_kps' => false,
            'no_kps' => '',
            'nomor_kks' => '',
            'layak_pip' => false,
            'alasan_layak_pip_id' => null,
            'alasan_menolak_pip' => '',
            'jenis_pendaftaran' => 'baru',
            'tahun_masuk' => '',
            'tanggal_masuk' => '',
            'sekolah_asal' => '',
            'no_seri_ijazah' => '',
            'status' => 'aktif',
            'catatan' => '',
        ];
        $this->resetOrangTuaWali();
        $this->kebutuhanKhususIds = [];
        $this->siswa = null;
        $this->isEdit = false;
        Flux::toast('Form dibatalkan.', 'Dibatalkan', 3000, 'warning');
        $this->redirectRoute('siswa.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.siswa.siswa-form', [
            'agamas' => Agama::query()->where('is_active', true)->orderBy('sort')->orderBy('label')->get(),
            'tempatTinggalOptions' => TempatTinggal::query()->where('is_active', true)->orderBy('sort')->get(),
            'modaTransportasiOptions' => ModaTransportasi::query()->where('is_active', true)->orderBy('sort')->get(),
            'alasanLayakPipOptions' => AlasanLayakPip::query()->where('is_active', true)->orderBy('sort')->get(),
            'kebutuhanKhususOptions' => KebutuhanKhusus::query()->where('is_active', true)->orderBy('sort')->orderBy('label')->get(),
            'pendidikanOptions' => Pendidikan::query()->where('is_active', true)->orderBy('sort')->orderBy('label')->get(),
            'pekerjaanOptions' => Pekerjaan::query()->where('is_active', true)->orderBy('sort')->orderBy('label')->get(),
            'penghasilanRangkaianOptions' => PenghasilanRangkaian::query()->where('is_active', true)->orderBy('sort')->orderBy('label')->get(),
        ])->layout('layouts.app');
    }
}