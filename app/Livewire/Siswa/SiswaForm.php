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
        // Field tambahan untuk data ayah/ibu dari import Excel
        'ayah' => '',
        'ibu' => '',
        'nik_ayah' => '',
        'nik_ibu' => '',
        'tahun_lahir_ayah' => '',
        'tahun_lahir_ibu' => '',
        'pendidikan_ayah' => '',
        'pendidikan_ibu' => '',
        'pekerjaan_ayah' => '',
        'pekerjaan_ibu' => '',
    ];

    public array $kebutuhanKhususIds = [];

    /** ID kebutuhan khusus yang dipilih (untuk single select) */
    public ?int $kebutuhanKhususId = null;

    /** @var array<int, array<string, mixed>> */
    public array $orangTuaWali = [];

    public function mount(?Siswa $siswa = null): void
    {
        if ($siswa && $siswa->exists) {
            abort_unless(auth()->user()?->can('siswa.edit', $siswa), 403);
            $this->isEdit = true;
        } else {
            abort_unless(auth()->user()?->can('siswa.create'), 403);
        }

        $this->resetOrangTuaWali(); // Pastikan selalu 3 slot: ayah, ibu, wali

        if ($siswa && $siswa->exists) {
            $this->siswa = $siswa;
            $loaded = $siswa->only(array_keys($this->form));
            // Normalisasi semua field tanggal ke format Y-m-d agar input type="date" bisa membaca
            foreach (['tanggal_lahir', 'tanggal_masuk'] as $dateField) {
                $val = $loaded[$dateField] ?? null;
                if ($val instanceof \DateTimeInterface) {
                    $loaded[$dateField] = $val->format('Y-m-d');
                } elseif (is_string($val) && trim($val) !== '') {
                    try {
                        $loaded[$dateField] = \Illuminate\Support\Carbon::parse($val)->format('Y-m-d');
                    } catch (\Throwable $e) {
                        $loaded[$dateField] = '';
                    }
                } else {
                    $loaded[$dateField] = '';
                }
            }
            $this->form = array_merge($this->form, $loaded);
            
            // --- AMBIL DATA AYAH/IBU Dari Relationship orangTuaWali ---//
            $ayahData = null;
            $ibuData = null;
            $waliData = null;
            
            foreach ($siswa->orangTuaWali as $ortu) {
                if ($ortu->hubungan === 'ayah') {
                    $ayahData = $ortu;
                }
                if ($ortu->hubungan === 'ibu') {
                    $ibuData = $ortu;
                }
                if ($ortu->hubungan === 'wali') {
                    $waliData = $ortu;
                }
            }
            
            // Tetapkan ke form dari relationship (hanya ayah/ibu, wali tidak ada di $form)
            if ($ayahData) {
                $this->form['ayah'] = $ayahData->nama ?? '';
                $this->form['nik_ayah'] = $ayahData->nik ?? '';
                $this->form['tahun_lahir_ayah'] = $ayahData->tahun_lahir ?? '';
            }
            if ($ibuData) {
                $this->form['ibu'] = $ibuData->nama ?? '';
                $this->form['nik_ibu'] = $ibuData->nik ?? '';
                $this->form['tahun_lahir_ibu'] = $ibuData->tahun_lahir ?? '';
            }
            
            // Tetapkan kembali ke orangTuaWali - gunakan data dari relationship jika ada,
            // atau isi slot kosong dari resetOrangTuaWali jika tidak ada data
            // Slot pertama (0): Ayah - ambil dari relationship atau isi default
            $this->orangTuaWali[0] = [
                'hubungan' => 'ayah',
                'nama' => $ayahData->nama ?? ($this->orangTuaWali[0]['nama'] ?? ''),
                'nik' => $ayahData->nik ?? ($this->orangTuaWali[0]['nik'] ?? ''),
                'tahun_lahir' => $ayahData->tahun_lahir ?? ($this->orangTuaWali[0]['tahun_lahir'] ?? null),
                'pendidikan_id' => $ayahData->pendidikan_id ?? ($this->orangTuaWali[0]['pendidikan_id'] ?? null),
                'pekerjaan_id' => $ayahData->pekerjaan_id ?? ($this->orangTuaWali[0]['pekerjaan_id'] ?? null),
                'penghasilan_id' => $ayahData->penghasilan_id ?? ($this->orangTuaWali[0]['penghasilan_id'] ?? null),
                'masih_hidup' => $ayahData->masih_hidup ?? ($this->orangTuaWali[0]['masih_hidup'] ?? true),
                'keterangan' => $ayahData->keterangan ?? ($this->orangTuaWali[0]['keterangan'] ?? ''),
            ];
            
            // Slot kedua (1): Ibu - ambil dari relationship atau isi default
            $this->orangTuaWali[1] = [
                'hubungan' => 'ibu',
                'nama' => $ibuData->nama ?? ($this->orangTuaWali[1]['nama'] ?? ''),
                'nik' => $ibuData->nik ?? ($this->orangTuaWali[1]['nik'] ?? ''),
                'tahun_lahir' => $ibuData->tahun_lahir ?? ($this->orangTuaWali[1]['tahun_lahir'] ?? null),
                'pendidikan_id' => $ibuData->pendidikan_id ?? ($this->orangTuaWali[1]['pendidikan_id'] ?? null),
                'pekerjaan_id' => $ibuData->pekerjaan_id ?? ($this->orangTuaWali[1]['pekerjaan_id'] ?? null),
                'penghasilan_id' => $ibuData->penghasilan_id ?? ($this->orangTuaWali[1]['penghasilan_id'] ?? null),
                'masih_hidup' => $ibuData->masih_hidup ?? ($this->orangTuaWali[1]['masih_hidup'] ?? true),
                'keterangan' => $ibuData->keterangan ?? ($this->orangTuaWali[1]['keterangan'] ?? ''),
            ];
            
            // Slot ketiga (2): Wali - ambil dari relationship atau isi default dari reset
            $this->orangTuaWali[2] = [
                'hubungan' => 'wali',
                'nama' => $waliData?->nama ?? ($this->orangTuaWali[2]['nama'] ?? ''),
                'nik' => $waliData?->nik ?? ($this->orangTuaWali[2]['nik'] ?? ''),
                'tahun_lahir' => $waliData?->tahun_lahir ?? ($this->orangTuaWali[2]['tahun_lahir'] ?? null),
                'pendidikan_id' => $waliData?->pendidikan_id ?? ($this->orangTuaWali[2]['pendidikan_id'] ?? null),
                'pekerjaan_id' => $waliData?->pekerjaan_id ?? ($this->orangTuaWali[2]['pekerjaan_id'] ?? null),
                'penghasilan_id' => $waliData?->penghasilan_id ?? ($this->orangTuaWali[2]['penghasilan_id'] ?? null),
                'masih_hidup' => $waliData?->masih_hidup ?? ($this->orangTuaWali[2]['masih_hidup'] ?? true),
                'keterangan' => $waliData?->keterangan ?? ($this->orangTuaWali[2]['keterangan'] ?? ''),
            ];
            
            $this->kebutuhanKhususId = $siswa->kebutuhanKhusus->first()?->id ?? null;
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
            // Field wajib
            'form.nama_lengkap' => ['required', 'string', 'max:255'],
            'form.jenis_kelamin' => ['required', 'in:L,P'],
            'form.kewarganegaraan' => ['required', 'in:WNI,WNA'],
            'form.status' => ['required', 'in:aktif,lulus,pindah,keluar'],

            // Field opsional dengan validasi
            'form.nisn' => ['nullable', 'digits_between:1,10', 'unique:siswa,nisn'.($siswaId ? ",{$siswaId}" : '')],
            'form.nipd' => ['nullable', 'string', 'max:20'],
            'form.nik' => ['nullable', 'digits:16'],
            'form.no_kk' => ['nullable', 'digits:16'],
            'form.tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'form.agama_id' => ['nullable', 'exists:agama,id'],
            'form.kode_pos' => ['nullable', 'digits:5'],
            'form.email' => ['nullable', 'email', 'max:255'],
            'form.no_hp' => ['nullable', 'string', 'max:20'],
            'form.nama_negara' => ['nullable', 'string', 'max:100'],
            'form.no_registrasi_akta_lahir' => ['nullable', 'string', 'max:100'],
            'form.lintang' => ['nullable', 'numeric', 'between:-90,90'],
            'form.bujur' => ['nullable', 'numeric', 'between:-180,180'],

            // Boolean fields
            'form.layak_pip' => ['boolean'],
            'form.penerima_kip' => ['boolean'],
            'form.penerima_kps' => ['boolean'],

            // Kebutuhan khusus
            'kebutuhanKhususIds' => ['array'],
            'kebutuhanKhususIds.*' => ['integer', 'exists:kebutuhan_khusus,id'],
            'kebutuhanKhususId' => ['nullable', 'integer', 'exists:kebutuhan_khusus,id'],

            // Data orang tua/wali (tiap slot opsional, tapi jika NIK diisi harus valid 16 digit)
            'orangTuaWali.*.nama' => ['nullable', 'string', 'max:255'],
            'orangTuaWali.*.nik' => ['nullable', 'digits:16', function ($attribute, $value, $fail) {
                // NIK wajib 16 digit jika diisi, tapi boleh kosong
                if ($value && strlen($value) !== 16) {
                    $fail('NIK orang tua/wali harus terdiri dari 16 digit angka.');
                }
            }],
            'orangTuaWali.*.tahun_lahir' => ['nullable', 'integer', 'min:1900', 'max:'.(int) date('Y')],
            'orangTuaWali.*.pendidikan_id' => ['nullable', 'exists:pendidikan,id'],
            'orangTuaWali.*.pekerjaan_id' => ['nullable', 'exists:pekerjaan,id'],
            'orangTuaWali.*.penghasilan_id' => ['nullable', 'exists:penghasilan_rangkaian,id'],
            'orangTuaWali.*.masih_hidup' => ['boolean'],

            // Validasi field ayah/ibu dari tabel utama (opsional)
            'form.ayah' => ['nullable', 'string', 'max:255'],
            'form.ibu' => ['nullable', 'string', 'max:255'],
            'form.nik_ayah' => ['nullable', 'digits:16'],
            'form.nik_ibu' => ['nullable', 'digits:16'],
            'form.tahun_lahir_ayah' => ['nullable', 'integer', 'min:1900', 'max:'.(int) date('Y')],
            'form.tahun_lahir_ibu' => ['nullable', 'integer', 'min:1900', 'max:'.(int) date('Y')],
            'form.pendidikan_ayah' => ['nullable', 'string', 'max:255'],
            'form.pendidikan_ibu' => ['nullable', 'string', 'max:255'],
            'form.pekerjaan_ayah' => ['nullable', 'string', 'max:255'],
            'form.pekerjaan_ibu' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            // Field wajib messages
            'form.nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'form.jenis_kelamin.required' => 'Jenis kelamin wajib dipilih (L/P).',
            'form.kewarganegaraan.required' => 'Kewarganegaraan wajib dipilih (WNI/WNA).',
            'form.status.required' => 'Status siswa wajib dipilih.',

            // Validasi digit
            'form.nisn.digits_between' => 'NISN harus berupa angka dengan panjang maksimal 10 digit.',
            'form.nisn.unique' => 'NISN sudah dipakai siswa lain.',
            'form.nipd.max' => 'NIPD maksimal 20 karakter.',
            'form.nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'form.no_kk.digits' => 'No. KK harus terdiri dari 16 digit angka.',
            'form.kode_pos.digits' => 'Kode pos harus 5 digit angka.',
            'form.email.email' => 'Format email tidak valid.',
            'form.lintang.numeric' => 'Lintang harus berupa angka desimal.',
            'form.lintang.between' => 'Lintang harus antara -90 hingga 90.',
            'form.bujur.numeric' => 'Bujur harus berupa angka desimal.',
            'form.bujur.between' => 'Bujur harus antara -180 hingga 180.',
            'form.tanggal_lahir.date' => 'Tanggal lahir harus berupa tanggal yang valid.',
            'form.tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
            'form.tanggal_masuk.date' => 'Tanggal masuk harus berupa tanggal yang valid.',
            'form.tahun_masuk.numeric' => 'Tahun masuk harus berupa angka.',

            // Custom message untuk NIK ortu/wali
            'orangTuaWali.*.nik.digits' => 'NIK orang tua/wali harus 16 digit angka jika diisi.',
            'orangTuaWali.*.tahun_lahir.integer' => 'Tahun lahir harus berupa angka.',
            'orangTuaWali.*.tahun_lahir.min' => 'Tahun lahir minimal 1900.',
            'orangTuaWali.*.tahun_lahir.max' => 'Tahun lahir maksimal tahun saat ini.',

        ];
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->can($this->isEdit ? 'siswa.edit' : 'siswa.create'), 403);
        $this->validate();

        DB::transaction(function () {
            $data = $this->form;

            // Ubah string kosong menjadi null agar kolom terenkripsi null, bukan string kosong
            $clean = [];
            foreach (['nik', 'no_kk', 'nisn', 'nipd', 'nis', 'email', 'kode_pos'] as $field) {
                $clean[$field] = $data[$field] ?? null;
            }

            // Field ayah/ibu disimpan di orang_tua_wali relationship, TIDAK di siswa table
            $excludedFromSiswa = [
                'ayah', 'ibu', 'nik_ayah', 'nik_ibu',
                'tahun_lahir_ayah', 'tahun_lahir_ibu',
                'pendidikan_ayah', 'pendidikan_ibu',
                'pekerjaan_ayah', 'pekerjaan_ibu',
            ];

            // Tambahkan sisanya kecuali yang sudah di-handle dan yang di-exclude
            foreach (array_diff(array_keys($data), [...$excludedFromSiswa, 'nik', 'no_kk', 'nisn', 'nipd', 'nis', 'email', 'kode_pos']) as $field) {
                $clean[$field] = $data[$field];
            }

            // Normalisasi tanggal: kosongkan ke null (jangan simpan string kosong)
            foreach (['tanggal_lahir', 'tanggal_masuk'] as $dateField) {
                if (isset($clean[$dateField]) && $clean[$dateField] === '') {
                    $clean[$dateField] = null;
                } elseif (isset($clean[$dateField]) && is_string($clean[$dateField])) {
                    // Pastikan format Y-m-d (hilangkan waktu jika ada)
                    try {
                        $clean[$dateField] = \Illuminate\Support\Carbon::parse($clean[$dateField])->format('Y-m-d');
                    } catch (\Throwable $e) {
                        $clean[$dateField] = null;
                    }
                }
            }

            if ($this->siswa && $this->siswa->exists) {
                $this->siswa->update($clean);
                $siswa = $this->siswa;
            } else {
                $siswa = Siswa::create($clean);
            }

            $siswa->kebutuhanKhusus()->sync($this->kebutuhanKhususId ? [$this->kebutuhanKhususId] : []);
            $this->syncOrangTuaWali($siswa);

            $this->siswa = $siswa;
            $this->isEdit = true;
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
            // Reset field ayah/ibu dari tabel utama
            'ayah' => '',
            'ibu' => '',
            'nik_ayah' => '',
            'nik_ibu' => '',
            'tahun_lahir_ayah' => '',
            'tahun_lahir_ibu' => '',
            'pendidikan_ayah' => '',
            'pendidikan_ibu' => '',
            'pekerjaan_ayah' => '',
            'pekerjaan_ibu' => '',
        ];
        $this->resetOrangTuaWali();
        $this->kebutuhanKhususIds = [];
        $this->kebutuhanKhususId = null;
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