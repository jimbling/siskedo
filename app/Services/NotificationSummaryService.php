<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BackupLog;
use App\Models\DokumenSiswa;
use App\Models\ErapInbox;
use App\Models\FotoSiswa;
use App\Models\MutasiMasuk;
use App\Models\PengukuranPeriodik;
use App\Models\Siswa;
use App\Models\SiswaProgramBantuan;
use App\Models\Settings;
use App\Models\TahunAjaran;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Ringkasan notifikasi aksi SISKEDO.
 *
 * Semua hitungan bersifat turunan (dihitung saat dibutuhkan, tanpa tabel
 * tambahan). Tiap item dibatasi izin modulnya sehingga jumlah tidak bocor
 * ke peran yang tidak berwenang. Dropdown lonceng hanya memakai judul &
 * jumlah; rincian siswa hanya ditampilkan di Pusat Notifikasi.
 */
class NotificationSummaryService
{
    public const SEVERITY_DANGER = 'danger';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_INFO = 'info';

    /**
     * Semua item yang boleh dilihat pengguna, termasuk yang jumlahnya nol.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function forUser(?Authenticatable $user, bool $termasukNol = false): Collection
    {
        if (! $user) {
            return collect();
        }

        $items = collect($this->buildItems())
            ->filter(fn (array $item): bool => $user->can($item['permission']))
            ->filter(fn (array $item): bool => $termasukNol || $item['count'] > 0)
            ->values();

        return $items;
    }

    /**
     * Item aktif (jumlah > 0) untuk lonceng, diurutkan menurut kepentingan.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function activeForUser(?Authenticatable $user): Collection
    {
        $rank = [
            self::SEVERITY_DANGER => 0,
            self::SEVERITY_WARNING => 1,
            self::SEVERITY_INFO => 2,
        ];

        return $this->forUser($user, false)
            ->sortBy(fn (array $item, int $index): string => sprintf(
                '%d-%03d',
                $rank[$item['severity']] ?? 9,
                $index
            ))
            ->values();
    }

    /** Jumlah kategori aktif (bukan jumlah siswa) untuk badge lonceng. */
    public function badgeCount(?Authenticatable $user): int
    {
        return $this->activeForUser($user)->count();
    }

    /**
     * Rincian terbatas untuk item tertentu (dipakai Pusat Notifikasi).
     *
     * @return array{items: list<array{label: string, sub: string, url: ?string}>, total: int}
     */
    public function detail(?Authenticatable $user, string $key, int $limit = 20): array
    {
        $item = $this->forUser($user, true)->firstWhere('key', $key);
        if (! $item) {
            return ['items' => [], 'total' => 0];
        }

        $limit = max(1, min($limit, 50));
        $items = match ($key) {
            'foto_belum' => $this->detailSiswa($this->queryBelumFoto(), $limit),
            'foto_masuk_belum' => $this->detailSiswa($this->queryBelumFotoMasuk(), $limit),
            'foto_lulus_belum' => $this->detailSiswa($this->queryBelumFotoLulus(), $limit),
            'data_pokok_belum' => $this->detailDataPokok($limit),
            'rombel_belum' => $this->detailSiswa($this->queryBelumRombel(), $limit),
            'rapor_belum' => $this->detailSiswa($this->queryBelumRapor(), $limit),
            'dokumen_belum' => $this->detailDokumenBelum($limit),
            'dokumen_pending' => $this->detailDokumenPending($limit),
            'mutasi_masuk_menunggu' => $this->detailMutasiMasuk($limit),
            'bantuan_verifikasi', 'bantuan_cair_belum_diambil' => $this->detailBantuan($key, $limit),
            'erapor_inbox_pending' => $this->detailErapInbox($limit),
            'kesehatan_belum' => $this->detailSiswa($this->queryBelumDiukur(), $limit),
            'backup_bermasalah' => $this->detailBackup($limit),
            default => [],
        };

        return [
            'items' => array_values($items),
            'total' => (int) $item['count'],
        ];
    }

    // -----------------------------------------------------------------
    // Query bersama (dipakai juga oleh halaman terkait agar angka sama)
    // -----------------------------------------------------------------

    public function tahunAjaranAktif(): ?TahunAjaran
    {
        return TahunAjaran::query()
            ->where('aktif', true)
            ->orderByDesc('tahun_ajaran')
            ->first();
    }

    public function queryBelumFoto(): Builder
    {
        return Siswa::query()->aktif()
            ->whereDoesntHave('fotoSiswa')
            ->where(function (Builder $q): void {
                $q->whereNull('foto_path')->orWhere('foto_path', '');
            });
    }

    public function queryBelumFotoMasuk(): Builder
    {
        return $this->queryBelumFotoKelasAktif(FotoSiswa::JENIS_MASUK, 1);
    }

    public function queryBelumFotoLulus(): Builder
    {
        return $this->queryBelumFotoKelasAktif(FotoSiswa::JENIS_LULUS, 6);
    }

    private function queryBelumFotoKelasAktif(string $jenis, int $tingkat): Builder
    {
        $ta = $this->tahunAjaranAktif();
        if (! $ta) {
            return Siswa::query()->whereRaw('1 = 0');
        }

        return Siswa::query()->aktif()
            ->whereDoesntHave('fotoSiswa', function (Builder $q) use ($jenis): void {
                $q->where('jenis', $jenis);
            })
            ->whereHas('rombelRiwayat', function (Builder $q) use ($ta, $tingkat): void {
                $q->where('tahun_ajaran_id', $ta->id)
                    ->whereHas('kelas', fn (Builder $k) => $k->where('tingkat', $tingkat));
            });
    }

    public function queryDataPokokBelum(): Builder
    {
        return Siswa::query()->aktif()->where(function (Builder $q): void {
            $q->whereNull('nik_hash')
                ->orWhere('nik_hash', '')
                ->orWhereNull('no_kk_hash')
                ->orWhere('no_kk_hash', '')
                ->orWhereNull('tanggal_lahir')
                ->orWhereNull('agama_id')
                ->orWhereNull('alamat_jalan')
                ->orWhere('alamat_jalan', '')
                ->orWhereDoesntHave('orangTuaWali', fn (Builder $o) => $o->where('hubungan', 'ayah')->whereNotNull('nama')->where('nama', '!=', ''))
                ->orWhereDoesntHave('orangTuaWali', fn (Builder $o) => $o->where('hubungan', 'ibu')->whereNotNull('nama')->where('nama', '!=', ''));
        });
    }

    public function queryBelumRombel(): Builder
    {
        $ta = app(RombelService::class)->resolveTahunAjaranAktif();
        $query = Siswa::query()->aktif();

        if (! $ta) {
            return $query;
        }

        return $query->whereDoesntHave('rombelRiwayat', function (Builder $q) use ($ta): void {
            $q->where('tahun_ajaran_id', $ta->id);
        });
    }

    public function queryBelumRapor(): Builder
    {
        $ta = $this->tahunAjaranAktif();
        if (! $ta) {
            return Siswa::query()->whereRaw('1 = 0');
        }

        return Siswa::query()->aktif()->whereDoesntHave('rapor', function (Builder $q) use ($ta): void {
            $q->where('tahun_ajaran_id', $ta->id);
        });
    }

    public function queryBelumDiukur(): Builder
    {
        $ta = $this->tahunAjaranAktif();
        $query = Siswa::query()->aktif();

        $sub = PengukuranPeriodik::query()
            ->select('siswa_id')
            ->when($ta, fn (Builder $q) => $q->where('tahun_ajaran_id', $ta->id));

        return $query->whereNotIn('id', $sub);
    }

    /** @return list<int> */
    public function lengkapDokumenIds(bool $hanyaAktif = false): array
    {
        $wajib = DokumenSiswa::JENIS_WAJIB;
        $requiredCount = count($wajib);

        $base = Siswa::query();
        if ($hanyaAktif) {
            $base->aktif();
        }

        if ($requiredCount === 0) {
            return $base->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $query = DokumenSiswa::query()
            ->select('siswa_id')
            ->whereNotNull('file_path')
            ->whereIn('jenis', $wajib)
            ->whereIn('siswa_id', (clone $base)->select('id'))
            ->groupBy('siswa_id')
            ->havingRaw('COUNT(DISTINCT jenis) >= ?', [$requiredCount]);

        return $query->pluck('siswa_id')->map(fn ($id) => (int) $id)->all();
    }

    public function queryDokumenBelumLengkap(): Builder
    {
        $lengkap = $this->lengkapDokumenIds(true);

        return Siswa::query()->aktif()->whereNotIn('id', $lengkap !== [] ? $lengkap : [0]);
    }

    /**
     * Statistik kelengkapan dokumen siswa aktif (definisi ketat: file_path
     * terisi dan seluruh JENIS_WAJIB tersedia).
     *
     * @return array{total: int, lengkap: int, belum: int, persen: int}
     */
    public function statistikDokumenAktif(): array
    {
        $total = Siswa::query()->aktif()->count();
        $lengkap = count($this->lengkapDokumenIds(true));

        return [
            'total' => $total,
            'lengkap' => $lengkap,
            'belum' => max($total - $lengkap, 0),
            'persen' => $total > 0 ? (int) round(($lengkap / $total) * 100) : 0,
        ];
    }

    // -----------------------------------------------------------------
    // Penyusun item
    // -----------------------------------------------------------------

    /** @return list<array<string, mixed>> */
    private function buildItems(): array
    {
        return [
            $this->item(
                key: 'foto_belum',
                group: 'Peserta Didik',
                title: 'Peserta didik belum memiliki foto',
                description: 'Siswa aktif yang belum memiliki foto masuk maupun foto lulus di Buku Induk.',
                count: $this->queryBelumFoto()->count(),
                unit: 'peserta didik',
                severity: self::SEVERITY_WARNING,
                icon: 'photo',
                url: route('buku-induk.index', ['filter' => 'belum-foto']),
                permission: 'siswa.view',
            ),
            $this->item(
                key: 'foto_masuk_belum',
                group: 'Peserta Didik',
                title: 'Siswa kelas 1 belum memiliki foto masuk',
                description: 'Peserta didik kelas 1 pada tahun ajaran aktif yang belum diunggah foto saat masuk (kelas 1).',
                count: $this->queryBelumFotoMasuk()->count(),
                unit: 'peserta didik',
                severity: self::SEVERITY_WARNING,
                icon: 'photo',
                url: route('buku-induk.index', ['filter' => 'belum-foto-masuk']),
                permission: 'siswa.view',
            ),
            $this->item(
                key: 'foto_lulus_belum',
                group: 'Peserta Didik',
                title: 'Siswa kelas 6 belum memiliki foto lulus',
                description: 'Peserta didik kelas 6 pada tahun ajaran aktif yang belum diunggah foto saat lulus (kelas 6).',
                count: $this->queryBelumFotoLulus()->count(),
                unit: 'peserta didik',
                severity: self::SEVERITY_WARNING,
                icon: 'photo',
                url: route('buku-induk.index', ['filter' => 'belum-foto-lulus']),
                permission: 'siswa.view',
            ),
            $this->item(
                key: 'data_pokok_belum',
                group: 'Peserta Didik',
                title: 'Data pokok peserta didik belum lengkap',
                description: 'Belum lengkap NIK, No. KK, tanggal lahir, agama, alamat, atau nama ayah/ibu.',
                count: $this->queryDataPokokBelum()->count(),
                unit: 'peserta didik',
                severity: self::SEVERITY_WARNING,
                icon: 'id-card',
                url: route('buku-induk.index', ['filter' => 'data-belum']),
                permission: 'siswa.view',
            ),
            $this->item(
                key: 'rombel_belum',
                group: 'Peserta Didik',
                title: 'Peserta didik aktif belum masuk rombel',
                description: 'Siswa aktif yang belum ditempatkan pada rombongan belajar tahun ajaran aktif.',
                count: $this->queryBelumRombel()->count(),
                unit: 'peserta didik',
                severity: self::SEVERITY_WARNING,
                icon: 'users',
                url: route('akademik.rombel'),
                permission: 'rombel.manage',
            ),
            $this->item(
                key: 'rapor_belum',
                group: 'Akademik',
                title: 'Peserta didik belum memiliki rapor',
                description: 'Siswa aktif yang belum memiliki data rapor pada tahun ajaran aktif.',
                count: $this->queryBelumRapor()->count(),
                unit: 'peserta didik',
                severity: self::SEVERITY_INFO,
                icon: 'report',
                url: route('buku-induk.index', ['filter' => 'belum-rapor']),
                permission: 'rapor.view',
            ),
            $this->item(
                key: 'dokumen_belum',
                group: 'Dokumen',
                title: 'Dokumen wajib peserta didik belum lengkap',
                description: 'Siswa aktif yang belum mengunggah berkas Akta Kelahiran dan Kartu Keluarga.',
                count: $this->queryDokumenBelumLengkap()->count(),
                unit: 'peserta didik',
                severity: self::SEVERITY_WARNING,
                icon: 'folder',
                url: route('arsip-dokumen.index', ['status' => 'belum', 'cakupan' => 'aktif']),
                permission: 'dokumen.view',
            ),
            $this->item(
                key: 'dokumen_pending',
                group: 'Dokumen',
                title: 'Dokumen menunggu verifikasi',
                description: 'Berkas yang sudah diunggah tetapi belum diperiksa kebenarannya.',
                count: $this->dokumenPendingQuery()->count(),
                unit: 'dokumen',
                severity: self::SEVERITY_INFO,
                icon: 'check-doc',
                url: route('arsip-dokumen.index', ['verifikasi' => 'menunggu']),
                permission: 'dokumen.verify',
            ),
            $this->item(
                key: 'mutasi_masuk_menunggu',
                group: 'Akademik',
                title: 'Mutasi masuk menunggu dicocokkan',
                description: 'Calon siswa pindahan yang belum dicocokkan dengan data siswa (NISN).',
                count: MutasiMasuk::query()->where('status', MutasiMasuk::STATUS_MENUNGGU)->count(),
                unit: 'mutasi',
                severity: self::SEVERITY_WARNING,
                icon: 'transfer',
                url: route('akademik.mutasi-masuk', ['status' => MutasiMasuk::STATUS_MENUNGGU]),
                permission: 'mutasi_masuk.view',
            ),
            $this->item(
                key: 'erapor_inbox_pending',
                group: 'Akademik',
                title: 'Antrean e-Rapor menunggu ditinjau',
                description: 'Kiriman rapor dari Bridge e-Rapor yang belum disetujui atau ditolak.',
                count: ErapInbox::query()->where('status', ErapInbox::STATUS_PENDING)->count(),
                unit: 'antrean',
                severity: self::SEVERITY_INFO,
                icon: 'inbox',
                url: route('akademik.rapor', ['tab' => 'erapor']),
                permission: 'rapor.import',
            ),
            $this->item(
                key: 'kesehatan_belum',
                group: 'Kesehatan',
                title: 'Pengukuran fisik peserta didik belum dilakukan',
                description: 'Siswa aktif yang belum memiliki pengukuran tinggi/berat badan pada tahun ajaran aktif.',
                count: $this->queryBelumDiukur()->count(),
                unit: 'peserta didik',
                severity: self::SEVERITY_INFO,
                icon: 'heart',
                url: route('akademik.kesehatan', ['tab' => 'dashboard']),
                permission: 'kesehatan.manage',
            ),
            $this->item(
                key: 'bantuan_verifikasi',
                group: 'Bantuan',
                title: 'Penerima bantuan menunggu verifikasi',
                description: 'Data penerima bantuan yang berstatus verifikasi dan belum ditetapkan.',
                count: $this->bantuanQuery('verifikasi')->count(),
                unit: 'penerima',
                severity: self::SEVERITY_WARNING,
                icon: 'money',
                url: route('bantuan.program', [
                    'program' => 'semua',
                    'tahun' => 'semua',
                    'statusCair' => 'verifikasi',
                ]),
                permission: 'bantuan.verify',
            ),
            $this->item(
                key: 'bantuan_cair_belum_diambil',
                group: 'Bantuan',
                title: 'Bantuan cair belum diambil',
                description: 'Penerima bantuan berstatus cair yang belum ditandai sudah mengambil bantuan.',
                count: $this->bantuanQuery('cair')->where('sudah_diambil', false)->count(),
                unit: 'penerima',
                severity: self::SEVERITY_WARNING,
                icon: 'money-check',
                url: route('bantuan.program', [
                    'program' => 'semua',
                    'tahun' => 'semua',
                    'statusCair' => 'cair',
                    'statusAmbil' => 'belum',
                ]),
                permission: 'bantuan.verify',
            ),
            $this->item(
                key: 'tahun_ajaran_belum_aktif',
                group: 'Sistem',
                title: 'Tahun ajaran aktif belum ditetapkan',
                description: 'Belum ada tahun ajaran yang ditandai aktif sehingga beberapa fitur tidak berjalan optimal.',
                count: TahunAjaran::query()->where('aktif', true)->exists() ? 0 : 1,
                unit: 'pengaturan',
                severity: self::SEVERITY_DANGER,
                icon: 'calendar',
                url: route('referensi.akademik'),
                permission: 'referensi.manage',
            ),
            $this->item(
                key: 'backup_bermasalah',
                group: 'Sistem',
                title: 'Backup database perlu perhatian',
                description: $this->backupDescription(),
                count: $this->backupBermasalah() ? 1 : 0,
                unit: 'perhatian',
                severity: self::SEVERITY_DANGER,
                icon: 'database',
                url: route('settings.backup'),
                permission: 'backup.manage',
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(
        string $key,
        string $group,
        string $title,
        string $description,
        int $count,
        string $unit,
        string $severity,
        string $icon,
        string $url,
        string $permission,
    ): array {
        return [
            'key' => $key,
            'group' => $group,
            'title' => $title,
            'description' => $description,
            'count' => $count,
            'unit' => $unit,
            'severity' => $severity,
            'icon' => $icon,
            'url' => $url,
            'permission' => $permission,
        ];
    }

    private function dokumenPendingQuery(): Builder
    {
        return DokumenSiswa::query()
            ->whereNotNull('file_path')
            ->where('is_verified', false)
            ->whereHas('siswa');
    }

    private function bantuanQuery(string $status): Builder
    {
        return SiswaProgramBantuan::query()
            ->where('status', $status)
            ->whereHas('siswa');
    }

    private function backupTerakhir(): ?BackupLog
    {
        return BackupLog::query()
            ->where('type', 'backup')
            ->orderByDesc('started_at')
            ->first();
    }

    private function backupSuksesTerakhir(): ?BackupLog
    {
        return BackupLog::query()
            ->where('type', 'backup')
            ->where('status', 'success')
            ->orderByDesc('started_at')
            ->first();
    }

    private function backupBermasalah(): bool
    {
        $latest = $this->backupTerakhir();
        if (! $latest) {
            return true;
        }

        if ($latest->status === 'failed') {
            return true;
        }

        if ($latest->status === 'running') {
            return false;
        }

        $sukses = $this->backupSuksesTerakhir();
        if (! $sukses) {
            return true;
        }

        $retensi = max((int) Settings::get('backup.retention_days', 30), 1);

        return $sukses->started_at !== null && $sukses->started_at->lt(now()->subDays($retensi));
    }

    private function backupDescription(): string
    {
        $latest = $this->backupTerakhir();
        if (! $latest) {
            return 'Belum pernah ada backup database yang dijalankan.';
        }

        if ($latest->status === 'failed') {
            return 'Backup terakhir gagal'
                . ($latest->error_message ? ': ' . str($latest->error_message)->limit(80) : '.');
        }

        $sukses = $this->backupSuksesTerakhir();
        if (! $sukses) {
            return 'Belum ada backup database yang berhasil.';
        }

        $retensi = max((int) Settings::get('backup.retention_days', 30), 1);
        if ($sukses->started_at !== null && $sukses->started_at->lt(now()->subDays($retensi))) {
            return 'Backup sukses terakhir pada '
                . $sukses->started_at->format('d/m/Y H:i')
                . ', sudah lebih dari ' . $retensi . ' hari.';
        }

        return 'Backup database terakhir berjalan normal.';
    }

    // -----------------------------------------------------------------
    // Rincian (Pusat Notifikasi)
    // -----------------------------------------------------------------

    /** @return list<array{label: string, sub: string, url: ?string}> */
    private function detailSiswa(Builder $query, int $limit): array
    {
        return $query
            ->orderBy('nama_lengkap')
            ->limit($limit)
            ->get(['id', 'uuid', 'nama_lengkap', 'nisn', 'nipd'])
            ->map(fn (Siswa $s) => [
                'label' => (string) $s->nama_lengkap,
                'sub' => trim('NISN ' . ($s->nisn ?: '-') . ' · NIPD ' . ($s->nipd ?: '-')),
                'url' => route('buku-induk.show', $s),
            ])
            ->all();
    }

    /** @return list<array{label: string, sub: string, url: ?string}> */
    private function detailDataPokok(int $limit): array
    {
        return $this->queryDataPokokBelum()
            ->with('orangTuaWali')
            ->orderBy('nama_lengkap')
            ->limit($limit)
            ->get()
            ->map(function (Siswa $s) {
                $kurang = $this->dataPokokKurang($s);

                return [
                    'label' => (string) $s->nama_lengkap,
                    'sub' => 'Belum: ' . implode(', ', $kurang),
                    'url' => route('buku-induk.show', $s),
                ];
            })
            ->all();
    }

    /**
     * Daftar field data pokok yang belum terisi pada seorang siswa.
     *
     * @return list<string>
     */
    public function dataPokokKurang(Siswa $siswa): array
    {
        $kurang = [];

        if (empty($siswa->nik_hash)) {
            $kurang[] = 'NIK';
        }
        if (empty($siswa->no_kk_hash)) {
            $kurang[] = 'No. KK';
        }
        if (empty($siswa->tanggal_lahir)) {
            $kurang[] = 'Tanggal lahir';
        }
        if (empty($siswa->agama_id)) {
            $kurang[] = 'Agama';
        }
        if (trim((string) $siswa->alamat_jalan) === '') {
            $kurang[] = 'Alamat';
        }

        $orang = $siswa->relationLoaded('orangTuaWali')
            ? $siswa->orangTuaWali->keyBy('hubungan')
            : $siswa->orangTuaWali()->get()->keyBy('hubungan');

        if (trim((string) ($orang['ayah']->nama ?? '')) === '') {
            $kurang[] = 'Nama ayah';
        }
        if (trim((string) ($orang['ibu']->nama ?? '')) === '') {
            $kurang[] = 'Nama ibu';
        }

        return $kurang;
    }

    /** @return list<array{label: string, sub: string, url: ?string}> */
    private function detailDokumenBelum(int $limit): array
    {
        $siswas = $this->queryDokumenBelumLengkap()
            ->orderBy('nama_lengkap')
            ->limit($limit)
            ->get(['id', 'uuid', 'nama_lengkap', 'nisn', 'nipd']);

        $dimiliki = DokumenSiswa::query()
            ->whereIn('siswa_id', $siswas->pluck('id')->all() ?: [0])
            ->whereNotNull('file_path')
            ->whereIn('jenis', DokumenSiswa::JENIS_WAJIB)
            ->get(['siswa_id', 'jenis'])
            ->groupBy('siswa_id')
            ->map(fn (Collection $rows) => $rows->pluck('jenis')->unique()->all());

        return $siswas->map(function (Siswa $s) use ($dimiliki) {
            $punya = $dimiliki->get($s->id, []);
            $belum = array_diff(DokumenSiswa::JENIS_WAJIB, $punya);
            $label = array_map(fn (string $j) => DokumenSiswa::JENIS[$j] ?? $j, $belum);

            return [
                'label' => (string) $s->nama_lengkap,
                'sub' => 'Belum: ' . implode(', ', $label),
                'url' => route('buku-induk.show', $s),
            ];
        })->all();
    }

    /** @return list<array{label: string, sub: string, url: ?string}> */
    private function detailDokumenPending(int $limit): array
    {
        return $this->dokumenPendingQuery()
            ->with('siswa:id,uuid,nama_lengkap,nisn')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (DokumenSiswa $d) => [
                'label' => ($d->siswa?->nama_lengkap ?? 'Siswa') . ' · ' . $d->jenis_label,
                'sub' => 'Diunggah ' . ($d->created_at?->format('d/m/Y H:i') ?? '-'),
                'url' => route('arsip-dokumen.index', [
                    'q' => $d->siswa?->nama_lengkap,
                    'verifikasi' => 'menunggu',
                ]),
            ])
            ->all();
    }

    /** @return list<array{label: string, sub: string, url: ?string}> */
    private function detailMutasiMasuk(int $limit): array
    {
        return MutasiMasuk::query()
            ->where('status', MutasiMasuk::STATUS_MENUNGGU)
            ->orderByDesc('tanggal_surat')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (MutasiMasuk $m) => [
                'label' => (string) $m->nama_lengkap,
                'sub' => 'NISN ' . ($m->nisn ?: '-') . ' · ' . ($m->sekolah_asal ?: '-'),
                'url' => route('akademik.mutasi-masuk.show', ['mutasiMasuk' => $m->uuid]),
            ])
            ->all();
    }

    /** @return list<array{label: string, sub: string, url: ?string}> */
    private function detailBantuan(string $key, int $limit): array
    {
        $query = $this->bantuanQuery('verifikasi');
        if ($key === 'bantuan_cair_belum_diambil') {
            $query = $this->bantuanQuery('cair')->where('sudah_diambil', false);
        }

        return $query
            ->with(['siswa:id,uuid,nama_lengkap,nisn', 'programBantuan:id,kode,label'])
            ->orderByDesc('tahun_terima')
            ->orderBy('tahap')
            ->limit($limit)
            ->get()
            ->map(function (SiswaProgramBantuan $b) {
                $program = $b->programBantuan?->label ?? $b->programBantuan?->kode ?? 'Bantuan';
                $sub = trim($program . ' · Tahun ' . ($b->tahun_terima ?: '-')
                    . ($b->tahap ? ' · Tahap ' . $b->tahap : ''));

                return [
                    'label' => (string) ($b->siswa?->nama_lengkap ?? 'Siswa'),
                    'sub' => $sub,
                    'url' => route('bantuan.program', [
                        'program' => 'semua',
                        'tahun' => 'semua',
                        'q' => $b->siswa?->nisn ?: $b->siswa?->nama_lengkap,
                    ]),
                ];
            })
            ->all();
    }

    /** @return list<array{label: string, sub: string, url: ?string}> */
    private function detailErapInbox(int $limit): array
    {
        return ErapInbox::query()
            ->where('status', ErapInbox::STATUS_PENDING)
            ->orderByDesc('diterima_pada')
            ->limit($limit)
            ->get()
            ->map(fn (ErapInbox $inbox) => [
                'label' => 'Semester ' . ($inbox->semester_label_erapor ?: $inbox->semester_id ?: '-')
                    . ' · ' . ($inbox->tahun_ajaran_erapor ?: '-'),
                'sub' => ($inbox->jumlah_siswa ?? 0) . ' siswa · diterima '
                    . ($inbox->diterima_pada?->format('d/m/Y H:i') ?? '-'),
                'url' => route('akademik.rapor', ['tab' => 'erapor']),
            ])
            ->all();
    }

    /** @return list<array{label: string, sub: string, url: ?string}> */
    private function detailBackup(int $limit): array
    {
        return BackupLog::query()
            ->where('type', 'backup')
            ->orderByDesc('started_at')
            ->limit(min($limit, 10))
            ->get()
            ->map(fn (BackupLog $log) => [
                'label' => 'Backup ' . $log->statusLabel(),
                'sub' => ($log->started_at?->format('d/m/Y H:i') ?? '-')
                    . ($log->error_message ? ' · ' . str($log->error_message)->limit(60) : ''),
                'url' => route('settings.backup'),
            ])
            ->all();
    }
}
