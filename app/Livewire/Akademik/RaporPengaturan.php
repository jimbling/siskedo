<?php

declare(strict_types=1);

namespace App\Livewire\Akademik;

use App\Models\AuditLog;
use App\Models\MataPelajaran;
use App\Services\AuditLogger;
use App\Services\Rapor\RaporThreshold;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pengaturan Analisa Hasil Belajar')]
class RaporPengaturan extends Component
{
    public string $ambang = '75';

    // Form mapel
    public ?int $editingId = null;
    public string $kode = '';
    public string $nama = '';
    public string $alias = '';
    public int|string $urutan = 10;
    public bool $isAktif = true;
    public ?int $hapusId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        $this->ambang = (string) RaporThreshold::ambang();
    }

    public function simpanAmbang(): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $this->validate([
            'ambang' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'ambang.required' => 'Ambang perlu diisi.',
            'ambang.numeric' => 'Ambang harus berupa angka.',
            'ambang.min' => 'Ambang minimal 0.',
            'ambang.max' => 'Ambang maksimal 100.',
        ]);

        $lama = RaporThreshold::ambang();
        $baru = round((float) $this->ambang, 2);
        RaporThreshold::simpan($baru);
        $this->ambang = (string) $baru;

        AuditLogger::record('rapor.settings.threshold', null, ['ambang' => $lama], ['ambang' => $baru]);
        Flux::toast(text: 'Ambang "perlu perhatian" disimpan.', variant: 'success', position: 'bottom-end');
    }

    public function mulaiTambah(): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        $this->resetValidation();
        $this->editingId = null;
        $this->kode = '';
        $this->nama = '';
        $this->alias = '';
        $this->urutan = 10;
        $this->isAktif = true;
    }

    public function mulaiEdit(int $id): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        $mapel = MataPelajaran::query()->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $mapel->id;
        $this->kode = $mapel->kode;
        $this->nama = $mapel->nama;
        $this->alias = (string) ($mapel->alias ?? '');
        $this->urutan = (int) $mapel->urutan;
        $this->isAktif = (bool) $mapel->is_active;
    }

    public function batalMapel(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->kode = '';
        $this->nama = '';
        $this->alias = '';
        $this->urutan = 10;
        $this->isAktif = true;
    }

    public function simpanMapel(): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        $this->kode = mb_strtoupper(trim($this->kode));
        $this->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:mata_pelajaran,kode'.($this->editingId ? ','.$this->editingId : '')],
            'nama' => ['required', 'string', 'max:255'],
            'alias' => ['nullable', 'string', 'max:1000'],
            'urutan' => ['required', 'integer', 'min:0', 'max:9999'],
            'isAktif' => ['boolean'],
        ], [
            'kode.required' => 'Kode mapel wajib diisi.',
            'kode.unique' => 'Kode mapel sudah digunakan.',
            'nama.required' => 'Nama mapel wajib diisi.',
        ]);

        $payload = [
            'kode' => mb_strtoupper(trim($this->kode)),
            'nama' => trim($this->nama),
            'alias' => trim($this->alias) !== '' ? trim($this->alias) : null,
            'urutan' => (int) $this->urutan,
            'is_active' => $this->isAktif,
        ];

        if ($this->editingId) {
            $mapel = MataPelajaran::query()->findOrFail($this->editingId);
            $old = $mapel->only(['kode', 'nama', 'alias', 'urutan', 'is_active']);
            $mapel->update($payload);
            AuditLogger::record('rapor.mapel.update', $mapel, $old, $mapel->only(['kode', 'nama', 'alias', 'urutan', 'is_active']));
            Flux::toast(text: 'Mata pelajaran diperbarui.', variant: 'success', position: 'bottom-end');
        } else {
            $mapel = MataPelajaran::query()->create($payload);
            AuditLogger::record('rapor.mapel.create', $mapel, [], $mapel->only(['kode', 'nama', 'alias', 'urutan', 'is_active']));
            Flux::toast(text: 'Mata pelajaran ditambahkan.', variant: 'success', position: 'bottom-end');
        }

        $this->batalMapel();
    }

    public function bukaHapus(int $id): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        $mapel = MataPelajaran::query()->findOrFail($id);
        if ($mapel->nilai()->exists()) {
            Flux::toast(text: 'Mapel sudah memiliki nilai rapor dan tidak dapat dihapus. Nonaktifkan saja.', variant: 'warning', position: 'bottom-end');
            return;
        }
        $this->hapusId = $id;
        $this->modal('hapus-mapel')->show();
    }

    public function tutupHapus(): void
    {
        $this->hapusId = null;
        $this->modal('hapus-mapel')->close();
    }

    public function hapusMapel(): void
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);
        if (! $this->hapusId) {
            return;
        }
        $mapel = MataPelajaran::query()->find($this->hapusId);
        if ($mapel) {
            if ($mapel->nilai()->exists()) {
                $this->tutupHapus();
                Flux::toast(text: 'Mapel sudah memiliki nilai rapor dan tidak dapat dihapus.', variant: 'warning', position: 'bottom-end');
                return;
            }
            $old = $mapel->only(['kode', 'nama', 'alias']);
            $mapel->delete();
            AuditLogger::record('rapor.mapel.delete', null, $old, []);
        }
        $this->tutupHapus();
        Flux::toast(text: 'Mata pelajaran dihapus.', variant: 'success', position: 'bottom-end');
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->can('rapor.manage'), 403);

        return view('livewire.akademik.rapor-pengaturan', [
            'mapels' => MataPelajaran::query()->withCount('nilai')->orderBy('urutan')->orderBy('nama')->get(),
            'ambangAktif' => RaporThreshold::ambang(),
            'auditLogs' => AuditLog::query()
                ->whereIn('event', ['rapor.settings.threshold', 'rapor.mapel.create', 'rapor.mapel.update', 'rapor.mapel.delete'])
                ->with('user')
                ->orderByDesc('id')
                ->limit(20)
                ->get(),
        ])->layout('layouts.app');
    }
}
