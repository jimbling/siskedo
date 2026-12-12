<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\RombelService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Manajemen Rombel')]
class RombelIndex extends Component
{
    public ?int $tahunAjaranId = null;
    public ?int $kelasId = null;

    /** @var array<int, int> siswa_id yang dipilih di panel kiri (belum ditempatkan) */
    public array $selectedUnassigned = [];
    /** @var array<int, int> siswa_id yang dipilih di panel kanan (sudah di rombel) */
    public array $selectedAssigned = [];

    public string $message = '';
    public string $messageType = 'success';

    public string $cariBelum = '';
    public string $cariRombel = '';

    public ?string $pendingKeluarkanAction = null;
    public string $konfirmasiJudul = '';
    public string $konfirmasiPesan = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);

        $svc = app(RombelService::class);
        $this->tahunAjaranId = $svc->resolveTahunAjaranAktif()?->id;
    }

    public function updatedTahunAjaranId(): void
    {
        $this->kelasId = null;
        $this->selectedAssigned = [];
        $this->selectedUnassigned = [];
    }

    public function updatedKelasId(): void
    {
        $this->selectedAssigned = [];
    }

    /** @return Collection<int, TahunAjaran> */
    public function tahunAjarans(): Collection
    {
        return app(RombelService::class)->tahunAjaranOptions();
    }

    /** @return Collection<int, Kelas> */
    public function kelasOptions(): Collection
    {
        return app(RombelService::class)->kelasAktif();
    }

    /** @return Collection<int, Siswa> */
    public function siswaDiRombel(): Collection
    {
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            return collect();
        }
        return app(RombelService::class)->siswaDiRombel($this->tahunAjaranId, $this->kelasId);
    }

    /** @return Collection<int, Siswa> (dipengaruhi filter cari) */
    public function tampilSiswaDiRombel(): Collection
    {
        $q = mb_strtolower(trim($this->cariRombel));
        if ($q === '') {
            return $this->siswaDiRombel();
        }
        return $this->siswaDiRombel()->filter(function ($s) use ($q): bool {
            $nama = mb_strtolower((string) ($s->nama_lengkap ?? ''));
            $nisn = (string) ($s->nisn ?? '');
            return str_contains($nama, $q) || str_contains($nisn, $q);
        });
    }

    /** @return Collection<int, Siswa> */
    public function belumDitempatkan(): Collection
    {
        if (! $this->tahunAjaranId) {
            return collect();
        }
        return app(RombelService::class)->siswaBelumDitempatkan($this->tahunAjaranId);
    }

    /** @return Collection<int, Siswa> (dipengaruhi filter cari) */
    public function tampilBelumDitempatkan(): Collection
    {
        $q = mb_strtolower(trim($this->cariBelum));
        if ($q === '') {
            return $this->belumDitempatkan();
        }
        return $this->belumDitempatkan()->filter(function ($s) use ($q): bool {
            $nama = mb_strtolower((string) ($s->nama_lengkap ?? ''));
            $nisn = (string) ($s->nisn ?? '');
            return str_contains($nama, $q) || str_contains($nisn, $q);
        });
    }

    /** Toggle pilih/batalkan pilih satu siswa di panel kiri */
    public function toggleUnassigned(int $id): void
    {
        $id = (int) $id;
        if (in_array($id, $this->selectedUnassigned, true)) {
            $this->selectedUnassigned = array_values(array_filter($this->selectedUnassigned, fn ($v) => (int) $v !== $id));
        } else {
            $this->selectedUnassigned[] = $id;
        }
    }

    /** Toggle pilih/batalkan pilih satu siswa di panel kanan */
    public function toggleAssigned(int $id): void
    {
        $id = (int) $id;
        if (in_array($id, $this->selectedAssigned, true)) {
            $this->selectedAssigned = array_values(array_filter($this->selectedAssigned, fn ($v) => (int) $v !== $id));
        } else {
            $this->selectedAssigned[] = $id;
        }
    }

    /** Pilih semua di panel kiri (yang tampil setelah filter) */
    public function pilihSemuaBelumDitempatkan(): void
    {
        $this->selectedUnassigned = $this->tampilBelumDitempatkan()->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /** Bersihkan pilihan di panel kiri */
    public function bersihkanPilihanBelumDitempatkan(): void
    {
        $this->selectedUnassigned = [];
    }

    /** Pilih semua di panel kanan (yang tampil setelah filter) */
    public function pilihSemuaDiRombel(): void
    {
        $this->selectedAssigned = $this->tampilSiswaDiRombel()->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /** Bersihkan pilihan di panel kanan */
    public function bersihkanPilihanDiRombel(): void
    {
        $this->selectedAssigned = [];
    }

    public function tempatkanTerpilih(): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            $this->message = 'Pilih tahun ajaran dan kelas tujuan terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        $ids = $this->normalizedIds($this->selectedUnassigned);
        if (empty($ids)) {
            $this->message = 'Pilih setidaknya satu siswa yang belum ditempatkan.';
            $this->messageType = 'warning';
            return;
        }
        try {
            $r = app(RombelService::class)->tempatkanMassal((int) $this->tahunAjaranId, (int) $this->kelasId, $ids);
            $this->message = "Penempatan selesai: {$r['processed']} ditempatkan, {$r['skipped']} dilewati.";
            $this->messageType = $this->resultType($r['processed']);
            $this->selectedUnassigned = [];
        } catch (\Throwable $e) {
            $this->message = $e->getMessage();
            $this->messageType = 'error';
        }
    }

    public function tempatkanSemua(): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            $this->message = 'Pilih tahun ajaran dan kelas tujuan terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        $ids = $this->belumDitempatkan()->pluck('id')->toArray();
        if (empty($ids)) {
            $this->message = 'Semua siswa aktif sudah ditempatkan di tahun ajaran ini.';
            $this->messageType = 'info';
            return;
        }
        try {
            $r = app(RombelService::class)->tempatkanMassal((int) $this->tahunAjaranId, (int) $this->kelasId, $ids);
            $this->message = "Tempatkan selesai: {$r['processed']} ditempatkan, {$r['skipped']} dilewati.";
            $this->messageType = $this->resultType($r['processed']);
            $this->selectedUnassigned = [];
        } catch (\Throwable $e) {
            $this->message = $e->getMessage();
            $this->messageType = 'error';
        }
    }

    public function konfirmasiKeluarkanTerpilih(): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            $this->message = 'Pilih tahun ajaran dan kelas sumber terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        $ids = $this->normalizedIds($this->selectedAssigned);
        if (empty($ids)) {
            $this->message = 'Pilih setidaknya satu siswa di rombel untuk dikeluarkan.';
            $this->messageType = 'warning';
            return;
        }

        $this->pendingKeluarkanAction = 'terpilih';
        $this->konfirmasiJudul = 'Keluarkan Siswa Terpilih';
        $this->konfirmasiPesan = 'Keluarkan ' . count($ids) . ' siswa terpilih dari rombel ini? Siswa akan kembali ke daftar "Belum Ditempatkan" dan bisa dipetakan ulang.';
        $this->modal('konfirmasi-keluarkan-rombel')->show();
    }

    public function konfirmasiKeluarkanSemua(): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            $this->message = 'Pilih tahun ajaran dan kelas sumber terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        $ids = $this->siswaDiRombel()->pluck('id')->toArray();
        if (empty($ids)) {
            $this->message = 'Tidak ada siswa di rombel ini.';
            $this->messageType = 'info';
            return;
        }

        $this->pendingKeluarkanAction = 'semua';
        $this->konfirmasiJudul = 'Keluarkan Semua Siswa';
        $this->konfirmasiPesan = 'Keluarkan SEMUA (' . count($ids) . ') siswa dari rombel kelas ini? Siswa akan kembali ke daftar "Belum Ditempatkan" dan bisa dipetakan ulang.';
        $this->modal('konfirmasi-keluarkan-rombel')->show();
    }

    public function jalankanKeluarkan(): void
    {
        $action = $this->pendingKeluarkanAction;
        $this->modal('konfirmasi-keluarkan-rombel')->close();
        $this->pendingKeluarkanAction = null;

        if ($action === 'terpilih') {
            $this->keluarkanTerpilih();
        } elseif ($action === 'semua') {
            $this->keluarkanSemuaDiKelas();
        }
    }

    public function keluarkanTerpilih(): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            $this->message = 'Pilih tahun ajaran dan kelas sumber terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        $ids = $this->normalizedIds($this->selectedAssigned);
        if (empty($ids)) {
            $this->message = 'Pilih setidaknya satu siswa di rombel untuk dikeluarkan.';
            $this->messageType = 'warning';
            return;
        }
        try {
            $r = app(RombelService::class)->keluarkanMassal((int) $this->tahunAjaranId, $ids, (int) $this->kelasId);
            $this->message = "Keluarkan selesai: {$r['processed']} dikeluarkan, {$r['skipped']} dilewati.";
            $this->messageType = $this->resultType($r['processed']);
            $this->selectedAssigned = [];
        } catch (\Throwable $e) {
            $this->message = $e->getMessage();
            $this->messageType = 'error';
        }
    }

    public function keluarkanSemuaDiKelas(): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            $this->message = 'Pilih tahun ajaran dan kelas sumber terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        $ids = $this->siswaDiRombel()->pluck('id')->toArray();
        if (empty($ids)) {
            $this->message = 'Tidak ada siswa di rombel ini.';
            $this->messageType = 'info';
            return;
        }
        try {
            $r = app(RombelService::class)->keluarkanMassal((int) $this->tahunAjaranId, $ids, (int) $this->kelasId);
            $this->message = "Keluarkan semua selesai: {$r['processed']} dikeluarkan, {$r['skipped']} dilewati.";
            $this->messageType = $this->resultType($r['processed']);
            $this->selectedAssigned = [];
        } catch (\Throwable $e) {
            $this->message = $e->getMessage();
            $this->messageType = 'error';
        }
    }

    /** @param array<int, mixed> $ids @return array<int, int> */
    private function normalizedIds(array $ids): array
    {
        return collect($ids)
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function resultType(int $processed): string
    {
        return $processed > 0 ? 'success' : 'info';
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.akademik.rombel-index', [
            'tahunAjarans' => $this->tahunAjarans(),
            'kelasOptions' => $this->kelasOptions(),
            'siswaDiRombel' => $this->tampilSiswaDiRombel(),
            'belumDitempatkan' => $this->tampilBelumDitempatkan(),
            'belumDitempatkanTotal' => $this->tampilBelumDitempatkan()->count(),
            'siswaDiRombelTotal' => $this->siswaDiRombel()->count(),
        ])->layout('layouts.app');
    }
}
