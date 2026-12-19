<div class="space-y-6">
    <x-ui.page-header title="Kelas" description="Kelola master kelas/rombel (tingkat, paralel, urutan). Data ini dipakai di Rombel, filter siswa, dan laporan.">
        @can('referensi.manage')
            <button type="button" wire:click="bukaForm"
                class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Tambah Kelas
            </button>
        @endcan
    </x-ui.page-header>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
        <flux:card size="sm" class="flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-siskedo-md bg-brand-50 text-brand-600 dark:bg-brand-900/30 dark:text-brand-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 0 0-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 0 1 5.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 0 1 9.288 0M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0z" />
                </svg>
            </span>
            <div class="min-w-0">
                <div class="text-xs font-medium text-ink-500 dark:text-ink-400">Total Kelas</div>
                <div class="mt-0.5 text-xl font-semibold text-ink-900 dark:text-white">{{ $kelasList->count() }}</div>
            </div>
        </flux:card>

        <flux:card size="sm" class="flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-siskedo-md bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" />
                </svg>
            </span>
            <div class="min-w-0">
                <div class="text-xs font-medium text-ink-500 dark:text-ink-400">Aktif</div>
                <div class="mt-0.5 text-xl font-semibold text-emerald-600 dark:text-emerald-400">{{ $kelasList->where('is_active', true)->count() }}</div>
            </div>
        </flux:card>

        <flux:card size="sm" class="flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-siskedo-md bg-ink-100 text-ink-500 dark:bg-ink-800 dark:text-ink-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" />
                </svg>
            </span>
            <div class="min-w-0">
                <div class="text-xs font-medium text-ink-500 dark:text-ink-400">Nonaktif</div>
                <div class="mt-0.5 text-xl font-semibold text-ink-900 dark:text-white">{{ $kelasList->where('is_active', false)->count() }}</div>
            </div>
        </flux:card>
    </div>

    {{-- Form --}}
    @if($showForm)
        <x-ui.card>
            <div class="mb-5 flex items-center justify-between">
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">
                    {{ $editingId ? 'Edit Kelas' : 'Tambah Kelas' }}
                </h2>
                <button type="button" wire:click="tutupForm" class="text-ink-400 hover:text-ink-600">&times;</button>
            </div>

            <form wire:submit="simpan" class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="tingkat" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Tingkat <span class="text-red-500">*</span></label>
                    <input id="tingkat" type="number" min="1" max="12" wire:model="form.tingkat" placeholder="1"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">SD: 1–6.</p>
                    @error('form.tingkat') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="nama" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Nama Kelas <span class="text-red-500">*</span></label>
                    <input id="nama" type="text" wire:model="form.nama" placeholder="Contoh: Kelas 1" maxlength="50"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    @error('form.nama') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Kode Paralel (opsional)</label>
                    <input id="kode" type="text" wire:model="form.kode" placeholder="Contoh: A, B, 1A" maxlength="20"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Isi untuk kelas paralel (mis. A/B). Kosongkan jika hanya satu rombel per tingkat.</p>
                    @error('form.kode') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="urutan" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Urutan Tampil</label>
                    <input id="urutan" type="number" min="0" max="255" wire:model="form.urutan" placeholder="0"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    @error('form.urutan') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2 flex items-center gap-2">
                    <input id="is_active" type="checkbox" wire:model="form.is_active" class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500" />
                    <label for="is_active" class="text-sm text-ink-700 dark:text-ink-200">Kelas aktif (tampil di pilihan rombel/filter)</label>
                </div>

                <div class="sm:col-span-2 flex justify-end gap-2">
                    <button type="button" wire:click="tutupForm" class="rounded-siskedo-md border border-ink-200 px-4 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                        class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-60">
                        <svg wire:loading wire:target="simpan" class="h-3.5 w-3.5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="simpan">{{ $editingId ? 'Perbarui' : 'Simpan' }}</span>
                        <span wire:loading wire:target="simpan">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </x-ui.card>
    @endif

    {{-- Daftar --}}
    <x-ui.card>
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">Daftar Kelas</h2>
                <p class="text-xs text-ink-500 dark:text-ink-400">Kelas aktif akan muncul di pilihan Rombel dan filter data siswa.</p>
            </div>
        </div>

        @if($kelasList->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            <th class="py-2 pr-3">Urut</th>
                            <th class="py-2 pr-3">Tingkat</th>
                            <th class="py-2 pr-3">Nama Kelas</th>
                            <th class="py-2 pr-3">Kode Paralel</th>
                            <th class="py-2 pr-3">Label</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($kelasList as $k)
                            <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                <td class="py-2 pr-3 text-xs text-ink-500 dark:text-ink-400">{{ $k->urutan }}</td>
                                <td class="py-2 pr-3">{{ $k->tingkat }}</td>
                                <td class="py-2 pr-3 font-medium text-ink-800 dark:text-ink-100">{{ $k->nama }}</td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $k->kode ?: '—' }}</td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $k->labelLengkap() }}</td>
                                <td class="py-2 pr-3">
                                    @if($k->is_active)
                                        <x-ui.badge color="green">Aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge color="gray">Nonaktif</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-2 text-right">
                                    @can('referensi.manage')
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button" wire:click="toggleAktif({{ $k->id }})"
                                                class="rounded border px-2 py-1 text-xs {{ $k->is_active ? 'border-amber-200 text-amber-600 hover:bg-amber-50 dark:border-amber-800 dark:text-amber-400 dark:hover:bg-amber-900/20' : 'border-emerald-200 text-emerald-600 hover:bg-emerald-50 dark:border-emerald-800 dark:text-emerald-400 dark:hover:bg-emerald-900/20' }}">
                                                {{ $k->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                            <button type="button" wire:click="edit({{ $k->id }})"
                                                class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Edit</button>
                                            <button type="button" wire:click="delete({{ $k->id }})"
                                                class="rounded border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20">Hapus</button>
                                        </div>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="rounded-siskedo-md bg-ink-50 dark:bg-ink-800/50 p-6 text-center">
                <p class="text-sm text-ink-500 dark:text-ink-400">Belum ada data kelas.</p>
                <p class="mt-2 text-xs text-ink-400">Klik <strong>Tambah Kelas</strong> untuk memulai.</p>
            </div>
        @endif
    </x-ui.card>

    <flux:modal name="delete-kelas">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">Yakin ingin menghapus kelas?</flux:heading>
                <flux:text class="mt-2">Anda yakin ingin menghapus kelas <strong>{{ $deletingLabel }}</strong>? Tindakan ini tidak dapat dibatalkan.</flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="button" wire:click="deleteConfirmed" variant="danger">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
