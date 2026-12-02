@props([
    'title' => 'Belum ada data',
    'description' => null,
    'icon' => 'inbox',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-siskedo-lg border border-dashed border-ink-200 bg-white/60 px-6 py-16 text-center dark:border-ink-700 dark:bg-ink-900/40']) }}>
    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-50 text-brand-600 dark:bg-brand-900/30 dark:text-brand-300">
        @switch($icon)
            @case('search')
                <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                </svg>
                @break
            @default
                <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18v10H3zM3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2M8 12h8"/>
                </svg>
        @endswitch
    </div>

    <h3 class="mt-4 text-base font-semibold text-ink-800 dark:text-ink-100">{{ $title }}</h3>

    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-ink-500 dark:text-ink-400">{{ $description }}</p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-5">
            {{ $slot }}
        </div>
    @endif
</div>
