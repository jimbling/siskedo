@props(['closable' => false, 'navigation' => null])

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
        @if ($closable)
            <button
                type="button"
                x-on:click="mobileOpen = false"
                class="ml-auto inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-siskedo-md text-cream-100/70 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400"
                aria-label="Tutup menu"
            >
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                </svg>
            </button>
        @endif
    </div>

    <div class="h-px bg-white/10" x-show="!collapsed" x-cloak></div>

    <nav class="flex flex-col gap-1" aria-label="Navigasi utama">
        @if ($navigation && $navigation->isNotEmpty())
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
