<?php

declare(strict_types=1);

namespace App\Livewire\BukuInduk;

use App\Models\Beasiswa;
use App\Models\DokumenSiswa;
use App\Models\FotoSiswa;
use App\Models\Kesejahteraan;
use App\Models\PengukuranPeriodik;
use App\Models\Prestasi;
use App\Models\RekeningBank;
use App\Models\Siswa;
use App\Models\SchoolIdentity;
use App\Models\TahunAjaran;
use App\Services\AuditLogger;
use App\Services\FotoSiswaService;
use App\Services\Rapor\RaporAnalyticsService;
use App\Services\Rapor\RaporThreshold;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class BukuIndukShow extends Component
{
    use WithFileUploads;

    public ?Siswa $siswa = null;

    // Foto (2 slot tetap: masuk/kelas 1 & lulus/kelas 6)
    public bool $showFotoModal = false;
    public ?TemporaryUploadedFile $foto = null;
    public string $fotoJenis = FotoSiswa::JENIS_MASUK;
    public string $fotoTahunAjaranId = '';
    public ?string $hapusFotoJenis = null;

    // Dokumen
    public bool $showDokumenModal = false;
    public ?TemporaryUploadedFile $fileDokumen = null;
    public string $jenisDokumen = 'akta_kelahiran';
    public string $nomorDokumen = '';
    public string $tanggalDokumen = '';

    // Cetak Buku Induk
    public bool $showCetakModal = false;
    public ?string $tanggalCetak = null;

    public function bukaModalCetak(): void
    {
        $this->modal('cetak-buku-induk')->show();
    }

    public function modulCloseCetak(): void
    {
        // Flux modal akan ditutup otomatis atau via escape
        $this->showCetakModal = false;
        $this->tanggalCetak = null;
    }

    // Riwayat Kesehatan
    public bool $showKesehatanModal = false;
    public ?int $editingKesehatanId = null;
    public string $kesehatanSemester = '';
    public ?int $kesehatanTahunAjaranId = null;
    public string $kesehatanTanggal = '';
    public string $kesehatanTinggi = '';
    public string $kesehatanBerat = '';
    public string $kesehatanLingkar = '';
    public string $kesehatanCatatan = '';
    public ?int $hapusKesehatanId = null;

    // Prestasi
    public bool $showPrestasiModal = false;
    public ?int $editingPrestasiId = null;
    public array $prestasiForm = [
        'jenis' => '',
        'tingkat' => '',
        'nama_prestasi' => '',
        'tahun' => '',
        'penyelenggara' => '',
        'peringkat' => '',
    ];
    public ?int $hapusPrestasiId = null;

    // Beasiswa
    public bool $showBeasiswaModal = false;
    public ?int $editingBeasiswaId = null;
    public array $beasiswaForm = [
        'jenis' => '',
        'keterangan' => '',
        'tahun_mulai' => '',
        'tahun_selesai' => '',
    ];
    public ?int $hapusBeasiswaId = null;

    // Kesejahteraan
    public bool $showKesejahteraanModal = false;
    public ?int $editingKesejahteraanId = null;
    public array $kesejahteraanForm = [
        'jenis' => '',
        'nomor_kartu' => '',
        'nama_di_kartu' => '',
    ];
    public ?int $hapusKesejahteraanId = null;

    // Rekening bank
    public bool $showRekeningModal = false;
    public array $rekeningForm = [
        'bank_name' => '',
        'no_rekening' => '',
        'atas_nama' => '',
    ];
    public bool $hapusRekening = false;

    public function mount(?Siswa $siswa): void
    {
        $this->siswa = $siswa;
        abort_unless($siswa, 404);
        abort_unless(auth()->user()?->can('siswa.view'), 403);
    }

    public function render(): View
    {
        $siswa = $this->siswa;
        abort_unless($siswa, 404);

        $agama = $siswa->agama;
        $ortuWali = $siswa->orangTuaWali;
        $prestasi = $siswa->prestasi->first();
        $beasiswa = $siswa->beasiswa->first();
        $prestasiList = $siswa->prestasi()->get();
        $beasiswaList = $siswa->beasiswa()->get();
        $kesejahteraanList = $siswa->kesejahteraan()->orderBy('jenis')->get();
        $rekeningBank = $siswa->rekeningBank;

        // Riwayat kesehatan: tampilkan kronologis naik (terlama -> terbaru).
        $riwayatKesehatan = $siswa->riwayatKesehatan()->with(['pencatat', 'tahunAjaran'])->get();
        $kesehatanKronologis = $riwayatKesehatan->sortBy('tanggal_periode')->values();
        $kesehatanTerakhir = $kesehatanKronologis->last();
        $kesehatanPertama = $kesehatanKronologis->first();
        $kesehatanStats = $this->hitungTrenKesehatan($kesehatanPertama, $kesehatanTerakhir);

        $aktaTerisi = $siswa->dokumenSiswa()->where('jenis', 'akta_kelahiran')->exists();
        $kkTerisi = $siswa->dokumenSiswa()->where('jenis', 'kk')->exists();

        $tahunAjaran = TahunAjaran::orderBy('tahun_ajaran')->get();

        $dokumens = DokumenSiswa::where('siswa_id', $siswa->id)
            ->with('siswa')
            ->latest('created_at')
            ->get();

        $dokumenWajibTerisi = (int) $aktaTerisi + (int) $kkTerisi;

        $rapors = collect();
        $ambangRapor = RaporThreshold::ambang();
        if (auth()->user()?->can('rapor.view')) {
            $rapors = $siswa->rapor()->with(['tahunAjaran', 'kelas', 'nilai.mataPelajaran'])->get();
        }

        $siswa->loadMissing('fotoSiswa.tahunAjaran');
        $fotoMasuk = $siswa->fotoSiswa->firstWhere('jenis', FotoSiswa::JENIS_MASUK);
        $fotoLulus = $siswa->fotoSiswa->firstWhere('jenis', FotoSiswa::JENIS_LULUS);

        return view('livewire.buku-induk.buku-induk-show', [
            'siswa' => $siswa,
            'fotoMasuk' => $fotoMasuk,
            'fotoLulus' => $fotoLulus,
            'agama' => $agama,
            'ortuWali' => $ortuWali,
            'prestasi' => $prestasi,
            'beasiswa' => $beasiswa,
            'prestasiList' => $prestasiList,
            'beasiswaList' => $beasiswaList,
            'kesejahteraanList' => $kesejahteraanList,
            'rekeningBank' => $rekeningBank,
            'riwayatKesehatan' => $kesehatanKronologis->reverse()->values(),
            'kesehatanKronologis' => $kesehatanKronologis,
            'kesehatanTerakhir' => $kesehatanTerakhir,
            'kesehatanStats' => $kesehatanStats,
            'rapors' => $rapors,
            'ambangRapor' => $ambangRapor,
            'raporAnalytics' => app(RaporAnalyticsService::class),
            'aktaTerisi' => $aktaTerisi,
            'kkTerisi' => $kkTerisi,
            'dokumens' => $dokumens,
            'dokumenWajibTerisi' => $dokumenWajibTerisi,
            'dokumenWajibTotal' => count(DokumenSiswa::JENIS_WAJIB),
            'tahunAjaran' => $tahunAjaran,
        ])->layout('layouts.app');
    }

    public function hitungTrenKesehatan($pertama, $terakhir): array
    {
        $result = [
            'total_pemeriksaan' => 0,
            'tinggi_delta' => null,
            'berat_delta' => null,
            'lingkar_delta' => null,
            'tinggi_label' => '-',
            'berat_label' => '-',
            'lingkar_label' => '-',
        ];

        if (! $pertama || ! $terakhir) {
            return $result;
        }

        $result['total_pemeriksaan'] = $this->siswa->riwayatKesehatan()->count();

        $hit = fn ($lama, $baru, $label) => [
            'value' => $baru ? $baru - $lama : null,
            'label' => $baru ? ($baru > $lama ? 'Naik' : ($baru < $lama ? 'Turun' : 'Stagnan')) : '-',
        ];

        [$tinggi] = [$hit($pertama->tinggi_badan, $terakhir->tinggi_badan, 'tinggi')];
        [$berat] = [$hit($pertama->berat_badan, $terakhir->berat_badan, 'berat')];
        [$lingkar] = [$hit($pertama->lingkar_kepala, $terakhir->lingkar_kepala, 'lingkar')];

        $result['tinggi_delta'] = $tinggi['value'];
        $result['tinggi_label'] = $tinggi['label'];
        $result['berat_delta'] = $berat['value'];
        $result['berat_label'] = $berat['label'];
        $result['lingkar_delta'] = $lingkar['value'];
        $result['lingkar_label'] = $lingkar['label'];

        return $result;
    }

    protected function rulesKesehatan(): array
    {
        return [
            'kesehatanSemester' => ['required', 'string', 'in:Ganjil,Genap'],
            'kesehatanTahunAjaranId' => ['required', 'exists:tahun_ajaran,id'],
            'kesehatanTanggal' => ['required', 'date'],
            'kesehatanTinggi' => ['nullable', 'numeric', 'between:50,250'],
            'kesehatanBerat' => ['nullable', 'numeric', 'between:10,150'],
            'kesehatanLingkar' => ['nullable', 'numeric', 'between:40,60'],
            'kesehatanCatatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function messagesKesehatan(): array
    {
        return [
            'kesehatanSemester.required' => 'Pilih semester.',
            'kesehatanTahunAjaranId.required' => 'Tahun ajaran wajib dipilih.',
            'kesehatanTahunAjaranId.exists' => 'Tahun ajaran tidak valid.',
            'kesehatanTanggal.required' => 'Tanggal pemeriksaan wajib diisi.',
            'kesehatanTinggi.between' => 'Tinggi badan antara 50–250 cm.',
            'kesehatanBerat.between' => 'Berat badan antara 10-150 kg.',
            'kesehatanLingkar.between' => 'Lingkar kepala antara 40–60 cm.',
        ];
    }

    public function bukaModalKesehatan(): void
    {
        abort_unless(auth()->user()?->can('kesehatan.manage'), 403);
        $this->resetKesehatanForm();
        $this->editingKesehatanId = null;
        $this->showKesehatanModal = true;
    }

    public function tutupModalKesehatan(): void
    {
        $this->showKesehatanModal = false;
        $this->resetKesehatanForm();
    }

    private function resetKesehatanForm(): void
    {
        $this->editingKesehatanId = null;
        $this->kesehatanSemester = '';
        // Default ke tahun ajaran aktif (yang memiliki aktif = true)
        $tahunAktif = TahunAjaran::where('aktif', true)->first();
        $this->kesehatanTahunAjaranId = $tahunAktif ? $tahunAktif->id : null;
        $this->kesehatanTanggal = now()->format('Y-m-d');
        $this->kesehatanTinggi = '';
        $this->kesehatanBerat = '';
        $this->kesehatanLingkar = '';
        $this->kesehatanCatatan = '';
        $this->resetValidation();
    }

    public function editKesehatan(int $id): void
    {
        abort_unless(auth()->user()?->can('kesehatan.manage'), 403);

        $record = PengukuranPeriodik::where('id', $id)
            ->where('siswa_id', $this->siswa->id)
            ->firstOrFail();
        abort_unless($record, 404);

        $this->editingKesehatanId = $id;
        $this->kesehatanSemester = $record->semester ?: '';
        // Set FK id dari record; jika FK null (legacy), cari matching string di tahun_ajaran
        if ($record->tahun_ajaran_id) {
            $this->kesehatanTahunAjaranId = $record->tahun_ajaran_id;
        } else {
            // Legacy: match by tahun_ajaran string
            $tahun = TahunAjaran::where('tahun_ajaran', $record->tahun_ajaran)->first();
            $this->kesehatanTahunAjaranId = $tahun ? $tahun->id : null;
        }
        $this->kesehatanTanggal = $record->tanggal_periode ? \Carbon\Carbon::parse($record->tanggal_periode)->format('Y-m-d') : '';
        $this->kesehatanTinggi = $record->tinggi_badan !== null ? (string) $record->tinggi_badan : '';
        $this->kesehatanBerat = $record->berat_badan !== null ? (string) $record->berat_badan : '';
        $this->kesehatanLingkar = $record->lingkar_kepala !== null ? (string) $record->lingkar_kepala : '';
        $this->kesehatanCatatan = $record->catatan ?: '';

        $this->showKesehatanModal = true;
    }

    public function simpanKesehatan(): void
    {
        abort_unless(auth()->user()?->can('kesehatan.manage'), 403);

        $this->validate($this->rulesKesehatan(), $this->messagesKesehatan());

        // Ambil string tahun ajaran dari FK (jika FK ada) atau pakai nilai form lama
        $tahunAjaranString = '';
        if ($this->kesehatanTahunAjaranId) {
            $ta = TahunAjaran::find($this->kesehatanTahunAjaranId);
            $tahunAjaranString = $ta ? $ta->tahun_ajaran : '';
        } else {
            $tahunAjaranString = '';
        }

        $data = [
            'siswa_id' => $this->siswa->id,
            'semester' => $this->kesehatanSemester,
            'tahun_ajaran' => $tahunAjaranString,
            'tahun_ajaran_id' => $this->kesehatanTahunAjaranId,
            'tanggal_periode' => $this->kesehatanTanggal,
            'tinggi_badan' => $this->kesehatanTinggi ?: null,
            'berat_badan' => $this->kesehatanBerat ?: null,
            'lingkar_kepala' => $this->kesehatanLingkar ?: null,
            'catatan' => $this->kesehatanCatatan ?: null,
            'created_by' => auth()->id(),
        ];

        if ($this->editingKesehatanId) {
            $record = PengukuranPeriodik::where('id', $this->editingKesehatanId)
                ->where('siswa_id', $this->siswa->id)
                ->firstOrFail();
            $old = $record->only(array_keys($data));
            $record->update($data);
            AuditLogger::record('riwayat_kesehatan.update', $this->siswa, $old, $data);
            session()->flash('status', 'Riwayat kesehatan diperbarui.');
        } else {
            PengukuranPeriodik::create($data);
            AuditLogger::record('riwayat_kesehatan.tambah', $this->siswa, [], $data);
            session()->flash('status', 'Riwayat kesehatan berhasil disimpan.');
        }

        $this->tutupModalKesehatan();
    }

    public function hapusKesehatan(int $id): void
    {
        abort_unless(auth()->user()?->can('kesehatan.manage'), 403);

        $this->hapusKesehatanId = $id;
        $this->modal('hapus-kesehatan')->show();
    }

    public function hapusKesehatanConfirmed(): void
    {
        abort_unless(auth()->user()?->can('kesehatan.manage'), 403);

        $id = $this->hapusKesehatanId;
        $this->modal('hapus-kesehatan')->close();

        if (! $id) {
            return;
        }

        $record = PengukuranPeriodik::where('id', $id)
            ->where('siswa_id', $this->siswa->id)
            ->first();

        if ($record) {
            $old = $record->toArray();
            $record->delete();
            AuditLogger::record('riwayat_kesehatan.hapus', $this->siswa, $old, ['id' => $id]);
            Flux::toast(text: 'Riwayat kesehatan dihapus.', variant: 'success', position: 'bottom-end');
        }

        $this->hapusKesehatanId = null;
    }

    public function bukaModalFoto(string $jenis = ''): void
    {
        abort_unless(auth()->user()?->can('siswa.uploadFoto'), 403);

        $this->resetValidation();
        $this->foto = null;
        $this->fotoJenis = FotoSiswa::jenisValid($jenis) ? $jenis : $this->sarankanJenisFoto();
        $this->fotoTahunAjaranId = (string) ($this->tahunAjaranAktifId() ?? '');
        $this->showFotoModal = true;
        $this->modal('foto-siswa')->show();
    }

    public function tutupModalFoto(): void
    {
        $this->modal('foto-siswa')->close();
        $this->showFotoModal = false;
        $this->foto = null;
        $this->fotoJenis = FotoSiswa::JENIS_MASUK;
        $this->fotoTahunAjaranId = '';
        $this->resetValidation();
    }

    public function uploadFoto(): void
    {
        abort_unless(auth()->user()?->can('siswa.uploadFoto'), 403);

        $this->validate([
            'foto' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'fotoJenis' => ['required', Rule::in(array_keys(FotoSiswa::JENIS))],
            'fotoTahunAjaranId' => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
        ], [
            'foto.required' => 'Pilih foto terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'fotoJenis.required' => 'Jenis foto wajib dipilih.',
            'fotoJenis.in' => 'Jenis foto tidak valid.',
            'fotoTahunAjaranId.integer' => 'Tahun ajaran tidak valid.',
            'fotoTahunAjaranId.exists' => 'Tahun ajaran tidak ditemukan.',
        ]);

        $siswa = $this->siswa;
        abort_unless($siswa, 404);

        $tahunAjaranId = $this->fotoTahunAjaranId !== '' ? (int) $this->fotoTahunAjaranId : null;
        $jenis = $this->fotoJenis;

        app(FotoSiswaService::class)->simpan($siswa, $jenis, $this->foto, $tahunAjaranId);

        $this->tutupModalFoto();
        $this->siswa->refresh();
        $this->siswa->load('fotoSiswa.tahunAjaran');

        Flux::toast(
            text: FotoSiswa::labelJenis($jenis).' berhasil disimpan.',
            variant: 'success',
            position: 'bottom-end',
        );
    }

    public function konfirmasiHapusFoto(string $jenis): void
    {
        abort_unless(auth()->user()?->can('siswa.delete'), 403);
        abort_unless(FotoSiswa::jenisValid($jenis), 404);

        $this->hapusFotoJenis = $jenis;
        $this->modal('hapus-foto')->show();
    }

    public function batalHapusFoto(): void
    {
        $this->modal('hapus-foto')->close();
        $this->hapusFotoJenis = null;
    }

    public function hapusFotoConfirmed(): void
    {
        abort_unless(auth()->user()?->can('siswa.delete'), 403);

        $jenis = $this->hapusFotoJenis;
        $this->modal('hapus-foto')->close();
        $this->hapusFotoJenis = null;

        if (! $jenis || ! FotoSiswa::jenisValid($jenis)) {
            return;
        }

        $siswa = $this->siswa;
        abort_unless($siswa, 404);

        $terhapus = app(FotoSiswaService::class)->hapus($siswa, $jenis);
        if ($terhapus) {
            $this->siswa->refresh();
            $this->siswa->load('fotoSiswa.tahunAjaran');

            Flux::toast(
                text: FotoSiswa::labelJenis($jenis).' dihapus.',
                variant: 'success',
                position: 'bottom-end',
            );
        }
    }

    /**
     * Sarankan jenis foto dari rombel aktif: kelas 6 -> foto lulus,
     * selain itu (termasuk kelas 1) -> foto masuk.
     */
    private function sarankanJenisFoto(): string
    {
        $siswa = $this->siswa;
        if (! $siswa) {
            return FotoSiswa::JENIS_MASUK;
        }

        $tingkat = (int) ($siswa->rombelAktif()->with('kelas')->first()?->kelas?->tingkat ?? 0);

        return $tingkat === 6 ? FotoSiswa::JENIS_LULUS : FotoSiswa::JENIS_MASUK;
    }

    private function tahunAjaranAktifId(): ?int
    {
        return TahunAjaran::query()
            ->where('aktif', true)
            ->orderByDesc('tahun_ajaran')
            ->value('id');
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

        if ($dokumen->file_path) {
            if (str_starts_with($dokumen->file_path, 'dokumen/siswa/')) {
                $disk = Storage::disk('r2');
                if ($disk->exists($dokumen->file_path)) {
                    $disk->delete($dokumen->file_path);
                }
            } else {
                // Legacy: private/dokumen/ di disk lokal
                if (Storage::disk('local')->exists($dokumen->file_path)) {
                    Storage::disk('local')->delete($dokumen->file_path);
                }
            }
        }

        $dokumen->delete();
        session()->flash('status', 'Dokumen berhasil dihapus.');
    }

    // ------------------------------------------------------------------
    // Data pendukung siswa: prestasi, beasiswa, kesejahteraan, rekening
    // ------------------------------------------------------------------

    private function guardEditSiswa(): void
    {
        abort_unless(auth()->user()?->can('siswa.edit'), 403);
    }

    // ---- Prestasi ----

    public function bukaModalPrestasi(?int $id = null): void
    {
        $this->guardEditSiswa();
        $this->resetValidation();
        $this->editingPrestasiId = null;
        $this->prestasiForm = [
            'jenis' => '',
            'tingkat' => '',
            'nama_prestasi' => '',
            'tahun' => (string) now()->year,
            'penyelenggara' => '',
            'peringkat' => '',
        ];

        if ($id) {
            $record = Prestasi::where('id', $id)->where('siswa_id', $this->siswa->id)->firstOrFail();
            $this->editingPrestasiId = $record->id;
            $this->prestasiForm = [
                'jenis' => (string) $record->jenis,
                'tingkat' => (string) $record->tingkat,
                'nama_prestasi' => (string) $record->nama_prestasi,
                'tahun' => $record->tahun ? (string) $record->tahun : '',
                'penyelenggara' => (string) ($record->penyelenggara ?? ''),
                'peringkat' => (string) ($record->peringkat ?? ''),
            ];
        }

        $this->showPrestasiModal = true;
    }

    public function tutupModalPrestasi(): void
    {
        $this->showPrestasiModal = false;
        $this->editingPrestasiId = null;
        $this->resetValidation();
    }

    public function simpanPrestasi(): void
    {
        $this->guardEditSiswa();
        $this->validate([
            'prestasiForm.jenis' => ['required', 'string', 'max:50'],
            'prestasiForm.tingkat' => ['required', 'string', 'max:50'],
            'prestasiForm.nama_prestasi' => ['required', 'string', 'max:255'],
            'prestasiForm.tahun' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'prestasiForm.penyelenggara' => ['nullable', 'string', 'max:255'],
            'prestasiForm.peringkat' => ['nullable', 'string', 'max:100'],
        ], [
            'prestasiForm.jenis.required' => 'Jenis prestasi wajib diisi.',
            'prestasiForm.tingkat.required' => 'Tingkat prestasi wajib diisi.',
            'prestasiForm.nama_prestasi.required' => 'Nama prestasi wajib diisi.',
            'prestasiForm.tahun.integer' => 'Tahun harus berupa angka.',
            'prestasiForm.tahun.min' => 'Tahun tidak valid.',
            'prestasiForm.tahun.max' => 'Tahun tidak valid.',
        ]);

        $data = [
            'siswa_id' => $this->siswa->id,
            'jenis' => trim($this->prestasiForm['jenis']),
            'tingkat' => trim($this->prestasiForm['tingkat']),
            'nama_prestasi' => trim($this->prestasiForm['nama_prestasi']),
            'tahun' => $this->prestasiForm['tahun'] !== '' ? (int) $this->prestasiForm['tahun'] : null,
            'penyelenggara' => $this->prestasiForm['penyelenggara'] ?: null,
            'peringkat' => $this->prestasiForm['peringkat'] ?: null,
        ];

        if ($this->editingPrestasiId) {
            $record = Prestasi::where('id', $this->editingPrestasiId)->where('siswa_id', $this->siswa->id)->firstOrFail();
            $old = $record->only(array_keys($data));
            $record->update($data);
            AuditLogger::record('siswa.prestasi.update', $record, $old, $data);
        } else {
            $record = Prestasi::create($data);
            AuditLogger::record('siswa.prestasi.create', $record, [], $data);
        }

        $this->tutupModalPrestasi();
        Flux::toast(text: 'Prestasi siswa disimpan.', variant: 'success', position: 'bottom-end');
    }

    public function konfirmasiHapusPrestasi(int $id): void
    {
        $this->guardEditSiswa();
        Prestasi::where('id', $id)->where('siswa_id', $this->siswa->id)->firstOrFail();
        $this->hapusPrestasiId = $id;
        $this->modal('hapus-prestasi')->show();
    }

    public function tutupHapusPrestasi(): void
    {
        $this->modal('hapus-prestasi')->close();
        $this->hapusPrestasiId = null;
    }

    public function hapusPrestasiConfirmed(): void
    {
        $this->guardEditSiswa();
        $record = Prestasi::where('id', $this->hapusPrestasiId)->where('siswa_id', $this->siswa->id)->first();
        if ($record) {
            $old = $record->toArray();
            $record->delete();
            AuditLogger::record('siswa.prestasi.delete', $this->siswa, $old, []);
            Flux::toast(text: 'Prestasi dihapus.', variant: 'success', position: 'bottom-end');
        }
        $this->tutupHapusPrestasi();
    }

    // ---- Beasiswa ----

    public function bukaModalBeasiswa(?int $id = null): void
    {
        $this->guardEditSiswa();
        $this->resetValidation();
        $this->editingBeasiswaId = null;
        $this->beasiswaForm = [
            'jenis' => '',
            'keterangan' => '',
            'tahun_mulai' => '',
            'tahun_selesai' => '',
        ];

        if ($id) {
            $record = Beasiswa::where('id', $id)->where('siswa_id', $this->siswa->id)->firstOrFail();
            $this->editingBeasiswaId = $record->id;
            $this->beasiswaForm = [
                'jenis' => (string) $record->jenis,
                'keterangan' => (string) ($record->keterangan ?? ''),
                'tahun_mulai' => $record->tahun_mulai ? (string) $record->tahun_mulai : '',
                'tahun_selesai' => $record->tahun_selesai ? (string) $record->tahun_selesai : '',
            ];
        }

        $this->showBeasiswaModal = true;
    }

    public function tutupModalBeasiswa(): void
    {
        $this->showBeasiswaModal = false;
        $this->editingBeasiswaId = null;
        $this->resetValidation();
    }

    public function simpanBeasiswa(): void
    {
        $this->guardEditSiswa();
        $this->validate([
            'beasiswaForm.jenis' => ['required', 'string', 'max:100'],
            'beasiswaForm.keterangan' => ['nullable', 'string', 'max:1000'],
            'beasiswaForm.tahun_mulai' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 5)],
            'beasiswaForm.tahun_selesai' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 10)],
        ], [
            'beasiswaForm.jenis.required' => 'Jenis beasiswa wajib diisi.',
            'beasiswaForm.tahun_mulai.integer' => 'Tahun mulai harus berupa angka.',
            'beasiswaForm.tahun_selesai.integer' => 'Tahun selesai harus berupa angka.',
        ]);

        $mulai = $this->beasiswaForm['tahun_mulai'] !== '' ? (int) $this->beasiswaForm['tahun_mulai'] : null;
        $selesai = $this->beasiswaForm['tahun_selesai'] !== '' ? (int) $this->beasiswaForm['tahun_selesai'] : null;
        if ($mulai && $selesai && $selesai < $mulai) {
            $this->addError('beasiswaForm.tahun_selesai', 'Tahun selesai tidak boleh lebih awal dari tahun mulai.');
            return;
        }

        $data = [
            'siswa_id' => $this->siswa->id,
            'jenis' => trim($this->beasiswaForm['jenis']),
            'keterangan' => $this->beasiswaForm['keterangan'] ?: null,
            'tahun_mulai' => $mulai,
            'tahun_selesai' => $selesai,
        ];

        if ($this->editingBeasiswaId) {
            $record = Beasiswa::where('id', $this->editingBeasiswaId)->where('siswa_id', $this->siswa->id)->firstOrFail();
            $old = $record->only(array_keys($data));
            $record->update($data);
            AuditLogger::record('siswa.beasiswa.update', $record, $old, $data);
        } else {
            $record = Beasiswa::create($data);
            AuditLogger::record('siswa.beasiswa.create', $record, [], $data);
        }

        $this->tutupModalBeasiswa();
        Flux::toast(text: 'Beasiswa siswa disimpan.', variant: 'success', position: 'bottom-end');
    }

    public function konfirmasiHapusBeasiswa(int $id): void
    {
        $this->guardEditSiswa();
        Beasiswa::where('id', $id)->where('siswa_id', $this->siswa->id)->firstOrFail();
        $this->hapusBeasiswaId = $id;
        $this->modal('hapus-beasiswa')->show();
    }

    public function tutupHapusBeasiswa(): void
    {
        $this->modal('hapus-beasiswa')->close();
        $this->hapusBeasiswaId = null;
    }

    public function hapusBeasiswaConfirmed(): void
    {
        $this->guardEditSiswa();
        $record = Beasiswa::where('id', $this->hapusBeasiswaId)->where('siswa_id', $this->siswa->id)->first();
        if ($record) {
            $old = $record->toArray();
            $record->delete();
            AuditLogger::record('siswa.beasiswa.delete', $this->siswa, $old, []);
            Flux::toast(text: 'Beasiswa dihapus.', variant: 'success', position: 'bottom-end');
        }
        $this->tutupHapusBeasiswa();
    }

    // ---- Kesejahteraan ----

    public function bukaModalKesejahteraan(?int $id = null): void
    {
        $this->guardEditSiswa();
        $this->resetValidation();
        $this->editingKesejahteraanId = null;
        $this->kesejahteraanForm = [
            'jenis' => '',
            'nomor_kartu' => '',
            'nama_di_kartu' => '',
        ];

        if ($id) {
            $record = Kesejahteraan::where('id', $id)->where('siswa_id', $this->siswa->id)->firstOrFail();
            $this->editingKesejahteraanId = $record->id;
            $this->kesejahteraanForm = [
                'jenis' => (string) $record->jenis,
                'nomor_kartu' => (string) ($record->nomor_kartu ?? ''),
                'nama_di_kartu' => (string) ($record->nama_di_kartu ?? ''),
            ];
        }

        $this->showKesejahteraanModal = true;
    }

    public function tutupModalKesejahteraan(): void
    {
        $this->showKesejahteraanModal = false;
        $this->editingKesejahteraanId = null;
        $this->resetValidation();
    }

    public function simpanKesejahteraan(): void
    {
        $this->guardEditSiswa();
        $this->validate([
            'kesejahteraanForm.jenis' => ['required', 'string', 'max:100'],
            'kesejahteraanForm.nomor_kartu' => ['nullable', 'string', 'max:100'],
            'kesejahteraanForm.nama_di_kartu' => ['nullable', 'string', 'max:255'],
        ], [
            'kesejahteraanForm.jenis.required' => 'Jenis kartu/kesejahteraan wajib diisi.',
        ]);

        $data = [
            'siswa_id' => $this->siswa->id,
            'jenis' => trim($this->kesejahteraanForm['jenis']),
            'nomor_kartu' => $this->kesejahteraanForm['nomor_kartu'] ?: null,
            'nama_di_kartu' => $this->kesejahteraanForm['nama_di_kartu'] ?: null,
        ];

        if ($this->editingKesejahteraanId) {
            $record = Kesejahteraan::where('id', $this->editingKesejahteraanId)->where('siswa_id', $this->siswa->id)->firstOrFail();
            $old = $record->only(array_keys($data));
            $record->update($data);
            AuditLogger::record('siswa.kesejahteraan.update', $record, $old, $data);
        } else {
            $record = Kesejahteraan::create($data);
            AuditLogger::record('siswa.kesejahteraan.create', $record, [], $data);
        }

        $this->tutupModalKesejahteraan();
        Flux::toast(text: 'Data kesejahteraan siswa disimpan.', variant: 'success', position: 'bottom-end');
    }

    public function konfirmasiHapusKesejahteraan(int $id): void
    {
        $this->guardEditSiswa();
        Kesejahteraan::where('id', $id)->where('siswa_id', $this->siswa->id)->firstOrFail();
        $this->hapusKesejahteraanId = $id;
        $this->modal('hapus-kesejahteraan')->show();
    }

    public function tutupHapusKesejahteraan(): void
    {
        $this->modal('hapus-kesejahteraan')->close();
        $this->hapusKesejahteraanId = null;
    }

    public function hapusKesejahteraanConfirmed(): void
    {
        $this->guardEditSiswa();
        $record = Kesejahteraan::where('id', $this->hapusKesejahteraanId)->where('siswa_id', $this->siswa->id)->first();
        if ($record) {
            $old = $record->toArray();
            $record->delete();
            AuditLogger::record('siswa.kesejahteraan.delete', $this->siswa, $old, []);
            Flux::toast(text: 'Data kesejahteraan dihapus.', variant: 'success', position: 'bottom-end');
        }
        $this->tutupHapusKesejahteraan();
    }

    // ---- Rekening bank ----

    public function bukaModalRekening(): void
    {
        $this->guardEditSiswa();
        $this->resetValidation();
        $rekening = $this->siswa->rekeningBank;
        $this->rekeningForm = [
            'bank_name' => (string) ($rekening?->bank_name ?? ''),
            'no_rekening' => '',
            'atas_nama' => (string) ($rekening?->atas_nama ?? ''),
        ];
        $this->showRekeningModal = true;
    }

    public function tutupModalRekening(): void
    {
        $this->showRekeningModal = false;
        $this->resetValidation();
    }

    public function simpanRekening(): void
    {
        $this->guardEditSiswa();
        $rekening = $this->siswa->rekeningBank;

        $this->validate([
            'rekeningForm.bank_name' => ['required', 'string', 'max:100'],
            'rekeningForm.no_rekening' => [$rekening ? 'nullable' : 'required', 'string', 'max:50'],
            'rekeningForm.atas_nama' => ['required', 'string', 'max:255'],
        ], [
            'rekeningForm.bank_name.required' => 'Nama bank wajib diisi.',
            'rekeningForm.no_rekening.required' => 'Nomor rekening wajib diisi.',
            'rekeningForm.atas_nama.required' => 'Atas nama wajib diisi.',
        ]);

        $data = [
            'siswa_id' => $this->siswa->id,
            'bank_name' => trim($this->rekeningForm['bank_name']),
            'atas_nama' => trim($this->rekeningForm['atas_nama']),
        ];

        $noRekeningBaru = trim((string) ($this->rekeningForm['no_rekening'] ?? ''));
        if ($noRekeningBaru !== '') {
            $data['no_rekening'] = $noRekeningBaru;
        }

        $old = $rekening ? [
            'bank_name' => $rekening->bank_name,
            'atas_nama' => $rekening->atas_nama,
            'no_rekening_last4' => $rekening->no_rekening_last4,
        ] : [];

        if ($rekening) {
            $rekening->update($data);
            $event = 'siswa.rekening.update';
        } else {
            $rekening = RekeningBank::create($data);
            $event = 'siswa.rekening.create';
        }

        AuditLogger::record($event, $rekening, $old, [
            'bank_name' => $rekening->bank_name,
            'atas_nama' => $rekening->atas_nama,
            'no_rekening_last4' => $rekening->no_rekening_last4,
            'no_rekening_diubah' => $noRekeningBaru !== '',
        ]);

        $this->tutupModalRekening();
        Flux::toast(text: 'Rekening bank siswa disimpan.', variant: 'success', position: 'bottom-end');
    }

    public function konfirmasiHapusRekening(): void
    {
        $this->guardEditSiswa();
        abort_unless($this->siswa->rekeningBank, 404);
        $this->hapusRekening = true;
        $this->modal('hapus-rekening')->show();
    }

    public function tutupHapusRekening(): void
    {
        $this->modal('hapus-rekening')->close();
        $this->hapusRekening = false;
    }

    public function hapusRekeningConfirmed(): void
    {
        $this->guardEditSiswa();
        $rekening = $this->siswa->rekeningBank;
        if ($rekening) {
            $old = [
                'bank_name' => $rekening->bank_name,
                'atas_nama' => $rekening->atas_nama,
                'no_rekening_last4' => $rekening->no_rekening_last4,
            ];
            $rekening->delete();
            AuditLogger::record('siswa.rekening.delete', $this->siswa, $old, []);
            Flux::toast(text: 'Rekening bank dihapus.', variant: 'success', position: 'bottom-end');
        }
        $this->tutupHapusRekening();
    }

    // Cetak Buku Induk (modal di-handle via Flux + form POST ke route download)
}