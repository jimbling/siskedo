<div class="space-y-6">

    <div class="relative overflow-hidden rounded-siskedo-xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-white p-6 shadow-siskedo-soft sm:p-8 dark:border-brand-900/50 dark:from-brand-950/40 dark:via-ink-900 dark:to-ink-900">
        <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full bg-brand-400/10 blur-2xl" aria-hidden="true"></div>

        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-700 dark:text-brand-300">Dashboard</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink-900 dark:text-white">
                    Selamat datang, {{ auth()->user()?->name ?? 'Super Admin' }}
                </h1>
                <p class="mt-1 max-w-xl text-sm text-ink-500 dark:text-ink-400">
                    Ringkasan singkat kondisi sistem. Modul peserta didik dan bantuan akan tampil di sini setelah datanya tersedia.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge color="brand" :dot="true">{{ auth()->user()?->getRoleNames()->first() ?? 'Pengguna' }}</x-ui.badge>
                <x-ui.badge color="gray">Fase 1b · Fondasi</x-ui.badge>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card label="Pengguna Terdaftar" :value="$totalUsers" hint="Akun yang dapat masuk ke sistem" icon="users" tone="brand" />
        <x-ui.stat-card label="Peran & Izin" :value="$totalRoles" hint="Peran aktif pada sistem" icon="grid" tone="sky" />
        <x-ui.stat-card label="Peserta Didik" :value="0" hint="Belum ada data siswa" icon="users" tone="amber" />
        <x-ui.stat-card label="Status Instalasi" :value="$isInstalled ? 'Selesai' : 'Belum'" :hint="$isInstalled ? 'Installer terkunci dengan aman' : 'Installer belum dijalankan'" :icon="$isInstalled ? 'check' : 'clock'" :tone="$isInstalled ? 'brand' : 'rose'" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-ink-900 dark:text-white">Langkah Berikutnya</h2>
                    <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Persiapan sebelum modul peserta didik diaktifkan.</p>
                </div>
                <x-ui.badge color="info">Rencana</x-ui.badge>
            </div>

            <div class="mt-5">
                <x-ui.timeline :items="[
                    ['title' => 'Fondasi & autentikasi', 'time' => 'Selesai', 'description' => 'Laravel 12, Livewire, Flux, RBAC, dan design token SISKEDO.'],
                    ['title' => 'Komponen internal x-ui.*', 'time' => 'Selesai', 'description' => 'Kartu statistik, badge, timeline, empty state, dan navigasi.'],
                    ['title' => 'Master data & referensi', 'time' => 'Fase 2', 'description' => 'Agama, pekerjaan, pendidikan, wilayah, dan data inti peserta didik.'],
                    ['title' => 'Buku induk peserta didik', 'time' => 'Fase 3', 'description' => 'Form lengkap, riwayat, dokumen, dan ekspor Dapodik.'],
                ]" />
            </div>
        </x-ui.card>

        <x-ui.card>
            <h2 class="text-base font-semibold text-ink-900 dark:text-white">Kesiapan Sistem</h2>
            <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Kondisi dasar aplikasi saat ini.</p>

            <ul class="mt-5 space-y-3 text-sm">
                @foreach ([
                    ['label' => 'Database terhubung', 'ok' => true],
                    ['label' => 'Installer terkunci', 'ok' => $isInstalled],
                    ['label' => 'Super Admin tersedia', 'ok' => $totalUsers > 0],
                    ['label' => 'Data peserta didik', 'ok' => false],
                ] as $item)
                    <li class="flex items-center justify-between gap-3">
                        <span class="text-ink-600 dark:text-ink-300">{{ $item['label'] }}</span>
                        @if ($item['ok'])
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 dark:text-brand-300">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                                Siap
                            </span>
                        @else
                            <span class="text-xs font-medium text-ink-400 dark:text-ink-500">Menunggu</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    </div>

</div>
