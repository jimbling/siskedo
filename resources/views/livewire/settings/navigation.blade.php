<div class="space-y-6">
    <x-ui.page-header title="Navigasi" description="Atur label, urutan, visibilitas, dan struktur menu sidebar. Menu default dari kode dapat disinkronkan tanpa menimpa perubahan admin.">
        <x-ui.badge color="brand">menu.manage</x-ui.badge>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert type="error">
            <ul class="list-inside list-disc space-y-1 text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <x-ui.card>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">Struktur Menu</h2>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Gunakan tombol naik/turun untuk mengubah urutan dalam tingkat yang sama (parent_id).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="syncFromCode" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-medium text-ink-600 transition-colors hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800">
                    Sinkronkan dari Kode
                </button>
                <button type="button" wire:click="$toggle('showForm')"
                    class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-700">
                    + Menu Baru
                </button>
                <button type="button" wire:click="saveRows" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-siskedo-md bg-ink-800 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-ink-700 dark:bg-white dark:text-ink-900 dark:hover:bg-ink-100">
                    Simpan Perubahan
                </button>
            </div>
        </div>

        @if ($showForm)
            <div class="mt-5 rounded-siskedo-lg border border-brand-200 bg-brand-50/60 p-4 dark:border-brand-900/50 dark:bg-brand-950/20">
                <h3 class="text-sm font-semibold text-brand-800 dark:text-brand-200">Tambah Menu</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Kunci (unik, huruf kecil)</label>
                        <input wire:model="form.key" type="text" placeholder="mis. laporan.bulanan"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('form.key') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Label</label>
                        <input wire:model="form.label" type="text" placeholder="Laporan Bulanan"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('form.label') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Induk Menu</label>
                        <select wire:model="form.parent_id" class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                            <option value="">— Menu utama —</option>
                            @foreach ($parentOptions as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Ikon</label>
                        <select wire:model="form.icon" class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                            @foreach (['dot', 'home', 'users', 'wallet', 'book', 'settings', 'download'] as $icon)
                                <option value="{{ $icon }}">{{ $icon }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Route (opsional)</label>
                        <input wire:model="form.route" type="text" placeholder="nama.route"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Permission (opsional)</label>
                        <input wire:model="form.permission" type="text" placeholder="siswa.view"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Urutan</label>
                        <input wire:model="form.sort" type="number" min="0"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    </div>
                    <label class="flex items-center gap-2 self-end text-sm text-ink-600 dark:text-ink-300">
                        <input type="checkbox" wire:model="form.is_active" class="h-4 w-4 rounded-siskedo-sm accent-brand-600" />
                        Aktif
                    </label>
                </div>
                <div class="mt-4 flex items-center gap-2">
                    <button type="button" wire:click="addMenu"
                        class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700">Tambahkan</button>
                    <button type="button" wire:click="$set('showForm', false); resetForm()"
                        class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 dark:border-ink-700 dark:text-ink-300">Batal</button>
                </div>
            </div>
        @endif

        <div class="mt-5 overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2 pr-3">Menu</th>
                        <th class="py-2 pr-3">Ikon</th>
                        <th class="py-2 pr-3">Route</th>
                        <th class="py-2 pr-3">Permission</th>
                        <th class="py-2 pr-3">Urutan</th>
                        <th class="py-2 pr-3">Aktif</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($menus as $menu)
                        <tr wire:key="menu-{{ $menu->id }}" class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                            <td class="py-2 pr-3">
                                <div class="flex items-center" style="padding-left: {{ $menu->depth * 18 }}px">
                                    @if ($menu->depth > 0)
                                        <span class="mr-1 text-ink-300 dark:text-ink-600">└</span>
                                    @endif
                                    <input wire:model="rows.{{ $menu->id }}.label" type="text"
                                        class="w-full min-w-[160px] rounded-siskedo-sm border border-transparent bg-transparent px-2 py-1 text-sm font-medium text-ink-800 hover:border-ink-200 focus:border-brand-300 focus:bg-white focus:outline-none dark:text-ink-100 dark:hover:border-ink-700 dark:focus:bg-ink-900" />
                                </div>
                            </td>
                            <td class="py-2 pr-3">
                                <select wire:model="rows.{{ $menu->id }}.icon"
                                    class="rounded-siskedo-sm border border-ink-200 bg-white px-2 py-1 text-xs dark:border-ink-700 dark:bg-ink-900">
                                    @foreach (['dot', 'home', 'users', 'wallet', 'book', 'settings', 'download', 'grid'] as $icon)
                                        <option value="{{ $icon }}">{{ $icon }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 pr-3">
                                <input wire:model="rows.{{ $menu->id }}.route" type="text" placeholder="—"
                                    class="w-36 rounded-siskedo-sm border border-ink-200 bg-white px-2 py-1 text-xs dark:border-ink-700 dark:bg-ink-900" />
                            </td>
                            <td class="py-2 pr-3">
                                <input wire:model="rows.{{ $menu->id }}.permission" type="text" placeholder="—"
                                    class="w-36 rounded-siskedo-sm border border-ink-200 bg-white px-2 py-1 text-xs dark:border-ink-700 dark:bg-ink-900" />
                            </td>
                            <td class="py-2 pr-3">
                                <input wire:model="rows.{{ $menu->id }}.sort" type="number" min="0"
                                    class="w-20 rounded-siskedo-sm border border-ink-200 bg-white px-2 py-1 text-xs dark:border-ink-700 dark:bg-ink-900" />
                            </td>
                            <td class="py-2 pr-3">
                                <input type="checkbox" wire:model="rows.{{ $menu->id }}.is_active"
                                    class="h-4 w-4 rounded-siskedo-sm accent-brand-600" />
                            </td>
                            <td class="py-2">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="move({{ $menu->id }}, -1)" title="Naik"
                                        class="rounded border border-ink-200 px-1.5 py-0.5 text-xs text-ink-500 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">↑</button>
                                    <button type="button" wire:click="move({{ $menu->id }}, 1)" title="Turun"
                                        class="rounded border border-ink-200 px-1.5 py-0.5 text-xs text-ink-500 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">↓</button>
                                    <button type="button" wire:click="toggleActive({{ $menu->id }})" title="Aktif/nonaktif"
                                        class="rounded border border-ink-200 px-1.5 py-0.5 text-xs text-ink-500 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                                        {{ $menu->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                    <button type="button" wire:click="deleteMenu({{ $menu->id }})"
                                        wire:confirm="Hapus menu ini? Anak menu akan menjadi menu utama."
                                        class="rounded border border-rose-200 px-1.5 py-0.5 text-xs text-rose-600 hover:bg-rose-50 dark:border-rose-900 dark:hover:bg-rose-950/30">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-sm text-ink-500">
                                Belum ada menu. Klik "Sinkronkan dari Kode" untuk memuat menu default.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>