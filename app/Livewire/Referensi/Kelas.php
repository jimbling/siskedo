<?php

declare(strict_types=1);

namespace App\Livewire\Referensi;

use App\Models\Kelas as KelasModel;
use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Component;

class Kelas extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $deleteId = null;

    public string $deletingLabel = '';

    public array $form = [
        'tingkat' => '',
        'nama' => '',
        'kode' => '',
        'urutan' => '',
        'is_active' => true,
    ];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);
        $this->resetForm();
    }

    protected function rules(): array
    {
        return [
            'form.tingkat' => ['required', 'integer', 'min:1', 'max:12'],
            'form.nama' => ['required', 'string', 'max:50'],
            'form.kode' => ['nullable', 'string', 'max:20'],
            'form.urutan' => ['nullable', 'integer', 'min:0', 'max:255'],
            'form.is_active' => ['nullable', 'boolean'],
        ];
    }

    public function render(): View
    {
        $kelas = KelasModel::query()
            ->orderBy('urutan')
            ->orderBy('tingkat')
            ->orderBy('kode')
            ->orderBy('nama')
            ->get();

        return view('livewire.referensi.kelas', [
            'kelasList' => $kelas,
        ])->layout('layouts.app');
    }

    public function bukaForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $record = KelasModel::query()->findOrFail($id);
        $this->resetForm();

        $this->editingId = $id;
        $this->form['tingkat'] = (string) $record->tingkat;
        $this->form['nama'] = (string) $record->nama;
        $this->form['kode'] = (string) ($record->kode ?? '');
        $this->form['urutan'] = (string) $record->urutan;
        $this->form['is_active'] = (bool) $record->is_active;
        $this->showForm = true;
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);
        $this->validate();

        $kode = trim((string) $this->form['kode']);
        $kode = $kode === '' ? null : $kode;
        $tingkat = (int) $this->form['tingkat'];
        $nama = trim((string) $this->form['nama']);
        $urutan = $this->form['urutan'] === '' || $this->form['urutan'] === null ? 0 : (int) $this->form['urutan'];

        // Unik per (tingkat, kode) - perlakukan null/kosong sama.
        $duplikat = KelasModel::query()
            ->where('tingkat', $tingkat)
            ->where(function ($q) use ($kode) {
                if ($kode === null) {
                    $q->whereNull('kode')->orWhere('kode', '');
                } else {
                    $q->where('kode', $kode);
                }
            })
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->exists();

        if ($duplikat) {
            $this->addError('form.kode', 'Kombinasi tingkat dan kode kelas ini sudah ada.');
            return;
        }

        $data = [
            'tingkat' => $tingkat,
            'nama' => $nama,
            'kode' => $kode,
            'urutan' => $urutan,
            'is_active' => (bool) $this->form['is_active'],
        ];

        if ($this->editingId) {
            $kelas = KelasModel::query()->findOrFail($this->editingId);
            $kelas->update($data);
            AuditLogger::record('kelas.update', auth()->user(), [], ['kelas_id' => $kelas->id] + $data);
            Flux::toast(text: 'Kelas berhasil diperbarui.', variant: 'success', position: 'bottom-end');
        } else {
            $data['uuid'] = (string) Str::uuid();
            $kelas = KelasModel::query()->create($data);
            AuditLogger::record('kelas.create', auth()->user(), [], ['kelas_id' => $kelas->id] + $data);
            Flux::toast(text: 'Kelas berhasil disimpan.', variant: 'success', position: 'bottom-end');
        }

        $this->tutupForm();
    }

    public function tutupForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'tingkat' => '',
            'nama' => '',
            'kode' => '',
            'urutan' => '',
            'is_active' => true,
        ];
        $this->resetValidation();
    }

    public function toggleAktif(int $id): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);
        $kelas = KelasModel::query()->findOrFail($id);
        $kelas->update(['is_active' => ! $kelas->is_active]);
        AuditLogger::record($kelas->is_active ? 'kelas.activate' : 'kelas.deactivate', auth()->user(), [], ['kelas_id' => $id]);
        Flux::toast(text: $kelas->is_active ? 'Kelas diaktifkan.' : 'Kelas dinonaktifkan.', variant: 'success', position: 'bottom-end');
    }

    public function delete(int $id): void
    {
        $kelas = KelasModel::query()->find($id);
        $this->deleteId = $id;
        $this->deletingLabel = $kelas ? $kelas->labelLengkap() : '';
        $this->modal('delete-kelas')->show();
    }

    public function deleteConfirmed(): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);
        $id = $this->deleteId;
        $this->modal('delete-kelas')->close();

        if (! $id) {
            return;
        }

        $kelas = KelasModel::query()->find($id);
        if (! $kelas) {
            Flux::toast(text: 'Kelas tidak ditemukan.', variant: 'error', position: 'top-center');
            return;
        }

        if ($kelas->siswaRombel()->exists()) {
            Flux::toast(text: 'Kelas tidak dapat dihapus karena sudah dipakai di rombel siswa.', variant: 'error', position: 'top-center');
            return;
        }

        // Cek referensi di bantuan (kolom kelas_id pada siswa_program_bantuan).
        if (\Illuminate\Support\Facades\DB::table('siswa_program_bantuan')->where('kelas_id', $id)->exists()) {
            Flux::toast(text: 'Kelas tidak dapat dihapus karena sudah dipakai di data bantuan.', variant: 'error', position: 'top-center');
            return;
        }

        $label = $kelas->labelLengkap();
        $kelas->delete();
        AuditLogger::record('kelas.delete', auth()->user(), [], ['kelas_id' => $id, 'label' => $label]);
        $this->deleteId = null;
        $this->deletingLabel = '';
        Flux::toast(text: 'Kelas berhasil dihapus.', variant: 'success', position: 'bottom-end');
    }
}
