<?php

declare(strict_types=1);

namespace App\Livewire\Referensi;

use App\Models\TahunAjaran;
use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Akademik extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $deleteId = null;

    public string $deletingLabel = '';

    public array $form = [
        'tahun_ajaran' => '',
        'semester_aktif' => '',
        'aktif' => false,
        'tanggal_mulai' => '',
        'tanggal_selesai' => '',
        'keterangan' => '',
    ];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);
        $this->resetForm();
    }

    protected function rules(): array
    {
        return [
            'form.tahun_ajaran' => [
                'required', 
                'string', 
                'max:10', 
                'regex:/^\d{4}\/\d{4}$/', 
                Rule::unique('tahun_ajaran', 'tahun_ajaran')->ignore($this->editingId)
            ],
            'form.semester_aktif' => ['nullable', 'string', 'in:Ganjil,Genap'],
            'form.aktif' => ['nullable', 'boolean'],
            'form.tanggal_mulai' => ['nullable', 'date'],
            'form.tanggal_selesai' => ['nullable', 'date', 'after_or_equal:form.tanggal_mulai'],
            'form.keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function render(): View
    {
        $tahunAjaran = TahunAjaran::query()->orderByDesc('tahun_ajaran')->get();

        return view('livewire.referensi.akademik', [
            'tahunAjaran' => $tahunAjaran,
        ])->layout('layouts.app');
    }

    public function bukaForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $record = TahunAjaran::query()->find($id);
        $this->resetForm();

        $this->editingId = $id;
        $this->form['tahun_ajaran'] = (string) $record->tahun_ajaran;
        $this->form['semester_aktif'] = (string) ($record->semester_aktif ?? '');
        $this->form['aktif'] = (bool) $record->aktif;
        $this->form['tanggal_mulai'] = $record->tanggal_mulai ? $record->tanggal_mulai->toDateString() : '';
        $this->form['tanggal_selesai'] = $record->tanggal_selesai ? $record->tanggal_selesai->toDateString() : '';
        $this->form['keterangan'] = (string) ($record->keterangan ?? '');
        $this->showForm = true;
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);
        $this->validate();

        $data = [
            'tahun_ajaran' => (string) $this->form['tahun_ajaran'],
            'semester_aktif' => $this->form['semester_aktif'] ?: null,
            'aktif' => (bool) $this->form['aktif'],
            'tanggal_mulai' => $this->form['tanggal_mulai'] ?: null,
            'tanggal_selesai' => $this->form['tanggal_selesai'] ?: null,
            'keterangan' => $this->form['keterangan'] ?: null,
        ];

        if ($this->editingId) {
            $tahunAjaran = TahunAjaran::query()->findOrFail($this->editingId);
            $tahunAjaran->update($data);
            AuditLogger::record('tahun_ajaran.update', auth()->user(), [], $data);
            Flux::toast(text: 'Tahun ajaran berhasil diperbarui.', variant: 'success', position: 'bottom-end');
        } else {
            $tahunAjaran = TahunAjaran::create($data);
            AuditLogger::record('tahun_ajaran.create', auth()->user(), [], $data);
            Flux::toast(text: 'Tahun ajaran berhasil disimpan.', variant: 'success', position: 'bottom-end');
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
            'tahun_ajaran' => '',
            'semester_aktif' => '',
            'aktif' => false,
            'tanggal_mulai' => '',
            'tanggal_selesai' => '',
            'keterangan' => '',
        ];
        $this->resetValidation();
    }

    public function setAktif(int $id, bool $aktif): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);
        if ($aktif) {
            // Set satu tahun ajaran aktif, non-aktifkan yang lain.
            DB::table('tahun_ajaran')->whereNotNull('id')->update(['aktif' => false]);
        }
        TahunAjaran::query()->where('id', $id)->update(['aktif' => $aktif]);
        AuditLogger::record($aktif ? 'tahun_ajaran.activate' : 'tahun_ajaran.deactivate', auth()->user(), [], ['tahun_ajaran_id' => $id]);
        Flux::toast(text: $aktif ? 'Tahun ajaran berhasil diaktifkan.' : 'Tahun ajaran berhasil dinonaktifkan.', variant: 'success', position: 'bottom-end');
    }

    public function delete(int $id): void
    {
        $this->deleteId = $id;
        $this->deletingLabel = (string) (TahunAjaran::query()->find($id)?->tahun_ajaran ?? '');
        $this->modal('delete-tahun-ajaran')->show();
    }

    public function deleteConfirmed(): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);
        $id = $this->deleteId;
        $this->modal('delete-tahun-ajaran')->close();

        if (! $id) {
            return;
        }

        $tahunAjaran = TahunAjaran::query()->find($id);
        if (! $tahunAjaran) {
            Flux::toast(text: 'Tahun ajaran tidak ditemukan.', variant: 'error', position: 'top-center');
            return;
        }

        if ($tahunAjaran->pengukuranPeriodik()->exists()) {
            Flux::toast(text: 'Tahun ajaran tidak dapat dihapus karena masih memiliki riwayat kesehatan.', variant: 'error', position: 'top-center');
            return;
        }

        $tahunAjaran->delete();
        AuditLogger::record('tahun_ajaran.delete', auth()->user(), [], ['tahun_ajaran_id' => $id]);
        $this->deleteId = null;
        $this->deletingLabel = '';
        Flux::toast(text: 'Tahun ajaran berhasil dihapus.', variant: 'success', position: 'bottom-end');
    }
}
