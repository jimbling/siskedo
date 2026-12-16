<?php

declare(strict_types=1);

namespace App\Livewire\Referensi;

use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ReferensiTable extends Component
{
    public string $table = '';
    public string $title = '';
    public bool $showForm = false;
    public ?int $editingId = null;

    public array $form = [
        'kode' => '',
        'label' => '',
        'alias' => '',
        'keterangan' => '',
        'sort' => 0,
        'is_active' => true,
    ];

    /**
     * Mapping route suffix => table & label.
     */
    private const MAP = [
        'agama' => ['table' => 'agama', 'title' => 'Agama'],
        'pendidikan' => ['table' => 'pendidikan', 'title' => 'Pendidikan'],
        'pekerjaan' => ['table' => 'pekerjaan', 'title' => 'Pekerjaan'],
        'penghasilan' => ['table' => 'penghasilan_rangkaian', 'title' => 'Penghasilan'],
        'kebutuhan_khusus' => ['table' => 'kebutuhan_khusus', 'title' => 'Kebutuhan Khusus'],
        'tempat_tinggal' => ['table' => 'tempat_tinggal', 'title' => 'Tempat Tinggal'],
        'moda_transportasi' => ['table' => 'moda_transportasi', 'title' => 'Moda Transportasi'],
        'alasan_layak_pip' => ['table' => 'alasan_layak_pip', 'title' => 'Alasan Layak PIP'],
        'program_bantuan' => ['table' => 'program_bantuan', 'title' => 'Program Bantuan'],
        'alasan_mutasi' => ['table' => 'alasan_mutasi', 'title' => 'Alasan Mutasi'],
    ];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);

        $routeName = request()->route()?->getName() ?? '';
        $key = str($routeName)->after('referensi.')->toString();

        abort_unless(isset(self::MAP[$key]), 404);

        $this->table = self::MAP[$key]['table'];
        $this->title = self::MAP[$key]['title'];
    }

    public function render(): View
    {
        $items = DB::table($this->table)->orderBy('sort')->orderBy('label')->get();

        return view('livewire.referensi.referensi-table', [
            'items' => $items,
        ])->layout('layouts.app');
    }

    protected function rules(): array
    {
        return [
            'form.kode' => ['required', 'string', 'max:10', Rule::unique($this->table, 'kode')->ignore($this->editingId)],
            'form.label' => ['required', 'string', 'max:255'],
            'form.alias' => ['nullable', 'string', 'max:500'],
            'form.keterangan' => ['nullable', 'string', 'max:255'],
            'form.sort' => ['nullable', 'integer', 'min:0'],
            'form.is_active' => ['nullable', 'boolean'],
        ];
    }

    public function bukaForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $row = DB::table($this->table)->where('id', $id)->first();
        abort_unless($row, 404);

        $this->resetForm();
        $this->editingId = $id;
        $this->form = [
            'kode' => (string) $row->kode,
            'label' => (string) $row->label,
            'alias' => (string) ($row->alias ?? ''),
            'keterangan' => (string) ($row->keterangan ?? ''),
            'sort' => (int) $row->sort,
            'is_active' => (bool) $row->is_active,
        ];
        $this->showForm = true;
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);
        $this->validate();

        $data = [
            'kode' => (string) $this->form['kode'],
            'label' => (string) $this->form['label'],
            'alias' => $this->form['alias'] ?: null,
            'keterangan' => $this->form['keterangan'] ?: null,
            'sort' => (int) ($this->form['sort'] ?? 0),
            'is_active' => (bool) $this->form['is_active'],
            'updated_at' => now(),
        ];

        if ($this->editingId) {
            DB::table($this->table)->where('id', $this->editingId)->update($data);
            AuditLogger::record('referensi.update', auth()->user(), [], ['table' => $this->table, 'id' => $this->editingId] + $data);
            Flux::toast(text: 'Referensi berhasil diperbarui.', variant: 'success', position: 'bottom-end');
        } else {
            $data['created_at'] = now();
            DB::table($this->table)->insert($data);
            AuditLogger::record('referensi.create', auth()->user(), [], ['table' => $this->table] + $data);
            Flux::toast(text: 'Referensi berhasil disimpan.', variant: 'success', position: 'bottom-end');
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
            'kode' => '',
            'label' => '',
            'alias' => '',
            'keterangan' => '',
            'sort' => 0,
            'is_active' => true,
        ];
        $this->resetValidation();
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()?->can('referensi.manage'), 403);
        $row = DB::table($this->table)->where('id', $id)->first();
        abort_unless($row, 404);

        DB::table($this->table)->where('id', $id)->update(['is_active' => ! $row->is_active, 'updated_at' => now()]);
        Flux::toast(text: 'Status referensi diperbarui.', variant: 'success', position: 'bottom-end');
    }
}
