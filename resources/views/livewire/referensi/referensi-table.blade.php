<div class="space-y-6">
    <x-ui.page-header title="{{ $title }}" description="Kelola data referensi {{ strtolower($title) }}.">
        <button type="button" wire:click="bukaForm"
            class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Tambah Data
        </button>
    </x-ui.page-header>

    {{-- Form --}}
    @if($showForm)
        <x-ui.card>
            <div class="mb-5 flex items-center justify-between">
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">
                    {{ $editingId ? 'Edit' : 'Tambah' }} {{ $title }}
                </h2>
                <button type="button" wire:click="tutupForm" class="text-ink-400 hover:text-ink-600">&times;</button>
            </div>

            <form wire:submit="simpan" class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Kode <span class="text-red-500">*</span></label>
                    <input id="kode" type="text" wire:model="form.kode" maxlength="10" required
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    @error('form.kode') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="label" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Label <span class="text-red-500">*</span></label>
                    <input id="label" type="text" wire:model="form.label" required
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    @error('form.label') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="alias" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Alias (sinonim koma-pisah)</label>
                    <input id="alias" type="text" wire:model="form.alias" placeholder="contoh: Islam, Kristen"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    @error('form.alias') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="sort" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Urutan (Sort)</label>
                    <input id="sort" type="number" wire:model="form.sort" min="0"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    @error('form.sort') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="keterangan" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Keterangan</label>
                    <textarea id="keterangan" wire:model="form.keterangan" rows="2"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"></textarea>
                    @error('form.keterangan') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2 flex items-center gap-2">
                    <input id="is_active" type="checkbox" wire:model="form.is_active" class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500" />
                    <label for="is_active" class="text-sm text-ink-700 dark:text-ink-200">Aktif (tampilkan di daftar pilihan)</label>
                </div>

                <div class="sm:col-span-2 flex justify-end gap-2">
                    <button type="button" wire:click="tutupForm" class="rounded-siskedo-md border border-ink-200 px-4 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                    <button type="submit" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                        {{ $editingId ? 'Perbarui' : 'Simpan' }}
                    </button>
                </div>
            </form>
        </x-ui.card>
    @endif

    {{-- Daftar --}}
    <x-ui.card>
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">Daftar {{ $title }}</h2>
                <p class="text-xs text-ink-500 dark:text-ink-400">Data referensi ini digunakan di seluruh formulir siswa.</p>
            </div>
        </div>

        @if($items->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            <th class="py-2 pr-3">Kode</th>
                            <th class="py-2 pr-3">Label</th>
                            <th class="py-2 pr-3">Alias</th>
                            <th class="py-2 pr-3 text-right">Urut</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                <td class="py-2 pr-3 font-medium">{{ $item->kode }}</td>
                                <td class="py-2 pr-3">{{ $item->label }}</td>
                                <td class="py-2 pr-3 text-xs text-ink-500 dark:text-ink-400">{{ $item->alias ?: '—' }}</td>
                                <td class="py-2 pr-3 text-right text-xs text-ink-600 dark:text-ink-300">{{ $item->sort }}</td>
                                <td class="py-2 pr-3">
                                    <button type="button" wire:click="toggleActive({{ $item->id }})"
                                        class="rounded px-2 py-1 text-xs {{ $item->is_active ? 'border border-emerald-200 text-emerald-600 hover:bg-emerald-50 dark:border-emerald-800 dark:text-emerald-400' : 'border border-ink-200 text-ink-500 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-400' }}">
                                        {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </td>
                                <td class="py-2 text-right">
                                    <button type="button" wire:click="edit({{ $item->id }})"
                                        class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Edit</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="rounded-siskedo-md bg-ink-50 dark:bg-ink-800/50 p-6 text-center">
                <p class="text-sm text-ink-500 dark:text-ink-400">Belum ada data {{ strtolower($title) }}.</p>
                <p class="mt-1 text-xs text-ink-400">Klik <strong>Tambah Data</strong> untuk memulai.</p>
            </div>
        @endif
    </x-ui.card>
</div>