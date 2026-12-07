<div class="space-y-6">

    {{-- Hero --}}
    <div class="relative overflow-hidden rounded-siskedo-xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-white p-6 shadow-siskedo-soft sm:p-8 dark:border-brand-900/50 dark:from-brand-950/40 dark:via-ink-900 dark:to-ink-900">
        <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full bg-brand-400/10 blur-2xl" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-700 dark:text-brand-300">Dashboard</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink-900 dark:text-white">
                    Selamat datang, {{ auth()->user()?->name ?? 'Super Admin' }}
                </h1>
                <p class="mt-1 max-w-xl text-sm text-ink-500 dark:text-ink-400">
                    Ringkasan data peserta didik dan akademik SISKEDO. Data ditampilkan langsung dari database.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge color="brand" :dot="true">{{ auth()->user()?->getRoleNames()->first() ?? 'Pengguna' }}</x-ui.badge>
                <x-ui.badge color="gray">T.A. {{ $tahunAjaranAktif }}</x-ui.badge>
            </div>
        </div>
    </div>

    {{-- Statistik Peserta Didik --}}
    <div>
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">Peserta Didik</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
            <x-ui.stat-card label="Total Siswa" :value="$totalSiswa" hint="Seluruh data siswa" icon="users" tone="brand" />
            <x-ui.stat-card label="Siswa Aktif" :value="$siswaAktif" hint="Berstatus aktif" icon="check" tone="brand" />
            <x-ui.stat-card label="Lulus" :value="$siswaLulus" hint="Riwayat kelulusan" icon="check" tone="sky" />
            <x-ui.stat-card label="Pindah / Keluar" :value="$siswaPindah + $siswaKeluar" hint="Mutasi siswa" icon="clock" tone="rose" />
            <x-ui.stat-card label="Layak PIP" :value="$siswaLayakPip" hint="Memenuhi kriteria PIP" icon="wallet" tone="amber" />
            <x-ui.stat-card label="Penerima KIP" :value="$siswaPenerimaKip" hint="Penerima bantuan KIP" icon="wallet" tone="sky" />
        </div>
    </div>

    {{-- Section Bantuan Peserta Didik (Ringkas) --}}
    <div class="mt-6">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">Bantuan Peserta Didik</h2>
        <x-ui.card class="p-4">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-medium uppercase tracking-wide text-ink-500 dark:text-ink-400">Total Penerima</p>
                    <p class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ number_format($totalBantuanRecords) }}</p>
                    <p class="mt-1 text-sm text-ink-500 dark:text-ink-300">Rp {{ number_format($totalBantuanDana, 0, ',', '.') }} dana tersebar</p>
                    <a href="{{ route('bantuan.rekap') }}" class="mt-2 inline-flex items-center gap-1 text-sm font-medium text-emerald-600 hover:underline dark:text-emerald-400">
                        Lihat Rekap Lengkap
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>
        </x-ui.card>
    </div>

    {{-- Grafik Akademik --}}
    <div class="grid gap-6 lg:grid-cols-2">

        {{-- Distribusi Status --}}
        <x-ui.card>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Status Siswa</h3>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Distribusi status peserta didik</p>
                </div>
                <x-ui.badge color="gray">{{ $totalSiswa }} total</x-ui.badge>
            </div>
            <div class="mt-5 space-y-3">
                @forelse ($statusDistribution as $item)
                    @php $pct = $totalSiswa > 0 ? ($item['value'] / $totalSiswa) * 100 : 0; @endphp
                    <div>
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="text-ink-600 dark:text-ink-300">{{ $item['label'] }}</span>
                            <span class="font-semibold text-ink-900 dark:text-white">{{ $item['value'] }}</span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                            <div class="h-full rounded-full" style="width: {{ $pct }}%; background: {{ $item['bar'] }};"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-ink-500">Belum ada data.</p>
                @endforelse
            </div>
        </x-ui.card>

        {{-- Distribusi Jenis Kelamin --}}
        <x-ui.card>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Jenis Kelamin</h3>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Komposisi siswa L/P</p>
                </div>
            </div>
            <div class="mt-5 space-y-4">
                @foreach ($genderDistribution as $item)
                    @php $pct = $totalSiswa > 0 ? ($item['value'] / $totalSiswa) * 100 : 0; @endphp
                    <div>
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="text-ink-600 dark:text-ink-300">{{ $item['label'] }}</span>
                            <span class="font-semibold text-ink-900 dark:text-white">{{ $item['value'] }} <span class="text-xs font-normal text-ink-400">({{ number_format($pct, 0) }}%)</span></span>
                        </div>
                        <div class="h-3 w-full overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                            <div class="h-full rounded-full" style="width: {{ $pct }}%; background: {{ $item['bar'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if (count($agamaDistribution) > 0)
                <div class="mt-6 border-t border-ink-100 pt-4 dark:border-ink-800">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">Agama</p>
                    <div class="space-y-2">
                        @foreach ($agamaDistribution as $item)
                            @php $pct = $totalSiswa > 0 ? ($item['value'] / $totalSiswa) * 100 : 0; @endphp
                            <div class="flex items-center gap-3 text-sm">
                                <span class="w-28 shrink-0 truncate text-ink-600 dark:text-ink-300" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                                    <div class="h-full rounded-full bg-brand-500" style="width: {{ $pct }}%;"></div>
                                </div>
                                <span class="w-8 text-right font-medium text-ink-700 dark:text-ink-200">{{ $item['value'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </x-ui.card>

        {{-- Tahun Masuk / Angkatan --}}
        <x-ui.card>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Angkatan (Tahun Masuk)</h3>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Jumlah siswa per tahun masuk</p>
                </div>
            </div>
            <div class="mt-5 space-y-3">
                @forelse ($yearDistribution as $item)
                    @php $pct = $totalSiswa > 0 ? ($item['value'] / $totalSiswa) * 100 : 0; @endphp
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
                    <p class="text-sm text-ink-500">Belum ada data tahun masuk.</p>
                @endforelse
            </div>
        </x-ui.card>

        {{-- Kelengkapan Dokumen --}}
        <x-ui.card>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Kelengkapan Dokumen</h3>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Wajib: Akta Kelahiran & Kartu Keluarga</p>
                </div>
            </div>
            @php
                $pctLengkap = $totalSiswa > 0 ? ($dokumenLengkap / $totalSiswa) * 100 : 0;
            @endphp
            <div class="mt-5">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="text-3xl font-bold text-ink-900 dark:text-white">{{ number_format($pctLengkap, 0) }}%</p>
                        <p class="text-xs text-ink-500 dark:text-ink-400">siswa dokumen lengkap</p>
                    </div>
                    <div class="text-right text-sm">
                        <p class="text-brand-700 dark:text-brand-300"><span class="font-semibold">{{ $dokumenLengkap }}</span> lengkap</p>
                        <p class="text-amber-600 dark:text-amber-400"><span class="font-semibold">{{ $dokumenBelumLengkap }}</span> belum lengkap</p>
                    </div>
                </div>
                <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                    <div class="h-full rounded-full bg-brand-500 transition-all" style="width: {{ $pctLengkap }}%;"></div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 text-center">
                    <div class="rounded-siskedo-md bg-brand-50 p-3 dark:bg-brand-900/20">
                        <p class="text-lg font-bold text-brand-700 dark:text-brand-300">{{ $dokumenLengkap }}</p>
                        <p class="text-xs text-ink-500 dark:text-ink-400">Lengkap</p>
                    </div>
                    <div class="rounded-siskedo-md bg-amber-50 p-3 dark:bg-amber-900/20">
                        <p class="text-lg font-bold text-amber-700 dark:text-amber-300">{{ $dokumenBelumLengkap }}</p>
                        <p class="text-xs text-ink-500 dark:text-ink-400">Belum Lengkap</p>
                    </div>
                </div>
            </div>
        </x-ui.card>

    </div>

    {{-- Baris bawah: Aktivitas + Status Sistem ringkas --}}
    <div class="grid gap-6 lg:grid-cols-3">

        <x-ui.card class="lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Aktivitas Terbaru</h3>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Ringkasan aktivitas berbasis data terkini</p>
                </div>
                <x-ui.badge color="info">Live</x-ui.badge>
            </div>
            <div class="mt-5">
                <x-ui.timeline :items="$timelineItems" />
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Status Sistem</h3>
                    <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Kondisi dasar aplikasi</p>
                </div>
            </div>
            <ul class="mt-5 space-y-3 text-sm">
                @foreach ($systemChecks as $item)
                    <li class="flex items-center justify-between gap-3">
                        <span class="text-ink-600 dark:text-ink-300">{{ $item['label'] }}</span>
                        @if ($item['ok'])
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 dark:text-brand-300">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                                Siap
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-amber-600 dark:text-amber-400">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M12 3 2 20h20L12 3Z"/></svg>
                                Menunggu
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-5 rounded-siskedo-md border border-ink-100 bg-ink-50 p-3 text-xs text-ink-500 dark:border-ink-800 dark:bg-ink-800/40 dark:text-ink-400">
                Backup terakhir: <span class="font-medium text-ink-700 dark:text-ink-200">{{ $lastBackupAt }}</span>
                · Status: <span class="font-medium {{ $backupStatus === 'success' ? 'text-brand-700 dark:text-brand-300' : 'text-amber-600 dark:text-amber-400' }}">{{ ucfirst($backupStatus) }}</span>
            </div>
        </x-ui.card>

    </div>

</div>