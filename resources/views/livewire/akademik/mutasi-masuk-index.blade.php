<div class="space-y-6">
    <x-ui.page-header
        title="Mutasi Masuk"
        description="Catat siswa pindahan dari sekolah lain, terbitkan surat rekomendasi, lalu cocokkan dengan data Dapodik berdasarkan NISN."
    >
        @can('mutasi_masuk.manage')
            @if ($adaMenunggu)
                <button type="button" wire:click="cocokkanSemua" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-semibold text-ink-700 transition-colors hover:bg-ink-50 disabled:opacity-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    Cocokkan Semua
                </button>
            @endif
            <a href="{{ route('akademik.mutasi-masuk.create') }}" wire:navigate
               class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
                Catat Mutasi Masuk
            </a>
        @endcan
    </x-ui.page-header>

    {{-- Statistik --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-brand-100 bg-white p-5 shadow-sm dark:border-brand-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-brand-50 dark:bg-brand-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">Total Mutasi Masuk</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $statistik['total'] }}</h4>
                <p class="mt-1 text-[11px] text-ink-400">Seluruh data tercatat</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-amber-100 bg-white p-5 shadow-sm dark:border-amber-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-amber-50 dark:bg-amber-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Menunggu Dapodik</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $statistik['menunggu'] }}</h4>
                <p class="mt-1 text-[11px] text-ink-400">Belum cocok dengan data siswa</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-emerald-100 bg-white p-5 shadow-sm dark:border-emerald-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-emerald-50 dark:bg-emerald-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Cocok</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $statistik['cocok'] }}</h4>
                <p class="mt-1 text-[11px] text-ink-400">Sudah tertaut ke siswa Pindahan</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-rose-100 bg-white p-5 shadow-sm dark:border-rose-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-rose-50 dark:bg-rose-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Dibatalkan</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $statistik['dibatalkan'] }}</h4>
                <p class="mt-1 text-[11px] text-ink-400">Tidak berlaku</p>
            </div>
        </div>
    </div>

    {{-- Filter --}}
    <x-ui.card>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <label for="cari-mutasi-masuk" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Cari (nama/NISN/nomor surat/sekolah asal)</label>
                <input id="cari-mutasi-masuk" type="search" wire:model.live.debounce.300ms="q" placeholder="Ketik kata kunci..."
                       class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
            </div>
            <div>
                <label for="status-mutasi-masuk" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Status</label>
                <select id="status-mutasi-masuk" wire:model.live="status"
                        class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua Status</option>
                    <option value="menunggu">Menunggu Dapodik</option>
                    <option value="cocok">Cocok</option>
                    <option value="dibatalkan">Dibatalkan</option>
                </select>
            </div>
            <div>
                <label for="ta-mutasi-masuk" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Pelajaran</label>
                <select id="ta-mutasi-masuk" wire:model.live="tahunAjaranId"
                        class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua Tahun</option>
                    @foreach ($tahunAjaranOptions as $ta)
                        <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}@if ($ta->aktif) (Aktif)@endif</option>
                    @endforeach
                </select>
            </div>
        </div>
        @if ($q !== '' || $status !== '' || $tahunAjaranId !== '')
            <div class="mt-3 flex items-center justify-between text-xs text-ink-500 dark:text-ink-400">
                <span>Filter aktif diterapkan ke daftar.</span>
                <button type="button" wire:click="resetFilter" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">Reset Filter</button>
            </div>
        @endif
    </x-ui.card>

    {{-- Daftar --}}
    <x-ui.card>
        @if ($list->isEmpty())
            <x-ui.empty-state
                title="Belum ada data mutasi masuk"
                description="Catat siswa pindahan dari sekolah lain untuk menerbitkan surat rekomendasi dan mencocokkannya dengan data Dapodik."
                icon="inbox"
            />
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-200 text-[10px] uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            <th class="py-2.5 pr-3">Calon Siswa</th>
                            <th class="py-2.5 pr-3">Sekolah Asal</th>
                            <th class="py-2.5 pr-3">Surat</th>
                            <th class="py-2.5 pr-3">Tahun Pelajaran</th>
                            <th class="py-2.5 pr-3">Status</th>
                            <th class="py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($list as $m)
                            <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                <td class="py-3 pr-3">
                                    <a href="{{ route('akademik.mutasi-masuk.show', ['mutasiMasuk' => $m->uuid]) }}" wire:navigate
                                       class="font-semibold text-ink-800 hover:text-brand-600 dark:text-ink-100 dark:hover:text-brand-400">
                                        {{ $m->nama_lengkap }}
                                    </a>
                                    <div class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">
                                        NISN {{ $m->nisn }} &middot; {{ $m->jenisKelaminLabel() }}
                                    </div>
                                </td>
                                <td class="py-3 pr-3">
                                    <div class="text-ink-700 dark:text-ink-200">{{ $m->sekolah_asal }}</div>
                                    <div class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">NPSN {{ $m->npsn_sekolah_asal }}</div>
                                </td>
                                <td class="py-3 pr-3">
                                    <div class="text-ink-700 dark:text-ink-200">{{ $m->nomor_surat }}</div>
                                    <div class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">{{ $m->tanggal_surat?->format('d M Y') }}</div>
                                </td>
                                <td class="py-3 pr-3 text-ink-700 dark:text-ink-200">{{ $m->tahunAjaran?->tahun_ajaran ?? '-' }}</td>
                                <td class="py-3 pr-3">
                                    <x-ui.badge :color="$m->statusBadgeColor()">{{ $m->statusLabel() }}</x-ui.badge>
                                    @if ($m->isCocok() && $m->siswa)
                                        <div class="mt-1 text-[11px] text-ink-500 dark:text-ink-400">Tertaut: {{ $m->siswa->nama_lengkap }}</div>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @can('mutasi_masuk.manage')
                                            @if ($m->isMenunggu())
                                                <button type="button" wire:click="cocokkanSatu({{ $m->id }})"
                                                        class="rounded border border-emerald-200 px-2 py-1 text-[11px] font-medium text-emerald-700 hover:bg-emerald-50 dark:border-emerald-900/50 dark:text-emerald-300 dark:hover:bg-emerald-900/20">
                                                    Cocokkan
                                                </button>
                                            @endif
                                            @if ($m->isMenunggu())
                                                <a href="{{ route('akademik.mutasi-masuk.edit', ['mutasiMasuk' => $m->uuid]) }}" wire:navigate
                                                   class="rounded border border-ink-200 px-2 py-1 text-[11px] font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                                                    Ubah
                                                </a>
                                            @elseif ($m->isCocok() && $m->siswa)
                                                @can('siswa.view')
                                                    <a href="{{ route('buku-induk.show', $m->siswa) }}" wire:navigate
                                                       class="rounded border border-brand-200 px-2 py-1 text-[11px] font-medium text-brand-700 hover:bg-brand-50 dark:border-brand-800 dark:text-brand-300 dark:hover:bg-brand-900/20">
                                                        Data Siswa
                                                    </a>
                                                @endcan
                                            @endif
                                        @endcan
                                        <a href="{{ route('akademik.mutasi-masuk.show', ['mutasiMasuk' => $m->uuid]) }}" wire:navigate
                                           class="rounded border border-ink-200 px-2 py-1 text-[11px] font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                                            Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $list->links() }}
            </div>
        @endif
    </x-ui.card>
</div>
