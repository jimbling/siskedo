<div class="space-y-8">

    {{-- Header + toolbar --}}
    <x-ui.page-header title="Rekap Bantuan" description="Visualisasi dan rekapitulasi data bantuan peserta didik.">
        <div class="flex items-center gap-3">
            <div class="relative">
                <label for="tahun-rekap" class="sr-only">Tahun</label>
                <select id="tahun-rekap" wire:model.live="tahun"
                        class="rounded-siskedo-lg border border-ink-200 bg-white pl-3 pr-8 py-2.5 text-sm transition-all focus:border-brand-400 focus:ring-2 focus:ring-brand-100 dark:border-ink-700 dark:bg-ink-900 dark:focus:ring-brand-900/20">
                    <option value="">— Semua Tahun —</option>
                    @foreach ($tahunOptions as $t)
                        <option value="{{ $t }}" @selected((string) $tahun === (string) $t)>Tahun {{ $t }}</option>
                    @endforeach
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-2 flex items-center text-ink-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
            </div>

            <flux:tooltip content="{{ $tahun !== '' ? 'Unduh Rekap PDF ' . $tahun : 'Pilih tahun' }}">
                <button type="button" wire:click="cetakRekap"
                        class="inline-flex items-center gap-2 rounded-siskedo-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all hover:bg-brand-700 hover:shadow-md active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                        @disabled($tahun === '')>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Cetak PDF
                </button>
            </flux:tooltip>
        </div>
    </x-ui.page-header>

    {{-- Statistik utama dengan aksen warna soft --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-teal-100 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-teal-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-teal-50 transition-transform group-hover:scale-110 dark:bg-teal-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-teal-600 dark:text-teal-400">Penerima</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $totalPenerima }}</h4>
                <p class="mt-1 text-[10px] text-ink-400">Total siswa {{ $tahun ?: 'semua tahun' }}</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-amber-100 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-amber-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-amber-50 transition-transform group-hover:scale-110 dark:bg-amber-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Anggaran</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">Rp {{ $totalDana }}</h4>
                <p class="mt-1 text-[10px] text-ink-400">Dana tersalurkan</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-sky-100 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-sky-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-sky-50 transition-transform group-hover:scale-110 dark:bg-sky-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Diambil</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $totalSudahDiambil }}</h4>
                <p class="mt-1 text-[10px] text-ink-400">Telah diterima siswa</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-rose-100 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-rose-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-rose-50 transition-transform group-hover:scale-110 dark:bg-rose-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Tertunda</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $totalBelumDiambil }}</h4>
                <p class="mt-1 text-[10px] text-ink-400">Menunggu konfirmasi</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-indigo-100 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-indigo-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-indigo-50 transition-transform group-hover:scale-110 dark:bg-indigo-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Tercetak</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $totalSudahDicetak }}</h4>
                <p class="mt-1 text-[10px] text-ink-400">Surat bantuan diterbitkan</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-emerald-100 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-emerald-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-emerald-50 transition-transform group-hover:scale-110 dark:bg-emerald-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Status Cair</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $totalCair }}</h4>
                <p class="mt-1 text-[10px] text-ink-400">Dana sudah cair di bank</p>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <div class="rounded-siskedo-xl border border-ink-100 bg-white shadow-sm dark:border-ink-800 dark:bg-ink-900">
                <div class="flex items-center justify-between border-b border-ink-50 px-6 py-5 dark:border-ink-800">
                    <div>
                        <h3 class="text-lg font-bold text-ink-900 dark:text-white">Rekapitulasi Jenis Bantuan</h3>
                        <p class="text-xs text-ink-500 dark:text-ink-400">Perincian data per kategori bantuan tahun {{ $tahun ?: 'semua' }}</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-ink-50/50 text-[10px] font-bold uppercase tracking-widest text-ink-500 dark:bg-ink-800/30 dark:text-ink-400">
                            <tr>
                                <th class="px-6 py-4">Kategori Bantuan</th>
                                <th class="px-3 py-4 text-center">Siswa</th>
                                <th class="px-3 py-4 text-right">Dana (Rp)</th>
                                <th class="px-3 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-50 dark:divide-ink-800">
                            @forelse ($perProgram as $row)
                                <tr class="group transition-colors hover:bg-brand-50/30 dark:hover:bg-brand-900/10">
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <span class="font-bold text-ink-800 dark:text-ink-100">{{ $row->label }}</span>
                                            <span class="text-[10px] text-ink-400">{{ $row->kode }}</span>
                                        </div>
                                    </td>
                                    <td class="px-3 py-4 text-center">
                                        <div class="inline-flex items-center justify-center rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-bold text-brand-700 dark:bg-brand-900/30 dark:text-brand-300">{{ $row->jml }}</div>
                                    </td>
                                    <td class="px-3 py-4 text-right font-mono text-xs font-semibold text-ink-700 dark:text-ink-300">
                                        {{ number_format((float) $row->total_dana, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-4 text-center">
                                        <flux:tooltip content="Detail Bantuan {{ $row->kode }}">
                                            <button class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-400 hover:bg-ink-100 hover:text-brand-600 dark:hover:bg-ink-800">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            </button>
                                        </flux:tooltip>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-12 text-center text-ink-400">Tidak ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="lg:col-span-4">
            <div class="space-y-6">
                {{-- Donut Chart Bantuan --}}
                <div class="rounded-siskedo-xl border border-ink-100 bg-white p-6 shadow-sm dark:border-ink-800 dark:bg-ink-900">
                    <h3 class="text-sm font-bold text-ink-900 dark:text-white">Proporsi Bantuan: Tahun {{ $tahun ?: 'Semua' }}</h3>
                    <div class="mt-4 relative flex h-52 items-center justify-center" wire:ignore>
                        <canvas id="bantuanChart"></canvas>
                    </div>
                    {{-- Legend HTML: pill chips dinamis, wrap otomatis, tidak terpotong --}}
                    <ul id="donut-legend" class="mt-4 flex flex-wrap gap-2" wire:ignore></ul>
                    {{-- Data JSON yang di-morph Livewire tiap render --}}
                    <script id="donut-data" type="application/json">{!! json_encode($programChart) !!}</script>
                </div>

                @script
                <script>
                    const renderDonutChart = () => {
                        const dataEl = $el.querySelector('#donut-data');
                        const canvas = $el.querySelector('#bantuanChart');
                        const legendEl = $el.querySelector('#donut-legend');
                        if (!dataEl || !canvas || !legendEl || typeof Chart === 'undefined') return;

                        const data = JSON.parse(dataEl.textContent || '[]');
                        const COLORS = ['#10b981', '#f59e0b', '#0ea5e9', '#f43f5e', '#6366f1', '#14b8a6', '#f97316', '#8b5cf6', '#ec4899', '#06b6d4', '#84cc16', '#64748b'];
                        const total = data.reduce((s, i) => s + (parseInt(i.value, 10) || 0), 0);

                        // Hapus chart lama sebelum membuat ulang
                        const existing = Chart.getChart(canvas);
                        if (existing) existing.destroy();
                        canvas.removeAttribute('width');
                        canvas.removeAttribute('height');
                        canvas.style.removeProperty('width');
                        canvas.style.removeProperty('height');

                        if (!data.length || total === 0) {
                            legendEl.innerHTML = '<li class="text-xs text-ink-400">Belum ada data untuk tahun ini.</li>';
                            return;
                        }

                        new Chart(canvas, {
                            type: 'doughnut',
                            data: {
                                labels: data.map((i) => i.label),
                                datasets: [{
                                    data: data.map((i) => parseInt(i.value, 10) || 0),
                                    backgroundColor: data.map((_, idx) => COLORS[idx % COLORS.length]),
                                    borderWidth: 2,
                                    borderColor: '#ffffff',
                                    hoverOffset: 8
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '62%',
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        callbacks: {
                                            label: (ctx) => {
                                                const v = ctx.parsed;
                                                const pct = total > 0 ? Math.round((v / total) * 100) : 0;
                                                return ctx.label + ': ' + v + ' siswa (' + pct + '%)';
                                            }
                                        }
                                    }
                                }
                            }
                        });

                        // Legend HTML: pill chips dinamis, wrap otomatis, tidak terpotong
                        legendEl.innerHTML = '';
                        data.forEach((item, idx) => {
                            const v = parseInt(item.value, 10) || 0;
                            const pct = total > 0 ? Math.round((v / total) * 100) : 0;
                            const color = COLORS[idx % COLORS.length];
                            const label = String(item.label).replace(/</g, '&lt;').replace(/>/g, '&gt;');

                            const li = document.createElement('li');
                            li.className = 'inline-flex items-center gap-1.5 rounded-full bg-ink-50 px-2.5 py-1.5 text-xs font-medium text-ink-600 dark:bg-ink-800 dark:text-ink-300';
                            li.innerHTML =
                                '<span class="h-2 w-2 shrink-0 rounded-full" style="background:' + color + '"></span>' +
                                '<span class="whitespace-nowrap">' + label + '</span>' +
                                '<span class="font-bold text-ink-900 dark:text-white ml-1">' + v + ' (' + pct + '%)</span>';
                            legendEl.appendChild(li);
                        });
                    };

                    // Render saat komponen siap (termasuk setelah navigasi wire:navigate)
                    renderDonutChart();
                    window.addEventListener('load', () => renderDonutChart(), { once: true });

                    // Render ulang setelah Livewire selesai morph DOM (dijadwalkan sekali per frame)
                    let rafId = null;
                    const jadwalkanRender = () => {
                        if (rafId) cancelAnimationFrame(rafId);
                        rafId = requestAnimationFrame(() => {
                            rafId = null;
                            if ($el.isConnected) renderDonutChart();
                        });
                    };

                    $wire.$watch('tahun', jadwalkanRender);
                    $wire.$hook('morph.updated', jadwalkanRender);
                </script>
                @endscript
            </div>
        </div>
    </div>
</div>