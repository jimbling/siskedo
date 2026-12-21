<div class="space-y-6">
    <x-ui.page-header title="Bantuan Lainnya" description="Manajemen penerima bantuan non-PIP (BSM, SIABAZKu, KIP, PKH, KKS, dll.). Daftar, tambah, edit, hapus data penerima, dan cetak surat keterangan.">
        <div class="flex items-center gap-2">
            @can('referensi.manage')
                <a href="{{ route('referensi.program_bantuan') }}" wire:navigate
                   class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                    Kelola Jenis
                </a>
            @endcan
            <button type="button" wire:click="cetakMasal"
                    wire:loading.attr="disabled" wire:target="cetakMasal"
                    @disabled(!$records || $records->isEmpty())
                    title="{{ $records && $records->isNotEmpty() ? 'Cetak surat keterangan untuk semua penerima sesuai filter aktif' : 'Tidak ada data untuk dicetak' }}"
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
            <button type="button" wire:click="bukaForm" class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Tambah Penerima
            </button>
        </div>
    </x-ui.page-header>

    {{-- Filter bar --}}
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 mb-4">
        <div class="flex flex-col gap-1">
            <label for="filter-q" class="text-xs font-medium text-ink-500 dark:text-ink-400">Cari</label>
            <input id="filter-q" wire:model.live.debounce.500ms="q"
                   placeholder="NISN / NIPD / Nama..."
                   class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
        </div>

        <div class="flex flex-col gap-1">
            <label for="filter-program" class="text-xs font-medium text-ink-500 dark:text-ink-400">Jenis Bantuan</label>
            <select id="filter-program" wire:model.live="programFilter"
                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="">— Semua Jenis —</option>
                @foreach($programs as $prog)
                    <option value="{{ $prog->id }}" {{ $programFilter == $prog->id ? 'selected' : '' }}>{{ $prog->label }} ({{ $prog->kode }})</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-1">
            <label for="filter-tahun" class="text-xs font-medium text-ink-500 dark:text-ink-400">Tahun</label>
            <input type="number" id="filter-tahun" wire:model.number="tahunFilter"
                   min="2000" max="2100"
                   class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
        </div>

        <div class="flex flex-col gap-1">
            <label for="filter-status" class="text-xs font-medium text-ink-500 dark:text-ink-400">Status</label>
            <select id="filter-status" wire:model.live="statusFilter"
                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="semua">Semua</option>
                <option value="aktif">Aktif</option>
                <option value="verifikasi">Verifikasi</option>
                <option value="cair">Sudah Cair</option>
                <option value="tolak">Tolak</option>
            </select>
        </div>
    </div>

    {{-- Statistik per jenis (singkat) --}}
    @if(collect($perJenis)->isNotEmpty())
        <x-ui.card class="mb-4">
            <h2 class="mb-3 text-base font-semibold text-ink-900 dark:text-white">Jumlah Penerima per Jenis</h2>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($perJenis as $prog)
                    <div class="rounded-siskedo-md border border-ink-100 bg-ink-50 p-3 dark:border-ink-800 dark:bg-ink-800/40">
                        <p class="text-xs font-medium uppercase tracking-wide text-ink-500 dark:text-ink-400">{{ $prog['label'] }}</p>
                        <p class="mt-1 font-bold text-ink-900 dark:text-white">{{ $prog['n'] }}</p>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- Tabel Penerima --}}
    <x-ui.card>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2 pr-3">Nama Lengkap</th>
                        <th class="py-2 pr-3">NISN / NIPD</th>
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
                    @if($tahunFilter === '' && empty($records))
                        <tr>
                            <td colspan="9" class="py-10 text-center text-sm text-ink-500">
                                Silakan pilih <span class="font-medium">tahun</span> dan/atau <span class="font-medium">jenis bantuan</span> untuk menampilkan daftar penerima.
                            </td>
                        </tr>
                    @elseif(!$records || $records->isEmpty())
                        <tr>
                            <td colspan="9" class="py-10 text-center text-sm text-ink-500">
                                Tidak ada penerima bantuan untuk filter yang dipilih.
                            </td>
                        </tr>
                    @else
                        @foreach($records as $rec)
                            <tr wire:key="bantuan-{{ $rec->id }}" class="border-b border-ink-100 last:border-0 dark:border-ink-800 {{ $rec->sudah_diambil ? 'bg-brand-50/40 dark:bg-brand-900/10' : '' }}">
                                <td class="py-2 pr-3">
                                    <div class="font-medium text-ink-800 dark:text-ink-100">{{ $rec->siswa?->nama_lengkap ?? '-' }}</div>
                                    <div class="text-xs text-ink-400">{{ $rec->siswa?->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                                </td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                    <div>{{ $rec->nisn ?? $rec->siswa?->nisn ?? '-' }}</div>
                                    <div class="text-ink-400">NIPD: {{ $rec->siswa?->nipd ?? '-' }}</div>
                                </td>
                                <td class="py-2 pr-3">
                                    <x-ui.badge color="brand">{{ $rec->programBantuan?->kode ?? '-' }}</x-ui.badge>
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
                                            $cetakLabel = $rec->sudah_dicetak
                                                ? 'Sudah dicetak (klik untuk cetak ulang)'
                                                : 'Cetak surat keterangan';
                                            $cetakClass = $rec->sudah_dicetak
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300'
                                                : 'border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100 dark:border-brand-800 dark:bg-brand-900/20 dark:text-brand-300';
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
                                                    <span wire:loading.remove wire:target="cetakSurat({{ $rec->id }})" class="absolute -top-1 -right-1 h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-ink-900"></span>
                                                @endif
                                            </button>
                                        </flux:tooltip>

                                        <flux:tooltip content="Edit data bantuan">
                                            <button type="button"
                                                    wire:click="bukaForm({{ $rec->id }})"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-siskedo-md border border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100 dark:border-brand-800 dark:bg-brand-900/20 dark:text-brand-300 dark:hover:bg-brand-900/30">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/>
                                                </svg>
                                            </button>
                                        </flux:tooltip>

                                        <flux:tooltip content="Hapus data bantuan">
                                            <button type="button"
                                                    wire:click="konfirmasiHapus({{ $rec->id }})"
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

        {{-- Paginasi --}}
        @if($records && $records->isNotEmpty())
            <div class="mt-4">
                {{ $records->links() }}
            </div>
        @endif
    </x-ui.card>

    {{-- Modal Form --}}
    @if($showFormModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="relative w-full max-w-md rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-ink-800 dark:text-ink-100"
                             @if($editingId) style="color:#b91c1c;" @endif>
                            {{ $editingId ? 'Edit Penerima Bantuan' : 'Tambah Penerima Bantuan' }} </h3>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400"
                           @if($editingId) style="color:#b91c1c;" @endif>
                            Mengatur bantuan non-PIP untuk siswa tertentu. Jenis bantuan dipilih dari Daftar Jenis Bantuan di bawah.</p>
                    </div>
                    <button type="button" wire:click="tutupForm" class="text-xl leading-none text-ink-400 hover:text-ink-600">&times;</button>
                </div>

                <form wire:submit.prevent="simpan" class="space-y-3">
                    {{-- Field siswa --}}
                    <div class="relative">
                        <label class="text-sm text-ink-500 dark:text-ink-400 mb-1">Siswa</label>
                        <div class="flex items-center gap-2">
                            <input type="text"
                                   wire:model.live.debounce.500ms="siswaQ"
                                   placeholder="Cari NISN/Nama..."
                                   class="flex-1 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200"
                            />
                            <input type="hidden" wire:model="formSiswaId" />
                            @if($formSiswaId)
                                <button type="button" wire:click="batalPilihSiswa"
                                        class="self-center text-[11px] font-medium text-ink-500 hover:text-ink-700 dark:text-ink-400">Batal</button>
                            @endif
                        </div>
                        @if($formSiswaId === null && !empty($siswaOptions))
                            <div class="absolute z-20 mt-1 w-full max-h-40 overflow-y-auto rounded-siskedo-md border border-ink-200 bg-white shadow-lg dark:border-ink-700 dark:bg-ink-900">
                                @foreach($siswaOptions as $s)
                                    <button type="button"
                                            wire:click="pilihSiswa({{ $s['id'] }})"
                                            class="block w-full px-3 py-2 text-left text-sm text-ink-800 hover:bg-ink-50 dark:text-ink-100 dark:hover:bg-ink-800">
                                        {{ $s['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        @if($formSiswaId)
                            <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">Siswa dipilih dari data induk.</p>
                        @else
                            <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Ketik nama/NISN lalu pilih dari daftar data induk.</p>
                        @endif
                        @error('formSiswaId') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Field program bantuan --}}
                    <div>
                        <label class="text-sm text-ink-500 dark:text-ink-400 mb-1">Jenis Bantuan</label>
                        <select wire:model="formProgramId"
                                class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                            <option value="">— Pilih Jenis Bantuan —</option>
                            @foreach($programs as $prog)
                                <option value="{{ $prog->id }}" {{ $formProgramId == $prog->id ? 'selected' : '' }}>
                                    {{$prog->label}} ({{ $prog->kode }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Field tahun/tahap --}}
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-1">
                            <label for="formTahun" class="text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Terima</label>
                            <input type="number" id="formTahun" wire:model="formTahun"
                                   min="2000" max="2100"
                                   class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200" />
                        </div>

                        <div class="flex flex-col gap-1">
                            <label for="formTahap" class="text-xs font-medium text-ink-500 dark:text-ink-400">Tahap</label>
                            <select id="formTahap" wire:model="formTahap"
                                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="">Semua</option>
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                                <option value="4">4</option>
                            </select>
                        </div>
                    </div>

                    {{-- Nominal & Status --}}
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-ink-500 dark:text-ink-400">Besaran Dana (Rp)</label>
                            <input type="number" wire:model="formBesaran"
                                   min="0" step="1000"
                                   class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200" />
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-ink-500 dark:text-ink-400">Status</label>
                            <select wire:model="formStatus"
                                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="aktif">Aktif</option>
                                <option value="verifikasi">Verifikasi</option>
                                <option value="cair">Sudah Cair</option>
                                <option value="tolak">Tolak</option>
                            </select>
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-ink-500 dark:text-ink-400">Status Cair</label>
                            <select wire:model="formStatusCair"
                                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="aktif">Aktif</option>
                                <option value="verifikasi">Verifikasi</option>
                                <option value="cair">Sudah Cair</option>
                                <option value="tolak">Tolak</option>
                            </select>
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-ink-500 dark:text-ink-400">No Rekening</label>
                            <input type="text" wire:model="formNoRekening"
                                   class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200" />
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-ink-500 dark:text-ink-400">Nama Ibu/Rekening</label>
                            <input type="text" wire:model="formNamaRekening"
                                   class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200" />
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-ink-500 dark:text-ink-400">No Surat Keterangan</label>
                            <input type="text" wire:model="formNomorSk"
                                   class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200" />
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-ink-500 dark:text-ink-400">Tanggal Surat</label>
                            <input type="date" wire:model="formTanggalSk"
                                   class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200" />
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-ink-500 dark:text-ink-400">Keterangan Pencairan</label>
                            <textarea rows="2" wire:model="formKeteranganPencairan"
                                      class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200"></textarea>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-2">
                        <button type="button" wire:click="tutupForm"
                                class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                                class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">
                            <span wire:loading.remove wire:target="simpan">Simpan</span>
                            <span wire:loading wire:target="simpan">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus (Flux) --}}
    <flux:modal name="konfirmasi-hapus-lainnya" class="max-w-md">
        <div class="space-y-4">
            <div>
                <h3 class="text-base font-semibold text-ink-800 dark:text-ink-100">Hapus Data Bantuan</h3>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">
                    Data bantuan ini akan dihapus dari daftar penerima. <strong>Data induk siswa tidak akan terhapus.</strong>
                </p>
            </div>

            @if($deleteInfo)
                <div class="rounded-siskedo-md border border-ink-100 bg-ink-50 p-3 text-sm dark:border-ink-800 dark:bg-ink-800/40">
                    <p class="font-medium text-ink-800 dark:text-ink-100">{{ $deleteInfo['nama'] ?? '-' }}</p>
                    <p class="text-xs text-ink-500 dark:text-ink-400">
                        {{ $deleteInfo['jenis'] ?? '-' }} · {{ $deleteInfo['tahun'] ?? '-' }} · {{ $deleteInfo['tahap'] ?? '-' }}
                    </p>
                </div>
            @endif

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost" type="button">Batal</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="hapus" wire:loading.attr="disabled" wire:target="hapus">
                    <span wire:loading.remove wire:target="hapus">Hapus Data</span>
                    <span wire:loading wire:target="hapus">Menghapus...</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
