<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
        <a href="{{ route('akademik.rapor') }}" wire:navigate class="hover:text-brand-600 dark:hover:text-brand-400">Analisa Hasil Belajar</a>
        <span>/</span>
        <span class="font-medium text-ink-700 dark:text-ink-200">Pengaturan &amp; Mapel</span>
    </div>

    <x-ui.page-header
        title="Pengaturan Analisa Hasil Belajar"
        description="Atur ambang perlu perhatian dan kelola daftar mata pelajaran beserta alias kode leger/rapor."
    />

    {{-- Ambang perlu perhatian --}}
    <x-ui.card>
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div class="max-w-xl">
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Ambang Perlu Perhatian</h3>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Nilai mapel di bawah angka ini akan ditandai "perlu perhatian" pada rekap, detail rapor, dan riwayat rapor siswa. Nilai sama dengan ambang dianggap masih baik.</p>
                <p class="mt-2 text-xs text-ink-400">Nilai aktif: <strong>{{ rtrim(rtrim(number_format($ambangAktif, 2, ',', '.'), '0'), ',') }}</strong></p>
            </div>
            <form wire:submit="simpanAmbang" class="flex items-end gap-2">
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Ambang (0-100)</label>
                    <input type="number" step="0.01" min="0" max="100" wire:model="ambang" class="mt-1 w-32 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    @error('ambang') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">Simpan</button>
            </form>
        </div>
    </x-ui.card>

    {{-- Mapel --}}
    <x-ui.card>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Mata Pelajaran</h3>
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Kode dan alias dipakai untuk mencocokkan nama mapel dari leger Excel maupun PDF rapor.</p>
            </div>
            <button type="button" wire:click="mulaiTambah" class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700">+ Tambah Mapel</button>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2 pr-3">Urutan</th>
                        <th class="py-2 pr-3">Kode</th>
                        <th class="py-2 pr-3">Nama Mapel</th>
                        <th class="py-2 pr-3">Alias</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 pr-3">Nilai</th>
                        <th class="py-2 pr-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mapels as $mapel)
                        <tr class="border-b border-ink-100 align-top dark:border-ink-800">
                            <td class="py-3 pr-3 text-ink-500">{{ $mapel->urutan }}</td>
                            <td class="py-3 pr-3 font-mono text-xs font-semibold text-ink-800 dark:text-ink-100">{{ $mapel->kode }}</td>
                            <td class="py-3 pr-3 font-medium text-ink-800 dark:text-ink-100">{{ $mapel->nama }}</td>
                            <td class="py-3 pr-3 max-w-xs text-xs text-ink-500 dark:text-ink-400">{{ $mapel->alias ?: '-' }}</td>
                            <td class="py-3 pr-3">
                                <x-ui.badge :color="$mapel->is_active ? 'green' : 'zinc'">{{ $mapel->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                            </td>
                            <td class="py-3 pr-3 text-xs text-ink-500">{{ $mapel->nilai_count }} baris</td>
                            <td class="py-3 pr-3 text-right">
                                <div class="inline-flex gap-2">
                                    <button type="button" wire:click="mulaiEdit({{ $mapel->id }})" class="text-xs font-medium text-brand-600 hover:underline">Edit</button>
                                    <button type="button" wire:click="bukaHapus({{ $mapel->id }})" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-sm text-ink-500">Belum ada mata pelajaran. Tambahkan mapel terlebih dahulu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    {{-- Form mapel --}}
    <x-ui.card>
        <h3 class="text-base font-semibold text-ink-900 dark:text-white">{{ $editingId ? 'Edit Mata Pelajaran' : 'Tambah Mata Pelajaran' }}</h3>
        <form wire:submit="simpanMapel" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
            <div>
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kode <span class="text-rose-500">*</span></label>
                <input type="text" wire:model="kode" maxlength="30" placeholder="mis. PAIDBP" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm uppercase dark:border-ink-700 dark:bg-ink-900">
                @error('kode') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div class="xl:col-span-2">
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Nama Mapel <span class="text-rose-500">*</span></label>
                <input type="text" wire:model="nama" placeholder="Nama lengkap mata pelajaran" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                @error('nama') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Urutan</label>
                <input type="number" min="0" max="9999" wire:model="urutan" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                @error('urutan') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Status</label>
                <label class="mt-2 inline-flex items-center gap-2 text-sm text-ink-700 dark:text-ink-200">
                    <input type="checkbox" wire:model="isAktif" class="rounded border-ink-300 text-brand-600">
                    Aktif (dapat dipilih saat impor &amp; edit rapor)
                </label>
            </div>
            <div class="md:col-span-2 xl:col-span-5">
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Alias / Kode Leger (pisahkan dengan koma)</label>
                <textarea rows="2" wire:model="alias" placeholder="mis. PAIDBP, PABP, Pendidikan Agama" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                @error('alias') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div class="flex gap-2 md:col-span-2 xl:col-span-5">
                <button type="submit" wire:loading.attr="disabled" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">{{ $editingId ? 'Simpan Perubahan' : 'Tambah Mapel' }}</button>
                @if($editingId)
                    <button type="button" wire:click="batalMapel" class="rounded-siskedo-md border border-ink-200 px-4 py-2 text-sm font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300">Batal</button>
                @endif
            </div>
        </form>
    </x-ui.card>

    {{-- Log audit --}}
    <x-ui.card>
        <h3 class="text-base font-semibold text-ink-900 dark:text-white">Aktivitas Terakhir</h3>
        <div class="mt-3 space-y-2">
            @forelse($auditLogs as $log)
                <div class="flex items-start justify-between gap-3 rounded-siskedo-md bg-ink-50 px-3 py-2 text-xs dark:bg-ink-800/50">
                    <div>
                        <span class="font-medium text-ink-700 dark:text-ink-200">{{ $log->event }}</span>
                        <span class="text-ink-500">· {{ $log->user?->name ?? 'Sistem' }}</span>
                    </div>
                    <span class="shrink-0 text-ink-400">{{ $log->created_at?->translatedFormat('d M Y H:i') }}</span>
                </div>
            @empty
                <p class="text-sm text-ink-500">Belum ada aktivitas pengaturan.</p>
            @endforelse
        </div>
    </x-ui.card>

    {{-- Modal hapus mapel --}}
    <flux:modal name="hapus-mapel" class="max-w-sm">
        <div class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Hapus Mata Pelajaran?</flux:heading>
                <flux:description>Mata pelajaran akan dihapus permanen. Mapel yang sudah memiliki nilai rapor tidak dapat dihapus dan sebaiknya dinonaktifkan.</flux:description>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupHapus" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300">Batal</button>
                <button type="button" wire:click="hapusMapel" class="rounded-siskedo-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">Ya, Hapus</button>
            </div>
        </div>
    </flux:modal>
</div>
