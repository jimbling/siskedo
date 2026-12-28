<div
    x-data="{ open: false }"
    x-on:keydown.escape.window="open = false"
    class="relative"
>
    <button
        type="button"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open.toString()"
        aria-haspopup="true"
        aria-label="Buka notifikasi"
        title="Notifikasi"
        class="relative inline-flex h-9 w-9 items-center justify-center rounded-full border border-ink-200 bg-white text-ink-500 transition-colors hover:bg-ink-50 hover:text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-white"
    >
        <x-notification-icon name="bell" class="h-[17px] w-[17px]" />
        @if ($badgeCount > 0)
            <span class="absolute -right-1 -top-1 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white dark:ring-ink-900">
                {{ $badgeCount > 99 ? '99+' : $badgeCount }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition.origin.top.right
        x-on:click.outside="open = false"
        class="absolute right-0 z-50 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-siskedo-xl border border-ink-200 bg-white shadow-siskedo-float dark:border-ink-700 dark:bg-ink-900"
        role="dialog"
        aria-label="Ringkasan notifikasi"
    >
        <div class="flex items-start justify-between gap-3 border-b border-ink-100 px-4 py-3 dark:border-ink-800">
            <div>
                <p class="text-sm font-semibold text-ink-900 dark:text-white">Notifikasi</p>
                <p class="mt-0.5 text-[11px] text-ink-500 dark:text-ink-400">
                    @if ($badgeCount > 0)
                        {{ $badgeCount }} kategori perlu ditindaklanjuti
                    @else
                        Semua beres
                    @endif
                </p>
            </div>
            <button type="button" wire:click="$refresh" title="Muat ulang"
                class="rounded-full p-1.5 text-ink-400 transition hover:bg-ink-100 hover:text-ink-600 dark:hover:bg-ink-800 dark:hover:text-ink-200"
                aria-label="Muat ulang notifikasi">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-4.992M4.977 14.652H-.015v4.992M3.06 9.352a9 9 0 0 1 14.995-3.345l2.96 2.996M20.94 14.648a9 9 0 0 1-14.995 3.345l-2.96-2.996"/>
                </svg>
            </button>
        </div>

        @if ($items->isNotEmpty())
            <div class="max-h-[60vh] divide-y divide-ink-100 overflow-y-auto dark:divide-ink-800">
                @foreach ($items as $item)
                    @php
                        $tone = match ($item['severity']) {
                            'danger' => 'bg-rose-50 text-rose-600 dark:bg-rose-900/30 dark:text-rose-300',
                            'warning' => 'bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-300',
                            default => 'bg-sky-50 text-sky-600 dark:bg-sky-900/30 dark:text-sky-300',
                        };
                    @endphp
                    <a href="{{ $item['url'] }}" wire:navigate x-on:click="open = false"
                        class="flex items-start gap-3 px-4 py-3 transition hover:bg-ink-50 dark:hover:bg-ink-800/60">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-siskedo-md {{ $tone }}">
                            <x-notification-icon :name="$item['icon']" class="h-4 w-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[13px] font-medium leading-snug text-ink-800 dark:text-ink-100">{{ $item['title'] }}</span>
                            <span class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] text-ink-500 dark:text-ink-400">
                                <span class="inline-flex items-center rounded-full bg-ink-100 px-1.5 py-0.5 font-semibold text-ink-600 dark:bg-ink-800 dark:text-ink-300">
                                    {{ $item['count'] }} {{ $item['unit'] }}
                                </span>
                                <span>{{ $item['group'] }}</span>
                            </span>
                        </span>
                        <svg class="mt-1 h-3.5 w-3.5 shrink-0 text-ink-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/>
                        </svg>
                    </a>
                @endforeach
            </div>
        @else
            <div class="px-4 py-8 text-center">
                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                    </svg>
                </span>
                <p class="mt-2 text-sm font-medium text-ink-800 dark:text-ink-100">Tidak ada yang perlu ditindaklanjuti</p>
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Semua pemeriksaan data dalam kondisi aman.</p>
            </div>
        @endif

        <a href="{{ route('notifikasi.index') }}" wire:navigate x-on:click="open = false"
            class="flex items-center justify-center gap-1.5 border-t border-ink-100 bg-ink-50/60 px-4 py-2.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 dark:border-ink-800 dark:bg-ink-800/40 dark:text-brand-300 dark:hover:bg-brand-900/20">
            Lihat semua notifikasi
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/>
            </svg>
        </a>
    </div>
</div>
