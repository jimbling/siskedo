<div class="space-y-6">
    <!-- Header PIP -->
    <section class="relative overflow-hidden rounded-siskedo-xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-sky-50 p-5 shadow-siskedo-soft dark:border-brand-900/50 dark:from-brand-950/30 dark:via-ink-900 dark:to-ink-900 sm:p-6">
        <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-brand-200/40 blur-3xl dark:bg-brand-800/20" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-sky-200/40 blur-3xl dark:bg-sky-900/20" aria-hidden="true"></div>

        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-siskedo-lg bg-gradient-to-br from-brand-500 to-brand-600 text-white shadow-siskedo-float">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-100/80 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-brand-700 dark:bg-brand-900/40 dark:text-brand-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                            Program Indonesia Pintar
                        </span>
                        @if($tahun !== '')
                            <span class="inline-flex items-center rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-medium text-ink-600 ring-1 ring-ink-200/70 dark:bg-ink-800/70 dark:text-ink-300 dark:ring-ink-700">
                                Tahun {{ $tahun === 'semua' ? 'Semua' : $tahun }}@if($tahun !== 'semua' && $tahap !== '' && $tahap !== 'semua') · Tahap {{ $tahap }}@endif
                            </span>
                        @endif
                        @if($programSemua)
                            <span class="inline-flex items-center rounded-full bg-sky-100/80 px-2.5 py-0.5 text-[11px] font-medium text-sky-700 dark:bg-sky-900/40 dark:text-sky-300">
                                Semua program bantuan
                            </span>
                        @endif
                        @if($statusCair !== 'semua' || $statusAmbil !== 'semua')
                            <span class="inline-flex items-center rounded-full bg-amber-100/80 px-2.5 py-0.5 text-[11px] font-medium text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                                Filter aktif dari tautan notifikasi
                            </span>
                        @endif
                    </div>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink-900 dark:text-white sm:text-[1.75rem]">Bantuan PIP</h1>
                    <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-ink-600 dark:text-ink-300">
                        Kelola penerima PIP sekolah: import data SIPINTAR, pantau pengambilan, dan cetak surat keterangan dalam satu tempat.
                    </p>
                </div>
            </div>

            <button type="button" wire:click="bukaModalImport"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-siskedo-soft transition hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                Import Excel
            </button>
        </div>

        <!-- Ringkasan PIP -->
        <div class="relative mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="flex items-start justify-between gap-3 rounded-siskedo-lg border border-ink-200/80 bg-white p-3.5 shadow-siskedo-soft dark:border-ink-700/70 dark:bg-ink-800/70">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">Total Penerima</p>
                    <p class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ number_format($totalPenerima) }}</p>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">siswa penerima PIP</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-siskedo-md bg-brand-50 text-brand-600 dark:bg-brand-900/40 dark:text-brand-300">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 0 0-3-3.87M9 20H4v-2a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v2Zm8-13a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM9 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                </span>
            </div>
            <div class="flex items-start justify-between gap-3 rounded-siskedo-lg border border-ink-200/80 bg-white p-3.5 shadow-siskedo-soft dark:border-ink-700/70 dark:bg-ink-800/70">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">Sudah Diambil</p>
                    <p class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ number_format($totalSudahDiambil) }}</p>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">{{ number_format($totalBelumDiambil) }} belum diambil</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-siskedo-md bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-300">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                </span>
            </div>
            <div class="flex items-start justify-between gap-3 rounded-siskedo-lg border border-ink-200/80 bg-white p-3.5 shadow-siskedo-soft dark:border-ink-700/70 dark:bg-ink-800/70">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-300">Sudah Dicetak</p>
                    <p class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ number_format($totalSudahDicetak) }}</p>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">{{ number_format($totalBelumDicetak) }} belum dicetak</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-siskedo-md bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-300">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 14h12v8H6z"/></svg>
                </span>
            </div>
            <div class="flex items-start justify-between gap-3 rounded-siskedo-lg border border-ink-200/80 bg-white p-3.5 shadow-siskedo-soft dark:border-ink-700/70 dark:bg-ink-800/70">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-sky-700 dark:text-sky-300">Dana Cair</p>
                    <p class="mt-1 text-lg font-bold leading-8 text-ink-900 dark:text-white sm:text-xl">Rp {{ $totalDana }}</p>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">{{ number_format($totalCair) }} penerima cair</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-siskedo-md bg-sky-50 text-sky-600 dark:bg-sky-900/30 dark:text-sky-300">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18v10H3zM3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2M16 13h2"/></svg>
                </span>
            </div>
        </div>
    </section>

    <!-- Daftar Penerima -->
    <x-ui.card>
        <!-- Filter: tahun dulu, lalu tahap -->
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:flex-wrap">
            <div class="flex flex-col gap-1">
                <label for="filter-tahun" class="text-xs font-medium text-ink-500 dark:text-ink-400">Tahun</label>
                <select id="filter-tahun" wire:model.live="tahun"
                        class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">— Pilih Tahun —</option>
                    <option value="semua" {{ $tahun === 'semua' ? 'selected' : '' }}>Semua Tahun</option>
                    @foreach($tahunOptions as $t)
                        <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label for="filter-tahap" class="text-xs font-medium text-ink-500 dark:text-ink-400">Tahap</label>
                <select id="filter-tahap" wire:model.live="tahap" @disabled($tahun === '' || $tahun === 'semua')
                        class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-60 dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua Tahap</option>
                    @foreach($tahapOptions as $tp)
                        <option value="{{ $tp }}">{{ $tp }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label for="filter-kelas" class="text-xs font-medium text-ink-500 dark:text-ink-400">Kelas</label>
                <select id="filter-kelas" wire:model.live="kelas" @disabled($tahun === '')
                        class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-60 dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua Kelas</option>
                    @foreach($kelasOptions as $kunci => $labelKelas)
                        <option value="{{ $kunci }}">{{ $labelKelas }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label for="filter-status" class="text-xs font-medium text-ink-500 dark:text-ink-400">Status Bantuan</label>
                <select id="filter-status" wire:model.live="statusCair"
                        class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="semua">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="verifikasi">Verifikasi</option>
                    <option value="cair">Sudah Cair</option>
                    <option value="tolak">Tolak</option>
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label for="filter-ambil" class="text-xs font-medium text-ink-500 dark:text-ink-400">Pengambilan</label>
                <select id="filter-ambil" wire:model.live="statusAmbil"
                        class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="semua">Semua</option>
                    <option value="sudah">Sudah Diambil</option>
                    <option value="belum">Belum Diambil</option>
                </select>
            </div>

            <div class="flex flex-1 flex-col gap-1 lg:max-w-xs">
                <label for="filter-cari" class="text-xs font-medium text-ink-500 dark:text-ink-400">Cari</label>
                <input id="filter-cari" wire:model.live.debounce.300ms="q" type="search"
                       placeholder="NISN / NIPD / Nama..."
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
            </div>

            <div class="flex flex-col justify-end gap-1">
                <span class="text-xs font-medium text-ink-500 dark:text-ink-400 lg:opacity-0" aria-hidden="true">Aksi</span>
                <button type="button"
                        wire:click="cetakMasal"
                        wire:loading.attr="disabled"
                        wire:target="cetakMasal"
                        @disabled(! $cetakMasalEnabled)
                        title="{{ $cetakMasalEnabled ? 'Cetak semua surat keterangan dalam satu file PDF' : 'Pilih Tahun dan Tahap terlebih dahulu' }}"
                        class="inline-flex items-center gap-2 rounded-siskedo-md border border-brand-200 bg-brand-50 px-3 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-100 disabled:cursor-not-allowed disabled:border-ink-200 disabled:bg-ink-100 disabled:text-ink-400 dark:border-brand-800 dark:bg-brand-900/20 dark:text-brand-300 dark:hover:bg-brand-900/30 dark:disabled:border-ink-700 dark:disabled:bg-ink-800 dark:disabled:text-ink-500">
                    <svg wire:loading.remove wire:target="cetakMasal" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 14h12v8H6z"/>
                    </svg>
                    <svg wire:loading wire:target="cetakMasal" class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="cetakMasal">Cetak Masal</span>
                    <span wire:loading wire:target="cetakMasal">Menyiapkan...</span>
                </button>
            </div>
        </div>

        <!-- Tabel -->
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-ink-500 dark:text-ink-400">
                @if($records && $records->total() > 0)
                    Menampilkan {{ $records->firstItem() }}-{{ $records->lastItem() }} dari {{ $records->total() }} penerima
                @else
                    &nbsp;
                @endif
            </div>
            <div class="flex items-center gap-2">
                <label for="per-page" class="text-xs text-ink-500 dark:text-ink-400">Per halaman</label>
                <select id="per-page" wire:model.live="perPage"
                        class="rounded-siskedo-md border border-ink-200 bg-white px-2 py-1.5 text-xs dark:border-ink-700 dark:bg-ink-900">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        <div class="mt-2 overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2 pr-3">Nama Lengkap</th>
                        <th class="py-2 pr-3">NISN / NIPD</th>
                        <th class="py-2 pr-3">Kelas</th>
                        <th class="py-2 pr-3">Jenis</th>
                        <th class="py-2 pr-3">Tahap</th>
                        <th class="py-2 pr-3">Tahun</th>
                        <th class="py-2 pr-3">Besaran (Rp)</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 pr-3">Pengambilan</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($tahun === '')
                        <tr>
                            <td colspan="10" class="py-10 text-center text-sm text-ink-500">
                                @if(empty($tahunOptions))
                                    Belum ada data bantuan.
                                    <button type="button" wire:click="bukaModalImport" class="font-medium text-brand-600 hover:underline">Import Excel untuk mulai.</button>
                                @else
                                    Silakan pilih <span class="font-medium">tahun</span> terlebih dahulu untuk menampilkan daftar penerima.
                                @endif
                            </td>
                        </tr>
                    @elseif(!$records || $records->isEmpty())
                        <tr>
                            <td colspan="10" class="py-10 text-center text-sm text-ink-500">
                                Tidak ada penerima bantuan untuk filter yang dipilih.
                                <button type="button" wire:click="bukaModalImport" class="font-medium text-brand-600 hover:underline">Import Excel</button>
                            </td>
                        </tr>
                    @else
                        @foreach($records as $rec)
                            <tr wire:key="bantuan-{{ $rec->id }}" class="border-b border-ink-100 last:border-0 dark:border-ink-800 {{ $rec->sudah_diambil ? 'bg-brand-50/40 dark:bg-brand-900/10' : '' }}">
                                <td class="py-2 pr-3">
                                    <div class="font-medium text-ink-800 dark:text-ink-100">{{ $rec->siswa?->nama_lengkap ?? '-' }}</div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs text-ink-400">{{ $rec->siswa?->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                                        @if($rec->isNominasi())
                                            <x-ui.badge color="amber">Nominasi</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                    <div>{{ $rec->nisn ?? $rec->siswa?->nisn ?? '-' }}</div>
                                    <div class="text-ink-400">NIPD: {{ $rec->siswa?->nipd ?? '-' }}</div>
                                </td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $rec->kelasLabel() }}</td>
                                <td class="py-2 pr-3">
                                    <x-ui.badge color="brand">{{ $rec->programBantuan?->kode ?? 'PIP' }}</x-ui.badge>
                                </td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $rec->tahap ?: '-' }}</td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $rec->tahun_terima }}</td>
                                <td class="py-2 pr-3 text-xs font-semibold text-ink-700 dark:text-ink-200">
                                    Rp {{ number_format($rec->besaran_dana ?? 0, 2, ',', '.') }}
                                </td>
                                <td class="py-2 pr-3">
                                    @php
                                        $statusLabel = ucfirst($rec->status ?? '-');
                                        $statusColor = match ($rec->status ?? '-') {
                                            'aktif' => 'brand',
                                            'verifikasi' => 'amber',
                                            'cair' => 'emerald',
                                            'tolak' => 'red',
                                            default => 'brand',
                                        };
                                    @endphp
                                    <x-ui.badge :color="$statusColor">{{ $statusLabel }}</x-ui.badge>
                                </td>
                                <td class="py-2 pr-3">
                                    @if($rec->sudah_diambil)
                                        <flux:tooltip content="Sudah diambil" class="inline-flex">
                                            <button type="button" wire:click="toggleSudahDiambil({{ $rec->id }})"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 hover:bg-emerald-200 dark:bg-emerald-900/40 dark:text-emerald-300"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            </button>
                                        </flux:tooltip>
                                    @else
                                        <flux:tooltip content="Belum diambil" class="inline-flex">
                                            <button type="button" wire:click="toggleSudahDiambil({{ $rec->id }})"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-ink-100 text-ink-400 hover:bg-ink-200 dark:bg-ink-800 dark:text-ink-500"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                        </flux:tooltip>
                                    @endif
                                </td>
                                <td class="py-2 text-right">
                                    <div class="flex justify-end gap-2">
                                        @php
                                            $isNominasi = $rec->isNominasi();
                                            $cetakLabel = $isNominasi
                                                ? ($rec->sudah_dicetak ? 'Sudah dicetak (surat aktivasi nominasi, klik unduh ulang)' : 'Cetak dan unduh surat aktivasi SimPel (Nominasi)')
                                                : ($rec->sudah_dicetak ? 'Sudah dicetak (klik untuk unduh ulang)' : 'Cetak dan unduh surat keterangan');
                                            $cetakClass = $isNominasi
                                                ? ($rec->sudah_dicetak
                                                    ? 'border-amber-300 bg-amber-100 text-amber-800 hover:bg-amber-200 dark:border-amber-700 dark:bg-amber-900/30 dark:text-amber-200'
                                                    : 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300')
                                                : ($rec->sudah_dicetak
                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300'
                                                    : 'border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100 dark:border-brand-800 dark:bg-brand-900/20 dark:text-brand-300');
                                        @endphp
                                        <flux:tooltip content="{{ $cetakLabel }}">
                                            <button type="button"
                                                    wire:click="cetakSurat({{ $rec->id }})"
                                                    wire:loading.attr="disabled" wire:target="cetakSurat({{ $rec->id }})"
                                                    class="relative inline-flex h-8 w-8 items-center justify-center rounded-siskedo-md border disabled:cursor-wait disabled:opacity-70 {{ $cetakClass }}">
                                                <svg wire:loading.remove wire:target="cetakSurat({{ $rec->id }})" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 14h12v8H6z"/>
                                                </svg>
                                                <svg wire:loading wire:target="cetakSurat({{ $rec->id }})" class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                                </svg>
                                                @if($rec->sudah_dicetak)
                                                    <span wire:loading.remove wire:target="cetakSurat({{ $rec->id }})" class="absolute -top-1 -right-1 h-2.5 w-2.5 rounded-full {{ $isNominasi ? 'bg-amber-500' : 'bg-emerald-500' }} ring-2 ring-white dark:ring-ink-900"></span>
                                                @endif
                                            </button>
                                        </flux:tooltip>

                                        <flux:tooltip content="Hapus data bantuan">
                                            <button type="button"
                                                    wire:click="konfirmasiHapusBantuan({{ $rec->id }})"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-siskedo-md border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300 dark:hover:bg-rose-900/30">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7h6m-7 0V5a1 1 0 011-1h4a1 1 0 011 1v2"/>
                                                </svg>
                                            </button>
                                        </flux:tooltip>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>

        @if($records && $records->isNotEmpty())
            <div class="mt-4">
                {{ $records->links() }}
            </div>
        @endif
    </x-ui.card>

    <!-- Modal Import -->
    @if($showImportModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-ink-800 dark:text-ink-100">Import Bantuan Excel</h3>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Unggah file Excel hasil unduh dari web SIPINTAR (format .xlsx / .xls). Data dicocokkan dengan siswa SISKEDO berdasarkan NISN (atau UUID peserta didik).</p>
                    </div>
                    <button type="button" wire:click="tutupModalImport" class="text-xl leading-none text-ink-400 hover:text-ink-600">&times;</button>
                </div>

                <form wire:submit.prevent="prosesImport" class="space-y-3">
                    <input
                        type="file"
                        wire:model="file"
                        accept=".xlsx,.xls,.csv"
                        class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-700 file:mr-3 file:rounded-siskedo-sm file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:file:bg-brand-900/30 dark:file:text-brand-300"
                    />
                    @error('file')
                        <p class="text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror

                    @if($importResultFilename)
                        <p class="text-xs text-ink-500 dark:text-ink-400">Log error: {{ $importResultFilename }}</p>
                    @endif

                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" wire:click="tutupModalImport"
                                class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="prosesImport"
                                class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">
                            <span wire:loading.remove wire:target="prosesImport">Proses Import</span>
                            <span wire:loading wire:target="prosesImport">Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Konfirmasi Hapus (Flux) -->
    <flux:modal name="konfirmasi-hapus-bantuan" class="max-w-md">
        <div class="space-y-4">
            <div>
                <h3 class="text-base font-semibold text-ink-800 dark:text-ink-100">Hapus Data Bantuan</h3>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">
                    Data bantuan ini akan dihapus dari daftar penerima. <strong>Data induk siswa tidak akan terhapus.</strong>
                </p>
            </div>

            @if($bantuanHapusInfo)
                <div class="rounded-siskedo-md border border-ink-100 bg-ink-50 p-3 text-sm dark:border-ink-800 dark:bg-ink-800/40">
                    <p class="font-medium text-ink-800 dark:text-ink-100">{{ $bantuanHapusInfo['nama'] ?? '-' }}</p>
                    <p class="text-xs text-ink-500 dark:text-ink-400">
                        {{ $bantuanHapusInfo['jenis'] ?? '-' }} · {{ $bantuanHapusInfo['tahun'] ?? '-' }} · {{ $bantuanHapusInfo['tahap'] ?? '-' }}
                    </p>
                </div>
            @endif

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost" type="button">Batal</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="hapusBantuan" wire:loading.attr="disabled" wire:target="hapusBantuan">
                    <span wire:loading.remove wire:target="hapusBantuan">Hapus Data</span>
                    <span wire:loading wire:target="hapusBantuan">Menghapus...</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
