<div class="space-y-6" wire:poll.60s="refreshData">
    {{-- 1. Banner Sambutan (full width) --}}
    <x-dashboard.welcome-banner
        :sapaan="$sapaan"
        :nama="$namaPengguna"
        :sekolah="$namaSekolah"
        :sub-sekolah="$subSekolah"
        :tahun-ajaran="$tahunAjaranAktif"
        :now-time="$nowTime"
    />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-10">
        {{-- ===================== KOLOM KIRI (60%) ===================== --}}
        <div class="min-w-0 space-y-6 xl:col-span-6">
            {{-- 2. Quote Card --}}
            <x-dashboard.quote-card
                :quote="$quote"
                :author="$quoteAuthor"
            />

            {{-- 3. Data Peserta Didik --}}
            <section class="space-y-4">
                <x-dashboard.section-title
                    title="Data Peserta Didik"
                    icon="building"
                    :pill="$tahunAjaranAktif"
                />

                <div class="grid grid-cols-2 gap-5 lg:grid-cols-3">
                    <x-dashboard.stat-card label="Siswa Aktif" :value="$siswaAktif" unit="Siswa" icon="check" color="emerald" :sub="'dari '.$totalSiswa.' total siswa'" />
                    <x-dashboard.stat-card label="Laki-laki" :value="$siswaLaki" unit="Siswa" icon="user" color="indigo" />
                    <x-dashboard.stat-card label="Perempuan" :value="$siswaPerempuan" unit="Siswa" icon="user" color="rose" />

                    <x-dashboard.stat-card label="Siswa Lulus" :value="$siswaLulus" unit="Siswa" icon="academic" color="sky" />
                    <x-dashboard.stat-card label="Pindah / Keluar" :value="$siswaPindah + $siswaKeluar" unit="Siswa" icon="users" color="orange" />
                    <x-dashboard.stat-card label="Siswa Bantuan" :value="$siswaBantuan" unit="Siswa" icon="gift" color="amber" :sub="'KIP '.$siswaKip.' • PIP '.$siswaLayakPip" />
                </div>
            </section>

            {{-- 4. Data Akademik & Pemantauan Kesehatan --}}
            <section class="space-y-4">
                <x-dashboard.section-title
                    title="Data Akademik & Kesehatan"
                    icon="users"
                    pill="Pemantauan BMI"
                />

                <div class="grid grid-cols-2 gap-5 lg:grid-cols-3">
                    <x-dashboard.stat-card label="Rombel Aktif" :value="$totalKelas" unit="Kelas" icon="building" color="blue" />
                    <x-dashboard.stat-card label="Dokumen Arsip" :value="$totalDokumen" unit="Berkas" icon="doc" color="orange" />
                    <x-dashboard.stat-card label="Data Bantuan" :value="$totalBantuanRecords" unit="Data" icon="gift" color="amber" />
                    <x-dashboard.stat-card label="Kurus / Sangat Kurus" :value="$bmiKurus" unit="Siswa" icon="user" color="amber" />
                    <x-dashboard.stat-card label="Gemuk / Obesitas" :value="$bmiGemuk" unit="Siswa" icon="user" color="rose" />
                </div>
            </section>

            {{-- 4b. Rapor Peserta Didik --}}
            @can('rapor.view')
                <section class="space-y-4">
                    <x-dashboard.section-title
                        title="Rapor Peserta Didik"
                        icon="chart"
                        :pill="$raporTaLabel !== '-' ? 'T.A. '.$raporTaLabel : null"
                    />

                    @if ($raporTotal > 0)
                        {{-- Kartu ringkasan --}}
                        <div class="grid grid-cols-2 gap-5 lg:grid-cols-3">
                            <x-dashboard.stat-card label="Cakupan Rapor" :value="$raporCakupanSudah.' / '.$raporCakupanTotal" unit="Siswa" icon="check" color="emerald" />
                            <x-dashboard.stat-card label="Total Rapor" :value="$raporTotal" unit="Rapor" icon="academic" color="blue" />
                            <x-dashboard.stat-card label="Rata-rata Nilai" :value="$raporRataRata !== null ? number_format($raporRataRata, 1, ',', '.') : '-'" unit="Skala 100" icon="academic" color="sky" />
                            <x-dashboard.stat-card label="Perlu Perhatian" :value="$raporPerluPerhatian" unit="Siswa" icon="users" color="amber" />
                            <x-dashboard.stat-card label="Arsip PDF" :value="$raporArsipTotal" unit="Berkas" icon="doc" color="orange" />
                        </div>

                        {{-- Siswa & mapel perlu perhatian --}}
                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="rounded-3xl border border-ink-200/80 bg-white p-5 shadow-sm dark:border-ink-800 dark:bg-ink-900">
                                <h3 class="text-lg font-bold text-ink-900 dark:text-white">Siswa Perlu Perhatian</h3>
                                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Siswa dengan nilai terendah atau terbanyak mapel di bawah ambang.</p>

                                <div class="mt-4 space-y-2">
                                    @forelse ($siswaPerluPerhatianRapor as $s)
                                        <a href="{{ route('akademik.rapor.show', $s['uuid']) }}"
                                            class="flex items-center gap-3 rounded-2xl border border-ink-100 px-4 py-2.5 transition hover:border-brand-200 hover:bg-brand-50/40 dark:border-ink-800 dark:hover:border-brand-800 dark:hover:bg-brand-900/10">
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $s['nama'] }}</p>
                                                <p class="text-xs text-ink-500 dark:text-ink-400">{{ $s['kelas'] }}</p>
                                            </div>
                                            <div class="flex shrink-0 items-center gap-2">
                                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">{{ $s['jumlah_mapel_rendah'] }} mapel</span>
                                                <span class="rounded-full bg-ink-100 px-2.5 py-1 text-[10px] font-bold text-ink-600 dark:bg-ink-800 dark:text-ink-300">min {{ $s['nilai_min'] !== null ? number_format($s['nilai_min'], 0, ',', '.') : '-' }}</span>
                                            </div>
                                        </a>
                                    @empty
                                        <p class="rounded-2xl border border-dashed border-ink-200 px-4 py-6 text-center text-sm text-ink-400 dark:border-ink-700">Semua siswa berada di atas ambang nilai.</p>
                                    @endforelse
                                </div>
                            </div>

                            <div class="rounded-3xl border border-ink-200/80 bg-white p-5 shadow-sm dark:border-ink-800 dark:bg-ink-900">
                                <h3 class="text-lg font-bold text-ink-900 dark:text-white">Mapel Perlu Perhatian</h3>
                                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Mapel dengan rata-rata terendah dan jumlah nilai di bawah ambang.</p>

                                <div class="mt-4 space-y-2">
                                    @forelse ($mapelPerluPerhatianRapor as $m)
                                        <div class="flex items-center gap-3 rounded-2xl border border-ink-100 px-4 py-2.5 dark:border-ink-800">
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $m['nama'] }}</p>
                                                <p class="text-xs text-ink-500 dark:text-ink-400">Rata-rata {{ number_format($m['rata_rata'], 1, ',', '.') }}</p>
                                            </div>
                                            <span class="shrink-0 rounded-full bg-rose-100 px-2.5 py-1 text-[10px] font-bold text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">{{ $m['di_bawah_ambang'] }} di bawah ambang</span>
                                        </div>
                                    @empty
                                        <p class="rounded-2xl border border-dashed border-ink-200 px-4 py-6 text-center text-sm text-ink-400 dark:border-ink-700">Belum ada data nilai mapel.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        @script
                        <script>
                            const renderDashboardRaporCharts = () => {
                                const dataEl = $el.querySelector('#dashboard-rapor-chart-data');
                                const trenCanvas = $el.querySelector('#dashboardRaporTren');
                                const distribusiCanvas = $el.querySelector('#dashboardRaporDistribusi');
                                if (!dataEl || !trenCanvas || !distribusiCanvas || typeof Chart === 'undefined') return;

                                const data = JSON.parse(dataEl.textContent || '{}');

                                // Hapus chart lama sebelum membuat ulang (morph Livewire menghapus atribut canvas)
                                const siapkan = (canvas) => {
                                    const existing = Chart.getChart(canvas);
                                    if (existing) existing.destroy();
                                    canvas.removeAttribute('width');
                                    canvas.removeAttribute('height');
                                    canvas.style.removeProperty('width');
                                    canvas.style.removeProperty('height');
                                };

                                siapkan(trenCanvas);
                                new Chart(trenCanvas, {
                                    type: 'bar',
                                    data: {
                                        labels: data.tren.labels,
                                        datasets: [{
                                            label: 'Rata-rata',
                                            data: data.tren.values,
                                            backgroundColor: '#FF7A1A',
                                            borderRadius: 6,
                                            maxBarThickness: 48,
                                        }],
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: { legend: { display: false } },
                                        scales: {
                                            y: { beginAtZero: true, max: 100, ticks: { stepSize: 25 } },
                                        },
                                    },
                                });

                                const warna = ['#F43F5E', '#F97316', '#F59E0B', '#10B981', '#14B8A6', '#FF7A1A'];
                                siapkan(distribusiCanvas);
                                new Chart(distribusiCanvas, {
                                    type: 'bar',
                                    data: {
                                        labels: data.distribusi.labels,
                                        datasets: [{
                                            label: 'Jumlah rapor',
                                            data: data.distribusi.values,
                                            backgroundColor: warna,
                                            borderRadius: 6,
                                            maxBarThickness: 24,
                                        }],
                                    },
                                    options: {
                                        indexAxis: 'y',
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: { legend: { display: false } },
                                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
                                    },
                                });
                            };

                            // Render saat komponen siap (termasuk setelah navigasi wire:navigate)
                            renderDashboardRaporCharts();
                            window.addEventListener('load', () => renderDashboardRaporCharts(), { once: true });

                            // Render ulang setelah Livewire selesai morph DOM (poll 60 dtk ikut ter-render)
                            let rafIdRapor = null;
                            const jadwalkanRenderRapor = () => {
                                if (rafIdRapor) cancelAnimationFrame(rafIdRapor);
                                rafIdRapor = requestAnimationFrame(() => {
                                    rafIdRapor = null;
                                    if ($el.isConnected) renderDashboardRaporCharts();
                                });
                            };

                            $wire.$hook('morph.updated', jadwalkanRenderRapor);
                        </script>
                        @endscript
                    @else
                        {{-- Empty state --}}
                        <div class="rounded-3xl border border-dashed border-ink-200 bg-white p-8 text-center shadow-sm dark:border-ink-700 dark:bg-ink-900">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-900/30 dark:text-brand-300">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5"/></svg>
                            </span>
                            <h3 class="mt-3 text-base font-bold text-ink-900 dark:text-white">Belum ada rapor untuk {{ $raporTaLabel !== '-' ? 'T.A. '.$raporTaLabel : 'tahun ajaran ini' }}</h3>
                            <p class="mx-auto mt-1 max-w-md text-sm text-ink-500 dark:text-ink-400">Raport peserta didik dapat diimpor dari Excel (leger) atau PDF, lalu arsipnya tersimpan otomatis. Mulai dari modul Rapor PD.</p>
                            <a href="{{ route('akademik.rapor') }}" wire:navigate
                                class="mt-4 inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                                Buka Rapor PD
                            </a>
                        </div>
                    @endif
                </section>
            @endcan

            {{-- 5. Kelengkapan Dokumen (ringkas) --}}
            <section class="rounded-3xl border border-ink-200/80 bg-white p-5 shadow-sm dark:border-ink-800 dark:bg-ink-900">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink-400">Ringkasan Administrasi</p>
                        <h3 class="mt-1 text-lg font-bold text-ink-900 dark:text-white">Kelengkapan Dokumen Siswa</h3>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Persentase siswa dengan dokumen wajib (Akta Kelahiran & KK) yang lengkap.</p>
                    </div>
                    <div class="text-right">
                        <div class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ $completionRate }}%</div>
                        <div class="text-xs text-ink-400">kelengkapan</div>
                    </div>
                </div>

                <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                    <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-400 transition-all duration-500" style="width: {{ max(0, min(100, $completionRate)) }}%"></div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl bg-emerald-50 px-4 py-3 dark:bg-emerald-900/20">
                        <div class="text-xl font-bold text-emerald-700 dark:text-emerald-300">{{ $dokumenLengkap }}</div>
                        <div class="text-xs text-ink-500 dark:text-ink-400">Siswa dokumen lengkap</div>
                    </div>
                    <div class="rounded-2xl bg-amber-50 px-4 py-3 dark:bg-amber-900/20">
                        <div class="text-xl font-bold text-amber-700 dark:text-amber-300">{{ $dokumenBelumLengkap }}</div>
                        <div class="text-xs text-ink-500 dark:text-ink-400">Belum lengkap</div>
                    </div>
                    <div class="rounded-2xl bg-ink-50 px-4 py-3 dark:bg-ink-800/60">
                        <div class="text-xl font-bold text-ink-800 dark:text-ink-100">{{ $totalSiswa }}</div>
                        <div class="text-xs text-ink-500 dark:text-ink-400">Total siswa</div>
                    </div>
                </div>
            </section>
        </div>

        {{-- ===================== KOLOM KANAN (40%): LOG AKTIVITAS + RIWAYAT BACKUP ===================== --}}
        <div class="min-w-0 space-y-6 xl:col-span-4">
            <div class="space-y-6">
                {{-- Log Aktivitas Live --}}
                <div class="rounded-3xl border border-ink-200/80 bg-white shadow-sm dark:border-ink-800 dark:bg-ink-900">
                    <div class="flex items-center justify-between gap-3 border-b border-ink-100 px-5 py-4 dark:border-ink-800">
                        <div class="flex items-center gap-3">
                            <span class="relative flex h-2.5 w-2.5">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
                                <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-red-500"></span>
                            </span>
                            <h3 class="text-xs font-bold uppercase tracking-[0.16em] text-ink-800 dark:text-ink-100">Log Aktivitas Live</h3>
                        </div>
                        <button type="button" wire:click="refreshData" wire:loading.attr="disabled" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-ink-200 text-ink-500 transition hover:bg-ink-50 hover:text-ink-800 dark:border-ink-700 dark:text-ink-400 dark:hover:bg-ink-800 dark:hover:text-white" title="Muat ulang">
                            <svg wire:loading.class="animate-spin" wire:target="refreshData" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992V4.356M2.985 19.644v-4.992h4.992m-4.77 0a7.5 7.5 0 0012.822 2.293 7.5 7.5 0 001.545-2.293M21.015 4.356A7.5 7.5 0 008.193 2.063 7.5 7.5 0 006.648 4.356m14.367 4.992H16.023"/></svg>
                        </button>
                    </div>

                    <div class="max-h-[52vh] space-y-3 overflow-y-auto p-4" wire:loading.class="opacity-60" wire:target="refreshData">
                        @forelse($aktivitas as $item)
                            <x-dashboard.activity-log-item
                                :icon="$item['icon']"
                                :name="$item['name']"
                                :time="$item['time']"
                                :role="$item['role']"
                                :action="$item['action']"
                                :action-color="$item['action_color']"
                                :location="$item['location']"
                            />
                        @empty
                            <div class="rounded-2xl border border-dashed border-ink-200 px-4 py-10 text-center dark:border-ink-700">
                                <p class="text-sm font-medium text-ink-600 dark:text-ink-300">Belum ada aktivitas</p>
                                <p class="mt-1 text-xs text-ink-400">Aktivitas siswa, dokumen, bantuan, dan backup akan tampil di sini.</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="border-t border-ink-100 px-5 py-3 dark:border-ink-800">
                        <div class="flex items-center gap-2 text-[11px] text-ink-500 dark:text-ink-400">
                            <span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>
                            <span>Sensor aktif • Update terakhir: {{ $nowTime ?: now('Asia/Jakarta')->format('H.i.s') . ' WIB' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Riwayat Backup --}}
                @php
                    $statusBackupClasses = [
                        'green' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
                        'red' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300',
                        'amber' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
                        'zinc' => 'bg-ink-100 text-ink-600 dark:bg-ink-800 dark:text-ink-300',
                    ];
                @endphp
                <div class="rounded-3xl border border-ink-200/80 bg-white p-5 shadow-sm dark:border-ink-800 dark:bg-ink-900">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-600 dark:bg-sky-900/30 dark:text-sky-300">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 5.625c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125"/></svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-ink-900 dark:text-white">Riwayat Backup</h3>
                                <p class="text-xs text-ink-500 dark:text-ink-400">Retensi {{ $retentionDays }} hari</p>
                            </div>
                        </div>
                        @can('backup.manage')
                            <a href="{{ route('settings.backup') }}" wire:navigate
                                class="shrink-0 rounded-full border border-ink-200 px-3 py-1.5 text-xs font-semibold text-ink-600 transition hover:bg-ink-50 hover:text-ink-900 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-white">
                                Kelola
                            </a>
                        @endcan
                    </div>

                    <div class="mt-4 space-y-2">
                        @forelse($riwayatBackup as $b)
                            <div class="flex items-center gap-3 rounded-2xl border border-ink-100 px-4 py-2.5 dark:border-ink-800">
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $statusBackupClasses[$b['color']] ?? $statusBackupClasses['zinc'] }}">{{ $b['status'] }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $b['label'] }}</p>
                                    <p class="truncate text-xs text-ink-500 dark:text-ink-400">{{ $b['filename'] ?: 'Database' }}</p>
                                </div>
                                <span class="shrink-0 text-xs text-ink-400">{{ $b['time'] }}</span>
                            </div>
                        @empty
                            <p class="rounded-2xl border border-dashed border-ink-200 px-4 py-6 text-center text-sm text-ink-400 dark:border-ink-700">Belum ada riwayat backup.</p>
                        @endforelse
                    </div>
                </div>

                @can('rapor.view')
                    @if ($raporTotal > 0)
                        {{-- Analitik Nilai Rapor --}}
                        <div class="rounded-3xl border border-ink-200/80 bg-white p-5 shadow-sm dark:border-ink-800 dark:bg-ink-900">
                            <div>
                                <h3 class="text-lg font-bold text-ink-900 dark:text-white">Analitik Nilai Rapor</h3>
                                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Tren rata-rata per semester dan distribusi rapor {{ $raporTaLabel !== '-' ? 'T.A. '.$raporTaLabel : 'tahun ajaran aktif' }}.</p>
                            </div>

                            <div class="mt-4 grid grid-cols-1 gap-4">
                                <div class="min-w-0 overflow-hidden rounded-2xl border border-ink-100 p-4 dark:border-ink-800">
                                    <h4 class="text-xs font-bold uppercase tracking-[0.14em] text-ink-500 dark:text-ink-400">Tren Rata-rata per Semester</h4>
                                    <div class="relative mt-3 h-36 w-full min-w-0">
                                        <canvas id="dashboardRaporTren" class="block max-w-full"></canvas>
                                    </div>
                                </div>
                                <div class="min-w-0 overflow-hidden rounded-2xl border border-ink-100 p-4 dark:border-ink-800">
                                    <h4 class="text-xs font-bold uppercase tracking-[0.14em] text-ink-500 dark:text-ink-400">Distribusi Nilai Rapor</h4>
                                    <div class="relative mt-3 h-44 w-full min-w-0">
                                        <canvas id="dashboardRaporDistribusi" class="block max-w-full"></canvas>
                                    </div>
                                </div>
                            </div>

                            @if ($mapelTerendahNama)
                                <div class="mt-4 flex items-center gap-3 rounded-2xl bg-brand-50 px-4 py-3 dark:bg-brand-900/20">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-white">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125Z"/></svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-ink-500 dark:text-ink-400">Mapel Perlu Perhatian Terendah</p>
                                        <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">
                                            {{ $mapelTerendahNama }} — rata-rata {{ number_format($mapelTerendahRata ?? 0, 1, ',', '.') }}
                                        </p>
                                    </div>
                                </div>
                            @endif

                            {{-- Data JSON yang di-morph Livewire tiap render --}}
                            <script id="dashboard-rapor-chart-data" type="application/json">{!! json_encode([
                                'tren' => [
                                    'labels' => array_column($trenRapor, 'label'),
                                    'values' => array_map(fn ($v) => (float) $v, array_column($trenRapor, 'rata_rata')),
                                ],
                                'distribusi' => [
                                    'labels' => array_column($distribusiRapor, 'label'),
                                    'values' => array_map(fn ($v) => (int) $v, array_column($distribusiRapor, 'jumlah')),
                                ],
                            ]) !!}</script>
                        </div>

                        {{-- Rata-rata per kelas --}}
                        @if ($ringkasanKelasRapor)
                            <div class="rounded-3xl border border-ink-200/80 bg-white p-5 shadow-sm dark:border-ink-800 dark:bg-ink-900">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <h3 class="text-lg font-bold text-ink-900 dark:text-white">Rata-rata Nilai per Kelas</h3>
                                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Jumlah rapor, rata-rata nilai, dan siswa yang perlu perhatian per kelas.</p>
                                    </div>
                                </div>

                                <div class="mt-4 max-h-56 space-y-2 overflow-y-auto pr-1">
                                    @foreach ($ringkasanKelasRapor as $k)
                                        <div class="flex items-center gap-3 rounded-2xl border border-ink-100 px-4 py-2.5 dark:border-ink-800">
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $k['label'] }}</p>
                                                <p class="text-xs text-ink-500 dark:text-ink-400">{{ $k['jumlah'] }} rapor</p>
                                            </div>
                                            <div class="text-right">
                                                <p class="text-sm font-bold text-ink-900 dark:text-white">{{ $k['rata_rata'] !== null ? number_format($k['rata_rata'], 1, ',', '.') : '-' }}</p>
                                                <p class="text-[10px] uppercase tracking-wider text-ink-400">Rata-rata</p>
                                            </div>
                                            @if ($k['perlu_perhatian'] > 0)
                                                <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">{{ $k['perlu_perhatian'] }} perlu perhatian</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif
                @endcan
            </div>
        </div>
    </div>
</div>
