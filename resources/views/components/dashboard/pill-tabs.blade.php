@props([
    'items' => [],
    'active' => null,
])

@php
    $default = $active ?? ($items[0]['key'] ?? 'all');
@endphp

{{-- Tabs pil + slot (slot dibungkus scope Alpine yang sama agar bisa difilter) --}}
<div x-data="{ tab: @js($default) }" class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($items as $item)
            <button type="button" x-on:click="tab = @js($item['key'])"
                class="inline-flex items-center rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors"
                :class="tab === @js($item['key'])
                    ? 'border-[#35318A] bg-[#35318A] text-white shadow-md shadow-[#35318A]/20'
                    : 'border-ink-200 bg-white text-[#8A8FA3] hover:border-[#5B53D3] hover:text-[#35318A] dark:border-white/10 dark:bg-white/5'"
                :aria-pressed="tab === @js($item['key'])">
                {{ $item['label'] }}
            </button>
        @endforeach
    </div>

    <div>{{ $slot }}</div>
</div>
