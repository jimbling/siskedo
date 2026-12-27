<!DOCTYPE html>
<html lang="id" dir="ltr" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', $title ?? 'SISKEDO') — Sistem Informasi SDN Kedungrejo</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
    <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}" defer></script>

    @if (!empty($faviconUrl))
    <link rel="icon" href="{{ $faviconUrl }}" type="image/x-icon">
    @endif
</head>
<body class="min-h-full bg-ink-50 text-ink-800 antialiased dark:bg-ink-950 dark:text-ink-100 selection:bg-brand-500 selection:text-white">

    <!-- ========== HALAMAN TAMU (BELUM LOGIN) ========== -->
    @guest
        <div class="relative min-h-screen flex flex-col overflow-hidden bg-gradient-to-br from-brand-50 via-white to-ink-100 dark:from-ink-950 dark:via-ink-900 dark:to-ink-950">

            <div class="absolute -inset-1.5 bg-brand-400/10 rounded-2xl blur-3xl pointer-events-none" aria-hidden="true"></div>
            <div class="absolute top-24 right-24 w-64 h-64 bg-brand-500/10 rounded-full blur-3xl pointer-events-none dark:bg-brand-600/20" aria-hidden="true"></div>

            <header class="relative z-10 flex items-center justify-between px-6 py-6 sm:px-8 lg:px-10">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-siskedo-lg bg-brand-500 text-navy-900 shadow-siskedo-soft">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18v10H3zM3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2M16 13h2"/>
                        </svg>
                    </div>
                    <span class="text-sm font-semibold text-ink-900 dark:text-white">SISKEDO</span>
                    <span class="hidden text-[10px] uppercase tracking-widest text-ink-500 dark:text-ink-500/70 sm:inline">SD Negeri Kedungrejo</span>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden text-xs uppercase tracking-wide text-ink-400 dark:text-ink-500/60 sm:inline">Admin Login</span>
                    <x-ui.theme-toggle />
                </div>
            </header>

            <main class="relative z-10 flex flex-1 items-center justify-center px-4 sm:px-6 py-12">
                <div class="w-full max-w-xl">
                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
            </main>

            <footer class="relative z-10 py-8 text-center">
                <p class="text-xs text-ink-400 dark:text-ink-500/60">© {{ date('Y') }} <span class="font-medium text-ink-600 dark:text-ink-300">SISKEDO</span> — Sistem Informasi Sekolah</p>
            </footer>

        </div>

    <!-- ========== SHELL APLIKASI (SETELAH LOGIN) ========== -->
    @else
        <div
            class="flex min-h-screen"
            x-data="{ collapsed: (function () { try { return localStorage.getItem('siskedo.sidebar') === '1' } catch (e) { return false } })() }"
        >

            <!-- Sidebar (desktop) -->
            <aside
                class="sticky top-0 hidden h-screen shrink-0 overflow-y-auto overflow-x-hidden border-r border-navy-800/60 bg-navy-700 transition-[width] duration-200 ease-in-out lg:flex dark:border-navy-900 dark:bg-navy-900"
                x-bind:class="collapsed ? 'lg:w-20' : 'lg:w-64'"
            >
                <div class="flex h-full w-full flex-col gap-6" x-bind:class="collapsed ? 'p-2' : 'p-5'">

                    <div class="flex items-center gap-2.5" x-bind:class="collapsed ? 'justify-center' : ''">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-siskedo-lg bg-brand-500 text-navy-900 shadow-siskedo-soft ring-2 ring-brand-400/30">
                            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18v10H3zM3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2M16 13h2"/>
                            </svg>
                        </div>
                        <div class="min-w-0" x-show="!collapsed" x-cloak>
                            <span class="block truncate text-sm font-semibold tracking-wide text-cream-50">SISKEDO</span>
                            <span class="block truncate text-[10px] uppercase tracking-[0.18em] text-cream-200/70">SD Negeri Kedungrejo</span>
                        </div>
                    </div>

                    <div class="h-px bg-white/10" x-show="!collapsed" x-cloak></div>

                    <nav class="flex flex-col gap-1">
                        @if (isset($navigation) && $navigation->isNotEmpty())
                            @foreach ($navigation as $item)
                                <x-ui.nav-item :item="$item" :level="1" />
                            @endforeach
                        @endif
                    </nav>

                    <div class="mt-auto border-t border-white/10 pt-4">
                        <div class="group relative overflow-hidden rounded-siskedo-lg border border-brand-500/20 bg-gradient-to-br from-brand-500/15 via-white/5 to-transparent p-3 transition-all duration-200 hover:border-brand-500/40 hover:from-brand-500/20" x-bind:class="collapsed ? 'p-2' : ''">
                            <div class="flex items-center gap-3" x-bind:class="collapsed ? 'justify-center' : ''">
                                <div class="relative shrink-0">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-brand-400 to-brand-600 text-white shadow-sm ring-2 ring-brand-400/30" x-bind:class="collapsed ? 'h-9 w-9' : ''">
                                        @if (auth()->user()->avatar_url)
                                            <img src="{{ auth()->user()->avatar_url }}" alt="Foto profil {{ auth()->user()->name }}" class="h-full w-full rounded-full object-cover">
                                        @else
                                            <span class="text-sm font-bold">{{ strtoupper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                                        @endif
                                    </div>
                                    <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-navy-700 bg-emerald-400 dark:border-navy-900"></span>
                                </div>
                                <div class="min-w-0 flex-1" x-show="!collapsed" x-cloak>
                                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                                    <div class="mt-0.5 flex items-center gap-1.5">
                                        <span class="inline-flex items-center rounded-full bg-brand-500/20 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-brand-300 ring-1 ring-inset ring-brand-400/30">
                                            {{ auth()->user()->getRoleNames()->first() ?: 'Pengguna' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Konten -->
            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-ink-200/60 bg-white/85 px-4 sm:px-6 backdrop-blur dark:border-ink-800 dark:bg-ink-900/85">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            x-on:click="collapsed = ! collapsed; try { localStorage.setItem('siskedo.sidebar', collapsed ? '1' : '0') } catch (e) {}"
                            class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-siskedo-md border border-ink-200 bg-white text-ink-500 transition-colors hover:bg-ink-50 hover:text-ink-700 lg:inline-flex dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800"
                            x-bind:title="collapsed ? 'Perbesar sidebar' : 'Perkecil sidebar'"
                            aria-label="Perkecil atau perbesar sidebar"
                        >
                            <svg class="transition-transform duration-200" x-bind:class="collapsed ? 'rotate-180' : ''" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6"/>
                            </svg>
                        </button>

                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $title ?? 'Dashboard' }}</p>
                            <p class="truncate text-xs text-ink-500 dark:text-ink-400">{{ config('app.name') }} · {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
                        </div>
                    </div>

                    <div class="ml-auto flex items-center gap-2 sm:gap-3">
                        <x-ui.theme-toggle />

                        <livewire:global-search />

                        <div class="hidden items-center gap-2 text-sm font-medium text-ink-900 sm:flex dark:text-white">
                            <span class="font-semibold text-ink-900 dark:text-white">{{ auth()->user()->name }}</span>
                            <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[10px] font-semibold text-brand-700 dark:bg-brand-900/30 dark:text-brand-300">{{ auth()->user()->getRoleNames()->first() ?: 'Pengguna' }}</span>
                        </div>

                        <a href="{{ route('settings.account') }}" wire:navigate
                            class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-1.5 text-xs font-medium text-ink-600 transition-colors hover:bg-ink-50 hover:text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-white"
                            title="Akun Saya">
                            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                            <span class="hidden sm:inline">Akun</span>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-1.5 text-xs font-medium text-ink-600 transition-colors hover:bg-ink-50 hover:text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-white">
                                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.832A5 5 0 0 1 12 19.668a5 5 0 0 1-4.133-1.818L5 7m5 4v1a2 2 0 0 1 2 2h3m-1-4h.01m0 0a2 2 0 0 1 2 2v.01M7 7a2 2 0 0 1 2 2h2m2 5a2 2 0 0 1 2-2h2m2-5a2 2 0 0 0-2-2h-2m0 0a2 2 0 0 1-2 2h-2m0 0a2 2 0 0 1 2-2H19"/>
                                </svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </header>

                <main class="flex-1 overflow-x-hidden px-4 py-6 sm:px-6" x-bind:class="collapsed ? 'lg:pl-2 lg:pr-2' : 'lg:pl-6 lg:pr-6'">
                    <div class="mx-auto w-full space-y-6" x-bind:class="collapsed ? 'max-w-full' : 'max-w-7xl'">
                        {{ $slot ?? '' }}
                        @yield('content')
                    </div>
                </main>
            </div>

        </div>

    @endauth


    <!-- Livewire navigate progress bar (NProgress bawaan, warna disesuaikan SISKEDO) -->
    <style>
        :root {
            --livewire-progress-bar-color: var(--color-brand-500, #22c55e);
        }

        #nprogress .peg {
            box-shadow: 0 0 10px var(--livewire-progress-bar-color), 0 0 5px var(--livewire-progress-bar-color) !important;
        }

        #nprogress .bar {
            background: var(--livewire-progress-bar-color) !important;
            height: 3px !important;
        }

        /* Custom sidebar scrollbar - orange accent */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--color-brand-500);
            border-radius: 3px;
            transition: background 0.2s;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--color-brand-600);
        }

        /* Hide scrollbar but keep content scrollable - fallback */
        .sidebar-scroll {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .sidebar-scroll::-webkit-scrollbar {
            display: none;
        }
    </style>@livewireScripts
    @fluxScripts

    @persist('toast')
        <flux:toast position="bottom-end" />
    @endpersist

</body>
</html>



