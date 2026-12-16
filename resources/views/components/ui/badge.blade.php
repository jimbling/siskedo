@props([
    'color' => 'gray',
    'dot' => false,
    'solid' => false,
])

@php
    $classes = $solid
        ? match ($color) {
            'green' => 'bg-emerald-600 text-white ring-emerald-500 dark:bg-emerald-500 dark:text-white dark:ring-emerald-400',
            'brand' => 'bg-brand-600 text-white ring-brand-500 dark:bg-brand-500 dark:text-white dark:ring-brand-400',
            'amber', 'warning' => 'bg-amber-500 text-white ring-amber-400 dark:bg-amber-400 dark:text-ink-900 dark:ring-amber-300',
            'red', 'danger' => 'bg-rose-600 text-white ring-rose-500 dark:bg-rose-500 dark:text-white dark:ring-rose-400',
            'blue', 'info' => 'bg-sky-600 text-white ring-sky-500 dark:bg-sky-500 dark:text-white dark:ring-sky-400',
            default => 'bg-ink-600 text-white ring-ink-500 dark:bg-ink-500 dark:text-white dark:ring-ink-400',
        }
        : match ($color) {
            'green' => 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-800',
            'brand' => 'bg-brand-50 text-brand-700 ring-brand-200 dark:bg-brand-900/30 dark:text-brand-300 dark:ring-brand-800',
            'amber', 'warning' => 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-800',
            'red', 'danger' => 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-800',
            'blue', 'info' => 'bg-sky-50 text-sky-700 ring-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:ring-sky-800',
            default => 'bg-ink-100 text-ink-700 ring-ink-200 dark:bg-ink-800 dark:text-ink-300 dark:ring-ink-700',
        };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {$classes}"]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    @endif
    {{ $slot }}
</span>
