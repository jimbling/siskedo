@props([
    'items' => [],
])

<ol {{ $attributes->merge(['class' => 'relative border-s border-ink-200 dark:border-ink-700']) }}>
    @forelse ($items as $item)
        <li class="mb-6 ms-6 last:mb-0">
            <span class="absolute -start-1.5 flex h-3 w-3 items-center justify-center rounded-full bg-brand-500 ring-4 ring-white dark:ring-ink-950"></span>
            <div class="flex flex-wrap items-baseline gap-x-2">
                <h4 class="text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $item['title'] ?? '' }}</h4>
                @if (! empty($item['time']))
                    <time class="text-xs text-ink-500 dark:text-ink-400">{{ $item['time'] }}</time>
                @endif
            </div>
            @if (! empty($item['description']))
                <p class="mt-1 text-sm text-ink-600 dark:text-ink-300">{{ $item['description'] }}</p>
            @endif
        </li>
    @empty
        <li class="ms-6 text-sm text-ink-500 dark:text-ink-400">Belum ada riwayat.</li>
    @endforelse
</ol>
