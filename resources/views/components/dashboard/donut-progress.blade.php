@props([
    'value' => 0,
    'label' => 'Kelengkapan data',
])

@php
    $value = max(0, min(100, (int) $value));
    $radius = 54;
    $circumference = 2 * M_PI * $radius;
    $offset = $circumference * (1 - $value / 100);
    $gradientId = 'donut-' . uniqid();
@endphp

<div class="flex flex-col items-center justify-center gap-3">
    <div class="relative h-48 w-48">
        <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90" role="img"
            aria-label="{{ $value }}% {{ $label }}">
            <defs>
                <linearGradient id="{{ $gradientId }}" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#FF7A2F" />
                    <stop offset="100%" stop-color="#FFA65C" />
                </linearGradient>
            </defs>

            <!-- track -->
            <circle cx="60" cy="60" r="{{ $radius }}" fill="none"
                stroke="#F3F1EF" stroke-width="13"
                class="dark:stroke-white/10" />

            <!-- progress -->
            <circle cx="60" cy="60" r="{{ $radius }}" fill="none"
                stroke="url(#{{ $gradientId }})" stroke-width="13" stroke-linecap="round"
                stroke-dasharray="{{ $circumference }}"
                stroke-dashoffset="{{ $offset }}"
                class="transition-all duration-700" />
        </svg>

        <!-- center -->
        <div class="absolute inset-0 flex items-center justify-center">
            <div class="flex h-24 w-24 flex-col items-center justify-center rounded-full bg-white shadow-xl shadow-[#35318A]/15 dark:bg-[#0B1024]">
                <span class="text-3xl font-light leading-none text-[#3B4255] dark:text-white">{{ $value }}%</span>
                <span class="mt-1 px-4 text-center text-[10px] font-medium leading-tight text-[#8A8FA3]">
                    {{ $label }}
                </span>
            </div>
        </div>
    </div>
</div>
