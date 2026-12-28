<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\ErapInbox;
use App\Models\ErapPdfStaging;
use App\Models\Kelas;
use App\Models\Rapor;
use App\Models\RaporArsip;
use App\Models\TahunAjaran;
use App\Services\Rapor\ErapBridgeClient;
use App\Services\Rapor\ErapBridgeException;
use App\Services\Rapor\ErapInboxService;
use App\Services\Rapor\ErapIntegrationSettings;
use App\Services\Rapor\ErapRaporSyncService;
use App\Services\Rapor\RaporAnalyticsService;
use App\Services\Rapor\RaporArsipService;
use App\Services\Rapor\RaporImportService;
use App\Services\Rapor\RaporThreshold;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Title('Analisa Hasil Belajar')]
class RaporIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $tab = 'rekap';

    // Filter rekap
    public ?int $tahunAjaranId = null;

    public string $semester = '';

    public ?int $kelasId = null;

    public string $search = '';

    public bool $filterPerhatian = false;

    // Impor
    public $importFile = null;

    public ?int $importTahunAjaranId = null;

    public string $importSemester = 'Ganjil';

    public ?int $importKelasId = null;

    public array $pratinjau = [];

    public array $importMeta = [];

    public array $importPeringatan = [];

    public string $importSumber = '';

    public ?string $importError = null;

    // Tarik e-Rapor (Bridge lokal)
    public array $eraporSemesters = [];

    public string $eraporSemesterId = '';

    public ?int $eraporTahunAjaranId = null;

    public string $eraporSemester = 'Ganjil';

    public array $eraporPratinjau = [];

    public array $eraporMeta = [];

    public array $eraporPeringatan = [];

    public ?string $eraporError = null;

    // Antrean push dari laptop (Bridge -> SISKEDO)
    public ?string $eraporInboxAktif = null;

    public ?string $tolakInboxUuid = null;

    public string $tolakCatatan = '';

    public array $tolakInboxInfo = [];

    // Koneksi e-Rapor (kredensial pull & push)
    public string $koneksiPullUrl = '';

    public string $koneksiPullClientId = '';

    public string $koneksiPullSecret = '';

    public string $koneksiPullTimeout = '30';

    public string $koneksiPullAccessId = '';

    public string $koneksiPullAccessSecret = '';

    public bool $koneksiPullHapusAccess = false;

    public array $koneksiPullInfo = [];

    public array $koneksiPullUji = [];

    public bool $koneksiPushEnabled = true;

    public string $koneksiPushClientId = '';

    public string $koneksiPushSecret = '';

    public ?string $pushSecretBaru = null;

    public array $koneksiPushInfo = [];

    // Arsip PDF
    public ?string $deleteTarget = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('rapor.view'), 403);

        $aktif = TahunAjaran::query()->where('aktif', true)->first()
            ?? TahunAjaran::query()->orderByDesc('tahun_ajaran')->first();

        $this->tahunAjaranId = $aktif?->id;
        $this->semester = (string) ($aktif?->semester_aktif ?: '');
        $this->importTahunAjaranId = $aktif?->id;
        $this->importSemester = (string) ($aktif?->semester_aktif ?: 'Ganjil');

        $tab = request()->query('tab');
        if (is_string($tab) && in_array($tab, ['rekap', 'analitik', 'impor', 'erapor', 'arsip-pdf'], true)) {
            if ($tab !== 'erapor' || auth()->user()?->can('rapor.import')) {
                $this->tab = $tab;
            }
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTahunAjaranId(): void
    {
        $this->resetPage();
    }

    public function updatedSemester(): void
    {
        $this->resetPage();
    }

    public function updatedKelasId(): void
    {
        $this->resetPage();
    }

    public function updatedFilterPerhatian(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        if ($tab === 'koneksi') {
            $this->bukaKoneksi(app(ErapIntegrationSettings::class));

            return;
        }

        $this->tab = in_array($tab, ['rekap', 'analitik', 'impor', 'erapor', 'arsip-pdf'], true) ? $tab : 'rekap';
    }

    // ---------------------------------------------------------------------
    // Tarik e-Rapor dari Bridge lokal (read-only, HMAC)
    // ---------------------------------------------------------------------

    public function bukaErap(ErapBridgeClient $client): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        $this->tab = 'erapor';
        $this->eraporError = null;

        // Pratinjau milik antrean tidak boleh terbawa sebagai pratinjau tarik.
        if ($this->eraporInboxAktif !== null) {
            $this->eraporPratinjau = [];
            $this->eraporMeta = [];
            $this->eraporPeringatan = [];
        }
        $this->eraporInboxAktif = null;

        if ($this->eraporSemesters !== []) {
            return;
        }

        try {
            $this->eraporSemesters = $client->semesters();
            $this->pilihSemesterErapDefault();
        } catch (ErapBridgeException $e) {
            $this->eraporError = $e->getMessage();
        }
    }

    public function updatedErapSemesterId(): void
    {
        $this->sinkronSemesterErap();
        $this->batalPratinjauErap();
    }

    public function updatedErapTahunAjaranId(): void
    {
        if ($this->eraporInboxAktif) {
            $this->muatPratinjauInbox(app(ErapInboxService::class));
        }
    }

    public function updatedErapSemester(): void
    {
        if ($this->eraporInboxAktif) {
            $this->muatPratinjauInbox(app(ErapInboxService::class));
        }
    }

    private function pilihSemesterErapDefault(): void
    {
        if ($this->eraporSemesters === []) {
            return;
        }

        $aktif = TahunAjaran::query()->where('aktif', true)->first();
        $pilih = null;
        if ($aktif) {
            foreach ($this->eraporSemesters as $s) {
                if ((string) ($s['tahun_ajaran'] ?? '') === $aktif->tahun_ajaran
                    && (string) ($s['semester_label'] ?? '') === (string) $aktif->semester_aktif) {
                    $pilih = $s;
                    break;
                }
            }
        }
        $pilih ??= $this->eraporSemesters[0];
        $this->eraporSemesterId = (string) ($pilih['semester_id'] ?? '');
        $this->sinkronSemesterErap();
    }

    private function sinkronSemesterErap(): void
    {
        $info = null;
        foreach ($this->eraporSemesters as $s) {
            if ((string) ($s['semester_id'] ?? '') === $this->eraporSemesterId) {
                $info = $s;
                break;
            }
        }
        if (! is_array($info)) {
            return;
        }

        $ta = TahunAjaran::query()->where('tahun_ajaran', (string) ($info['tahun_ajaran'] ?? ''))->first();
        if ($ta) {
            $this->eraporTahunAjaranId = $ta->id;
        }

        $genap = (int) ($info['semester'] ?? 0) === 2
            || strcasecmp((string) ($info['semester_label'] ?? ''), 'Genap') === 0;
        $this->eraporSemester = $genap ? 'Genap' : 'Ganjil';
    }

    public function pratinjauErap(ErapRaporSyncService $sync): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        $this->eraporError = null;
        $this->validate([
            'eraporSemesterId' => ['required', 'string', 'max:20'],
            'eraporTahunAjaranId' => ['required', 'exists:tahun_ajaran,id'],
            'eraporSemester' => ['required', 'in:Ganjil,Genap'],
        ], [
            'eraporSemesterId.required' => 'Pilih semester e-Rapor terlebih dahulu.',
            'eraporTahunAjaranId.required' => 'Pilih tahun ajaran SISKEDO yang sesuai.',
            'eraporTahunAjaranId.exists' => 'Tahun ajaran SISKEDO tidak ditemukan.',
            'eraporSemester.in' => 'Semester SISKEDO tidak valid.',
        ]);

        $this->eraporPratinjau = [];
        $this->eraporMeta = [];
        $this->eraporPeringatan = [];

        try {
            $hasil = $sync->pratinjau($this->eraporSemesterId, (int) $this->eraporTahunAjaranId, $this->eraporSemester);
            $this->eraporPratinjau = $hasil['baris'];
            $this->eraporMeta = $hasil['meta'];
            $this->eraporPeringatan = $hasil['peringatan'];
        } catch (ErapBridgeException|\Throwable $e) {
            $this->eraporError = $e->getMessage();
        }
    }

    public function batalPratinjauErap(): void
    {
        $this->eraporPratinjau = [];
        $this->eraporMeta = [];
        $this->eraporPeringatan = [];
        $this->eraporError = null;
        $this->eraporInboxAktif = null;
        $this->resetValidation();
    }

    public function jumlahSiapErap(): int
    {
        $count = 0;
        foreach ($this->eraporPratinjau as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (! empty($row['lewati']) || empty($row['ditemukan']) || empty($row['siswa_id'])) {
                continue;
            }
            if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                continue;
            }
            if (empty($row['kelas_id']) || empty($row['nilai'])) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    public function jumlahAkanMenimpaErap(): int
    {
        $count = 0;
        foreach ($this->eraporPratinjau as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (! empty($row['lewati']) || empty($row['akan_menimpa'])) {
                continue;
            }
            if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                continue;
            }
            if (empty($row['kelas_id']) || empty($row['nilai'])) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    public function jumlahPdfErapSiap(): int
    {
        if ($this->eraporInboxAktif) {
            return ErapPdfStaging::query()->where('inbox_uuid', $this->eraporInboxAktif)->count();
        }

        $count = 0;
        foreach ($this->eraporPratinjau as $row) {
            if (! is_array($row) || empty($row['pdf_tersedia'])) {
                continue;
            }
            if (! empty($row['lewati']) || empty($row['ditemukan']) || empty($row['siswa_id'])) {
                continue;
            }
            if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                continue;
            }
            if (empty($row['kelas_id']) || empty($row['nilai'])) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    public function bukaKonfirmasiSimpanErap(): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        if ($this->jumlahSiapErap() === 0) {
            Flux::toast(text: 'Tidak ada baris yang siap disimpan.', variant: 'warning', position: 'bottom-end');

            return;
        }

        $this->modal('konfirmasi-erapor')->show();
    }

    public function tutupKonfirmasiSimpanErap(): void
    {
        $this->modal('konfirmasi-erapor')->close();
    }

    public function simpanErap(ErapRaporSyncService $sync, ErapInboxService $inboxService): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        $this->validate([
            'eraporTahunAjaranId' => ['required', 'exists:tahun_ajaran,id'],
            'eraporSemester' => ['required', 'in:Ganjil,Genap'],
        ]);

        $siap = $this->jumlahSiapErap();
        if ($siap === 0) {
            $this->tutupKonfirmasiSimpanErap();
            Flux::toast(text: 'Tidak ada baris yang siap disimpan.', variant: 'warning', position: 'bottom-end');

            return;
        }

        $dariAntrean = $this->eraporInboxAktif !== null;

        try {
            if ($dariAntrean) {
                $inbox = ErapInbox::query()
                    ->where('uuid', $this->eraporInboxAktif)
                    ->where('status', ErapInbox::STATUS_PENDING)
                    ->first();
                if (! $inbox) {
                    throw new \RuntimeException('Antrean tidak ditemukan atau sudah diproses.');
                }
                $hasil = $inboxService->commit($inbox, $this->eraporPratinjau, (int) $this->eraporTahunAjaranId, $this->eraporSemester, (int) auth()->id());
            } else {
                $hasil = $sync->simpan(
                    $this->eraporPratinjau,
                    (int) $this->eraporTahunAjaranId,
                    $this->eraporSemester,
                    (int) auth()->id(),
                    $this->eraporSemesterId !== '' ? $this->eraporSemesterId : null,
                );
            }
        } catch (\Throwable $e) {
            $this->tutupKonfirmasiSimpanErap();
            $this->eraporError = $e->getMessage();

            return;
        }

        $this->tutupKonfirmasiSimpanErap();
        $this->eraporPratinjau = [];
        $this->eraporMeta = [];
        $this->eraporPeringatan = [];
        $this->eraporError = null;
        $this->eraporInboxAktif = null;
        $this->tahunAjaranId = $this->eraporTahunAjaranId;
        $this->semester = $this->eraporSemester;
        $this->tab = 'rekap';
        $this->resetPage();

        $awalan = $dariAntrean ? 'Antrean e-Rapor disimpan' : 'Tarik e-Rapor selesai';
        $teks = "{$awalan}: {$hasil['baru']} rapor baru, {$hasil['ditimpa']} ditimpa, {$hasil['dilewati']} dilewati.";
        $arsip = (array) ($hasil['arsip'] ?? []);
        $jumlahArsip = (int) ($arsip['jumlah_arsip'] ?? 0);
        if ($jumlahArsip > 0) {
            $teks .= " Arsip PDF: {$jumlahArsip} kelas (".(int) ($arsip['jumlah_siswa'] ?? 0).' siswa).';
        }
        Flux::toast(
            text: $teks,
            variant: 'success',
            duration: 8000,
            position: 'bottom-end',
        );

        $pesanArsip = array_values(array_filter((array) ($arsip['pesan'] ?? []), 'is_string'));
        if ($pesanArsip !== []) {
            Flux::toast(
                text: 'Arsip PDF e-Rapor: '.implode(' ', array_slice($pesanArsip, 0, 2)),
                variant: 'warning',
                duration: 10000,
                position: 'bottom-end',
            );
        }
    }

    // ---------------------------------------------------------------------
    // Antrean push dari laptop (Bridge -> SISKEDO)
    // ---------------------------------------------------------------------

    public function tinjauInbox(string $uuid, ErapInboxService $inboxService): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        $inbox = ErapInbox::query()
            ->where('uuid', $uuid)
            ->where('status', ErapInbox::STATUS_PENDING)
            ->first();

        if (! $inbox) {
            Flux::toast(text: 'Antrean tidak ditemukan atau sudah diproses.', variant: 'warning', position: 'bottom-end');

            return;
        }

        $this->tab = 'erapor';
        $this->eraporError = null;
        $this->eraporInboxAktif = $inbox->uuid;
        if ($inbox->tahun_ajaran_id) {
            $this->eraporTahunAjaranId = (int) $inbox->tahun_ajaran_id;
        }
        if (in_array($inbox->semester, Rapor::SEMESTERS, true)) {
            $this->eraporSemester = (string) $inbox->semester;
        }

        $this->muatPratinjauInbox($inboxService);
    }

    private function muatPratinjauInbox(ErapInboxService $inboxService): void
    {
        if (! $this->eraporInboxAktif) {
            return;
        }

        $inbox = ErapInbox::query()
            ->where('uuid', $this->eraporInboxAktif)
            ->where('status', ErapInbox::STATUS_PENDING)
            ->first();

        if (! $inbox) {
            $this->batalPratinjauErap();

            return;
        }

        $this->eraporPratinjau = [];
        $this->eraporMeta = [];
        $this->eraporPeringatan = [];
        $this->eraporError = null;

        if (! $this->eraporTahunAjaranId || ! in_array($this->eraporSemester, Rapor::SEMESTERS, true)) {
            $this->eraporError = 'Pilih tahun ajaran dan semester SISKEDO tujuan terlebih dahulu.';

            return;
        }

        try {
            $hasil = $inboxService->pratinjau($inbox, (int) $this->eraporTahunAjaranId, $this->eraporSemester);
            $this->eraporPratinjau = $hasil['baris'];
            $this->eraporMeta = $hasil['meta'];
            $this->eraporPeringatan = $hasil['peringatan'];
        } catch (\Throwable $e) {
            $this->eraporError = $e->getMessage();
        }
    }

    public function bukaTolakInbox(string $uuid): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        $inbox = ErapInbox::query()
            ->where('uuid', $uuid)
            ->where('status', ErapInbox::STATUS_PENDING)
            ->first();

        if (! $inbox) {
            Flux::toast(text: 'Antrean tidak ditemukan atau sudah diproses.', variant: 'warning', position: 'bottom-end');

            return;
        }

        $this->tolakInboxUuid = $inbox->uuid;
        $this->tolakCatatan = '';
        $this->tolakInboxInfo = [
            'semester_id' => (string) $inbox->semester_id,
            'tahun_ajaran_erapor' => trim(($inbox->tahun_ajaran_erapor ?? '-').' · '.($inbox->semester_label_erapor ?? '-'), ' ·'),
            'jumlah_siswa' => (int) $inbox->jumlah_siswa,
            'pdf' => ErapPdfStaging::query()->where('inbox_uuid', $inbox->uuid)->count(),
            'pengirim' => $inbox->client_id ?: '-',
            'diterima' => $inbox->diterima_pada?->format('d/m/Y H:i') ?? '-',
            'tujuan' => ($inbox->tahunAjaran?->tahun_ajaran ?? '-').' · '.($inbox->semester ?? '-'),
        ];

        $this->modal('tolak-inbox')->show();
    }

    public function tutupTolakInbox(): void
    {
        $this->modal('tolak-inbox')->close();
        $this->tolakInboxUuid = null;
        $this->tolakCatatan = '';
        $this->tolakInboxInfo = [];
    }

    public function tolakInbox(string $uuid, ErapInboxService $inboxService, ?string $catatan = null): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        $inbox = ErapInbox::query()
            ->where('uuid', $uuid)
            ->where('status', ErapInbox::STATUS_PENDING)
            ->first();

        if (! $inbox) {
            $this->tutupTolakInbox();
            Flux::toast(text: 'Antrean tidak ditemukan atau sudah diproses.', variant: 'warning', position: 'bottom-end');

            return;
        }

        $catatan = trim((string) ($catatan ?? ($this->tolakInboxUuid === $uuid ? $this->tolakCatatan : '')));
        if (mb_strlen($catatan) > 500) {
            $catatan = mb_substr($catatan, 0, 500);
        }

        $inboxService->tolak($inbox, (int) auth()->id(), $catatan !== '' ? $catatan : 'Ditolak admin.');

        if ($this->eraporInboxAktif === $uuid) {
            $this->batalPratinjauErap();
        }
        $this->tutupTolakInbox();

        Flux::toast(text: 'Antrean e-Rapor ditolak. Tidak ada data rapor yang disimpan.', variant: 'success', position: 'bottom-end');
    }

    // ---------------------------------------------------------------------
    // Koneksi e-Rapor (kredensial pull & push)
    // ---------------------------------------------------------------------

    public function bukaKoneksi(ErapIntegrationSettings $settings): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $this->tab = 'koneksi';
        $this->pushSecretBaru = null;
        $this->koneksiPullUji = [];
        $this->muatKoneksi($settings);
    }

    private function muatKoneksi(ErapIntegrationSettings $settings): void
    {
        $pull = $settings->pull();
        $this->koneksiPullUrl = (string) $pull['url'];
        $this->koneksiPullClientId = (string) $pull['client_id'];
        $this->koneksiPullTimeout = (string) $pull['timeout'];
        $this->koneksiPullAccessId = (string) $pull['access_client_id'];
        $this->koneksiPullSecret = '';
        $this->koneksiPullAccessSecret = '';
        $this->koneksiPullHapusAccess = false;
        $this->koneksiPullInfo = $settings->statusPull();

        $push = $settings->push();
        $this->koneksiPushEnabled = (bool) $push['enabled'];
        $this->koneksiPushClientId = (string) $push['client_id'];
        $this->koneksiPushSecret = '';
        $this->koneksiPushInfo = $settings->statusPush();
    }

    public function simpanKoneksiPull(ErapIntegrationSettings $settings): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $this->validate([
            'koneksiPullUrl' => ['required', 'url:http,https', 'max:255'],
            'koneksiPullClientId' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            'koneksiPullSecret' => ['nullable', 'string', 'max:255'],
            'koneksiPullTimeout' => ['required', 'integer', 'min:1', 'max:120'],
            'koneksiPullAccessId' => ['nullable', 'string', 'max:200'],
            'koneksiPullAccessSecret' => ['nullable', 'string', 'max:255'],
        ], [
            'koneksiPullUrl.required' => 'URL Bridge e-Rapor wajib diisi.',
            'koneksiPullUrl.url' => 'URL Bridge harus berupa alamat http:// atau https:// yang valid.',
            'koneksiPullClientId.required' => 'Client ID wajib diisi.',
            'koneksiPullClientId.regex' => 'Client ID hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
            'koneksiPullTimeout.required' => 'Timeout wajib diisi.',
            'koneksiPullTimeout.integer' => 'Timeout harus berupa angka (detik).',
            'koneksiPullTimeout.min' => 'Timeout minimal 1 detik.',
            'koneksiPullTimeout.max' => 'Timeout maksimal 120 detik.',
        ]);

        if (trim($this->koneksiPullSecret) === '' && ! ($this->koneksiPullInfo['client_secret_terisi'] ?? false)) {
            $this->addError('koneksiPullSecret', 'Client Secret wajib diisi untuk pertama kali.');

            return;
        }

        $settings->simpanPull([
            'url' => trim($this->koneksiPullUrl),
            'client_id' => trim($this->koneksiPullClientId),
            'client_secret' => trim($this->koneksiPullSecret),
            'timeout' => (int) $this->koneksiPullTimeout,
            'access_client_id' => trim($this->koneksiPullAccessId),
            'access_client_secret' => trim($this->koneksiPullAccessSecret),
            'hapus_access' => $this->koneksiPullHapusAccess,
        ]);

        $this->koneksiPullUji = [];
        $this->muatKoneksi($settings);

        Flux::toast(text: 'Konfigurasi tarik e-Rapor disimpan.', variant: 'success', position: 'bottom-end');
    }

    public function ujiKoneksi(ErapIntegrationSettings $settings): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $cfg = $settings->pull();
        $cfg['url'] = rtrim(trim($this->koneksiPullUrl), '/') ?: $cfg['url'];
        $cfg['client_id'] = trim($this->koneksiPullClientId) ?: $cfg['client_id'];
        $cfg['timeout'] = max(1, min(120, (int) ($this->koneksiPullTimeout !== '' ? $this->koneksiPullTimeout : 30)));
        if (trim($this->koneksiPullSecret) !== '') {
            $cfg['client_secret'] = trim($this->koneksiPullSecret);
        }
        if ($this->koneksiPullHapusAccess) {
            $cfg['access_client_id'] = '';
            $cfg['access_client_secret'] = '';
        } else {
            $cfg['access_client_id'] = trim($this->koneksiPullAccessId) ?: $cfg['access_client_id'];
            if (trim($this->koneksiPullAccessSecret) !== '') {
                $cfg['access_client_secret'] = trim($this->koneksiPullAccessSecret);
            }
        }

        try {
            $client = new ErapBridgeClient($cfg);
            $mulai = microtime(true);
            $health = $client->health();
            $meta = $client->meta();
            $semesters = $client->semesters();
            $latensi = (int) round((microtime(true) - $mulai) * 1000);

            $this->koneksiPullUji = [
                'ok' => true,
                'pesan' => 'Terhubung ke Bridge e-Rapor.',
                'url' => $client->baseUrl(),
                'status' => (string) ($health['status'] ?? '-'),
                'adapter' => (string) ($meta['adapter'] ?? ($health['adapter'] ?? '-')),
                'api_version' => (string) ($meta['api_version'] ?? ($health['api_version'] ?? '-')),
                'jumlah_semester' => count($semesters),
                'latensi_ms' => $latensi,
            ];
        } catch (\Throwable $e) {
            $this->koneksiPullUji = [
                'ok' => false,
                'pesan' => $e->getMessage(),
            ];
        }
    }

    public function simpanKoneksiPush(ErapIntegrationSettings $settings): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $this->validate([
            'koneksiPushClientId' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            'koneksiPushSecret' => ['nullable', 'string', 'max:255'],
            'koneksiPushEnabled' => ['boolean'],
        ], [
            'koneksiPushClientId.required' => 'Client ID pengirim wajib diisi.',
            'koneksiPushClientId.regex' => 'Client ID hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
        ]);

        if (trim($this->koneksiPushSecret) === '' && ! ($this->koneksiPushInfo['client_secret_terisi'] ?? false)) {
            $this->addError('koneksiPushSecret', 'Secret belum diisi. Klik "Buat Secret Acak" atau isi manual.');

            return;
        }

        $settings->simpanPush([
            'enabled' => $this->koneksiPushEnabled,
            'client_id' => trim($this->koneksiPushClientId),
            'client_secret' => trim($this->koneksiPushSecret),
        ]);

        $this->muatKoneksi($settings);

        Flux::toast(text: 'Konfigurasi unggah e-Rapor disimpan.', variant: 'success', position: 'bottom-end');
    }

    public function buatSecretPush(ErapIntegrationSettings $settings): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $clientId = trim($this->koneksiPushClientId) !== '' ? trim($this->koneksiPushClientId) : 'siskedo-laptop';
        $this->validate([
            'koneksiPushClientId' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ], [
            'koneksiPushClientId.regex' => 'Client ID hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
        ]);

        $secret = $settings->buatSecretPush($clientId);
        $this->muatKoneksi($settings);
        $this->pushSecretBaru = $secret;

        Flux::toast(text: 'Secret push baru dibuat. Salin sekarang karena tidak akan ditampilkan lagi.', variant: 'success', duration: 8000, position: 'bottom-end');
    }

    /** Daftar arsip PDF rapor untuk tab Arsip PDF. */
    private function arsipQuery(): Builder
    {
        return RaporArsip::query()->with(['tahunAjaran', 'kelas']);
    }

    public function konfirmasiHapusArsip(string $uuid): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $arsip = $this->arsipQuery()->where('uuid', $uuid)->first();
        if (! $arsip) {
            Flux::toast(text: 'Arsip tidak ditemukan.', variant: 'warning', position: 'bottom-end');

            return;
        }

        $this->deleteTarget = $arsip->uuid;
        $this->modal('hapus-arsip')->show();
    }

    public function tutupHapusArsip(): void
    {
        $this->deleteTarget = null;
        $this->modal('hapus-arsip')->close();
    }

    public function hapusArsip(RaporArsipService $service): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $arsip = $this->deleteTarget
            ? RaporArsip::query()->where('uuid', $this->deleteTarget)->first()
            : null;

        $this->deleteTarget = null;
        $this->modal('hapus-arsip')->close();

        if (! $arsip) {
            Flux::toast(text: 'Arsip tidak ditemukan atau sudah dihapus.', variant: 'warning', position: 'bottom-end');

            return;
        }

        $service->hapus($arsip);

        Flux::toast(text: 'Arsip PDF "'.$arsip->nama_file_asli.'" berhasil dihapus.', variant: 'success', position: 'bottom-end');
    }

    public function bukaImport(): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);
        $this->tab = 'impor';
        $this->importError = null;
    }

    public function unggahImport(RaporImportService $service): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        $maxKb = (int) config('rapor.max_import_kb', 10240);
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,pdf', 'max:'.$maxKb],
            'importTahunAjaranId' => ['required', 'exists:tahun_ajaran,id'],
            'importSemester' => ['required', 'in:Ganjil,Genap'],
            'importKelasId' => ['required', 'exists:kelas,id'],
        ], [
            'importFile.required' => 'Pilih berkas leger Excel atau rapor PDF.',
            'importFile.mimes' => 'Format berkas harus xlsx, xls, atau pdf.',
            'importFile.max' => 'Ukuran berkas melebihi batas yang diizinkan.',
            'importTahunAjaranId.required' => 'Pilih tahun ajaran.',
            'importSemester.required' => 'Pilih semester.',
            'importKelasId.required' => 'Pilih kelas tujuan.',
        ]);

        $this->importError = null;
        $this->pratinjau = [];
        $this->importMeta = [];
        $this->importPeringatan = [];
        $this->importSumber = '';

        $ext = strtolower((string) $this->importFile->getClientOriginalExtension());
        $tmpBase = tempnam(sys_get_temp_dir(), 'rapor_');
        $tmpPath = $tmpBase.'.'.($ext === 'pdf' ? 'pdf' : 'xlsx');

        try {
            if (! @copy($this->importFile->getRealPath(), $tmpPath)) {
                throw new \RuntimeException('Gagal menyalin berkas unggahan.');
            }

            $parsed = $ext === 'pdf'
                ? $service->parsePdf($tmpPath)
                : $service->parseExcel($tmpPath);

            $hasil = $service->siapkanPratinjau($parsed, (int) $this->importTahunAjaranId, $this->importSemester);
            $this->pratinjau = $hasil['baris'];
            $this->importPeringatan = $hasil['peringatan'];
            $this->importSumber = $hasil['sumber'];
            $this->importMeta = $hasil['meta'] + [
                'file_path' => $tmpPath,
                'original_filename' => $this->importFile->getClientOriginalName(),
            ];
            $this->importFile = null;
        } catch (\Throwable $e) {
            $this->importError = $e->getMessage();
            @unlink($tmpPath); // Cleanup immediately on error
        }
    }

    public function cocokkanUlang(int $index, RaporImportService $service): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);
        if (! isset($this->pratinjau[$index]) || ! $this->importTahunAjaranId) {
            return;
        }

        $this->pratinjau[$index] = $service->cocokkanUlangBaris(
            $this->pratinjau[$index],
            (int) $this->importTahunAjaranId,
            $this->importSemester,
        );
    }

    public function batalPratinjau(): void
    {
        $this->cleanupImportTempFile();
        $this->pratinjau = [];
        $this->importMeta = [];
        $this->importPeringatan = [];
        $this->importSumber = '';
        $this->importError = null;
        $this->resetValidation();
    }

    public function bukaKonfirmasiSimpan(): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        if ($this->jumlahSiapSimpan() === 0) {
            Flux::toast(text: 'Tidak ada baris yang siap disimpan. Periksa konflik atau centang minimal satu baris.', variant: 'warning', position: 'bottom-end');

            return;
        }

        $this->modal('konfirmasi-impor')->show();
    }

    /** Hapus file temp import yang tersimpan di importMeta['file_path'] */
    private function cleanupImportTempFile(): void
    {
        if (! empty($this->importMeta['file_path']) && is_file($this->importMeta['file_path'])) {
            @unlink($this->importMeta['file_path']);
        }
    }

    public function tutupKonfirmasiSimpan(): void
    {
        $this->modal('konfirmasi-impor')->close();
    }

    public function simpanImport(RaporImportService $service): void
    {
        abort_unless(auth()->user()?->can('rapor.import'), 403);

        $this->validate([
            'importTahunAjaranId' => ['required', 'exists:tahun_ajaran,id'],
            'importSemester' => ['required', 'in:Ganjil,Genap'],
            'importKelasId' => ['required', 'exists:kelas,id'],
        ]);

        if ($this->jumlahSiapSimpan() === 0) {
            $this->tutupKonfirmasiSimpan();
            Flux::toast(text: 'Tidak ada baris yang siap disimpan.', variant: 'warning', position: 'bottom-end');

            return;
        }

        try {
            $hasil = $service->simpan(
                $this->pratinjau,
                (int) $this->importTahunAjaranId,
                $this->importSemester,
                (int) $this->importKelasId,
                $this->importSumber,
                $this->importMeta['file_path'] ?? null,
                $this->importMeta['original_filename'] ?? null,
                (int) auth()->id(),
            );
        } catch (\Throwable $e) {
            $this->tutupKonfirmasiSimpan();
            $this->importError = $e->getMessage();

            return;
        }

        $this->tutupKonfirmasiSimpan();
        $this->cleanupImportTempFile();
        $this->pratinjau = [];
        $this->importMeta = [];
        $this->importPeringatan = [];
        $this->importSumber = '';
        $this->tahunAjaranId = $this->importTahunAjaranId;
        $this->semester = $this->importSemester;
        $this->kelasId = $this->importKelasId;
        $this->tab = 'rekap';
        $this->resetPage();

        Flux::toast(
            text: "Impor selesai: {$hasil['baru']} rapor baru, {$hasil['ditimpa']} ditimpa, {$hasil['dilewati']} dilewati.",
            variant: 'success',
            duration: 8000,
            position: 'bottom-end',
        );
    }

    public function jumlahSiapSimpan(): int
    {
        $count = 0;
        foreach ($this->pratinjau as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (! empty($row['lewati']) || empty($row['ditemukan']) || empty($row['siswa_id'])) {
                continue;
            }
            if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                continue;
            }
            if (empty($row['nilai'])) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    public function jumlahAkanMenimpa(): int
    {
        $count = 0;
        foreach ($this->pratinjau as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (! empty($row['lewati']) || empty($row['akan_menimpa'])) {
                continue;
            }
            if (! empty($row['nama_beda']) && empty($row['terima_nama_beda'])) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    /** @return Collection<int, TahunAjaran> */
    public function tahunAjarans(): Collection
    {
        return TahunAjaran::query()->orderByDesc('tahun_ajaran')->get();
    }

    /** @return Collection<int, Kelas> */
    public function kelasOptions(): Collection
    {
        return Kelas::query()->where('is_active', true)->orderBy('tingkat')->orderBy('urutan')->orderBy('nama')->get();
    }

    private function rekapQuery(): Builder
    {
        return Rapor::query()
            ->with(['siswa', 'kelas', 'tahunAjaran', 'nilai.mataPelajaran'])
            ->when($this->tahunAjaranId, fn (Builder $q) => $q->where('tahun_ajaran_id', $this->tahunAjaranId))
            ->when($this->semester !== '', fn (Builder $q) => $q->where('semester', $this->semester))
            ->when($this->kelasId, fn (Builder $q) => $q->where('kelas_id', $this->kelasId))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $s = trim($this->search);
                $q->whereHas('siswa', function (Builder $sq) use ($s) {
                    $sq->where('nama_lengkap', 'like', '%'.$s.'%')
                        ->orWhere('nisn', 'like', '%'.$s.'%')
                        ->orWhere('nis', 'like', '%'.$s.'%');
                });
            })
            ->when($this->filterPerhatian, function (Builder $q) {
                $ambang = RaporThreshold::ambang();
                $q->whereHas('nilai', fn (Builder $nq) => $nq->where('nilai', '<', $ambang));
            });
    }

    public function render(RaporAnalyticsService $analytics): View
    {
        abort_unless(auth()->user()?->can('rapor.view'), 403);

        $ambang = RaporThreshold::ambang();
        $semuaRapor = (clone $this->rekapQuery())->get();
        $stats = $analytics->ringkasan($semuaRapor, $ambang);
        $records = $this->rekapQuery()
            ->orderByDesc('tahun_ajaran_id')
            ->orderByRaw("CASE WHEN semester = 'Genap' THEN 2 ELSE 1 END DESC")
            ->orderBy('tingkat')
            ->orderBy('id')
            ->paginate(25);

        $tahunAjarans = $this->tahunAjarans();
        $kelasOptions = $this->kelasOptions();
        $arsip = $this->arsipQuery()
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('kelas_id')
            ->orderBy('nama_file_asli')
            ->get();
        $arsipTarget = $this->deleteTarget
            ? $arsip->firstWhere('uuid', $this->deleteTarget)
            : null;

        $inboxPending = collect();
        $inboxRiwayat = collect();
        $inboxAktif = null;
        $inboxTerakhir = null;
        $pdfStagingCounts = collect();
        $inboxPdfStagingCount = 0;

        if (auth()->user()?->can('rapor.import')) {
            $kolomRingan = [
                'id', 'uuid', 'semester_id', 'tahun_ajaran_erapor', 'semester_label_erapor',
                'tahun_ajaran_id', 'semester', 'jumlah_siswa', 'status', 'client_id',
                'diterima_pada', 'diproses_oleh', 'diproses_pada', 'catatan', 'hasil',
            ];
            $inboxPending = ErapInbox::query()
                ->where('status', ErapInbox::STATUS_PENDING)
                ->orderByDesc('diterima_pada')
                ->get($kolomRingan);
            $inboxRiwayat = ErapInbox::query()
                ->with('pemroses:id,name')
                ->where('status', '!=', ErapInbox::STATUS_PENDING)
                ->orderByDesc('diproses_pada')
                ->limit(5)
                ->get($kolomRingan);
            $inboxTerakhir = ErapInbox::query()
                ->orderByDesc('diterima_pada')
                ->first($kolomRingan);
            if ($this->eraporInboxAktif) {
                $inboxAktif = ErapInbox::query()
                    ->where('uuid', $this->eraporInboxAktif)
                    ->first($kolomRingan);
            }

            $uuidPending = $inboxPending->pluck('uuid')->filter()->all();
            if ($uuidPending !== []) {
                $pdfStagingCounts = ErapPdfStaging::query()
                    ->whereIn('inbox_uuid', $uuidPending)
                    ->selectRaw('inbox_uuid, count(*) as total')
                    ->groupBy('inbox_uuid')
                    ->pluck('total', 'inbox_uuid');
            }
            if ($inboxAktif) {
                $inboxPdfStagingCount = (int) ($pdfStagingCounts[$inboxAktif->uuid] ?? 0);
            }
        }

        return view('livewire.akademik.rapor-index', [
            'inboxPending' => $inboxPending,
            'inboxRiwayat' => $inboxRiwayat,
            'inboxAktif' => $inboxAktif,
            'inboxTerakhir' => $inboxTerakhir,
            'pdfStagingCounts' => $pdfStagingCounts,
            'inboxPdfStagingCount' => $inboxPdfStagingCount,
            'jumlahPdfErapSiap' => $this->jumlahPdfErapSiap(),
            'eraporTujuanTahunAjaran' => collect($tahunAjarans)->firstWhere('id', $this->eraporTahunAjaranId),
            'pushEndpoint' => url('/api/erapor/ingest'),
            'records' => $records,
            'stats' => $stats,
            'ambang' => $ambang,
            'tahunAjarans' => $tahunAjarans,
            'kelasOptions' => $kelasOptions,
            'analytics' => $analytics,
            'arsip' => $arsip,
            'arsipTarget' => $arsipTarget,
            'jumlahSiap' => $this->jumlahSiapSimpan(),
            'jumlahMenimpa' => $this->jumlahAkanMenimpa(),
            'jumlahSiapErap' => $this->jumlahSiapErap(),
            'jumlahMenimpaErap' => $this->jumlahAkanMenimpaErap(),
            'distribusi' => $analytics->distribusi($semuaRapor),
            'perMapel' => $analytics->rataRataPerMapel($semuaRapor, $ambang),
            'trenSemester' => $analytics->trenSemester($semuaRapor),
            'ringkasanKelas' => $analytics->ringkasanKelas($semuaRapor, $ambang),
            'siswaPerhatian' => $analytics->siswaPerluPerhatian($semuaRapor, $ambang, 20),
        ])->layout('layouts.app');
    }
}
