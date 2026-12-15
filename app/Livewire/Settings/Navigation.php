<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Models\Menu;
use App\Support\Modules\MenuSynchronizer;
use App\Support\Modules\ModuleRegistry;
use Livewire\Component;

class Navigation extends Component
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    public bool $showForm = false;

    /** @var array<string, mixed> */
    public array $form = [
        'parent_id' => null,
        'key' => '',
        'label' => '',
        'icon' => 'dot',
        'route' => '',
        'permission' => '',
        'sort' => 100,
        'is_active' => true,
    ];

    public function mount(): void
    {
        $this->authorizeManage();
        $this->loadRows();
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()?->can('menu.manage'), 403);
    }

    public function loadRows(): void
    {
        $this->rows = Menu::orderBy('sort')->orderBy('label')->get()
            ->mapWithKeys(fn (Menu $menu) => [
                $menu->id => [
                    'id' => $menu->id,
                    'label' => $menu->label,
                    'icon' => $menu->icon,
                    'route' => $menu->route,
                    'permission' => $menu->permission,
                    'sort' => $menu->sort,
                    'is_active' => $menu->is_active,
                ],
            ])->toArray();
    }

    public function saveRows(): void
    {
        $this->authorizeManage();
        $this->validate([
            'rows.*.label' => ['required', 'string', 'max:120'],
            'rows.*.sort' => ['required', 'integer', 'min:0'],
        ], attributes: [
            'rows.*.label' => 'label',
            'rows.*.sort' => 'urutan',
        ]);

        foreach ($this->rows as $id => $row) {
            $menu = Menu::find($id);
            if (! $menu) {
                continue;
            }

            $menu->update([
                'label' => $row['label'],
                'icon' => $row['icon'] ?: null,
                'route' => $row['route'] ?: null,
                'permission' => $row['permission'] ?: null,
                'sort' => (int) $row['sort'],
                'is_active' => (bool) $row['is_active'],
            ]);
        }

        $this->loadRows();
        session()->flash('status', 'Pengaturan navigasi berhasil disimpan.');
    }

    public function addMenu(): void
    {
        $this->authorizeManage();
        $validated = $this->validate([
            'form.key' => ['required', 'string', 'max:120', 'unique:menus,key', 'regex:/^[a-z0-9._-]+$/'],
            'form.label' => ['required', 'string', 'max:120'],
            'form.icon' => ['nullable', 'string', 'max:60'],
            'form.route' => ['nullable', 'string', 'max:120'],
            'form.permission' => ['nullable', 'string', 'max:120'],
            'form.sort' => ['required', 'integer', 'min:0'],
            'form.parent_id' => ['nullable', 'integer', 'exists:menus,id'],
        ], attributes: [
            'form.key' => 'kunci menu',
            'form.label' => 'label',
        ]);

        Menu::create([
            'key' => $validated['form']['key'],
            'label' => $validated['form']['label'],
            'icon' => $validated['form']['icon'] ?: null,
            'route' => $validated['form']['route'] ?: null,
            'permission' => $validated['form']['permission'] ?: null,
            'sort' => (int) $validated['form']['sort'],
            'parent_id' => $validated['form']['parent_id'] ?: null,
            'is_active' => (bool) $this->form['is_active'],
        ]);

        $this->resetForm();
        $this->showForm = false;
        $this->loadRows();
        session()->flash('status', 'Menu baru berhasil ditambahkan.');
    }

    public function deleteMenu(int $id): void
    {
        $this->authorizeManage();
        Menu::findOrFail($id)->delete();
        $this->loadRows();
        session()->flash('status', 'Menu berhasil dihapus.');
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeManage();
        $menu = Menu::findOrFail($id);
        $menu->update(['is_active' => ! $menu->is_active]);
        $this->loadRows();
    }

    public function move(int $id, int $direction): void
    {
        $this->authorizeManage();
        $menu = Menu::findOrFail($id);
        $siblings = Menu::where('parent_id', $menu->parent_id)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $index = $siblings->search(fn (Menu $m) => $m->id === $menu->id);
        $target = $siblings->get($index + $direction);

        if ($target) {
            $currentSort = $menu->sort;
            $menu->update(['sort' => $target->sort]);
            $target->update(['sort' => $currentSort]);
            $this->loadRows();
        }
    }

    public function syncFromCode(MenuSynchronizer $synchronizer, ModuleRegistry $registry): void
    {
        $this->authorizeManage();
        $stats = $synchronizer->sync($registry->menus());
        $this->loadRows();
        session()->flash('status', "Sinkronisasi selesai: {$stats['created']} dibuat, {$stats['updated']} diperbarui.");
    }

    public function resetForm(): void
    {
        $this->form = [
            'parent_id' => null,
            'key' => '',
            'label' => '',
            'icon' => 'dot',
            'route' => '',
            'permission' => '',
            'sort' => 100,
            'is_active' => true,
        ];
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.settings.navigation', [
            'menus' => Menu::allFlat(),
            'parentOptions' => Menu::whereNull('parent_id')->orderBy('sort')->get(),
        ])->layout('layouts.app', ['title' => 'Navigasi']);
    }
}