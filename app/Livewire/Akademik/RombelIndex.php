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
    }

    public function updatedKelasId(): void
    {
        $this->assignments = [];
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
        // Jika source & target TA sama, abaikan (jika ingin tetep massal buka konfirmasi)
        $this->assignments[$siswaId] = $aksi;
        $this->message = "Siswa {$siswaId} dipindahkan ke aksi {$aksi}.";
        $this->messageType = 'success';
    }

    public function hapusKeTarget(int $siswaId): void
    {
        unset($this->assignments[$siswaId]);
        $this->message = "Menghapus assign siswa {$siswaId}.";
        $this->messageType = 'info';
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
            $this->messageType = 'success';
        } catch (\Throwable $e) {
            $this->message = $e->getMessage();
            $this->messageType = 'error';
        }
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.akademik.rombel-index', [
            'tahunAjarans' => $this->tahunAjarans(),
            'kelasOptions' => $this->kelasOptions(),
            'siswaDiRombel' => $this->siswaDiRombel(),
            'belumDitempatkan' => $this->belumDitempatkan(),
        ]);
    }
}