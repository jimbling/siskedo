<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
        <a href="{{ route('akademik.mutasi-masuk') }}" wire:navigate class="hover:text-brand-600 dark:hover:text-brand-400">Mutasi Masuk</a>
        <span>/</span>
        <span class="font-medium text-ink-700 dark:text-ink-200">{{ $mutasi->nama_lengkap }}</span>
    </div>

    @if ($mutasi->isDibatalkan())
        <x-ui.alert type="warning">
            <div>
                <p class="font-semibold">Mutasi masuk ini telah dibatalkan</p>
                <p class="mt-0.5 text-xs">
                    Dibatalkan {{ $mutasi->dibatalkan_at?->format('d M Y H:i') ?? '-' }}
                    oleh {{ $mutasi->pembatal?->name ?? 'Sistem' }}.
                    @if ($mutasi->alasan_pembatalan)
                        Alasan: {{ $mutasi->alasan_pembatalan }}
                    @endif
                </p>
            </div>
        </x-ui.alert>
    @endif

    @if ($mutasi->isCocok())
        <x-ui.alert type="success">
            <div>
                <p class="font-semibold">Data sudah cocok dan terkunci</p>
                <p class="mt-0.5 text-xs">
                    Mutasi ini sudah tertaut ke Data Siswa. Fitur ubah dan batal dinonaktifkan;
                    pengelolaan data siswa dilakukan melalui menu Data Siswa / Buku Induk.
                </p>
            </div>
        </x-ui.alert>
    @endif

    @if (! $mutasi->isDibatalkan() && count($identitasKurang) > 0)
        <x-ui.alert type="warning">
            <div>
                <p class="font-semibold">Identitas sekolah belum lengkap untuk surat rekomendasi</p>
                <p class="mt-0.5 text-xs">
                    Lengkapi di Pengaturan &rarr; Identitas Sekolah: {{ implode(', ', $identitasKurang) }}.
                </p>
            </div>
        </x-ui.alert>
    @endif

    {{-- Hero --}}
    <div class="overflow-hidden rounded-siskedo-lg border border-ink-200 bg-white dark:border-ink-700 dark:bg-ink-900">
        <div class="h-24 bg-gradient-to-r from-brand-700 via-brand-600 to-emerald-500"></div>
        <div class="px-5 pb-5">
            <div class="-mt-12 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                    <div class="flex h-28 w-28 shrink-0 items-center justify-center rounded-siskedo-lg border-4 border-white bg-ink-100 text-2xl font-bold text-ink-400 shadow-sm dark:border-ink-900 dark:bg-ink-800">
                        {{ strtoupper(\Illuminate\Support\Str::substr((string) $mutasi->nama_lengkap, 0, 1)) }}
                    </div>
                    <div class="pb-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-bold tracking-tight text-ink-900 dark:text-white">{{ $mutasi->nama_lengkap }}</h1>
                            <x-ui.badge :color="$mutasi->statusBadgeColor()">{{ $mutasi->statusLabel() }}</x-ui.badge>
                            @if ($mutasi->isCocok())
                                <x-ui.badge color="green" :solid="true">Siswa Pindahan</x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">
                            NISN {{ $mutasi->nisn }} &middot; {{ $mutasi->jenisKelaminLabel() }}
                            @if ($mutasi->tanggal_lahir)
                                &middot; {{ $mutasi->tempat_lahir }}, {{ $mutasi->tanggal_lahir->translatedFormat('d F Y') }}
                            @endif
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200">
                                <span class="text-ink-400">Nomor surat</span> {{ $mutasi->nomor_surat }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200">
                                <span class="text-ink-400">TA</span> {{ $mutasi->tahunAjaran?->tahun_ajaran ?? '-' }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200">
                                <span class="text-ink-400">Surat pindah Dapodik</span>
                                {{ $mutasi->punyaSuratPindah() ? 'Sudah diunggah' : 'Belum diunggah' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if (! $mutasi->isDibatalkan())
                        @if ($mutasi->isMenunggu())
                            @can('mutasi_masuk.manage')
                                <button type="button" wire:click="cocokkan" wire:loading.attr="disabled"
                                        class="inline-flex items-center gap-2 rounded-siskedo-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-100 disabled:opacity-50 dark:border-emerald-900/40 dark:bg-emerald-900/20 dark:text-emerald-300 dark:hover:bg-emerald-900/30">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                    Cocokkan dengan Data Siswa
                                </button>
                            @endcan
                        @endif

                        @if ($mutasi->isMenunggu())
                            @can('mutasi_masuk.manage')
                                <a href="{{ route('akademik.mutasi-masuk.edit', ['mutasiMasuk' => $mutasi->uuid]) }}" wire:navigate
                                   class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-semibold text-ink-700 transition-colors hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                                    Ubah Data
                                </a>
                            @endcan
                        @endif

                        <button type="button" wire:click="cetakSurat" wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-700 disabled:opacity-50">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659"/></svg>
                            Cetak Surat Rekomendasi
                        </button>

                        @if (auth()->user()?->can('mutasi_masuk.view'))
                            <a href="{{ route('akademik.mutasi-masuk.surat', ['mutasiMasuk' => $mutasi->uuid, 'preview' => 1]) }}" target="_blank"
                               class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-semibold text-ink-700 transition-colors hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                                Pratinjau
                            </a>
                        @endif

                        @if ($mutasi->isMenunggu())
                            @can('mutasi_masuk.manage')
                                <button type="button" wire:click="bukaBatal"
                                        class="inline-flex items-center gap-2 rounded-siskedo-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100 dark:border-rose-900/40 dark:bg-rose-900/20 dark:text-rose-300 dark:hover:bg-rose-900/30">
                                    Batalkan
                                </button>
                            @endcan
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-8">
            {{-- Detail data --}}
            <x-ui.card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-ink-900 dark:text-white">Data Calon Peserta Didik</h3>
                        <p class="text-xs text-ink-500 dark:text-ink-400">Data yang tercetak pada surat rekomendasi.</p>
                    </div>
                    @if ($mutasi->isCocok())
                        <x-ui.badge color="green" :solid="true">Siswa Pindahan</x-ui.badge>
                    @endif
                </div>

                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Nama Lengkap</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->nama_lengkap }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">NISN</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->nisn }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Tempat, Tanggal Lahir</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">
                            {{ $mutasi->tempat_lahir }}, {{ $mutasi->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Jenis Kelamin</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->jenisKelaminLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Nama Ayah</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->nama_ayah }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Nama Ibu</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->nama_ibu }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Sekolah Asal</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">
                            {{ $mutasi->sekolah_asal }} &middot; NPSN {{ $mutasi->npsn_sekolah_asal }}
                        </dd>
                        <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">{{ $mutasi->alamat_sekolah_asal }}</p>
                    </div>
                </dl>
            </x-ui.card>

            {{-- Surat & pencocokan --}}
            <x-ui.card>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Surat &amp; Pencocokan Data</h3>
                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Nomor Surat</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->nomor_surat }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Tanggal Surat</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->tanggal_surat?->translatedFormat('d F Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Tahun Pelajaran Penerimaan</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->tahunAjaran?->tahun_ajaran ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Status</dt>
                        <dd class="mt-0.5"><x-ui.badge :color="$mutasi->statusBadgeColor()">{{ $mutasi->statusLabel() }}</x-ui.badge></dd>
                    </div>
                    @if ($mutasi->isCocok())
                        <div>
                            <dt class="text-xs text-ink-500 dark:text-ink-400">Dicocokkan Pada</dt>
                            <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->dicocokkan_at?->format('d M Y H:i') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-500 dark:text-ink-400">Dicocokkan Oleh</dt>
                            <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->pencocok?->name ?? 'Sistem' }}</dd>
                        </div>
                    @endif
                    @if ($mutasi->keterangan)
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-ink-500 dark:text-ink-400">Keterangan</dt>
                            <dd class="mt-0.5 whitespace-pre-line text-ink-700 dark:text-ink-200">{{ $mutasi->keterangan }}</dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>

            {{-- Dokumen surat pindah Dapodik --}}
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-ink-900 dark:text-white">Surat Pindah Dapodik</h3>
                        <p class="text-xs text-ink-500 dark:text-ink-400">Surat pindah hasil cetak Dapodik dapat diunggah menyusul, tidak menghalangi pencocokan NISN.</p>
                    </div>
                    @can('mutasi_masuk.manage')
                        @if (! $mutasi->isDibatalkan())
                            <button type="button" wire:click="bukaModalUpload"
                                    class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-700">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
                                {{ $mutasi->punyaSuratPindah() ? 'Ganti File' : 'Unggah Surat Pindah' }}
                            </button>
                        @endif
                    @endcan
                </div>

                <div class="mt-4">
                    @if ($mutasi->punyaSuratPindah())
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-siskedo-md border border-ink-100 px-4 py-3 dark:border-ink-800">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink-800 dark:text-ink-100">Surat Pindah Dapodik</p>
                                <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">
                                    Diunggah {{ $mutasi->updated_at?->format('d M Y H:i') ?? '-' }}
                                    @if ($mutasi->surat_pindah_ukuran)
                                        &middot; {{ number_format($mutasi->surat_pindah_ukuran / 1024, 1, ',', '.') }} KB
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <a href="{{ route('akademik.mutasi-masuk.surat-pindah', ['mutasiMasuk' => $mutasi->uuid, 'preview' => 1]) }}" target="_blank"
                                   class="rounded border border-ink-200 px-2.5 py-1.5 text-[11px] font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Lihat</a>
                                <a href="{{ route('akademik.mutasi-masuk.surat-pindah', ['mutasiMasuk' => $mutasi->uuid]) }}"
                                   class="rounded border border-ink-200 px-2.5 py-1.5 text-[11px] font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Unduh</a>
                                @can('mutasi_masuk.manage')
                                    <button type="button" wire:click="bukaHapusSuratPindah"
                                            class="rounded border border-rose-200 px-2.5 py-1.5 text-[11px] font-medium text-rose-700 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-300 dark:hover:bg-rose-900/20">
                                        Hapus
                                    </button>
                                @endcan
                            </div>
                        </div>
                    @else
                        <p class="rounded-siskedo-md border border-dashed border-ink-200 px-4 py-6 text-center text-xs text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            Belum diunggah. Silakan unggah setelah surat pindah Dapodik tersedia.
                        </p>
                    @endif
                </div>
            </x-ui.card>

            @if ($auditLogs->isNotEmpty())
                <x-ui.card>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-bold text-ink-900 dark:text-white">Jejak Audit</h3>
                            <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                                Catatan perubahan dan tindakan yang dilakukan terhadap mutasi masuk ini.
                            </p>
                        </div>
                        <div class="inline-flex gap-1 rounded-lg border border-ink-200 bg-ink-50/60 p-1 dark:border-ink-700 dark:bg-ink-900/40">
                            <button type="button"
                                    wire:click="$set('alignAudit', 'informal')"
                                    wire:loading.attr="disabled"
                                    class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors {{ $alignAudit === 'informal' ? 'bg-white text-ink-900 shadow-sm ring-1 ring-inset ring-ink-300 dark:bg-ink-800 dark:text-white dark:ring-ink-600' : 'text-ink-500 hover:bg-ink-100 dark:text-ink-400 dark:hover:bg-ink-800' }}">
                                Dapat dimengerti
                            </button>
                            <button type="button"
                                    wire:click="$set('alignAudit', 'teknis')"
                                    wire:loading.attr="disabled"
                                    class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors {{ $alignAudit === 'teknis' ? 'bg-white text-ink-900 shadow-sm ring-1 ring-inset ring-ink-300 dark:bg-ink-800 dark:text-white dark:ring-ink-600' : 'text-ink-500 hover:bg-ink-100 dark:text-ink-400 dark:hover:bg-ink-800' }}">
                                Informasi teknis
                            </button>
                        </div>
                    </div>

                    <ol class="mt-4 space-y-3">
                        @foreach ($auditLogs as $log)
                            <li class="rounded-siskedo-md border border-ink-200 bg-white/60 p-3 text-xs dark:border-ink-700 dark:bg-ink-900/30">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.badge :color="$log->warnaAudit()" dot>{{ $log->judulAudit() }}</x-ui.badge>
                                        <span class="text-[11px] text-ink-500 dark:text-ink-400">
                                            {{ $log->created_at?->locale('id')->translatedFormat('d F Y') }} &middot; {{ $log->created_at?->format('H:i') }}
                                        </span>
                                    </div>
                                    <span class="text-[11px] text-ink-400">No. {{ $log->nomorAudit() }}</span>
                                </div>

                                @if ($alignAudit === 'teknis')
                                    <dl class="mt-3 grid gap-x-4 gap-y-1.5 text-[11px] sm:grid-cols-3">
                                        <div>
                                            <dt class="text-ink-400">Event</dt>
                                            <dd class="font-mono text-ink-700 dark:text-ink-200">{{ $log->event }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-ink-400">Dikerjakan oleh</dt>
                                            <dd class="font-medium text-ink-700 dark:text-ink-200">{{ $log->user?->name ?? ($log->user_id ? 'User #'.$log->user_id : 'Sistem') }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-ink-400">ID Pelaku</dt>
                                            <dd class="text-ink-700 dark:text-ink-200">{{ $log->user_id ?? '-' }}</dd>
                                        </div>
                                    </dl>
                                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                        <div>
                                            <p class="text-[10px] font-semibold uppercase tracking-wide text-ink-400">Nilai lama</p>
                                            <pre class="mt-1 overflow-x-auto rounded-siskedo-sm bg-ink-50 p-2 text-[10px] leading-relaxed text-ink-700 dark:bg-ink-950 dark:text-ink-300">{{ json_encode($log->old_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        </div>
                                        <div>
                                            <p class="text-[10px] font-semibold uppercase tracking-wide text-ink-400">Nilai baru</p>
                                            <pre class="mt-1 overflow-x-auto rounded-siskedo-sm bg-ink-50 p-2 text-[10px] leading-relaxed text-ink-700 dark:bg-ink-950 dark:text-ink-300">{{ json_encode($log->new_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        </div>
                                    </div>
                                @else
                                    <p class="mt-2 leading-relaxed text-ink-700 dark:text-ink-200">{{ $log->ringkasanAudit() }}</p>
                                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-ink-500 dark:text-ink-400">
                                        <span>Dikerjakan oleh: <span class="font-medium text-ink-700 dark:text-ink-200">{{ $log->user?->name ?? ($log->user_id ? 'User #'.$log->user_id : 'Sistem') }}</span></span>
                                        <span>Nomor: <span class="font-medium text-ink-700 dark:text-ink-200">{{ $log->nomorAudit() }}</span></span>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6 lg:col-span-4">
            {{-- Siswa tertaut --}}
            <x-ui.card>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Data Siswa Tertaut</h3>
                @if ($mutasi->isCocok() && $mutasi->siswa)
                    <div class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-ink-500 dark:text-ink-400">Nama</span>
                            <span class="text-right font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->siswa->nama_lengkap }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-ink-500 dark:text-ink-400">NISN</span>
                            <span class="text-right font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->siswa->nisn ?: '-' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-ink-500 dark:text-ink-400">Jenis Pendaftaran</span>
                            <span class="text-right font-medium text-ink-800 dark:text-ink-100">{{ ucfirst((string) $mutasi->siswa->jenis_pendaftaran) }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-ink-500 dark:text-ink-400">Sekolah Asal</span>
                            <span class="text-right font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->siswa->sekolah_asal ?: '-' }}</span>
                        </div>
                    </div>
                    @can('siswa.view')
                        <a href="{{ route('buku-induk.show', $mutasi->siswa) }}" wire:navigate
                           class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-semibold text-ink-700 transition-colors hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                            Buka Buku Induk
                        </a>
                    @endcan
                @elseif ($mutasi->isDibatalkan())
                    <p class="mt-3 text-xs text-ink-500 dark:text-ink-400">Mutasi sudah dibatalkan; tidak tertaut ke data siswa.</p>
                @else
                    <p class="mt-3 text-xs text-ink-500 dark:text-ink-400">
                        Belum ada siswa dengan NISN {{ $mutasi->nisn }} di database induk. Import Excel hasil unduh Dapodik, lalu data akan cocok otomatis.
                    </p>
                @endif
            </x-ui.card>

            <x-ui.card>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Pencatatan</h3>
                <dl class="mt-3 space-y-2.5 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-500 dark:text-ink-400">Dicatat</dt>
                        <dd class="text-right font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->created_at?->format('d M Y H:i') ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-500 dark:text-ink-400">Oleh</dt>
                        <dd class="text-right font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->pembuat?->name ?? 'Sistem' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-500 dark:text-ink-400">Terakhir diubah</dt>
                        <dd class="text-right font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->updated_at?->format('d M Y H:i') ?? '-' }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </div>

    {{-- Modal unggah surat pindah --}}
    <flux:modal name="unggah-surat-pindah" class="max-w-md">
        <form wire:submit="unggahSuratPindah" class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Unggah Surat Pindah Dapodik</flux:heading>
                <flux:description>File tersimpan di arsip privat dan hanya dapat diakses pengguna berizin.</flux:description>
            </div>
            <div>
                <label for="file-surat-pindah" class="block text-xs font-medium text-ink-600 dark:text-ink-300">File Surat Pindah <span class="text-rose-500">*</span></label>
                <input id="file-surat-pindah" type="file" wire:model="fileSuratPindah" accept=".pdf,.jpg,.jpeg,.png,.webp"
                       class="mt-1 block w-full text-xs text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-ink-300 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
                <span class="mt-1 block text-[11px] text-ink-400">PDF/JPG/PNG/WebP, maksimal 5 MB.</span>
                @error('fileSuratPindah') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                <div wire:loading wire:target="fileSuratPindah" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupModalUpload"
                        class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                    Batal
                </button>
                <button type="submit" wire:loading.attr="disabled"
                        class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                    Unggah
                </button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal hapus surat pindah --}}
    <flux:modal name="hapus-surat-pindah" class="max-w-sm">
        <div class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Hapus Surat Pindah?</flux:heading>
                <flux:description>File surat pindah akan dihapus dari arsip dan tidak dapat dikembalikan. Tindakan ini tercatat di log audit.</flux:description>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupHapusSuratPindah"
                        class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                    Batal
                </button>
                <button type="button" wire:click="hapusSuratPindah"
                        class="rounded-siskedo-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal batalkan mutasi masuk --}}
    <flux:modal name="batalkan-mutasi-masuk" class="max-w-md">
        <div class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Batalkan Mutasi Masuk?</flux:heading>
                <flux:description>
                    Mutasi akan ditandai <strong>dibatalkan</strong> dan tidak dihapus.
                    Pembatalan hanya tersedia sebelum data cocok dengan siswa.
                    Setelah cocok, data terkunci dan dikelola melalui menu Data Siswa.
                    Tindakan ini tercatat di log audit.
                </flux:description>
            </div>
            <div>
                <label for="alasan-pembatalan" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Alasan Pembatalan <span class="text-rose-500">*</span></label>
                <textarea id="alasan-pembatalan" wire:model="alasanPembatalan" rows="3" placeholder="Contoh: salah input data siswa / siswa batal pindah"
                          class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                @error('alasanPembatalan') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupBatal"
                        class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                    Batal
                </button>
                <button type="button" wire:click="batalkan" wire:loading.attr="disabled"
                        class="rounded-siskedo-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50">
                    Ya, Batalkan Mutasi
                </button>
            </div>
        </div>
    </flux:modal>
</div>
