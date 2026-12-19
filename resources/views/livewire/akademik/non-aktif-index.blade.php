<div class="space-y-6">
    <x-ui.page-header
        title="Peserta Didik Non-Aktif"
        description="Kelola data alumni (lulus) dan mutasi keluar peserta didik SD Negeri Kedungrejo."
    >
        @can('nonaktif.manage')
            <a href="{{ route('akademik.non-aktif.kelulusan') }}" wire:navigate
               class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-semibold text-ink-700 transition-colors hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m4.26 10.147 7.04-3.52a1.5 1.5 0 0 1 1.342 0l7.04 3.52a.75.75 0 0 1 0 1.342l-7.04 3.52a1.5 1.5 0 0 1-1.342 0l-7.04-3.52a.75.75 0 0 1 0-1.342ZM6.75 12.3v3.45c0 .414.248.787.63.947l3.99 1.662c.403.168.857.168 1.26 0l3.99-1.662a1.03 1.03 0 0 0 .63-.947V12.3M20.25 10.818V15"/></svg>
                Kelulusan Massal
            </a>
            <a href="{{ route('akademik.non-aktif.mutasi-keluar') }}" wire:navigate
               class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
                Catat Mutasi Keluar
            </a>
        @endcan
    </x-ui.page-header>

    {{-- Statistik soft pastel --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-brand-100 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-brand-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-brand-50 transition-transform group-hover:scale-110 dark:bg-brand-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">Total Non-Aktif</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $statistik['total'] }}</h4>
                <p class="mt-1 text-[11px] text-ink-400">Seluruh siswa non-aktif tercatat</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-emerald-100 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-emerald-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-emerald-50 transition-transform group-hover:scale-110 dark:bg-emerald-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Alumni (Lulus)</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $statistik['alumni'] }}</h4>
                <p class="mt-1 text-[11px] text-ink-400">Siswa dinyatakan lulus</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-amber-100 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-amber-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-amber-50 transition-transform group-hover:scale-110 dark:bg-amber-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Mutasi Keluar</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $statistik['pindah'] + $statistik['keluar'] }}</h4>
                <p class="mt-1 text-[11px] text-ink-400">{{ $statistik['pindah'] }} pindah &middot; {{ $statistik['keluar'] }} keluar</p>
            </div>
        </div>
        <div class="group relative overflow-hidden rounded-siskedo-xl border border-rose-100 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-rose-900/30 dark:bg-ink-900">
            <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-rose-50 transition-transform group-hover:scale-110 dark:bg-rose-900/20"></div>
            <div class="relative">
                <p class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Dokumen Belum Lengkap</p>
                <h4 class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $statistik['dokumen_belum_lengkap'] }}</h4>
                <p class="mt-1 text-[11px] text-ink-400">Perlu dilengkapi arsipnya</p>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        @php
            $tabs = [
                'ringkasan' => 'Ringkasan',
                'alumni' => 'Alumni (Lulus)',
                'mutasi' => 'Mutasi Keluar',
            ];
        @endphp
        @foreach ($tabs as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')"
                class="inline-flex items-center gap-2 rounded-siskedo-md px-4 py-2 text-sm font-semibold transition-colors {{ $tab === $key ? 'bg-brand-600 text-white shadow-sm' : 'border border-ink-200 bg-white text-ink-700 hover:border-brand-300 hover:bg-brand-50/50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800' }}">
                {{ $label }}
                @if ($key === 'alumni')
                    <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px] font-bold">{{ $statistik['alumni'] }}</span>
                @elseif ($key === 'mutasi')
                    <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px] font-bold">{{ $statistik['pindah'] + $statistik['keluar'] }}</span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Filter --}}
    <x-ui.card>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
            <div class="xl:col-span-2">
                <label for="cari-nonaktif" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Cari Siswa (nama/NISN/NIPD)</label>
                <input id="cari-nonaktif" type="search" wire:model.live.debounce.300ms="q" placeholder="Ketik nama, NISN, atau NIPD..."
                       class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
            </div>
            <div>
                <label for="tahun-nonaktif" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Kejadian</label>
                <select id="tahun-nonaktif" wire:model.live="tahun"
                        class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua Tahun</option>
                    @foreach ($tahunOptions as $t)
                        <option value="{{ $t }}">Tahun {{ $t }}</option>
                    @endforeach
                </select>
            </div>
            @if (in_array($tab, ['mutasi', 'ringkasan'], true))
                <div>
                    <label for="alasan-nonaktif" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Alasan</label>
                    <select id="alasan-nonaktif" wire:model.live="alasanId"
                            class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        <option value="">Semua Alasan</option>
                        @foreach ($alasanOptions as $a)
                            <option value="{{ $a->id }}">{{ $a->label }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="dokumen-nonaktif" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kelengkapan Dokumen</label>
                <select id="dokumen-nonaktif" wire:model.live="statusDokumen"
                        class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua</option>
                    <option value="lengkap">Lengkap</option>
                    <option value="belum">Belum Lengkap</option>
                </select>
            </div>
        </div>
        @if ($tahun !== '' || $q !== '' || $alasanId || $statusDokumen !== '')
            <div class="mt-3 flex items-center justify-between text-xs text-ink-500 dark:text-ink-400">
                <span>Filter aktif diterapkan ke daftar dan grafik.</span>
                <button type="button" wire:click="resetFilter" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">Reset Filter</button>
            </div>
        @endif
    </x-ui.card>

    @if ($tab === 'ringkasan')
        {{-- Grafik --}}
        <div class="grid gap-6 lg:grid-cols-12">
            <div class="rounded-siskedo-xl border border-ink-100 bg-white p-6 shadow-sm dark:border-ink-800 dark:bg-ink-900 lg:col-span-7">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-ink-900 dark:text-white">Lulusan per Tahun</h3>
                        <p class="text-xs text-ink-500 dark:text-ink-400">Jumlah alumni berdasarkan tahun lulus.</p>
                    </div>
                </div>
                <div class="relative mt-4 h-60" wire:ignore>
                    <canvas id="nonaktifLulusanChart"></canvas>
                </div>
            </div>
            <div class="rounded-siskedo-xl border border-ink-100 bg-white p-6 shadow-sm dark:border-ink-800 dark:bg-ink-900 lg:col-span-5">
                <div>
                    <h3 class="text-base font-bold text-ink-900 dark:text-white">Sebaran Alasan Mutasi Keluar</h3>
                    <p class="text-xs text-ink-500 dark:text-ink-400">Tahun {{ $tahun ?: 'semua' }}</p>
                </div>
                <div class="relative mt-4 flex h-48 items-center justify-center" wire:ignore>
                    <canvas id="nonaktifAlasanChart"></canvas>
                </div>
                <ul id="nonaktif-alasan-legend" class="mt-4 flex flex-wrap gap-2" wire:ignore></ul>
            </div>
        </div>

        <script id="nonaktif-chart-data" type="application/json">{!! json_encode(['lulusan' => $lulusanChart, 'alasan' => $sebaranChart]) !!}</script>
        @script
        <script>
            const renderNonAktifCharts = () => {
                const dataEl = $el.querySelector('#nonaktif-chart-data');
                if (!dataEl || typeof Chart === 'undefined') return;

                var payload = JSON.parse(dataEl.textContent || '{}');
                var lulusan = payload.lulusan || { labels: [], values: [] };
                var alasan = payload.alasan || { labels: [], values: [] };

                const barCanvas = $el.querySelector('#nonaktifLulusanChart');
                if (barCanvas) {
                    var existingBar = Chart.getChart(barCanvas);
                    if (existingBar) existingBar.destroy();
                    barCanvas.removeAttribute('width');
                    barCanvas.removeAttribute('height');
                    barCanvas.style.removeProperty('width');
                    barCanvas.style.removeProperty('height');

                    if (!lulusan.labels.length) {
                        var barWrap = barCanvas.parentElement;
                        if (!barWrap.querySelector('.chart-empty-note')) {
                            var note = document.createElement('p');
                            note.className = 'chart-empty-note absolute inset-0 flex items-center justify-center text-xs text-ink-400';
                            note.textContent = 'Belum ada data kelulusan.';
                            barWrap.appendChild(note);
                        }
                        barCanvas.style.display = 'none';
                    } else {
                        var oldNote = barCanvas.parentElement.querySelector('.chart-empty-note');
                        if (oldNote) oldNote.remove();
                        barCanvas.style.display = '';

                        new Chart(barCanvas, {
                            type: 'bar',
                            data: {
                                labels: lulusan.labels,
                                datasets: [{
                                    label: 'Jumlah lulusan',
                                    data: lulusan.values,
                                    backgroundColor: 'rgba(255, 122, 26, 0.75)',
                                    hoverBackgroundColor: 'rgba(255, 122, 26, 1)',
                                    borderRadius: 6,
                                    maxBarThickness: 44
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(148, 163, 184, 0.15)' } },
                                    x: { grid: { display: false } }
                                }
                            }
                        });
                    }
                }

                var alasanCanvas = $el.querySelector('#nonaktifAlasanChart');
                var legendEl = $el.querySelector('#nonaktif-alasan-legend');
                if (alasanCanvas && legendEl) {
                    var existingDonut = Chart.getChart(alasanCanvas);
                    if (existingDonut) existingDonut.destroy();
                    alasanCanvas.removeAttribute('width');
                    alasanCanvas.removeAttribute('height');
                    alasanCanvas.style.removeProperty('width');
                    alasanCanvas.style.removeProperty('height');

                    var filtered = [];
                    for (var i = 0; i < (alasan.labels || []).length; i++) {
                        var val = parseInt((alasan.values || [])[i], 10) || 0;
                        if (val > 0) filtered.push({ label: alasan.labels[i], value: val });
                    }
                    var total = filtered.reduce(function (s, item) { return s + item.value; }, 0);
                    var COLORS = ['#f59e0b', '#0ea5e9', '#f43f5e', '#6366f1', '#14b8a6', '#f97316', '#8b5cf6', '#ec4899', '#06b6d4', '#84cc16', '#64748b'];

                    if (!filtered.length) {
                        alasanCanvas.style.display = 'none';
                        legendEl.innerHTML = '<li class="text-xs text-ink-400">Belum ada data mutasi keluar untuk tahun ini.</li>';
                    } else {
                        alasanCanvas.style.display = '';
                        new Chart(alasanCanvas, {
                            type: 'doughnut',
                            data: {
                                labels: filtered.map(function (item) { return item.label; }),
                                datasets: [{
                                    data: filtered.map(function (item) { return item.value; }),
                                    backgroundColor: filtered.map(function (_, idx) { return COLORS[idx % COLORS.length]; }),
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
                                            label: function (ctx) {
                                                var v = ctx.parsed;
                                                var pct = total > 0 ? Math.round((v / total) * 100) : 0;
                                                return ctx.label + ': ' + v + ' siswa (' + pct + '%)';
                                            }
                                        }
                                    }
                                }
                            }
                        });

                        legendEl.innerHTML = '';
                        filtered.forEach(function (item, idx) {
                            var pct = total > 0 ? Math.round((item.value / total) * 100) : 0;
                            var li = document.createElement('li');
                            li.className = 'inline-flex items-center gap-1.5 rounded-full bg-ink-50 px-2.5 py-1.5 text-xs font-medium text-ink-600 dark:bg-ink-800 dark:text-ink-300';
                            var dot = document.createElement('span');
                            dot.className = 'h-2 w-2 shrink-0 rounded-full';
                            dot.style.background = COLORS[idx % COLORS.length];
                            li.appendChild(dot);
                            li.appendChild(document.createTextNode(item.label + ' '));
                            var strong = document.createElement('strong');
                            strong.className = 'font-bold text-ink-900 dark:text-white';
                            strong.textContent = item.value + ' (' + pct + '%)';
                            li.appendChild(strong);
                            legendEl.appendChild(li);
                        });
                    }
                }
            }

            // Render saat komponen siap (termasuk setelah navigasi wire:navigate)
            renderNonAktifCharts();
            window.addEventListener('load', () => renderNonAktifCharts(), { once: true });

            // Render ulang setelah Livewire selesai morph DOM (dijadwalkan sekali per frame)
            let rafIdNonAktif = null;
            const jadwalkanNonAktif = () => {
                if (rafIdNonAktif) cancelAnimationFrame(rafIdNonAktif);
                rafIdNonAktif = requestAnimationFrame(() => {
                    rafIdNonAktif = null;
                    if ($el.isConnected) renderNonAktifCharts();
                });
            };

            $wire.$watch('tahun', jadwalkanNonAktif);
            $wire.$hook('morph.updated', jadwalkanNonAktif);
        </script>
        @endscript

        <x-ui.card>
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-ink-900 dark:text-white">Data Non-Aktif Terbaru</h3>
                    <p class="text-xs text-ink-500 dark:text-ink-400">6 catatan terbaru yang berlaku.</p>
                </div>
                <button type="button" wire:click="setTab('alumni')" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">Lihat semua alumni</button>
            </div>
            @include('livewire.akademik.partials.non-aktif-list', ['list' => $list])
        </x-ui.card>
    @else
        <x-ui.card>
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-ink-900 dark:text-white">
                        {{ $tab === 'alumni' ? 'Daftar Alumni (Lulus)' : 'Daftar Mutasi Keluar' }}
                    </h3>
                    <p class="text-xs text-ink-500 dark:text-ink-400">
                        {{ $tab === 'alumni' ? 'Siswa yang telah dinyatakan lulus.' : 'Siswa yang pindah atau keluar dari sekolah.' }}
                    </p>
                </div>
            </div>
            @include('livewire.akademik.partials.non-aktif-list', ['list' => $list])
        </x-ui.card>
    @endif
</div>
