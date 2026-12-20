<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use App\Models\Kelas;
use App\Models\Rapor;
use App\Models\RaporArsip;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\AuditLogger;
use App\Services\Rapor\RaporArsipService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class RaporImportService
{
    public function __construct(
        private ?MataPelajaranResolver $resolver = null,
    ) {
        $this->resolver ??= new MataPelajaranResolver();
    }

    /**
     * @return array{meta: array<string, mixed>, siswa: list<array<string, mixed>>, peringatan: list<string>}
     */
    public function parseExcel(string $path): array
    {
        return (new ExcelRaporParser())->parse($path);
    }

    /**
     * @return array{meta: array<string, mixed>, siswa: list<array<string, mixed>>, peringatan: list<string>}
     */
    public function parsePdf(string $path): array
    {
        return (new PdfRaporImportService())->parse($path);
    }

    /**
     * Cocokkan satu siswa berdasarkan NISN (kunci utama) dengan verifikasi nama.
     *
     * @return array{siswa_id: ?int, siswa_nama: ?string, siswa_uuid: ?string, ditemukan: bool, nama_beda: bool, akan_menimpa: bool}
     */
    public function cocokkanSiswa(?string $nisn, ?string $nama, int $tahunAjaranId, string $semester): array
    {
        $digits = preg_replace('/\D/', '', (string) $nisn) ?? '';
        $siswa = $digits !== '' ? Siswa::query()->where('nisn', $digits)->first() : null;

        if (! $siswa) {
            return [
                'siswa_id' => null,
                'siswa_nama' => null,
                'siswa_uuid' => null,
                'ditemukan' => false,
                'nama_beda' => false,
                'akan_menimpa' => false,
            ];
        }

        return [
            'siswa_id' => $siswa->id,
            'siswa_nama' => $siswa->nama_lengkap,
            'siswa_uuid' => $siswa->uuid ?? null,
            'ditemukan' => true,
            'nama_beda' => ! NamaNormalizer::sama($siswa->nama_lengkap, $nama),
            'akan_menimpa' => Rapor::query()
                ->where('siswa_id', $siswa->id)
                ->where('tahun_ajaran_id', $tahunAjaranId)
                ->where('semester', $semester)
                ->exists(),
        ];
    }

    /**
     * Bangun data pratinjau (belum menyimpan apa pun).
     *
     * @param  array{meta?: array<string, mixed>, siswa?: list<array<string, mixed>>, peringatan?: list<string>}  $hasilParse
     * @return array{sumber: string, meta: array<string, mixed>, peringatan: list<string>, baris: list<array<string, mixed>>}
     */
    public function siapkanPratinjau(array $hasilParse, int $tahunAjaranId, string $semester): array
    {
        if (! in_array($semester, Rapor::SEMESTERS, true)) {
            throw new InvalidArgumentException('Semester tidak valid.');
        }

        $meta = (array) ($hasilParse['meta'] ?? []);
        $sumber = (string) ($meta['sumber'] ?? 'excel');
        $warnings = array_values((array) ($hasilParse['peringatan'] ?? []));
        $baris = [];
        $terpakai = [];

        foreach ((array) ($hasilParse['siswa'] ?? []) as $raw) {
            if (! is_array($raw)) {
                continue;
            }
            $index = count($baris);

            $nama = $this->bersihkanTeks($raw['nama'] ?? null);
            $nisn = $this->normalisasiNisn($raw['nisn'] ?? null);
            $nis = $this->bersihkanTeks($raw['nis'] ?? null);

            $nilai = [];
            $takDikenal = [];
            $dipakaiMapel = [];
            foreach ((array) ($raw['nilai'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $namaMapel = $this->bersihkanTeks($item['nama_mapel'] ?? null);
                $kode = $this->bersihkanTeks($item['kode'] ?? null);
                $mapel = $this->resolver->resolveItem($kode !== '' ? $kode : $namaMapel, $namaMapel !== '' ? $namaMapel : null);
                if (! $mapel) {
                    $label = $namaMapel !== '' ? $namaMapel : $kode;
                    if ($label !== '' && ! in_array($label, $takDikenal, true)) {
                        $takDikenal[] = $label;
                    }
                    continue;
                }

                $nilaiMentah = $item['nilai'] ?? null;
                if (! is_numeric($nilaiMentah)) {
                    continue;
                }
                $angka = (float) $nilaiMentah;
                if ($angka < 0 || $angka > 100) {
                    $warnings[] = "Nilai {$mapel->nama} untuk ".($nama ?: 'siswa tanpa nama')." di luar rentang 0-100 dan dilewati.";
                    continue;
                }
                if (isset($dipakaiMapel[$mapel->id])) {
                    continue;
                }
                $dipakaiMapel[$mapel->id] = true;

                $nilai[] = [
                    'mata_pelajaran_id' => $mapel->id,
                    'kode' => $mapel->kode,
                    'nama' => $mapel->nama,
                    'nilai' => round($angka, 2),
                    'capaian_kompetensi' => $this->bersihkanTeksAtauNull($item['capaian_kompetensi'] ?? ($item['capaian'] ?? null)),
                ];
            }

            $match = $this->cocokkanSiswa($nisn, $nama, $tahunAjaranId, $semester);
            $duplikat = $match['siswa_id'] !== null && isset($terpakai[$match['siswa_id']]);
            if ($match['siswa_id'] !== null) {
                $terpakai[$match['siswa_id']] = true;
            }

            $peringatanBaris = [];
            if (! $match['ditemukan']) {
                $peringatanBaris[] = 'NISN tidak ditemukan di data siswa. Perbaiki NISN atau lewati baris ini.';
            }
            if ($match['nama_beda']) {
                $peringatanBaris[] = "Nama di berkas berbeda dengan data siswa ({$match['siswa_nama']}). Perlu konfirmasi manual.";
            }
            if ($match['akan_menimpa']) {
                $peringatanBaris[] = 'Rapor siswa untuk tahun ajaran & semester ini sudah ada dan akan ditimpa.';
            }
            if ($duplikat) {
                $peringatanBaris[] = 'Siswa yang sama muncul lebih dari sekali pada berkas ini.';
            }
            if ($takDikenal !== []) {
                $peringatanBaris[] = 'Mapel tidak dikenali (dilewati): '.implode(', ', $takDikenal).'. Tambahkan nama/alias mapel tersebut di Pengaturan Analisa Hasil Belajar agar ikut terimpor.';
            }
            if ($nilai === []) {
                $peringatanBaris[] = 'Tidak ada nilai mapel yang valid.';
            }

            $ekskul = [];
            foreach ((array) ($raw['ekstrakurikuler'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $namaEkskul = $this->bersihkanTeks($item['nama'] ?? null);
                if ($namaEkskul === '') {
                    continue;
                }
                $ekskul[] = [
                    'nama' => $namaEkskul,
                    'nilai' => $this->bersihkanTeksAtauNull($item['nilai'] ?? null),
                    'keterangan' => $this->bersihkanTeksAtauNull($item['keterangan'] ?? null),
                ];
            }

            $lewatiDefault = ! $match['ditemukan'] || $duplikat || $nilai === [];

            $baris[] = [
                'kunci' => $index,
                'nama' => $nama,
                'nisn' => $nisn,
                'nis' => $nis !== '' ? $nis : null,
                'kelas' => $this->bersihkanTeksAtauNull($raw['kelas'] ?? null),
                'nisn_input' => $nisn,
                'siswa_id' => $match['siswa_id'],
                'siswa_nama' => $match['siswa_nama'],
                'siswa_uuid' => $match['siswa_uuid'],
                'ditemukan' => $match['ditemukan'],
                'nama_beda' => $match['nama_beda'],
                'terima_nama_beda' => false,
                'akan_menimpa' => $match['akan_menimpa'],
                'duplikat' => $duplikat,
                'lewati' => $lewatiDefault,
                'nilai' => $nilai,
                'mapel_tak_dikenal' => $takDikenal,
                'ekstrakurikuler' => $ekskul,
                'sakit' => max(0, (int) ($raw['sakit'] ?? 0)),
                'izin' => max(0, (int) ($raw['izin'] ?? 0)),
                'alpa' => max(0, (int) ($raw['alpa'] ?? 0)),
                'catatan_wali_kelas' => $this->bersihkanTeksAtauNull($raw['catatan_wali_kelas'] ?? null),
                'kokurikuler_nama' => $this->bersihkanTeksAtauNull($raw['kokurikuler_nama'] ?? null),
                'kokurikuler_deskripsi' => $this->bersihkanTeksAtauNull($raw['kokurikuler_deskripsi'] ?? null),
                'tanggal_rapor' => $this->normalisasiTanggal($raw['tanggal_rapor'] ?? null),
                'wali_kelas_nama' => $this->bersihkanTeksAtauNull($raw['wali_kelas_nama'] ?? null),
                'wali_kelas_nip' => $this->bersihkanTeksAtauNull($raw['wali_kelas_nip'] ?? null),
                'kepala_sekolah_nama' => $this->bersihkanTeksAtauNull($raw['kepala_sekolah_nama'] ?? null),
                'kepala_sekolah_nip' => $this->bersihkanTeksAtauNull($raw['kepala_sekolah_nip'] ?? null),
                'fase' => $this->bersihkanTeksAtauNull($raw['fase'] ?? null),
                'peringatan' => $peringatanBaris,
            ];
        }

        return [
            'sumber' => $sumber,
            'meta' => $meta,
            'peringatan' => $warnings,
            'baris' => $baris,
        ];
    }

    /**
     * Cocokkan ulang satu baris pratinjau setelah NISN diperbaiki manual.
     *
     * @param  array<string, mixed>  $baris
     * @return array<string, mixed>
     */
    public function cocokkanUlangBaris(array $baris, int $tahunAjaranId, string $semester): array
    {
        $nisn = $this->normalisasiNisn($baris['nisn_input'] ?? ($baris['nisn'] ?? ''));
        $match = $this->cocokkanSiswa($nisn, $baris['nama'] ?? null, $tahunAjaranId, $semester);

        $peringatan = [];
        if (! $match['ditemukan']) {
            $peringatan[] = 'NISN tidak ditemukan di data siswa. Perbaiki NISN atau lewati baris ini.';
        }
        if ($match['nama_beda']) {
            $peringatan[] = "Nama di berkas berbeda dengan data siswa ({$match['siswa_nama']}). Perlu konfirmasi manual.";
        }
        if ($match['akan_menimpa']) {
            $peringatan[] = 'Rapor siswa untuk tahun ajaran & semester ini sudah ada dan akan ditimpa.';
        }
        if (($baris['mapel_tak_dikenal'] ?? []) !== []) {
            $peringatan[] = 'Mapel tidak dikenali (dilewati): '.implode(', ', (array) $baris['mapel_tak_dikenal']).'. Tambahkan nama/alias mapel tersebut di Pengaturan Analisa Hasil Belajar agar ikut terimpor.';
        }
        if (empty($baris['nilai'])) {
            $peringatan[] = 'Tidak ada nilai mapel yang valid.';
        }

        $baris['nisn'] = $nisn;
        $baris['nisn_input'] = $nisn;
        $baris['siswa_id'] = $match['siswa_id'];
        $baris['siswa_nama'] = $match['siswa_nama'];
        $baris['siswa_uuid'] = $match['siswa_uuid'];
        $baris['ditemukan'] = $match['ditemukan'];
        $baris['nama_beda'] = $match['nama_beda'];
        $baris['akan_menimpa'] = $match['akan_menimpa'];
        $baris['terima_nama_beda'] = false;
        $baris['peringatan'] = $peringatan;
        $baris['lewati'] = ! $match['ditemukan'] || empty($baris['nilai']) || ! empty($baris['duplikat']);

        return $baris;
    }

    /**
     * Simpan baris pratinjau yang dipilih secara transaksional + audit log.
     *
     * @param  list<array<string, mixed>>  $baris
     * @return array{baru: int, ditimpa: int, dilewati: int}
     */
    public function simpan(array $baris, int $tahunAjaranId, string $semester, int $kelasId, string $sumber, ?string $filePath = null, ?string $namaFileAsli = null, ?int $userId = null): array
    {
        if (! in_array($semester, Rapor::SEMESTERS, true)) {
            throw new InvalidArgumentException('Semester tidak valid.');
        }

        $tahunAjaran = TahunAjaran::query()->find($tahunAjaranId);
        if (! $tahunAjaran) {
            throw new RuntimeException('Tahun ajaran tidak ditemukan.');
        }

        $kelas = Kelas::query()->find($kelasId);
        if (! $kelas) {
            throw new RuntimeException('Kelas tidak ditemukan.');
        }

        $sumber = in_array($sumber, [Rapor::SUMBER_EXCEL, Rapor::SUMBER_PDF, Rapor::SUMBER_API], true) ? $sumber : Rapor::SUMBER_PDF;
        $baru = 0;
        $ditimpa = 0;
        $dilewati = 0;
        $seen = [];

        DB::transaction(function () use ($baris, $tahunAjaranId, $semester, $kelas, $sumber, &$baru, &$ditimpa, &$dilewati, &$seen) {
            foreach ($baris as $row) {
                if (! is_array($row)) {
                    $dilewati++;
                    continue;
                }
                if (! empty($row['lewati'])) {
                    $dilewati++;
                    continue;
                }
                $siswaId = (int) ($row['siswa_id'] ?? 0);
                if ($siswaId <= 0 || ! Siswa::query()->whereKey($siswaId)->exists()) {
                    $dilewati++;
                    continue;
                }
                if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                    $dilewati++;
                    continue;
                }
                if (isset($seen[$siswaId])) {
                    $dilewati++;
                    continue;
                }

                $nilaiRows = [];
                foreach ((array) ($row['nilai'] ?? []) as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $mapelId = (int) ($item['mata_pelajaran_id'] ?? 0);
                    $angka = $item['nilai'] ?? null;
                    if ($mapelId <= 0 || ! is_numeric($angka) || (float) $angka < 0 || (float) $angka > 100) {
                        continue;
                    }
                    $nilaiBaru = [
                        'mata_pelajaran_id' => $mapelId,
                        'nilai' => round((float) $angka, 2),
                        'capaian_kompetensi' => $this->bersihkanTeksAtauNull($item['capaian_kompetensi'] ?? null),
                    ];
                    if (array_key_exists('kekuatan', $item)) {
                        $nilaiBaru['kekuatan'] = $this->bersihkanTeksAtauNull($item['kekuatan']);
                    }
                    if (array_key_exists('perlu_peningkatan', $item)) {
                        $nilaiBaru['perlu_peningkatan'] = $this->bersihkanTeksAtauNull($item['perlu_peningkatan']);
                    }
                    $nilaiRows[$mapelId] = $nilaiBaru;
                }
                if ($nilaiRows === []) {
                    $dilewati++;
                    continue;
                }

                $existing = Rapor::query()
                    ->with(['nilai', 'ekstrakurikuler'])
                    ->where('siswa_id', $siswaId)
                    ->where('tahun_ajaran_id', $tahunAjaranId)
                    ->where('semester', $semester)
                    ->first();

                $oldSnapshot = $existing ? $this->snapshot($existing) : [];

                $attributes = [
                    'kelas_id' => $kelas->id,
                    'tingkat' => (int) $kelas->tingkat,
                    'fase' => $this->bersihkanTeksAtauNull($row['fase'] ?? null) ?: $this->faseUntuk((int) $kelas->tingkat),
                    'sakit' => max(0, (int) ($row['sakit'] ?? 0)),
                    'izin' => max(0, (int) ($row['izin'] ?? 0)),
                    'alpa' => max(0, (int) ($row['alpa'] ?? 0)),
                    'sumber' => $sumber,
                    'diimpor_pada' => now(),
                ];

                $opsional = [
                    'kokurikuler_nama' => 'kokurikuler_nama',
                    'kokurikuler_deskripsi' => 'kokurikuler_deskripsi',
                    'catatan_wali_kelas' => 'catatan_wali_kelas',
                    'wali_kelas_nama' => 'wali_kelas_nama',
                    'wali_kelas_nip' => 'wali_kelas_nip',
                    'kepala_sekolah_nama' => 'kepala_sekolah_nama',
                    'kepala_sekolah_nip' => 'kepala_sekolah_nip',
                ];
                foreach ($opsional as $field) {
                    $value = $this->bersihkanTeksAtauNull($row[$field] ?? null);
                    if ($value !== null || ! $existing) {
                        $attributes[$field] = $value;
                    }
                }
                $tanggal = $this->normalisasiTanggal($row['tanggal_rapor'] ?? null);
                if ($tanggal !== null || ! $existing) {
                    $attributes['tanggal_rapor'] = $tanggal;
                }

                if ($existing) {
                    $existing->update($attributes);
                    $rapor = $existing;
                    $rapor->nilai()->delete();
                    $rapor->ekstrakurikuler()->delete();
                    $ditimpa++;
                } else {
                    $rapor = Rapor::query()->create(array_merge($attributes, [
                        'siswa_id' => $siswaId,
                        'tahun_ajaran_id' => $tahunAjaranId,
                        'semester' => $semester,
                    ]));
                    $baru++;
                }

                foreach ($nilaiRows as $item) {
                    $rapor->nilai()->create($item);
                }
                foreach ((array) ($row['ekstrakurikuler'] ?? []) as $ekskul) {
                    if (! is_array($ekskul)) {
                        continue;
                    }
                    $nama = $this->bersihkanTeks($ekskul['nama'] ?? null);
                    if ($nama === '') {
                        continue;
                    }
                    $rapor->ekstrakurikuler()->create([
                        'nama' => $nama,
                        'nilai' => $this->bersihkanTeksAtauNull($ekskul['nilai'] ?? null),
                        'keterangan' => $this->bersihkanTeksAtauNull($ekskul['keterangan'] ?? null),
                    ]);
                }

                $rapor->load(['nilai', 'ekstrakurikuler']);
                AuditLogger::record(
                    $existing ? 'rapor.import.timpa' : 'rapor.import',
                    $rapor,
                    $oldSnapshot,
                    $this->snapshot($rapor),
                );

                $seen[$siswaId] = true;
            }
        });

        if ($sumber === Rapor::SUMBER_PDF && $filePath && file_exists($filePath) && ($baru > 0 || $ditimpa > 0)) {
            app(RaporArsipService::class)->simpanBerkas(
                $tahunAjaranId,
                $semester,
                $kelasId,
                $namaFileAsli ?? basename($filePath),
                $filePath,
                $baru + $ditimpa,
                $userId ?? (int) auth()->id(),
            );
        }

        return ['baru' => $baru, 'ditimpa' => $ditimpa, 'dilewati' => $dilewati];
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Rapor $rapor): array
    {
        $mapel = [];
        foreach ($rapor->nilai as $item) {
            $mapel[(string) $item->mata_pelajaran_id] = (float) $item->nilai;
        }

        return [
            'siswa_id' => $rapor->siswa_id,
            'tahun_ajaran_id' => $rapor->tahun_ajaran_id,
            'kelas_id' => $rapor->kelas_id,
            'tingkat' => $rapor->tingkat,
            'semester' => $rapor->semester,
            'sumber' => $rapor->sumber,
            'nilai' => $mapel,
            'jumlah_ekstrakurikuler' => $rapor->ekstrakurikuler->count(),
        ];
    }

    private function faseUntuk(int $tingkat): string
    {
        return match (true) {
            $tingkat <= 2 => 'A',
            $tingkat <= 4 => 'B',
            default => 'C',
        };
    }

    private function normalisasiNisn(mixed $value): string
    {
        $digits = preg_replace('/\D/', '', (string) ($value ?? '')) ?? '';
        if ($digits !== '' && strlen($digits) < 10) {
            $digits = str_pad($digits, 10, '0', STR_PAD_LEFT);
        }

        return substr($digits, 0, 10);
    }

    private function normalisasiTanggal(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));
        if ($text === '') {
            return null;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text) === 1) {
            return $text;
        }
        $ts = strtotime($text);

        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    private function bersihkanTeks(mixed $value): string
    {
        $text = str_replace("\xC2\xA0", ' ', (string) ($value ?? ''));
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return trim($text);
    }

    private function bersihkanTeksAtauNull(mixed $value): ?string
    {
        $text = $this->bersihkanTeks($value);

        return $text !== '' ? $text : null;
    }
}
