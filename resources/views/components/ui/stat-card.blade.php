@props([
    'label' => '',
    'value' => '—',
    'hint' => null,
    'icon' => 'users',
    'tone' => 'brand',
])

@php
    $toneClasses = [
        'brand' => 'bg-brand-50 text-brand-700 dark:bg-brand-900/30 dark:text-brand-300',
        'sky' => 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300',
        'amber' => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
        'rose' => 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300',
    ];
    $iconClasses = $toneClasses[$tone] ?? $toneClasses['brand'];
@endphp

<div {{ $attributes->merge(['class' => 'siskedo-card p-5 flex items-start gap-4']) }}>
    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-siskedo-lg {{ $iconClasses }}">
        @switch($icon)
            @case('users')
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 0 0-3-3.87M9 20H4v-2a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v2Zm8-13a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM9 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                </svg>
                @break
            @case('wallet')
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18v10H3zM3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2M16 13h2"/>
                </svg>
                @break
            @case('check')
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/>
                </svg>
                @break
            @case('clock')
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 3"/>
                </svg>
                @break
            @default
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2"/>
                </svg>
        @endswitch
    </div>

    <div class="min-w-0">
        <p class="text-xs font-medium uppercase tracking-wide text-ink-500 dark:text-ink-400">{{ $label }}</p>
        <p class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $value }}</p>
        @if ($hint)
            <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">{{ $hint }}</p>
        @endif
    </div>
</div>
