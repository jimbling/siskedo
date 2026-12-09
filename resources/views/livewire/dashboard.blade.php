<div class="space-y-6">

    {{-- ===== Baris 1: 3 kolom ===== --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        {{-- Kolom 1: Arsip Dokumen --}}
        <x-dashboard.upload-card
            :count="$totalDokumen"
            :href="route('arsip-dokumen.index')"
        />

        {{-- Kolom 2: Progres data & statistik kecil --}}
        <div class="flex flex-col gap-5">
            {{-- Card progres data indigo --}}
            <div class="relative overflow-hidden rounded-3xl bg-[#35318A] p-6 text-white shadow-2xl shadow-[#35318A]/40">
                <div class="pointer-events-none absolute -right-8 -top-10 h-32 w-32 rounded-full bg-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -right-12 bottom-0 h-24 w-24 rounded-full bg-white/5" aria-hidden="true"></div>

                <div class="relative">
                    <p class="text-xs font-medium uppercase tracking-wide text-white/60">PRIORITY: DATA SISWA</p>
                    <h2 class="mt-1 text-xl font-bold text-white">Kelengkapan Data</h2>
                    <p class="mt-2 text-3xl font-light leading-none">{{ $completionRate }}%</p>

                    <p class="mt-3 flex items-center gap-2 text-sm text-white/80">
                        <span class="font-semibold">{{ $dokumenLengkap }}</span> lengkap
                        <span class="text-white/60">·</span>
                        <span class="font-semibold">{{ $dokumenBelumLengkap }}</span> belum lengkap
                    </p>

                    <a href="{{ route('buku-induk.index') }}"
                       class="mt-3 inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-medium text-[#35318A] transition-colors hover:bg-gray-100">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>
                        </svg>
                        Lengkapi data
                    </a>
                </div>
            </div>

            {{-- Dua kartu stat kecil --}}
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-dashboard.stat-card
                    label="Siswa Aktif"
                    :value="$siswaAktif"
                    :hint="'dari '.$totalSiswa.' siswa'"
                    icon="users"
                    tone="default"
                />

                <x-dashboard.stat-card
                    label="Penerima Bantuan"
                    :value="$totalBantuanRecords"
                    hint="penerima tercatat"
                    icon="banknotes"
                    tone="urgent"
                />
            </div>
        </div>

        {{-- Kolom 3: Info Hari Ini --}}
        <x-dashboard.info-card
            :date="now()->translatedFormat('d F Y')"
            :tahunAjaran="'T.A. '.$tahunAjaranAktif"
        />

    </div>

    {{-- ===== Baris 2: Donut + Latest updates ===== --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

        {{-- Donut Progress Card --}}
        <div class="flex flex-col rounded-3xl bg-white p-6 shadow-2xl shadow-[0_30px_80px_-40px_rgba(53,49,138,0.2)] dark:bg-[#0B1024]">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="font-semibold text-db-ink dark:text-white">Kelengkapan Dokumen</h3>
                <p class="text-sm text-db-ink-soft">{{ $completionRate }}% siswa</p>
            </div>

            <div class="flex flex-1 flex-col items-center justify-center gap-3">
                <x-dashboard.donut-progress :value="$completionRate" label="Kelengkapan data" />
                <p class="text-center text-xs text-db-ink-soft">
                    Persentase dokumen lengkap dari total siswa
                </p>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 text-center">
                <div class="rounded-xl bg-emerald-50 py-2 dark:bg-emerald-900/20">
                    <p class="text-lg font-bold text-emerald-600 dark:text-emerald-400">{{ $dokumenLengkap }}</p>
                    <p class="text-xs text-db-ink-soft">Lengkap</p>
                </div>
                <div class="rounded-xl bg-amber-50 py-2 dark:bg-amber-900/20">
                    <p class="text-lg font-bold text-amber-600 dark:text-amber-400">{{ $dokumenBelumLengkap }}</p>
                    <p class="text-xs text-db-ink-soft">Belum Lengkap</p>
                </div>
            </div>
        </div>

        {{-- Latest Updates (Aktivitas Terbaru) --}}
        <div class="rounded-3xl bg-white p-6 shadow-2xl shadow-[0_30px_80px_-40px_rgba(53,49,138,0.2)] dark:bg-[#0B1024]">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="font-semibold text-db-ink dark:text-white">Aktivitas Terbaru</h3>
                <x-ui.badge color="info">Live</x-ui.badge>
            </div>

            <x-dashboard.pill-tabs :items="[
                ['key' => 'semua', 'label' => 'Semua'],
                ['key' => 'backup', 'label' => 'Backup'],
                ['key' => 'siswa', 'label' => 'Siswa'],
            ]" active="semua">

                <div class="divide-y divide-ink-100 dark:divide-white/5">
                    @forelse ($timelineItems as $item)
                        <div x-show="tab === 'semua' || tab === '{{ $item['type'] }}'">
                            <x-dashboard.activity-item
                                :title="$item['title']"
                                :time="$item['time']"
                                :desc="$item['description']"
                                :type="$item['type']"
                            />
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-ink-500 dark:text-ink-400">
                            Tidak ada aktivitas terbaru.
                        </p>
                    @endforelse
                </div>
            </x-dashboard.pill-tabs>
        </div>

    </div>

    {{-- ===== Baris 3: Reward / Pencapaian ===== --}}
    <x-dashboard.reward-card
        :percent="$completionRate"
        :lengkap="$dokumenLengkap"
        :total="$totalSiswa"
    />

</div>
