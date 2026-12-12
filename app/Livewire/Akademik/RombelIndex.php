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
    public ?int $tahunAjaranTujuanId = null;

    /** @var array<int, string> siswa_id => aksi ('naik'|'tinggal'|'lulus'|'pindah'|'keluar') */
    public array $assignments = [];

    /** @var array<int, int> siswa_id yang dipilih (checkbox) untuk bulk action */
    public array $selectedUnassigned = [];
    /** @var array<int, int> siswa_id yang dipilih (checkbox) di rombel sumber */
    public array $selectedAssigned = [];

    public bool $showConfirm = false;
    /** @var array{processed:int,skipped:int,errors:array<int,string>} */
    public array $result = ['processed' => 0, 'skipped' => 0, 'errors' => []];

    public string $message = '';
    public string $messageType = 'success';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);

        $svc = app(RombelService::class);
        $this->tahunAjaranId = $svc->resolveTahunAjaranAktif()?->id;
        $this->tahunAjaranTujuanId = $this->tahunAjaranId;
    }

    public function updatedTahunAjaranId(): void
    {
        $this->kelasId = null;
        $this->assignments = [];
        $this->selectedAssigned = [];
        $this->selectedUnassigned = [];
    }

    public function updatedKelasId(): void
    {
        $this->assignments = [];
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
        $svc = app(RombelService::class);
        return $svc->siswaDiRombel($this->tahunAjaranId, $this->kelasId);
    }

    /** @return Collection<int, Siswa> */
    public function belumDitempatkan(): Collection
    {
        if (! $this->tahunAjaranId) return collect();
        return app(RombelService::class)->siswaBelumDitempatkan($this->tahunAjaranId);
    }

    public function tambahKeTarget(int $siswaId, string $aksi): void
    {
        if (! in_array($aksi, ['naik','tinggal','lulus','pindah','keluar'], true)) {
            return;
        }
        $this->assignments[$siswaId] = $aksi;
    }

    public function hapusKeTarget(int $siswaId): void
    {
        unset($this->assignments[$siswaId]);
    }

    /** Tandai siswa (dari panel rombel) dengan aksi tertentu. */
    public function tandaiTerpilih(string $aksi, array $ids = []): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (! in_array($aksi, ['naik', 'tinggal', 'lulus', 'pindah', 'keluar'], true)) {
            return;
        }
        $ids = $this->normalizedIds(!empty($ids) ? $ids : $this->selectedAssigned);
        if (empty($ids)) {
            $this->message = 'Pilih siswa di panel "Siswa di Rombel" terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        foreach ($ids as $id) {
            $this->assignments[$id] = $aksi;
        }
    }

    public function bukaKonfirmasi(): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (empty($this->assignments)) {
            $this->message = 'Pilih setidaknya satu siswa dan aksi terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        if ($this->tahunAjaranTujuanId === $this->tahunAjaranId) {
            $this->message = 'Tahun ajaran tujuan harus berbeda dari tahun ajaran sumber.';
            $this->messageType = 'warning';
            return;
        }
        $this->showConfirm = true;
    }

    public function simpanMassal(): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);

        $svc = app(RombelService::class);
        $payload = array_map(function (int $siswaId, string $aksi): array {
            return ['siswa_id' => $siswaId, 'aksi' => $aksi];
        }, array_keys($this->assignments), $this->assignments);

        try {
            $this->result = $svc->prosesMassal(
                (int) $this->tahunAjaranId,
                (int) $this->kelasId,
                (int) $this->tahunAjaranTujuanId,
                $payload
            );
            $this->message = "Selesai: {$this->result['processed']} berhasil, {$this->result['skipped']} dilewati.";
            $this->messageType = $this->result['processed'] > 0 ? 'success' : 'info';
            $this->assignments = [];
            $this->showConfirm = false;
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->message = $e->validator->getMessageBag()->first() ?? 'Validasi gagal.';
            $this->messageType = 'error';
        } catch (\Throwable $e) {
            $this->message = $e->getMessage();
            $this->messageType = 'error';
        }
    }

    public function tempatkanTerpilih(array $ids = []): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            $this->message = 'Pilih tahun ajaran dan kelas tujuan terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        $ids = $this->normalizedIds(!empty($ids) ? $ids : $this->selectedUnassigned);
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
            $this->message = 'Pilih tahun ajaran dan kelas terlebih dahulu.';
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

    /** Keluarkan satu siswa dari rombel (per baris). */
    public function keluarkanIndividu(int $siswaId): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            $this->message = 'Pilih tahun ajaran dan kelas sumber terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        try {
            $r = app(RombelService::class)->keluarkanMassal((int) $this->tahunAjaranId, [(int) $siswaId], (int) $this->kelasId);
            $this->message = "{$r['processed']} siswa dikeluarkan dari rombel.";
            $this->messageType = $this->resultType($r['processed']);
            $this->assignments = array_diff_key($this->assignments, [(int) $siswaId => '']);
        } catch (\Throwable $e) {
            $this->message = $e->getMessage();
            $this->messageType = 'error';
        }
    }

    public function keluarkanTerpilih(array $ids = []): void
    {
        abort_unless(auth()->user()->can('rombel.manage'), 403);
        if (! $this->tahunAjaranId || ! $this->kelasId) {
            $this->message = 'Pilih tahun ajaran dan kelas sumber terlebih dahulu.';
            $this->messageType = 'warning';
            return;
        }
        $ids = $this->normalizedIds(!empty($ids) ? $ids : $this->selectedAssigned);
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
            $this->assignments = array_diff_key($this->assignments, array_flip($ids));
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
            $this->assignments = [];
        } catch (\Throwable $e) {
            $this->message = $e->getMessage();
            $this->messageType = 'error';
        }
    }

    public function pilihSemuaBelumDitempatkan(): void
    {
        $this->selectedUnassigned = $this->belumDitempatkan()->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    public function bersihkanPilihanBelumDitempatkan(): void
    {
        $this->selectedUnassigned = [];
    }

    public function pilihSemuaDiRombel(): void
    {
        $this->selectedAssigned = $this->siswaDiRombel()->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    public function bersihkanPilihanDiRombel(): void
    {
        $this->selectedAssigned = [];
    }

    /** @param array<int, mixed> $ids
     *  @return array<int, int>
     */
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
            'siswaDiRombel' => $this->siswaDiRombel(),
            'belumDitempatkan' => $this->belumDitempatkan(),
        ])->layout('layouts.app');
    }
}