<?php

declare(strict_types=1);

namespace App\Livewire\BukuInduk;

use App\Models\DokumenSiswa;
use App\Models\PengukuranPeriodik;
use App\Models\Siswa;
use App\Models\SchoolIdentity;
use App\Models\TahunAjaran;
use App\Services\AuditLogger;
use App\Services\Rapor\RaporAnalyticsService;
use App\Services\Rapor\RaporThreshold;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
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

        return view('livewire.buku-induk.buku-induk-show', [
            'siswa' => $siswa,
            'agama' => $agama,
            'ortuWali' => $ortuWali,
            'prestasi' => $prestasi,
            'beasiswa' => $beasiswa,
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

        if ($siswa->foto_path) {
            // Hapus versi lama dari storage yang sesuai
            if (str_starts_with($siswa->foto_path, 'private/foto')) {
                if (Storage::disk('local')->exists($siswa->foto_path)) {
                    Storage::disk('local')->delete($siswa->foto_path);
                }
            } elseif (str_starts_with($siswa->foto_path, 'siswa/foto/')) {
                $disk = Storage::disk('r2');
                if ($disk->exists($siswa->foto_path)) {
                    $disk->delete($siswa->foto_path);
                }
            }
        }

        $ext = $this->foto->getClientOriginalExtension();
        $path = 'siswa/foto/' . $siswa->uuid . '.' . $ext;

        // Simpan ke R2 (siswa/foto/ uuid.jpeg/png) secara privat (akses via signed URL/route terotorisasi)
        $disk = Storage::disk('r2');
        $stored = $disk->putFileAs('siswa/foto', $this->foto, basename($path));

        if (! $stored || ! $disk->exists($path)) {
            throw new \RuntimeException('Gagal menyimpan foto profil ke penyimpanan awan (R2).');
        }

        $siswa->update(['foto_path' => $path]);

        $this->tutupModalFoto();
        session()->flash('status', 'Foto profil berhasil diperbarui.');
    }

    public function hapusFoto(): void
    {
        abort_unless(auth()->user()?->can('siswa.delete'), 403);

        $siswa = $this->siswa;
        abort_unless($siswa, 404);

        if ($siswa->foto_path) {
            if (str_starts_with($siswa->foto_path, 'siswa/foto/')) {
                $disk = Storage::disk('r2');
                if ($disk->exists($siswa->foto_path)) {
                    $disk->delete($siswa->foto_path);
                }
            } else {
                // Legacy: private/foto/ di disk lokal
                if (Storage::disk('local')->exists($siswa->foto_path)) {
                    Storage::disk('local')->delete($siswa->foto_path);
                }
            }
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

    // Cetak Buku Induk (modal di-handle via Flux + form POST ke route download)
}