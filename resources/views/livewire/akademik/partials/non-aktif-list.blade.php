<div class="space-y-6">
    @if ($list->isEmpty())
        <x-ui.empty-state
            title="Belum ada data peserta didik non-aktif"
            description="Data akan muncul setelah siswa diluluskan atau dicatat mutasi keluar."
            icon="search"
        />
    @else
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-[11px] uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2.5 pr-3">Siswa</th>
                        <th class="py-2.5 pr-3">Tipe &amp; Alasan</th>
                        <th class="py-2.5 pr-3">Tanggal</th>
                        <th class="py-2.5 pr-3">Kelas Asal</th>
                        <th class="py-2.5 pr-3">Dokumen</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($list as $m)
                        @php
                            $siswa = $m->siswa;
                            $inisial = $siswa ? strtoupper(\Illuminate\Support\Str::substr(trim((string) $siswa->nama_lengkap), 0, 1)) : '?';
                        @endphp
                        <tr class="border-b border-ink-100 last:border-0 hover:bg-brand-50/30 dark:border-ink-800 dark:hover:bg-brand-900/10">
                            <td class="py-3 pr-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700 dark:bg-brand-900/30 dark:text-brand-300">
                                        {{ $inisial }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-ink-800 dark:text-ink-100">{{ $siswa?->nama_lengkap ?? 'Siswa dihapus' }}</p>
                                        <p class="text-xs text-ink-500 dark:text-ink-400">
                                            NISN {{ $siswa?->nisn ?: '-' }} &middot; NIPD {{ $siswa?->nipd ?: '-' }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 pr-3">
                                <x-ui.badge :color="\App\Models\MutasiSiswa::tipeBadgeColor($m->tipe)">
                                    {{ \App\Models\MutasiSiswa::tipeLabel($m->tipe) }}
                                </x-ui.badge>
                                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">{{ $m->alasan?->label ?? '-' }}</p>
                                @if ($m->sekolah_tujuan)
                                    <p class="mt-0.5 text-xs text-ink-400">Tujuan: {{ $m->sekolah_tujuan }}</p>
                                @endif
                            </td>
                            <td class="py-3 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                {{ $m->tanggal_kejadian ? $m->tanggal_kejadian->format('d M Y') : '-' }}
                                @if ($m->tahun_lulus)
                                    <span class="mt-0.5 block text-ink-400">Tahun lulus {{ $m->tahun_lulus }}</span>
                                @endif
                            </td>
                            <td class="py-3 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                {{ $m->kelasAsal?->labelLengkap() ?? '-' }}
                                @if ($m->tahunAjaran)
                                    <span class="mt-0.5 block text-ink-400">TA {{ $m->tahunAjaran->tahun_ajaran }}</span>
                                @endif
                            </td>
                            <td class="py-3 pr-3">
                                <div class="w-28">
                                    <div class="mb-1 flex items-center justify-between text-[10px] text-ink-500 dark:text-ink-400">
                                        <span>{{ $m->doc_terpenuhi }}/{{ $m->doc_total }}</span>
                                        <span>{{ $m->doc_persen }}%</span>
                                    </div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                                        <div class="h-full rounded-full {{ $m->doc_lengkap ? 'bg-emerald-500' : 'bg-amber-400' }}" style="width: {{ $m->doc_persen }}%"></div>
                                    </div>
                                    <span class="mt-1 block text-[10px] font-medium {{ $m->doc_lengkap ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        {{ $m->doc_lengkap ? 'Lengkap' : 'Belum lengkap' }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 text-right">
                                <a href="{{ route('akademik.non-aktif.show', $m) }}" wire:navigate
                                   class="inline-flex items-center gap-1 rounded-siskedo-md border border-ink-200 bg-white px-2.5 py-1.5 text-xs font-medium text-ink-700 transition-colors hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-brand-900/20">
                                    Detail
                                </a>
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
</div>
