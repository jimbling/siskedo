<div class="space-y-6">
    <x-ui.page-header title="Akademik" description="Kelola tahun ajaran dan semester aktif untuk seluruh modul SISKEDO.">
        @can('tahun_ajaran.manage')
            <button type="button" wire:click="bukaForm"
                class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Tambah Tahun Ajaran
            </button>
        @endcan
    </x-ui.page-header>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="rounded-siskedo-md bg-ink-50 p-4 dark:bg-ink-800/60">
            <div class="text-xs text-ink-500 dark:text-ink-400">Total Tahun Ajaran</div>
            <div class="mt-1 text-xl font-semibold text-ink-900 dark:text-white">{{ count($tahunAjaran) }}</div>
        </div>
        <div class="rounded-siskedo-md bg-ink-50 p-4 dark:bg-ink-800/60">
            <div class="text-xs text-ink-500 dark:text-ink-400">Aktif Sekarang</div>
            <div class="mt-1 text-xl font-semibold text-brand-600 dark:text-brand-400">{{ $tahunAjaran->where('aktif', true)->count() }}</div>
        </div>
        <div class="rounded-siskedo-md bg-ink-50 p-4 dark:bg-ink-800/60">
            <div class="text-xs text-ink-500 dark:text-ink-400">Semester Aktif</div>
            <div class="mt-1 text-xl font-semibold text-ink-900 dark:text-white">
                {{ $tahunAjaran->firstWhere('aktif', true)?->semester_aktif ?: '—' }}
            </div>
        </div>
        <div class="rounded-siskedo-md bg-ink-50 p-4 dark:bg-ink-800/60">
            <div class="text-xs text-ink-500 dark:text-ink-400">Tahun Aktif</div>
            <div class="mt-1 text-sm font-semibold text-ink-900 dark:text-white">
                {{ $tahunAjaran->firstWhere('aktif', true)?->tahun_ajaran ?: 'Belum ditetapkan' }}
            </div>
        </div>
    </div>

    {{-- Form --}}
    @if($showForm)
        <x-ui.card>
            <div class="mb-5 flex items-center justify-between">
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">
                    {{ $editingId ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran' }}
                </h2>
                <button type="button" wire:click="tutupForm" class="text-ink-400 hover:text-ink-600">&times;</button>
            </div>

            <form wire:submit="simpan" class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="tahun_ajaran" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Tahun Ajaran <span class="text-red-500">*</span></label>
                    <input id="tahun_ajaran" type="text" wire:model="form.tahun_ajaran" placeholder="2025/2026" maxlength="10" required
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    @error('form.tahun_ajaran') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="semester_aktif" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Semester Aktif</label>
                    <select id="semester_aktif" wire:model="form.semester_aktif"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100">
                        <option value="">— Pilih —</option>
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                    @error('form.semester_aktif') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Tanggal Mulai</label>
                    <input id="tanggal_mulai" type="date" wire:model="form.tanggal_mulai"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    @error('form.tanggal_mulai') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="tanggal_selesai" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Tanggal Selesai</label>
                    <input id="tanggal_selesai" type="date" wire:model="form.tanggal_selesai"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    @error('form.tanggal_selesai') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="keterangan" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Keterangan</label>
                    <textarea id="keterangan" wire:model="form.keterangan" rows="2" placeholder="Opsional"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"></textarea>
                    @error('form.keterangan') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2 flex items-center gap-2">
                    <input id="aktif" type="checkbox" wire:model="form.aktif" class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500" />
                    <label for="aktif" class="text-sm text-ink-700 dark:text-ink-200">Jadikan tahun ajaran aktif (tahun lain otomatis non-aktif)</label>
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
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">Daftar Tahun Ajaran</h2>
                <p class="text-xs text-ink-500 dark:text-ink-400">Tahun ajaran yang aktif akan menjadi pilihan default di form siswa dan kesehatan.</p>
            </div>
        </div>

        @if($tahunAjaran->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            <th class="py-2 pr-3">Tahun Ajaran</th>
                            <th class="py-2 pr-3">Semester</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 pr-3">Tanggal Mulai</th>
                            <th class="py-2 pr-3">Tanggal Selesai</th>
                            <th class="py-2 pr-3">Keterangan</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tahunAjaran as $ta)
                            <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                <td class="py-2 pr-3 font-medium">{{ $ta->tahun_ajaran }}</td>
                                <td class="py-2 pr-3">{{ $ta->semester_aktif ?: '—' }}</td>
                                <td class="py-2 pr-3">
                                    @if($ta->aktif)
                                        <x-ui.badge color="green">Aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge color="gray">Tidak Aktif</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $ta->tanggal_mulai ? $ta->tanggal_mulai->format('d/m/Y') : '—' }}</td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $ta->tanggal_selesai ? $ta->tanggal_selesai->format('d/m/Y') : '—' }}</td>
                                <td class="py-2 pr-3 text-xs text-ink-500 dark:text-ink-400 max-w-[180px] truncate" title="{{ $ta->keterangan }}">{{ $ta->keterangan ?: '—' }}</td>
                                <td class="py-2 text-right">
                                    @can('tahun_ajaran.manage')
                                        <div class="inline-flex items-center gap-1">
                                            @if($ta->aktif)
                                                <button type="button" wire:click="setAktif({{ $ta->id }}, false)"
                                                    class="rounded border border-amber-200 px-2 py-1 text-xs text-amber-600 hover:bg-amber-50 dark:border-amber-800 dark:text-amber-400 dark:hover:bg-amber-900/20">Nonaktifkan</button>
                                            @else
                                                <button type="button" wire:click="setAktif({{ $ta->id }}, true)"
                                                    class="rounded border border-emerald-200 px-2 py-1 text-xs text-emerald-600 hover:bg-emerald-50 dark:border-emerald-800 dark:text-emerald-400 dark:hover:bg-emerald-900/20">Aktifkan</button>
                                            @endif
                                            <button type="button" wire:click="edit({{ $ta->id }})"
                                                class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Edit</button>
                                            <button type="button" wire:click="delete({{ $ta->id }})"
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
                <p class="text-sm text-ink-500 dark:text-ink-400">Belum ada tahun ajaran.</p>
                <p class="mt-2 text-xs text-ink-400">Klik <strong>Tambah Tahun Ajaran Baru</strong> untuk memulai.</p>
            </div>
        @endif
    </x-ui.card>

<flux:modal name="delete-tahun-ajaran">
    <div>
        <flux:heading size="lg">Yakin ingin menghapus tahun ajaran?</flux:heading>
        <flux:text class="mt-2">Anda yakin ingin menghapus tahun ajaran <strong>{{ $deletingLabel }}</strong>? Tindakan ini tidak dapat dibatalkan.</flux:text>
        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">Batal</flux:button>
            </flux:modal.close>
            <flux:button type="button" wire:click="deleteConfirmed" variant="danger">Hapus</flux:button>
        </div>
    </div>
</flux:modal>
</div>
