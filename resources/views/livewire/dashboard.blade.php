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

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- ===================== KOLOM KIRI ===================== --}}
        <div class="space-y-6 xl:col-span-8">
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

                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <x-dashboard.stat-card label="Total Siswa" :value="$totalSiswa" unit="Siswa" icon="users" color="emerald" />
                    <x-dashboard.stat-card label="Siswa Aktif" :value="$siswaAktif" unit="Siswa" icon="check" color="blue" />
                    <x-dashboard.stat-card label="Laki-laki" :value="$siswaLaki" unit="Siswa" icon="user" color="indigo" />
                    <x-dashboard.stat-card label="Perempuan" :value="$siswaPerempuan" unit="Siswa" icon="user" color="rose" />

                    <x-dashboard.stat-card label="Siswa Lulus" :value="$siswaLulus" unit="Siswa" icon="academic" color="sky" />
                    <x-dashboard.stat-card label="Pindah / Keluar" :value="$siswaPindah + $siswaKeluar" unit="Siswa" icon="users" color="orange" />
                    <x-dashboard.stat-card label="Penerima KIP" :value="$siswaKip" unit="Siswa" icon="gift" color="amber" />
                    <x-dashboard.stat-card label="Layak PIP" :value="$siswaLayakPip" unit="Siswa" icon="gift" color="violet" />
                </div>
            </section>

            {{-- 4. Data Akademik & Pemantauan Kesehatan --}}
            <section class="space-y-4">
                <x-dashboard.section-title
                    title="Data Akademik & Kesehatan"
                    icon="users"
                    pill="Pemantauan BMI"
                />

                <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                    <x-dashboard.stat-card label="Rombel Aktif" :value="$totalKelas" unit="Kelas" icon="building" color="blue" />
                    <x-dashboard.stat-card label="Dokumen Arsip" :value="$totalDokumen" unit="Berkas" icon="doc" color="orange" />
                    <x-dashboard.stat-card label="Data Bantuan" :value="$totalBantuanRecords" unit="Data" icon="gift" color="amber" />
                    <x-dashboard.stat-card label="Sangat Kurus" :value="$bmiSangatKurus" unit="Siswa" icon="user" color="rose" />
                    <x-dashboard.stat-card label="Potensi Obesitas" :value="$bmiObesitas" unit="Siswa" icon="user" color="amber" />
                </div>
            </section>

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

        {{-- ===================== KOLOM KANAN: LOG AKTIVITAS ===================== --}}
        <div class="xl:col-span-4">
            <div class="rounded-3xl border border-ink-200/80 bg-white shadow-sm dark:border-ink-800 dark:bg-ink-900 xl:sticky xl:top-6">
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

                <div class="max-h-[70vh] space-y-3 overflow-y-auto p-4" wire:loading.class="opacity-60" wire:target="refreshData">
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
        </div>
    </div>
</div>
