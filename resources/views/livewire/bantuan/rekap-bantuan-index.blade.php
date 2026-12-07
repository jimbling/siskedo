<div class="space-y-6">

    {{-- Header + toolbar --}}
    <x-ui.page-header title="Rekap Bantuan" description="Analisis data penerima bantuan per program dan per tahun. Cetak rekap tahunan dalam format PDF.">
        <div class="flex items-center gap-2">
            <label for="tahun-rekap" class="sr-only">Tahun</label>
            <select id="tahun-rekap" wire:model.live="tahun"
                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="">— Pilih Tahun —</option>
                @foreach ($tahunOptions as $t)
                    <option value="{{ $t }}" @selected((string) $tahun === (string) $t)>{{ $t }}</option>
                @endforeach
            </select>

            <flux:tooltip content="{{ $tahun !== '' ? 'Cetak & unduh rekap tahun ' . $tahun : 'Pilih tahun dulu' }}">
                <button type="button" wire:click="cetakRekap"
                        class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50"
                        @disabled($tahun === '')>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 14h12v8H6z"/>
                    </svg>
                    Cetak Rekap
                </button>
            </flux:tooltip>
        </div>
    </x-ui.page-header>

    {{-- Statistik ringkas tahun terpilih --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
        <x-ui.stat-card label="Total Penerima" :value="$totalPenerima" hint="Tahun {{ $tahun ?: '-' }}" icon="users" tone="brand" />
        <x-ui.stat-card label="Total Dana" value="Rp {{ $totalDana }}" hint="Besaran dana tersalur" icon="wallet" tone="amber" />
        <x-ui.stat-card label="Sudah Diambil" :value="$totalSudahDiambil" hint="Konfirmasi pengambilan" icon="check" tone="sky" />
        <x-ui.stat-card label="Belum Diambil" :value="$totalBelumDiambil" hint="Menunggu pengambilan" icon="clock" tone="rose" />
        <x-ui.stat-card label="Sudah Cetak" :value="$totalSudahDicetak" hint="Surat sudah dibuat" icon="document" tone="brand" />
        <x-ui.stat-card label="Belum Cetak" :value="$totalBelumDicetak" hint="Surat belum dibuat" icon="exclamation" tone="amber" />
    </div>

    {{-- Tabel agregasi per program bantuan --}}
    <x-ui.card>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Rekapitulasi per Jenis Bantuan</h3>
                <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">
                    Tahun {{ $tahun ?: '-' }} · semua siswa penerima bantuan
                </p>
            </div>
            <x-ui.badge color="brand">{{ $perProgram->count() }} jenis</x-ui.badge>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[880px] text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2 pr-3">Jenis Bantuan</th>
                        <th class="py-2 pr-3 text-center">Jumlah</th>
                        <th class="py-2 pr-3 text-right">Total Dana (Rp)</th>
                        <th class="py-2 pr-3 text-center">Sudah Diambil</th>
                        <th class="py-2 pr-3 text-center">Belum Diambil</th>
                        <th class="py-2 pr-3 text-center">Sudah Cetak</th>
                        <th class="py-2 pr-3 text-center">Belum Cetak</th>
                        <th class="py-2 pr-3 text-center">Cair</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($perProgram as $row)
                        @php
                            $jml = (int) $row->jml;
                            $sudahDiambil = (int) $row->sudah_diambil;
                            $sudahCetak = (int) $row->sudah_dicetak;
                            $cair = (int) $row->cair;
                        @endphp
                        <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                            <td class="py-2 pr-3">
                                <span class="font-medium text-ink-800 dark:text-ink-100">{{ $row->label }}</span>
                                <span class="ml-1 text-xs text-ink-400">{{ $row->kode }}</span>
                            </td>
                            <td class="py-2 pr-3 text-center font-semibold text-ink-700 dark:text-ink-200">{{ $jml }}</td>
                            <td class="py-2 pr-3 text-right text-ink-600 dark:text-ink-300">
                                {{ number_format((float) $row->total_dana, 0, ',', '.') }}
                            </td>
                            <td class="py-2 pr-3 text-center text-emerald-700 dark:text-emerald-400">{{ $sudahDiambil }}</td>
                            <td class="py-2 pr-3 text-center text-ink-500 dark:text-ink-400">{{ $jml - $sudahDiambil }}</td>
                            <td class="py-2 pr-3 text-center text-brand-700 dark:text-brand-300">{{ $sudahCetak }}</td>
                            <td class="py-2 pr-3 text-center text-ink-500 dark:text-ink-400">{{ $jml - $sudahCetak }}</td>
                            <td class="py-2 pr-3 text-center text-ink-600 dark:text-ink-300">{{ $cair }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-sm text-ink-500 dark:text-ink-400">
                                Tidak ada data bantuan untuk tahun {{ $tahun ?: '-' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($perProgram->isNotEmpty())
                    <tfoot>
                        <tr class="border-t-2 border-ink-200 text-sm font-semibold dark:border-ink-700">
                            <td class="py-2 pr-3 text-ink-800 dark:text-ink-100">Total</td>
                            <td class="py-2 pr-3 text-center text-ink-800 dark:text-ink-100">{{ $totalPenerima }}</td>
                            <td class="py-2 pr-3 text-right text-ink-800 dark:text-ink-100">{{ $totalDana }}</td>
                            <td class="py-2 pr-3 text-center text-ink-800 dark:text-ink-100">{{ $totalSudahDiambil }}</td>
                            <td class="py-2 pr-3 text-center text-ink-800 dark:text-ink-100">{{ $totalBelumDiambil }}</td>
                            <td class="py-2 pr-3 text-center text-ink-800 dark:text-ink-100">{{ $totalSudahDicetak }}</td>
                            <td class="py-2 pr-3 text-center text-ink-800 dark:text-ink-100">{{ $totalBelumDicetak }}</td>
                            <td class="py-2 pr-3 text-center text-ink-800 dark:text-ink-100">{{ $totalCair }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </x-ui.card>

    {{-- Grafik distribusi per jenis bantuan --}}
    <div class="grid gap-6 lg:grid-cols-2">

        <x-ui.card>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Distribusi Penerima</h3>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Jumlah penerima per jenis bantuan</p>
                </div>
                <x-ui.badge color="brand">{{ $totalPenerima }} penerima</x-ui.badge>
            </div>
            <div class="mt-5 space-y-3">
                @forelse ($programChart as $item)
                    @php $pct = $totalPenerima > 0 ? ($item['value'] / $totalPenerima) * 100 : 0; @endphp
                    <div>
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="text-ink-600 dark:text-ink-300">{{ $item['label'] }}</span>
                            <span class="font-semibold text-ink-900 dark:text-white">{{ $item['value'] }}</span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                            <div class="h-full rounded-full bg-brand-500" style="width: {{ $pct }}%;"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-ink-500">Belum ada data.</p>
                @endforelse
            </div>
        </x-ui.card>

        {{-- Tren penerima per tahun --}}
        <x-ui.card>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Tren Penerima per Tahun</h3>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Jumlah penerima bantuan sepanjang tahun</p>
                </div>
            </div>
            @php
                $maxTren = collect($perTahun)->max('value') ?: 1;
                $chartHeight = 140;
            @endphp
            @if(count($perTahun))
                <div class="mt-6">
                    <div class="flex h-40 items-end justify-around gap-2" role="img" aria-label="Grafik tren penerima bantuan per tahun">
                        @foreach($perTahun as $item)
                            @php
                                $barHeight = max(2, (int) round(((int) $item['value'] / $maxTren) * $chartHeight));
                                $isCurrent = (string) $item['label'] === (string) $tahun;
                            @endphp
                            <div class="flex h-full flex-1 items-end justify-center">
                                <div class="relative w-8 rounded-t-md {{ $isCurrent ? 'bg-emerald-500 dark:bg-emerald-400 hover:bg-emerald-600 dark:hover:bg-emerald-300' : 'bg-brand-400 dark:bg-brand-500 hover:bg-brand-500 dark:hover:bg-brand-400' }} transition-opacity hover:opacity-90"
                                     style="height: {{ $barHeight }}px;">
                                    <span class="absolute -top-5 left-1/2 -translate-x-1/2 text-[11px] font-semibold text-ink-700 dark:text-ink-200">{{ $item['value'] }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-2 flex justify-around gap-2 border-t border-ink-100 pt-2 dark:border-ink-800">
                        @foreach($perTahun as $item)
                            <span class="flex-1 text-center text-[11px] font-medium {{ (string) $item['label'] === (string) $tahun ? 'text-emerald-600 dark:text-emerald-400' : 'text-ink-500 dark:text-ink-400' }}">
                                {{ $item['label'] }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @else
                <p class="mt-5 text-sm text-ink-500">Belum ada data.</p>
            @endif
        </x-ui.card>

    </div>

</div>
