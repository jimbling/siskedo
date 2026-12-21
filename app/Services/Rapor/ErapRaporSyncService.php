<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use App\Models\Kelas;
use App\Models\Rapor;
use App\Models\TahunAjaran;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Menarik data rapor dari Bridge e-Rapor lalu memetakannya ke format impor SISKEDO.
 * Alur: pratinjau() → (tinjau/konfirmasi) → simpan().
 */
final class ErapRaporSyncService
{
    public function __construct(
        private readonly ErapBridgeClient $client,
        private readonly RaporImportService $importer,
        private readonly MataPelajaranResolver $resolver,
        private readonly ErapRaporPdfService $pdf,
    ) {}

    /**
     * @return array{health: array<string, mixed>, meta: array<string, mixed>, semester: list<array<string, mixed>>}
     */
    public function koneksi(): array
    {
        return [
            'health' => $this->client->health(),
            'meta' => $this->client->meta(),
            'semester' => $this->client->semesters(),
        ];
    }

    /**
     * @param  array<string, mixed>  $semester
     */
    public function tahunAjaranUntuk(array $semester): ?TahunAjaran
    {
        $nama = trim((string) ($semester['tahun_ajaran'] ?? ''));
        if ($nama === '') {
            return null;
        }

        return TahunAjaran::query()->where('tahun_ajaran', $nama)->first();
    }

    /**
     * @param  array<string, mixed>  $semester
     */
    public function semesterSiskedo(array $semester): string
    {
        $numeric = (int) ($semester['semester'] ?? 0);
        if ($numeric === 2) {
            return 'Genap';
        }
        if ($numeric === 1) {
            return 'Ganjil';
        }

        return strcasecmp((string) ($semester['semester_label'] ?? ''), 'Genap') === 0 ? 'Genap' : 'Ganjil';
    }

    /**
     * @return array{
     *     sumber: string,
     *     meta: array<string, mixed>,
     *     peringatan: list<string>,
     *     baris: list<array<string, mixed>>
     * }
     */
    public function pratinjau(string $semesterId, int $tahunAjaranId, string $semester): array
    {
        if (! in_array($semester, Rapor::SEMESTERS, true)) {
            throw new InvalidArgumentException('Semester SISKEDO tidak valid.');
        }

        $semesterInfo = null;
        foreach ($this->client->semesters() as $item) {
            if ((string) ($item['semester_id'] ?? '') === $semesterId) {
                $semesterInfo = $item;
                break;
            }
        }

        $versi = $this->client->version($semesterId);
        $items = $this->client->semuaRapor($semesterId, 25);

        return $this->pratinjauItems($items, $semesterId, $semesterInfo, $tahunAjaranId, $semester, [
            'versi' => $versi,
            'sumber_data' => 'pull',
        ]);
    }

    /**
     * Petakan item rapor kanonik (dari pull Bridge maupun antrean push) ke baris pratinjau SISKEDO.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>|null  $semesterInfo
     * @param  array<string, mixed>  $metaTambahan
     * @return array{
     *     sumber: string,
     *     meta: array<string, mixed>,
     *     peringatan: list<string>,
     *     baris: list<array<string, mixed>>
     * }
     */
    public function pratinjauItems(
        array $items,
        string $semesterId,
        ?array $semesterInfo,
        int $tahunAjaranId,
        string $semester,
        array $metaTambahan = [],
    ): array {
        if (! in_array($semester, Rapor::SEMESTERS, true)) {
            throw new InvalidArgumentException('Semester SISKEDO tidak valid.');
        }

        $items = array_values(array_filter($items, 'is_array'));

        /** @var Collection<int, Kelas> $kelasByTingkat */
        $kelasByTingkat = Kelas::query()->get()->keyBy(fn (Kelas $k): int => (int) $k->tingkat);

        $peringatanGlobal = [];
        $tahunAjaran = TahunAjaran::query()->find($tahunAjaranId);
        if (! $tahunAjaran) {
            throw new InvalidArgumentException('Tahun ajaran SISKEDO tidak ditemukan.');
        }

        if ($semesterInfo) {
            $tahunErap = trim((string) ($semesterInfo['tahun_ajaran'] ?? ''));
            if ($tahunErap !== '' && $tahunAjaran->tahun_ajaran !== $tahunErap) {
                $peringatanGlobal[] = "Tahun ajaran SISKEDO yang dipilih ({$tahunAjaran->tahun_ajaran}) berbeda dengan tahun ajaran e-Rapor ({$tahunErap}).";
            }
            $semesterErap = $this->semesterSiskedo($semesterInfo);
            if ($semesterErap !== $semester) {
                $peringatanGlobal[] = "Semester SISKEDO yang dipilih ({$semester}) berbeda dengan semester e-Rapor ({$semesterErap}).";
            }
        } else {
            $peringatanGlobal[] = "Semester {$semesterId} tidak ditemukan pada daftar semester Bridge e-Rapor.";
        }

        $baris = [];
        $terpakai = [];

        foreach ($items as $index => $item) {
            $siswa = (array) ($item['siswa'] ?? []);
            $kelasErap = (array) ($item['kelas'] ?? []);

            $nama = $this->bersih($siswa['nama'] ?? null) ?? '';
            $nisn = $this->normalisasiNisn($siswa['nisn'] ?? null);
            $nis = $this->bersih($siswa['nis'] ?? null);
            $kelasNama = $this->bersih($kelasErap['nama_kelas'] ?? null);
            $tingkat = (int) ($kelasErap['tingkat'] ?? 0);
            $kelasSiskedo = $kelasByTingkat->get($tingkat);

            $match = $this->importer->cocokkanSiswa(
                $nisn !== '' ? $nisn : null,
                $nama !== '' ? $nama : null,
                $tahunAjaranId,
                $semester
            );

            $duplikat = $match['siswa_id'] !== null && isset($terpakai[$match['siswa_id']]);
            if ($match['siswa_id'] !== null) {
                $terpakai[$match['siswa_id']] = true;
            }

            $peringatan = [];
            if (! $match['ditemukan']) {
                $peringatan[] = 'NISN tidak ditemukan di data siswa SISKEDO. Perbaiki NISN atau lewati baris ini.';
            }
            if ($match['nama_beda']) {
                $peringatan[] = "Nama di e-Rapor berbeda dengan data siswa ({$match['siswa_nama']}). Perlu konfirmasi manual.";
            }
            if ($match['akan_menimpa']) {
                $peringatan[] = 'Rapor siswa untuk tahun ajaran & semester ini sudah ada dan akan ditimpa.';
            }
            if ($duplikat) {
                $peringatan[] = 'Siswa yang sama muncul lebih dari sekali pada data e-Rapor.';
            }
            if (! $kelasSiskedo) {
                $peringatan[] = "Kelas tingkat {$tingkat} ({$kelasNama}) tidak ditemukan di data kelas SISKEDO.";
            }

            $nilai = [];
            $takDikenal = [];
            $dipakaiMapel = [];

            foreach ((array) ($item['nilai'] ?? []) as $n) {
                if (! is_array($n)) {
                    continue;
                }

                $namaMapel = $this->bersih($n['nama_mapel'] ?? null) ?? '';
                $namaDapo = $this->bersih($n['nama_mapel_dapo'] ?? null);
                $kode = $this->bersih($n['kode_mapel'] ?? null) ?? '';

                $mapel = $this->resolver->resolveItem($kode !== '' ? $kode : $namaMapel, $namaMapel !== '' ? $namaMapel : $namaDapo);
                if (! $mapel && $namaDapo !== null) {
                    $mapel = $this->resolver->resolve($namaDapo);
                }
                if (! $mapel) {
                    $label = $namaMapel !== '' ? $namaMapel : $kode;
                    if ($label !== '' && ! in_array($label, $takDikenal, true)) {
                        $takDikenal[] = $label;
                    }

                    continue;
                }

                $angka = $n['nilai'] ?? null;
                if (! is_numeric($angka)) {
                    $peringatan[] = "Nilai {$mapel->nama} untuk ".($nama ?: 'siswa tanpa nama').' tidak valid dan dilewati.';

                    continue;
                }
                $angka = (float) $angka;
                if ($angka < 0 || $angka > 100) {
                    $peringatan[] = "Nilai {$mapel->nama} untuk ".($nama ?: 'siswa tanpa nama').' di luar rentang 0-100 dan dilewati.';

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
                    'capaian_kompetensi' => $this->bersih($n['capaian_kompetensi'] ?? null),
                    'kekuatan' => $this->bersih($n['kekuatan'] ?? null),
                    'perlu_peningkatan' => $this->bersih($n['perlu_peningkatan'] ?? null),
                ];
            }

            if ($takDikenal !== []) {
                $peringatan[] = 'Mapel tidak dikenali (dilewati): '.implode(', ', $takDikenal).'. Tambahkan nama/alias mapel tersebut di Pengaturan Analisa Hasil Belajar agar ikut tertarik.';
            }
            if ($nilai === []) {
                $peringatan[] = 'Tidak ada nilai mapel yang valid.';
            }

            $ekskul = [];
            foreach ((array) ($item['ekstrakurikuler'] ?? []) as $e) {
                if (! is_array($e)) {
                    continue;
                }
                $namaEkskul = $this->bersih($e['nama'] ?? null);
                if ($namaEkskul === null) {
                    continue;
                }
                $ekskul[] = [
                    'nama' => $namaEkskul,
                    'nilai' => $this->bersih($e['nilai'] ?? null),
                    'keterangan' => $this->bersih($e['keterangan'] ?? null),
                ];
            }

            $kok = (array) ($item['kokurikuler'] ?? []);
            $tema = [];
            $kegiatanNama = [];
            foreach ((array) ($kok['kegiatan'] ?? []) as $keg) {
                if (! is_array($keg)) {
                    continue;
                }
                $t = $this->bersih($keg['nama_tema'] ?? null);
                if ($t !== null && ! in_array($t, $tema, true)) {
                    $tema[] = $t;
                }
                $kn = $this->bersih($keg['nama_kegiatan'] ?? null);
                if ($kn !== null && ! in_array($kn, $kegiatanNama, true)) {
                    $kegiatanNama[] = $kn;
                }
            }
            $kokNama = $tema !== []
                ? implode(', ', $tema)
                : ($kegiatanNama !== []
                    ? implode(', ', $kegiatanNama)
                    : $this->bersih($kok['kelompok']['nama_kelompok'] ?? null));

            $hadir = (array) ($item['kehadiran'] ?? []);
            $sakit = max(0, (int) ($hadir['sakit'] ?? 0));
            $izin = max(0, (int) ($hadir['izin'] ?? 0));
            $alpa = max(0, (int) ($hadir['alpa'] ?? $hadir['tanpa_keterangan'] ?? 0));

            $catatanWali = (array) ($item['catatan_wali'] ?? []);
            $tanggal = $this->normalisasiTanggal($item['tanggal_rapor']['tanggal'] ?? null);
            $wali = (array) ($kelasErap['wali_kelas'] ?? []);
            $sekolah = (array) ($item['sekolah'] ?? []);
            $pdf = (array) ($item['pdf'] ?? []);
            $pdfUrl = $this->bersih($pdf['url'] ?? ($pdf['pelengkap']['url'] ?? null));

            $lewatiDefault = ! $match['ditemukan'] || $duplikat || $nilai === [] || ! $kelasSiskedo;

            $baris[] = [
                'kunci' => $index,
                'nama' => $nama,
                'nisn' => $nisn,
                'nis' => $nis,
                'nisn_input' => $nisn,
                'kelas' => $kelasNama,
                'kelas_id' => $kelasSiskedo?->id,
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
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'catatan_wali_kelas' => $this->bersih($catatanWali['catatan_wali_kelas'] ?? null),
                'kokurikuler_nama' => $kokNama,
                'kokurikuler_deskripsi' => $this->bersih($kok['deskripsi'] ?? null),
                'tanggal_rapor' => $tanggal,
                'wali_kelas_nama' => $this->bersih($wali['nama'] ?? null),
                'wali_kelas_nip' => $this->bersih($wali['nip'] ?? null),
                'kepala_sekolah_nama' => $this->bersih($sekolah['nm_kepsek'] ?? null),
                'kepala_sekolah_nip' => $this->bersih($sekolah['nip_kepsek'] ?? null),
                'fase' => $this->bersih($kelasErap['fase'] ?? null),
                'erapor_semester_id' => $semesterId,
                'pdf_url' => $pdfUrl,
                'pdf_tersedia' => $pdfUrl !== null,
                'peringatan' => $peringatan,
            ];
        }

        return [
            'sumber' => Rapor::SUMBER_API,
            'meta' => [
                'semester_id' => $semesterId,
                'semester_erapor' => $semesterInfo,
                'jumlah_siswa' => count($items),
            ] + $metaTambahan + ['versi' => null],
            'peringatan' => $peringatanGlobal,
            'baris' => $baris,
        ];
    }

    /**
     * Simpan baris pratinjau yang siap ke tabel rapor SISKEDO (per kelas, transaksional),
     * lalu arsipkan PDF rapor e-Rapor per kelas bila tersedia.
     *
     * @param  list<array<string, mixed>>  $baris
     * @return array{baru: int, ditimpa: int, dilewati: int, arsip: array{jumlah_arsip: int, jumlah_siswa: int, tidak_tersedia: int, pesan: list<string>}}
     */
    public function simpan(
        array $baris,
        int $tahunAjaranId,
        string $semester,
        ?int $userId = null,
        ?string $semesterId = null,
        ?string $inboxUuid = null,
    ): array {
        if (! in_array($semester, Rapor::SEMESTERS, true)) {
            throw new InvalidArgumentException('Semester SISKEDO tidak valid.');
        }

        $groups = [];
        $dilewati = 0;
        $semesterIdDariBaris = null;

        foreach ($baris as $row) {
            if (! is_array($row)) {
                $dilewati++;

                continue;
            }
            if (! empty($row['lewati']) || empty($row['ditemukan']) || empty($row['siswa_id'])) {
                $dilewati++;

                continue;
            }
            if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                $dilewati++;

                continue;
            }
            $kelasId = (int) ($row['kelas_id'] ?? 0);
            if ($kelasId <= 0 || empty($row['nilai'])) {
                $dilewati++;

                continue;
            }
            if ($semesterIdDariBaris === null) {
                $semesterErap = $this->bersih($row['erapor_semester_id'] ?? null);
                if ($semesterErap !== null) {
                    $semesterIdDariBaris = $semesterErap;
                }
            }
            $groups[$kelasId][] = $row;
        }

        $baru = 0;
        $ditimpa = 0;

        foreach ($groups as $kelasId => $rows) {
            $hasil = $this->importer->simpan(
                $rows,
                $tahunAjaranId,
                $semester,
                (int) $kelasId,
                Rapor::SUMBER_API,
                null,
                null,
                $userId
            );
            $baru += $hasil['baru'];
            $ditimpa += $hasil['ditimpa'];
            $dilewati += $hasil['dilewati'];
        }

        $arsip = [
            'jumlah_arsip' => 0,
            'jumlah_siswa' => 0,
            'tidak_tersedia' => 0,
            'pesan' => [],
        ];

        if ($baru > 0 || $ditimpa > 0) {
            try {
                $arsip = $this->pdf->arsipkan(
                    $baris,
                    $tahunAjaranId,
                    $semester,
                    $semesterId ?? $semesterIdDariBaris,
                    $inboxUuid,
                    $userId,
                );
            } catch (\Throwable $e) {
                $arsip['pesan'][] = 'Gagal mengarsipkan PDF e-Rapor: '.$e->getMessage();
            }
        }

        $ringkasan = ['baru' => $baru, 'ditimpa' => $ditimpa, 'dilewati' => $dilewati, 'arsip' => $arsip];

        AuditLogger::record(
            'rapor.erapor.sync',
            null,
            [],
            ['tahun_ajaran_id' => $tahunAjaranId, 'semester' => $semester] + $ringkasan,
            $userId !== null ? (string) $userId : null
        );

        return $ringkasan;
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

    private function bersih(mixed $value): ?string
    {
        $text = str_replace("\xC2\xA0", ' ', (string) ($value ?? ''));
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';
        $text = trim($text);

        return $text !== '' ? $text : null;
    }
}
