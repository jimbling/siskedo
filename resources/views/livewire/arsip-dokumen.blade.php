<div class="space-y-6">
    {{-- Header --}}
    <x-ui.page-header title="Arsip & Progres Dokumen"
        description="Kelola arsip dokumen peserta didik dan pantau kelengkapan dokumen wajib.">
        {{-- Filter status --}}
        <div class="inline-flex items-center rounded-siskedo-md border border-ink-200 bg-white p-1 text-xs dark:border-ink-700 dark:bg-ink-900">
            <button type="button" wire:click="setStatusFilter('')"
                class="rounded px-2.5 py-1 font-medium transition {{ $statusFilter === '' ? 'bg-brand-600 text-white shadow-sm' : 'text-ink-600 hover:bg-ink-100 dark:text-ink-300 dark:hover:bg-ink-800' }}">
                Semua
            </button>
            <button type="button" wire:click="setStatusFilter('lengkap')"
                class="rounded px-2.5 py-1 font-medium transition {{ $statusFilter === 'lengkap' ? 'bg-brand-600 text-white shadow-sm' : 'text-ink-600 hover:bg-ink-100 dark:text-ink-300 dark:hover:bg-ink-800' }}">
                Lengkap
            </button>
            <button type="button" wire:click="setStatusFilter('belum')"
                class="rounded px-2.5 py-1 font-medium transition {{ $statusFilter === 'belum' ? 'bg-amber-500 text-white shadow-sm' : 'text-ink-600 hover:bg-ink-100 dark:text-ink-300 dark:hover:bg-ink-800' }}">
                Belum Lengkap
            </button>
        </div>
    </x-ui.page-header>

    {{-- Ringkasan statistik --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-ui.stat-card label="Total Peserta Didik" :value="$totalSiswa" icon="user-group" tone="brand" />
        <x-ui.stat-card label="Dokumen Lengkap" :value="$lengkapCount" icon="document" tone="brand" />
        <x-ui.stat-card label="Perlu Dilengkapi" :value="$belumCount" icon="exclamation" tone="amber" />
    </div>

    {{-- Layout dua kolom --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- KIRI: daftar peserta didik --}}
        <div class="lg:col-span-7">
            <div class="siskedo-card p-6">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-ink-900 dark:text-white">Daftar Peserta Didik</h3>
                        <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Klik nama siswa untuk memantau progres dokumen di kolom kanan.</p>
                    </div>
                    <span class="text-xs text-ink-500 dark:text-ink-400">{{ $siswas->total() }} siswa</span>
                </div>

                {{-- Pencarian --}}
                <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label for="arsip-cari" class="sr-only">Cari peserta didik</label>
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                        </svg>
                        <input id="arsip-cari" wire:model.live.debounce.400ms="q" type="search"
                            placeholder="Cari nama, NIPD, atau NISN..."
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white py-2.5 pl-9 pr-3 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 dark:placeholder:text-ink-400" />
                    </div>
                    <select wire:model.live="verifikasi" aria-label="Filter verifikasi dokumen"
                        class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200">
                        <option value="">Semua verifikasi</option>
                        <option value="menunggu">Ada dokumen menunggu verifikasi</option>
                    </select>
                </div>

                @if ($statusFilter !== '' || $cakupan !== '' || $verifikasi !== '' || $q !== '')
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-ink-500 dark:text-ink-400">
                        <span>Filter aktif:</span>
                        @if ($statusFilter !== '')
                            <span class="rounded-full bg-ink-100 px-2 py-0.5 font-medium text-ink-600 dark:bg-ink-800 dark:text-ink-300">
                                {{ $statusFilter === 'lengkap' ? 'Dokumen lengkap' : 'Belum lengkap' }}
                            </span>
                        @endif
                        @if ($cakupan === 'aktif')
                            <span class="rounded-full bg-brand-50 px-2 py-0.5 font-medium text-brand-700 dark:bg-brand-900/30 dark:text-brand-300">Hanya siswa aktif</span>
                        @endif
                        @if ($verifikasi === 'menunggu')
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 font-medium text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">Ada dokumen menunggu verifikasi</span>
                        @endif
                        @if ($q !== '')
                            <span class="rounded-full bg-ink-100 px-2 py-0.5 font-medium text-ink-600 dark:bg-ink-800 dark:text-ink-300">Cari: {{ $q }}</span>
                        @endif
                        <button type="button" wire:click="resetFilter" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">Reset filter</button>
                    </div>
                @endif

                {{-- Daftar --}}
                <div class="mt-4 min-h-[12rem]">
                    @if ($siswas->count() > 0)
                        <ul class="divide-y divide-ink-100 dark:divide-ink-800" role="list">
                            @foreach ($siswas as $s)
                                @php $isSelected = $selectedUuid === $s['uuid']; @endphp
                                <li wire:key="siswa-{{ $s['uuid'] }}">
                                    <button type="button" wire:click="pilihSiswa('{{ $s['uuid'] }}')"
                                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                        class="group flex w-full items-center gap-3 px-2 py-3 text-left transition hover:bg-ink-50 dark:hover:bg-ink-800/60 @if ($isSelected) rounded-siskedo-md bg-brand-50/70 ring-1 ring-brand-200 dark:bg-brand-900/20 dark:ring-brand-800 @endif">
                                        {{-- Avatar --}}
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700 dark:bg-brand-900/40 dark:text-brand-300">
                                            {{ strtoupper(mb_substr($s['nama'], 0, 1)) }}
                                        </span>

                                        {{-- Info --}}
                                        <span class="min-w-0 flex-1">
                                            <span class="flex items-center gap-2">
                                                <span class="truncate text-sm font-medium text-ink-900 dark:text-white">{{ $s['nama'] }}</span>
                                                @if ($s['status'] !== 'aktif')
                                                    <x-ui.badge color="gray">Tidak Aktif</x-ui.badge>
                                                @endif
                                            </span>
                                            <span class="mt-0.5 block text-xs text-ink-500 dark:text-ink-400">
                                                NIPD {{ $s['nipd'] }} &middot; NISN {{ $s['nisn'] }}
                                            </span>
                                            <span class="mt-1.5 flex items-center gap-2">
                                                <span class="h-1.5 w-full max-w-[10rem] overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                                                    <span class="block h-full rounded-full {{ $s['lengkap'] ? 'bg-brand-500' : 'bg-amber-400' }}" style="width: {{ $s['persen'] }}%"></span>
                                                </span>
                                                <span class="text-[11px] font-medium text-ink-500 dark:text-ink-400">{{ $s['uploaded'] }}/{{ $s['required'] }}</span>
                                            </span>
                                        </span>

                                        {{-- Status --}}
                                        <span class="flex shrink-0 flex-col items-end gap-1.5">
                                            <x-ui.badge color="{{ $s['lengkap'] ? 'green' : 'amber' }}" dot="true">
                                                {{ $s['lengkap'] ? 'Lengkap' : ' Belum' }}
                                            </x-ui.badge>
                                            <svg class="h-4 w-4 text-ink-300 transition group-hover:translate-x-0.5 group-hover:text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                                            </svg>
                                        </span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-4">
                            {{ $siswas->links() }}
                        </div>
                    @else
                        <x-ui.empty-state title="Tidak ada peserta didik"
                            description="Belum ada data yang cocok dengan pencarian atau filter saat ini." icon="search" />
                    @endif
                </div>
            </div>
        </div>

        {{-- KANAN: detail & progres dokumen --}}
        <div class="lg:col-span-5">
            @if ($selected)
                <div class="siskedo-card p-6">
                    {{-- Kepala detail --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-brand-100 text-base font-semibold text-brand-700 dark:bg-brand-900/40 dark:text-brand-300">
                                {{ strtoupper(mb_substr($selected->nama_lengkap, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-semibold text-ink-900 dark:text-white">{{ $selected->nama_lengkap }}</h3>
                                <p class="text-xs text-ink-500 dark:text-ink-400">
                                    NIPD {{ $selected->nipd ?: '-' }} &middot; NISN {{ $selected->nisn ?: '-' }}
                                </p>
                            </div>
                        </div>
                        <button type="button" wire:click="clearSelection"
                            class="rounded p-1 text-ink-400 transition hover:bg-ink-100 hover:text-ink-600 dark:hover:bg-ink-800"
                            aria-label="Tutup detail">
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Progres --}}
                    <div class="mt-5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-ink-600 dark:text-ink-300">Kelengkapan dokumen wajib</span>
                            <span class="font-semibold {{ $selectedUploaded >= $requiredCount ? 'text-brand-600' : 'text-amber-600' }}">
                                {{ $selectedUploaded }}/{{ $requiredCount }}
                            </span>
                        </div>
                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                            <div class="h-full rounded-full {{ $selectedUploaded >= $requiredCount ? 'bg-brand-500' : 'bg-amber-400' }}"
                                style="width: {{ $requiredCount > 0 ? round($selectedUploaded / $requiredCount * 100) : 100 }}%"></div>
                        </div>
                    </div>

                    {{-- Checklist dokumen wajib --}}
                    <div class="mt-5">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">Dokumen Wajib</h4>
                        <ul class="mt-2 space-y-2">
                            @foreach ($required as $kode)
                                @php
                                    $doc = $selectedDocs->firstWhere('jenis', $kode);
                                    $ada = $doc && $doc->file_path;
                                @endphp
                                <li class="flex items-center justify-between gap-3 rounded-siskedo-md border border-ink-100 px-3 py-2 dark:border-ink-800">
                                    <div class="flex items-center gap-2">
                                        @if ($ada)
                                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 text-brand-700 dark:bg-brand-900/40 dark:text-brand-300">
                                                <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                                                </svg>
                                            </span>
                                        @else
                                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                                                <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01" />
                                                </svg>
                                            </span>
                                        @endif
                                        <div>
                                            <p class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $jenisLabels[$kode] ?? $kode }}</p>
                                            <p class="text-[11px] text-ink-500 dark:text-ink-400">
                                                @if ($ada)
                                                    {{ $doc->nomor ?: 'Tersimpan' }}
                                                    @if ($doc->is_verified)
                                                        &middot; terverifikasi
                                                    @else
                                                        &middot; belum diverifikasi
                                                    @endif
                                                @else
                                                    Belum diunggah
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Dokumen terunggah --}}
                    <div class="mt-5">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">Berkas Dokumen</h4>
                        <div class="mt-2 space-y-2">
                            @forelse ($selectedDocs as $d)
                                <div wire:key="dok-{{ $d->id }}" class="flex items-center justify-between gap-3 rounded-siskedo-md border border-ink-100 px-3 py-2 dark:border-ink-800">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-ink-800 dark:text-ink-100">{{ $d->jenis_label }}</p>
                                        <p class="text-[11px] text-ink-500 dark:text-ink-400">
                                            {{ $d->tanggal_terbit ? $d->tanggal_terbit->format('d/m/Y') : 'Tanpa tanggal' }}
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1.5 flex-wrap">
                                        @if ($d->file_path)
                                            <x-ui.badge color="{{ $d->is_verified ? 'green' : 'amber' }}">
                                                {{ $d->is_verified ? 'Verified' : 'Menunggu' }}
                                            </x-ui.badge>
                                            <a href="{{ route('dokumen.preview', $d) }}" target="_blank" rel="noopener"
                                                class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 transition hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800"
                                                title="Lihat Pratinjau">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                                </svg>
                                            </a>
                                            <a href="{{ route('dokumen.download', $d) }}"
                                                class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 transition hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800"
                                                title="Unduh">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                                                </svg>
                                            </a>
                                        @else
                                            <x-ui.badge color="gray">Tanpa berkas</x-ui.badge>
                                        @endif
                                        {{-- Aksi tambahan: verifikasi & hapus --}}
                                        <div class="flex items-center gap-1">
                                            @can('dokumen.verify')
                                                @if ($d->is_verified)
                                                    <button wire:click="batalkanVerifikasi('{{ $d->id }}')" class="rounded border border-ink-200 px-1.5 py-0.5 text-[10px] text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800"
                                                        title="Batal verifikasi">
                                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                    </button>
                                                @else
                                                    <button wire:click="verifikasi('{{ $d->id }}')" class="rounded border border-green-200 px-1.5 py-0.5 text-[10px] text-green-700 hover:bg-green-50 dark:border-green-800 dark:text-green-300 dark:hover:bg-green-900/20"
                                                        title="Verifikasi">
                                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                                                        </svg>
                                                    </button>
                                                @endif
                                            @endif
                                            {{-- Hapus dokumen (hanya jika ada siswa terpilih) --}}
                                            @if ($selectedUuid)
                                                <button wire:click="bukaModalHapus('{{ $d->id }}')" class="rounded border border-rose-200 px-1.5 py-0.5 text-[10px] text-rose-700 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-300 dark:hover:bg-rose-950/40"
                                                    title="Hapus dokumen">
                                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-siskedo-md border border-dashed border-ink-200 px-3 py-4 text-center text-xs text-ink-500 dark:border-ink-700 dark:text-ink-400">
                                    Belum ada dokumen yang diunggah untuk siswa ini.
                                </p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Aksi --}}
                    <div class="mt-6 flex flex-col gap-2 sm:flex-row">
                        <button type="button" wire:click="bukaModalDokumen"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700 disabled:opacity-50">
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                            </svg>
                            Lengkapi Dokumen
                        </button>
                    </div>

                    {{-- Modal unggah dokumen --}}
                    @if($showDokumenModal)
                    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
                        <div class="w-full max-w-md rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">Unggah Dokumen</h3>
                                <button type="button" wire:click="tutupModalDokumen" class="text-ink-400 hover:text-ink-600">&times;</button>
                            </div>

                            <div class="space-y-3">
                                <label class="block">
                                    <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Jenis Dokumen <span class="text-red-500">*</span></span>
                                    <select wire:model="jenisDokumen"
                                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                        @foreach(\App\Models\DokumenSiswa::JENIS as $kode => $label)
                                            <option value="{{ $kode }}">{{ $label }}@if(in_array($kode, \App\Models\DokumenSiswa::JENIS_WAJIB, true)) (wajib)@endif</option>
                                        @endforeach
                                    </select>
                                    @error('jenisDokumen') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                                </label>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <label class="block">
                                        <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Nomor Dokumen</span>
                                        <input type="text" wire:model="nomorDokumen" placeholder="Opsional"
                                               class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                                        @error('nomorDokumen') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                                    </label>
                                    <label class="block">
                                        <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Tanggal Terbit</span>
                                        <input type="date" wire:model="tanggalDokumen"
                                               class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                                        @error('tanggalDokumen') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                                    </label>
                                </div>

                                <label class="block">
                                    <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">File Dokumen <span class="text-red-500">*</span></span>
                                    <input type="file" wire:model="fileDokumen" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                           class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-ink-300 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
                                    <span class="mt-1 block text-xs text-ink-400">PDF/JPG/PNG/WebP, maks 5 MB.</span>
                                    @error('fileDokumen') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                                    <div wire:loading wire:target="fileDokumen" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
                                </label>
                            </div>

                            <div class="mt-4 flex justify-end gap-2">
                                <button type="button" wire:click="tutupModalDokumen" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                                <button type="button" wire:click="uploadDokumen" wire:loading.attr="disabled"
                                        class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                                    Unggah
                                </button>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            @else
                <div class="siskedo-card flex h-full flex-col p-6">
                    <div class="flex flex-1 flex-col items-center justify-center py-8 text-center">
                        <div class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-50 text-brand-600 dark:bg-brand-900/30 dark:text-brand-300">
                            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l4.414 4.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" />
                            </svg>
                        </div>
                        <h3 class="mt-3 text-sm font-semibold text-ink-900 dark:text-white">Pilih peserta didik</h3>
                        <p class="mt-1 max-w-xs text-xs text-ink-500 dark:text-ink-400">
                            Klik salah satu nama di kolom kiri untuk melihat rincian dan progres dokumennya.
                        </p>
                    </div>

                    <div class="mt-4 rounded-siskedo-md bg-ink-50 p-4 dark:bg-ink-800/50">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">Dokumen wajib</p>
                        <ul class="mt-2 space-y-1">
                            @foreach ($required as $kode)
                                <li class="flex items-center gap-2 text-sm text-ink-700 dark:text-ink-200">
                                    <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                                    {{ $jenisLabels[$kode] ?? $kode }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal konfirmasi hapus dokumen (Flux UI) --}}
    <flux:modal name="hapus-dokumen">
        <div class="w-full">
            <flux:heading size="lg">Konfirmasi Hapus Dokumen</flux:heading>
            <flux:text class="mt-2">Yakin menghapus dokumen ini? Tindakan ini tidak dapat dibatalkan.</flux:text>
            <div class="mt-4 flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="button" wire:click="hapusDokumenConfirmed" variant="danger">Hapus Dokumen</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
