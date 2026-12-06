@props([
    'type' => 'success',
])

@php
    $classes = match ($type) {
        'success' => 'bg-emerald-50 border-emerald-200 text-emerald-700 dark:bg-emerald-900/30 dark:border-emerald-800 dark:text-emerald-300',
        'error', 'danger' => 'bg-rose-50 border-rose-200 text-rose-700 dark:bg-rose-900/30 dark:border-rose-800 dark:text-rose-300',
        'warning', 'warn' => 'bg-amber-50 border-amber-200 text-amber-700 dark:bg-amber-900/30 dark:border-amber-800 dark:text-amber-300',
        default => 'bg-sky-50 border-sky-200 text-sky-700 dark:bg-sky-900/30 dark:border-sky-800 dark:text-sky-300',
    };
@endphp

<div {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-siskedo-md border px-4 py-3 ring-1 {$classes}"]) }}>
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" class="shrink-0 mt-[4px] text-current">
        @switch($type)
            @case('success')
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                @break
            @case('error')
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                @break
            @case('warning')
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0Z"/>
                @break
            @default
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0Z"/>
        @endswitch
    </svg>
    {{ $slot }}
</div>
