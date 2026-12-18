<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\MataPelajaran;
use App\Models\Rapor;
use App\Models\RaporNilai;
use App\Services\AuditLogger;
use App\Services\Rapor\RaporAnalyticsService;
use App\Services\Rapor\RaporThreshold;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Detail Rapor Siswa')]
class RaporShow extends Component
{
    public Rapor $rapor;

    /** @var array<int, array{mata_pelajaran_id: int, nama: string, kode: string, nilai: ?string, capaian_kompetensi: ?string}> */
    public array $nilaiInput = [];

    /** @var list<array{nama: string, nilai: string, keterangan: string}> */
    public array $ekskulInput = [];

    public string $catatanWaliKelas = '';
    public string $kokurikulerNama = '';
    public string $kokurikulerDeskripsi = '';
    public int|string $sakit = 0;
    public int|string $izin = 0;
    public int|string $alpa = 0;
    public string $tanggalRapor = '';
    public string $waliKelasNama = '';
    public string $waliKelasNip = '';
    public string $kepalaSekolahNama = '';
    public string $kepalaSekolahNip = '';

    public bool $editMode = false;

    public function mount(Rapor $rapor): void
    {
        abort_unless(auth()->user()?->can('rapor.view'), 403);
        $this->rapor = $rapor->load([
            'siswa',
            'kelas',
            'tahunAjaran',
            'nilai.mataPelajaran',
            'ekstrakurikuler',
        ]);
        $this->isiForm();
    }

    private function isiForm(): void
    {
        $rapor = $this->rapor->load(['nilai.mataPelajaran', 'ekstrakurikuler']);
        $existing = $rapor->nilai->keyBy('mata_pelajaran_id');

        $mapels = MataPelajaran::query()
            ->where(function ($q) use ($existing) {
                $q->where('is_active', true)
                    ->orWhereIn('id', $existing->keys()->all());
            })
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $this->nilaiInput = [];
        foreach ($mapels as $mapel) {
            /** @var RaporNilai|null $row */
            $row = $existing->get($mapel->id);
            $this->nilaiInput[$mapel->id] = [
                'mata_pelajaran_id' => $mapel->id,
                'nama' => $mapel->nama,
                'kode' => $mapel->kode,
                'nilai' => $row?->nilai !== null ? (string) $row->nilai : '',
                'capaian_kompetensi' => $row?->capaian_kompetensi ?? '',
            ];
        }

        $this->ekskulInput = $rapor->ekstrakurikuler->map(fn ($e) => [
            'nama' => (string) $e->nama,
            'nilai' => (string) ($e->nilai ?? ''),
            'keterangan' => (string) ($e->keterangan ?? ''),
        ])->values()->all();

        $this->catatanWaliKelas = (string) ($rapor->catatan_wali_kelas ?? '');
        $this->kokurikulerNama = (string) ($rapor->kokurikuler_nama ?? '');
        $this->kokurikulerDeskripsi = (string) ($rapor->kokurikuler_deskripsi ?? '');
        $this->sakit = (int) $rapor->sakit;
        $this->izin = (int) $rapor->izin;
        $this->alpa = (int) $rapor->alpa;
        $this->tanggalRapor = $rapor->tanggal_rapor ? $rapor->tanggal_rapor->format('Y-m-d') : '';
        $this->waliKelasNama = (string) ($rapor->wali_kelas_nama ?? '');
        $this->waliKelasNip = (string) ($rapor->wali_kelas_nip ?? '');
        $this->kepalaSekolahNama = (string) ($rapor->kepala_sekolah_nama ?? '');
        $this->kepalaSekolahNip = (string) ($rapor->kepala_sekolah_nip ?? '');
    }

    public function aktifkanEdit(): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        $this->resetValidation();
        $this->isiForm();
        $this->editMode = true;
    }

    public function batalEdit(): void
    {
        $this->resetValidation();
        $this->isiForm();
        $this->editMode = false;
    }

    public function tambahEkskul(): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        $this->ekskulInput[] = ['nama' => '', 'nilai' => '', 'keterangan' => ''];
    }

    public function hapusEkskul(int $index): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        unset($this->ekskulInput[$index]);
        $this->ekskulInput = array_values($this->ekskulInput);
    }

    public function bukaKonfirmasiSimpan(): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        $this->validasi();
        $this->modal('konfirmasi-simpan-rapor')->show();
    }

    public function tutupKonfirmasiSimpan(): void
    {
        $this->modal('konfirmasi-simpan-rapor')->close();
    }

    private function validasi(): void
    {
        $rules = [
            'catatanWaliKelas' => ['nullable', 'string', 'max:5000'],
            'kokurikulerNama' => ['nullable', 'string', 'max:255'],
            'kokurikulerDeskripsi' => ['nullable', 'string', 'max:5000'],
            'sakit' => ['required', 'integer', 'min:0', 'max:365'],
            'izin' => ['required', 'integer', 'min:0', 'max:365'],
            'alpa' => ['required', 'integer', 'min:0', 'max:365'],
            'tanggalRapor' => ['nullable', 'date'],
            'waliKelasNama' => ['nullable', 'string', 'max:255'],
            'waliKelasNip' => ['nullable', 'string', 'max:30'],
            'kepalaSekolahNama' => ['nullable', 'string', 'max:255'],
            'kepalaSekolahNip' => ['nullable', 'string', 'max:30'],
            'ekskulInput.*.nama' => ['nullable', 'string', 'max:255'],
            'ekskulInput.*.nilai' => ['nullable', 'string', 'max:10'],
            'ekskulInput.*.keterangan' => ['nullable', 'string', 'max:2000'],
        ];
        foreach (array_keys($this->nilaiInput) as $mapelId) {
            $rules["nilaiInput.{$mapelId}.nilai"] = ['nullable', 'numeric', 'min:0', 'max:100'];
            $rules["nilaiInput.{$mapelId}.capaian_kompetensi"] = ['nullable', 'string', 'max:5000'];
        }

        $this->validate($rules, [
            'nilaiInput.*.nilai.numeric' => 'Nilai harus berupa angka 0-100.',
            'nilaiInput.*.nilai.min' => 'Nilai minimal 0.',
            'nilaiInput.*.nilai.max' => 'Nilai maksimal 100.',
            'sakit.integer' => 'Jumlah sakit harus berupa angka.',
            'tanggalRapor.date' => 'Tanggal rapor tidak valid.',
        ]);
    }

    public function simpanRapor(): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        $this->validasi();

        $rapor = $this->rapor->fresh(['nilai', 'ekstrakurikuler']);
        $old = $this->snapshot($rapor);

        DB::transaction(function () use ($rapor) {
            $rapor->update([
                'catatan_wali_kelas' => $this->teksAtauNull($this->catatanWaliKelas),
                'kokurikuler_nama' => $this->teksAtauNull($this->kokurikulerNama),
                'kokurikuler_deskripsi' => $this->teksAtauNull($this->kokurikulerDeskripsi),
                'sakit' => (int) $this->sakit,
                'izin' => (int) $this->izin,
                'alpa' => (int) $this->alpa,
                'tanggal_rapor' => $this->tanggalRapor !== '' ? $this->tanggalRapor : null,
                'wali_kelas_nama' => $this->teksAtauNull($this->waliKelasNama),
                'wali_kelas_nip' => $this->teksAtauNull($this->waliKelasNip),
                'kepala_sekolah_nama' => $this->teksAtauNull($this->kepalaSekolahNama),
                'kepala_sekolah_nip' => $this->teksAtauNull($this->kepalaSekolahNip),
                'sumber' => $rapor->sumber ?: Rapor::SUMBER_MANUAL,
            ]);

            foreach ($this->nilaiInput as $mapelId => $input) {
                $nilaiRaw = trim((string) ($input['nilai'] ?? ''));
                $capaian = $this->teksAtauNull($input['capaian_kompetensi'] ?? null);
                $existing = $rapor->nilai()->where('mata_pelajaran_id', $mapelId)->first();

                if ($nilaiRaw === '' && $capaian === null) {
                    if ($existing) {
                        $existing->delete();
                    }
                    continue;
                }

                $payload = [
                    'nilai' => $nilaiRaw === '' ? null : round((float) $nilaiRaw, 2),
                    'capaian_kompetensi' => $capaian,
                ];

                if ($existing) {
                    $existing->update($payload);
                } else {
                    $rapor->nilai()->create(array_merge($payload, [
                        'mata_pelajaran_id' => (int) $mapelId,
                    ]));
                }
            }

            $rapor->ekstrakurikuler()->delete();
            foreach ($this->ekskulInput as $row) {
                $nama = $this->teksAtauNull($row['nama'] ?? null);
                if ($nama === null) {
                    continue;
                }
                $rapor->ekstrakurikuler()->create([
                    'nama' => $nama,
                    'nilai' => $this->teksAtauNull($row['nilai'] ?? null),
                    'keterangan' => $this->teksAtauNull($row['keterangan'] ?? null),
                ]);
            }
        });

        $rapor = $rapor->fresh(['nilai', 'ekstrakurikuler']);
        AuditLogger::record('rapor.update', $rapor, $old, $this->snapshot($rapor));

        $this->rapor = $rapor->load(['siswa', 'kelas', 'tahunAjaran', 'nilai.mataPelajaran', 'ekstrakurikuler']);
        $this->tutupKonfirmasiSimpan();
        $this->editMode = false;
        $this->isiForm();

        Flux::toast(text: 'Data rapor berhasil diperbarui.', variant: 'success', position: 'bottom-end');
    }

    /** @return array<string, mixed> */
    private function snapshot(Rapor $rapor): array
    {
        $nilai = [];
        foreach ($rapor->nilai as $item) {
            $nilai[(string) $item->mata_pelajaran_id] = $item->nilai;
        }

        return [
            'catatan_wali_kelas' => $rapor->catatan_wali_kelas,
            'sakit' => $rapor->sakit,
            'izin' => $rapor->izin,
            'alpa' => $rapor->alpa,
            'nilai' => $nilai,
            'jumlah_ekstrakurikuler' => $rapor->ekstrakurikuler->count(),
        ];
    }

    private function teksAtauNull(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text !== '' ? $text : null;
    }

    public function render(RaporAnalyticsService $analytics): View
    {
        abort_unless(auth()->user()?->can('rapor.view'), 403);

        $ambang = RaporThreshold::ambang();
        $riwayatSiswa = $this->rapor->siswa
            ? $this->rapor->siswa->rapor()->get()
            : collect();

        return view('livewire.akademik.rapor-show', [
            'ambang' => $ambang,
            'analytics' => $analytics,
            'perluPerhatian' => $analytics->mapelPerluPerhatian($this->rapor, $ambang),
            'trenSiswa' => $analytics->trenSemester($riwayatSiswa),
            'bisaKelola' => auth()->user()?->can('rapor.manage') ?? false,
        ])->layout('layouts.app');
    }
}
