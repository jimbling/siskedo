<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
        <a href="{{ route('akademik.non-aktif') }}" wire:navigate class="hover:text-brand-600 dark:hover:text-brand-400">Peserta Didik Non-Aktif</a>
        <span>/</span>
        <span class="font-medium text-ink-700 dark:text-ink-200">{{ $siswa?->nama_lengkap ?? 'Detail Mutasi' }}</span>
    </div>

    @if (! $mutasi->isAktif())
        <x-ui.alert type="warning">
            <div>
                <p class="font-semibold">Mutasi ini telah dibatalkan</p>
                <p class="mt-0.5 text-xs">
                    Dibatalkan {{ $mutasi->dibatalkan_at?->format('d M Y H:i') ?? '-' }}
                    oleh {{ $mutasi->dibatalkanOleh?->name ?? 'Sistem' }}.
                    @if ($mutasi->alasan_pembatalan)
                        Alasan: {{ $mutasi->alasan_pembatalan }}
                    @endif
                </p>
            </div>
        </x-ui.alert>
    @endif

    {{-- Hero profil siswa --}}
    <div class="overflow-hidden rounded-siskedo-lg border border-ink-200 bg-white dark:border-ink-700 dark:bg-ink-900">
        <div class="h-24 bg-gradient-to-r from-brand-700 via-brand-600 to-emerald-500"></div>
        <div class="px-5 pb-5">
            <div class="-mt-12 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                    <div class="relative shrink-0">
                        @php
                            $fotoUtama = $siswa?->fotoUtama;
                            $fotoUrl = $fotoUtama
                                ? route('siswa.foto.jenis', [$siswa, $fotoUtama->jenis])
                                : (! empty($siswa?->foto_path) ? route('siswa.foto', $siswa) : null);
                        @endphp
                        @if ($fotoUrl)
                            <img src="{{ $fotoUrl }}" alt="Foto {{ $siswa->nama_lengkap }}"
                                 class="h-28 w-28 rounded-siskedo-lg border-4 border-white object-cover shadow-sm dark:border-ink-900">
                        @else
                            <div class="flex h-28 w-28 items-center justify-center rounded-siskedo-lg border-4 border-white bg-ink-100 text-2xl font-bold text-ink-400 shadow-sm dark:border-ink-900 dark:bg-ink-800">
                                {{ strtoupper(\Illuminate\Support\Str::substr((string) ($siswa?->nama_lengkap ?? '?'), 0, 1)) }}
                            </div>
                        @endif
                    </div>
                    <div class="pb-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-bold tracking-tight text-ink-900 dark:text-white">{{ $siswa?->nama_lengkap ?? 'Siswa dihapus' }}</h1>
                            <x-ui.badge :color="\App\Models\MutasiSiswa::tipeBadgeColor($mutasi->tipe)">
                                {{ \App\Models\MutasiSiswa::tipeLabel($mutasi->tipe) }}
                            </x-ui.badge>
                            @if ($mutasi->isAktif())
                                <x-ui.badge color="green" dot>Berlaku</x-ui.badge>
                            @else
                                <x-ui.badge color="red">Dibatalkan</x-ui.badge>
                            @endif
                            @if ($siswa && in_array($siswa->status, ['lulus', 'pindah', 'keluar'], true))
                                <x-ui.badge color="gray">Siswa Non-Aktif</x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">
                            NISN {{ $siswa?->nisn ?: '-' }} &middot; NIPD {{ $siswa?->nipd ?: '-' }}
                            @if ($siswa?->tanggal_lahir)
                                &middot; {{ $siswa->tanggal_lahir->translatedFormat('d F Y') }}
                            @endif
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200">
                                <span class="text-ink-400">Kelas</span> {{ $mutasi->kelasAsal?->labelLengkap() ?? '-' }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200">
                                <span class="text-ink-400">TA</span> {{ $mutasi->tahunAjaran?->tahun_ajaran ?? '-' }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200">
                                <span class="text-ink-400">Status siswa</span>
                                @if (in_array($siswa?->status, ['lulus', 'pindah', 'keluar'], true))
                                    Non-Aktif ({{ ucfirst((string) $siswa->status) }})
                                @else
                                    {{ ucfirst((string) ($siswa?->status ?? '-')) }}
                                @endif
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if ($siswa && auth()->user()?->can('siswa.view'))
                        <a href="{{ route('buku-induk.show', $siswa) }}" wire:navigate
                           class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-semibold text-ink-700 transition-colors hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                            Buku Induk
                        </a>
                    @endif
                    @if ($bisaDibatalkan)
                        <button type="button" wire:click="bukaUndo"
                                class="inline-flex items-center gap-2 rounded-siskedo-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100 dark:border-rose-900/40 dark:bg-rose-900/20 dark:text-rose-300 dark:hover:bg-rose-900/30">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14 4 9m0 0 5-5M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
                            Batalkan Mutasi
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-8">
            {{-- Detail mutasi --}}
            <x-ui.card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-ink-900 dark:text-white">Detail Mutasi</h3>
                        <p class="text-xs text-ink-500 dark:text-ink-400">Informasi kejadian non-aktif siswa.</p>
                    </div>
                    @if ($mutasi->batch_uuid)
                        <span class="rounded-full bg-brand-50 px-2.5 py-1 text-[10px] font-semibold text-brand-700 dark:bg-brand-900/20 dark:text-brand-300">
                            Batch Kelulusan
                        </span>
                    @endif
                </div>

                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Tanggal Kejadian</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">
                            {{ $mutasi->tanggal_kejadian ? $mutasi->tanggal_kejadian->translatedFormat('d F Y') : '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Alasan</dt>
                        <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->alasan?->label ?? '-' }}</dd>
                    </div>

                    @if ($mutasi->tipe === 'lulus')
                        <div>
                            <dt class="text-xs text-ink-500 dark:text-ink-400">Tahun Lulus</dt>
                            <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->tahun_lulus ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-500 dark:text-ink-400">Nomor Ijazah</dt>
                            <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->no_ijazah ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-500 dark:text-ink-400">Tanggal Ijazah</dt>
                            <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->tanggal_ijazah?->translatedFormat('d F Y') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-500 dark:text-ink-400">Nomor SKHUN / Transkrip</dt>
                            <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->no_skhun ?: '-' }}</dd>
                        </div>
                    @else
                        <div>
                            <dt class="text-xs text-ink-500 dark:text-ink-400">Sekolah Tujuan</dt>
                            <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->sekolah_tujuan ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-500 dark:text-ink-400">Nomor Surat</dt>
                            <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->no_surat ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-500 dark:text-ink-400">Tanggal Surat</dt>
                            <dd class="mt-0.5 font-medium text-ink-800 dark:text-ink-100">{{ $mutasi->tanggal_surat?->translatedFormat('d F Y') ?? '-' }}</dd>
                        </div>
                    @endif

                    <div class="sm:col-span-2">
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Keterangan</dt>
                        <dd class="mt-0.5 whitespace-pre-line text-ink-700 dark:text-ink-200">{{ $mutasi->keterangan ?: '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-ink-500 dark:text-ink-400">Dicatat</dt>
                        <dd class="mt-0.5 text-xs text-ink-600 dark:text-ink-300">
                            {{ $mutasi->created_at?->format('d M Y H:i') ?? '-' }}
                            oleh {{ $mutasi->pembuat?->name ?? 'Sistem / Backfill' }}
                        </dd>
                    </div>
                </dl>

                @if ($mutasi->snapshot_sebelum || $mutasi->snapshot_sesudah)
                    <div class="mt-4 rounded-siskedo-md border border-ink-100 bg-ink-50/60 p-3 text-xs dark:border-ink-800 dark:bg-ink-800/40">
                        <p class="font-semibold text-ink-700 dark:text-ink-200">Jejak perubahan status (untuk pembatalan aman)</p>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            <div>
                                <span class="text-ink-400">Sebelum:</span>
                                <span class="text-ink-700 dark:text-ink-200">
                                    status {{ data_get($mutasi->snapshot_sebelum, 'siswa.status', '-') }},
                                    rombel {{ data_get($mutasi->snapshot_sebelum, 'rombel.status', '-') }}
                                    @if (data_get($mutasi->snapshot_sebelum, 'rombel.tanggal_selesai'))
                                        ({{ data_get($mutasi->snapshot_sebelum, 'rombel.tanggal_selesai') }})
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="text-ink-400">Sesudah:</span>
                                <span class="text-ink-700 dark:text-ink-200">
                                    status {{ data_get($mutasi->snapshot_sesudah, 'siswa.status', '-') }},
                                    rombel {{ data_get($mutasi->snapshot_sesudah, 'rombel.status', '-') }}
                                    @if (data_get($mutasi->snapshot_sesudah, 'rombel.tanggal_selesai'))
                                        ({{ data_get($mutasi->snapshot_sesudah, 'rombel.tanggal_selesai') }})
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                @endif
            </x-ui.card>

            {{-- Dokumen --}}
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-ink-900 dark:text-white">Dokumen Peserta Didik Non-Aktif</h3>
                        <p class="text-xs text-ink-500 dark:text-ink-400">Unggah scan/foto/PDF arsip kelulusan atau mutasi.</p>
                    </div>
                    @can('nonaktif.manage')
                        <button type="button" wire:click="bukaModalUpload"
                                class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
                            Unggah Dokumen
                        </button>
                    @endcan
                </div>

                {{-- Checklist dokumen wajib --}}
                <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($checklist as $item)
                        <div class="flex items-center justify-between gap-2 rounded-siskedo-md border px-3 py-2 text-xs {{ $item['ada'] ? 'border-emerald-200 bg-emerald-50/60 dark:border-emerald-900/40 dark:bg-emerald-900/10' : 'border-amber-200 bg-amber-50/60 dark:border-amber-900/40 dark:bg-amber-900/10' }}">
                            <span class="font-medium text-ink-700 dark:text-ink-200">{{ $item['label'] }}</span>
                            <span class="inline-flex items-center gap-1 font-semibold {{ $item['ada'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                @if ($item['ada'])
                                    {{ $item['terverifikasi'] ? 'Terverifikasi' : 'Ada, belum verifikasi' }}
                                @else
                                    Belum ada
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    @if ($dokumens->isEmpty())
                        <p class="rounded-siskedo-md border border-dashed border-ink-200 px-4 py-8 text-center text-xs text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            Belum ada dokumen yang diunggah untuk siswa ini.
                        </p>
                    @else
                        <div class="divide-y divide-ink-100 rounded-siskedo-md border border-ink-100 dark:divide-ink-800 dark:border-ink-800">
                            @foreach ($dokumens as $d)
                                <div class="flex flex-wrap items-center justify-between gap-3 px-3 py-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $d->jenis_label }}</p>
                                            @if (in_array($d->jenis, $wajib, true))
                                                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-700 dark:bg-brand-900/20 dark:text-brand-300">Wajib</span>
                                            @endif
                                            <x-ui.badge :color="$d->is_verified ? 'green' : 'amber'">
                                                {{ $d->is_verified ? 'Terverifikasi' : 'Belum diverifikasi' }}
                                            </x-ui.badge>
                                        </div>
                                        <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">
                                            @if ($d->nomor) No. {{ $d->nomor }} &middot; @endif
                                            @if ($d->tanggal_terbit) {{ $d->tanggal_terbit->format('d M Y') }} &middot; @endif
                                            diunggah {{ $d->created_at?->format('d M Y H:i') ?? '-' }}
                                            @if ($d->uploader) oleh {{ $d->uploader->name }} @endif
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @can('dokumen.download')
                                            <a href="{{ route('dokumen.preview', $d) }}" target="_blank"
                                               class="rounded border border-ink-200 px-2 py-1 text-[11px] font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Lihat</a>
                                        @endcan
                                        @can('dokumen.download')
                                            <a href="{{ route('dokumen.download', $d) }}"
                                               class="rounded border border-ink-200 px-2 py-1 text-[11px] font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Unduh</a>
                                        @endcan
                                        @can('dokumen.verify')
                                            @if ($d->is_verified)
                                                <button type="button" wire:click="batalkanVerifikasi('{{ $d->id }}')"
                                                        class="rounded border border-amber-200 px-2 py-1 text-[11px] font-medium text-amber-700 hover:bg-amber-50 dark:border-amber-900/50 dark:text-amber-300 dark:hover:bg-amber-900/20">
                                                    Batalkan Verifikasi
                                                </button>
                                            @else
                                                <button type="button" wire:click="verifikasiDokumen('{{ $d->id }}')"
                                                        class="rounded border border-emerald-200 px-2 py-1 text-[11px] font-medium text-emerald-700 hover:bg-emerald-50 dark:border-emerald-900/50 dark:text-emerald-300 dark:hover:bg-emerald-900/20">
                                                    Verifikasi
                                                </button>
                                            @endif
                                        @endcan
                                        @can('nonaktif.manage')
                                            <button type="button" wire:click="konfirmasiHapusDokumen('{{ $d->id }}')"
                                                    class="rounded border border-rose-200 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-300 dark:hover:bg-rose-900/20">
                                                Hapus
                                            </button>
                                        @endcan
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-ui.card>

            {{-- Riwayat mutasi --}}
            <x-ui.card>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Riwayat &amp; Log</h3>
                <p class="text-xs text-ink-500 dark:text-ink-400">Semua kejadian mutasi/kelulusan siswa ini, termasuk yang dibatalkan.</p>

                <ol class="mt-4 space-y-4">
                    @foreach ($riwayat as $r)
                        <li class="relative rounded-siskedo-md border px-4 py-3 {{ $r->isAktif() ? 'border-ink-100 bg-white dark:border-ink-800 dark:bg-ink-900' : 'border-ink-100 bg-ink-50/60 dark:border-ink-800 dark:bg-ink-800/30' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-ink-800 dark:text-ink-100">
                                        {{ \App\Models\MutasiSiswa::tipeLabel($r->tipe) }}
                                    </span>
                                    @if ($r->isAktif())
                                        <x-ui.badge color="green">Berlaku</x-ui.badge>
                                    @else
                                        <x-ui.badge color="red">Dibatalkan</x-ui.badge>
                                    @endif
                                    @if ($r->id === $mutasi->id)
                                        <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-700 dark:bg-brand-900/20 dark:text-brand-300">Sedang dibuka</span>
                                    @endif
                                </div>
                                <span class="text-xs text-ink-500 dark:text-ink-400">
                                    {{ $r->tanggal_kejadian ? $r->tanggal_kejadian->format('d M Y') : '-' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-ink-600 dark:text-ink-300">
                                Alasan: {{ $r->alasan?->label ?? '-' }}
                                @if ($r->sekolah_tujuan) &middot; Tujuan: {{ $r->sekolah_tujuan }} @endif
                                @if ($r->tahun_lulus) &middot; Tahun lulus {{ $r->tahun_lulus }} @endif
                                &middot; Dicatat {{ $r->created_at?->format('d M Y H:i') ?? '-' }} oleh {{ $r->pembuat?->name ?? 'Sistem / Backfill' }}
                            </p>
                            @if ($r->keterangan)
                                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Catatan: {{ $r->keterangan }}</p>
                            @endif
                            @if (! $r->isAktif())
                                <div class="mt-2 rounded-siskedo-md border border-rose-100 bg-rose-50/60 px-3 py-2 text-xs text-rose-700 dark:border-rose-900/40 dark:bg-rose-900/10 dark:text-rose-300">
                                    Dibatalkan {{ $r->dibatalkan_at?->format('d M Y H:i') ?? '-' }}
                                    oleh {{ $r->dibatalkanOleh?->name ?? 'Sistem' }} &middot; Alasan: {{ $r->alasan_pembatalan ?: '-' }}
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>

                @if ($auditLogs->isNotEmpty())
                    <div class="mt-5 border-t border-ink-100 pt-4 dark:border-ink-800">
                        <h4 class="text-sm font-semibold text-ink-800 dark:text-ink-100">Jejak Audit</h4>
                        <div class="mt-2 overflow-x-auto">
                            <table class="w-full min-w-[520px] text-left text-xs">
                                <thead>
                                    <tr class="border-b border-ink-200 text-[10px] uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                                        <th class="py-2 pr-3">Waktu</th>
                                        <th class="py-2 pr-3">Event</th>
                                        <th class="py-2 pr-3">Pelaku</th>
                                        <th class="py-2">Ringkasan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($auditLogs as $log)
                                        <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                            <td class="py-2 pr-3 whitespace-nowrap text-ink-500 dark:text-ink-400">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                            <td class="py-2 pr-3">
                                                <x-ui.badge :color="$log->event === 'mutasi.dibatalkan' ? 'red' : 'green'">{{ $log->event }}</x-ui.badge>
                                            </td>
                                            <td class="py-2 pr-3 text-ink-600 dark:text-ink-300">{{ $log->user?->name ?? ($log->user_id ? 'User #'.$log->user_id : 'Sistem / Backfill') }}</td>
                                            <td class="py-2 text-[11px] text-ink-500 dark:text-ink-400">
                                                <code class="break-all">{{ \Illuminate\Support\Str::limit(json_encode($log->new_values, JSON_UNESCAPED_UNICODE), 160) }}</code>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6 lg:col-span-4">
            <x-ui.card>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Ringkasan Siswa</h3>
                <dl class="mt-3 space-y-2.5 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-500 dark:text-ink-400">Nama Lengkap</dt>
                        <dd class="text-right font-medium text-ink-800 dark:text-ink-100">{{ $siswa?->nama_lengkap ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-500 dark:text-ink-400">Jenis Kelamin</dt>
                        <dd class="text-right font-medium text-ink-800 dark:text-ink-100">
                            {{ $siswa?->jenis_kelamin === 'L' ? 'Laki-laki' : ($siswa?->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-500 dark:text-ink-400">Tempat, Tanggal Lahir</dt>
                        <dd class="text-right font-medium text-ink-800 dark:text-ink-100">
                            {{ $siswa?->tempat_lahir ?: '-' }}{{ $siswa?->tanggal_lahir ? ', '.$siswa->tanggal_lahir->format('d/m/Y') : '' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-500 dark:text-ink-400">Status Siswa</dt>
                        <dd class="text-right font-medium text-ink-800 dark:text-ink-100">
                            @if (in_array($siswa?->status, ['lulus', 'pindah', 'keluar'], true))
                                Non-Aktif ({{ ucfirst((string) $siswa->status) }})
                            @else
                                {{ ucfirst((string) ($siswa?->status ?? '-')) }}
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Kelengkapan Dokumen</h3>
                @php
                    $terpenuhi = $checklist->where('ada', true)->count();
                    $totalWajib = max($checklist->count(), 1);
                    $persen = (int) round(($terpenuhi / $totalWajib) * 100);
                    $lengkap = $terpenuhi >= $checklist->count();
                @endphp
                <div class="mt-3">
                    <div class="flex items-end justify-between">
                        <p class="text-2xl font-bold text-ink-900 dark:text-white">{{ $terpenuhi }}/{{ $checklist->count() }}</p>
                        <span class="text-xs font-semibold {{ $lengkap ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                            {{ $lengkap ? 'Lengkap' : 'Belum lengkap' }}
                        </span>
                    </div>
                    <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                        <div class="h-full rounded-full {{ $lengkap ? 'bg-emerald-500' : 'bg-amber-400' }}" style="width: {{ $persen }}%"></div>
                    </div>
                    <p class="mt-2 text-xs text-ink-500 dark:text-ink-400">
                        Berkas wajib untuk tipe {{ \App\Models\MutasiSiswa::tipeLabel($mutasi->tipe) }}: {{ count($wajib) }} jenis.
                    </p>
                </div>
            </x-ui.card>
        </div>
    </div>

    {{-- Modal unggah dokumen --}}
    <flux:modal name="unggah-dokumen" class="max-w-md">
        <form wire:submit="unggahDokumen" class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Unggah Dokumen</flux:heading>
                <flux:description>Dokumen tersimpan di arsip privat dan hanya dapat diakses pengguna berizin.</flux:description>
            </div>

            <div>
                <label for="jenis-dokumen" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Jenis Dokumen <span class="text-rose-500">*</span></label>
                <select id="jenis-dokumen" wire:model="jenisDokumen"
                        class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    @foreach (\App\Models\DokumenSiswa::JENIS as $kode => $label)
                        <option value="{{ $kode }}">{{ $label }}@if (in_array($kode, $wajib, true)) (wajib)@endif</option>
                    @endforeach
                </select>
                @error('jenisDokumen') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="nomor-dokumen" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Nomor Dokumen</label>
                    <input id="nomor-dokumen" type="text" wire:model="nomorDokumen" placeholder="Opsional"
                           class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('nomorDokumen') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="tanggal-dokumen" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Tanggal Terbit</label>
                    <input id="tanggal-dokumen" type="date" wire:model="tanggalDokumen"
                           class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('tanggalDokumen') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
            </div>

            <div>
                <label for="file-dokumen" class="block text-xs font-medium text-ink-600 dark:text-ink-300">File Dokumen <span class="text-rose-500">*</span></label>
                <input id="file-dokumen" type="file" wire:model="fileDokumen" accept=".pdf,.jpg,.jpeg,.png,.webp"
                       class="mt-1 block w-full text-xs text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-ink-300 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
                <span class="mt-1 block text-[11px] text-ink-400">PDF/JPG/PNG/WebP, maksimal 5 MB.</span>
                @error('fileDokumen') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                <div wire:loading wire:target="fileDokumen" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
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

    {{-- Modal hapus dokumen --}}
    <flux:modal name="hapus-dokumen" class="max-w-sm">
        <div class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Hapus Dokumen?</flux:heading>
                <flux:description>Dokumen akan dihapus dari arsip siswa dan tidak dapat dikembalikan. Tindakan ini tercatat di log audit.</flux:description>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupModalHapus"
                        class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                    Batal
                </button>
                <button type="button" wire:click="hapusDokumen"
                        class="rounded-siskedo-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal batalkan mutasi (undo) --}}
    <flux:modal name="batalkan-mutasi" class="max-w-md">
        <div class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Batalkan Mutasi?</flux:heading>
                <flux:description>
                    Mutasi ini akan ditandai <strong>dibatalkan</strong>, status siswa dikembalikan ke
                    <strong>{{ data_get($mutasi->snapshot_sebelum, 'siswa.status', 'aktif') }}</strong>,
                    dan rombel aktif dibuka kembali. Data tidak dihapus dan tercatat di log audit.
                </flux:description>
            </div>

            <div>
                <label for="alasan-pembatalan" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Alasan Pembatalan <span class="text-rose-500">*</span></label>
                <textarea id="alasan-pembatalan" wire:model="alasanPembatalan" rows="3" placeholder="Contoh: salah pilih siswa / salah input tanggal"
                          class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                @error('alasanPembatalan') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupUndo"
                        class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                    Batal
                </button>
                <button type="button" wire:click="batalkanMutasi" wire:loading.attr="disabled"
                        class="rounded-siskedo-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50">
                    Ya, Batalkan Mutasi
                </button>
            </div>
        </div>
    </flux:modal>
</div>
