@props([
    'title' => 'Data Siswa Terbaru',
    'time' => '',
    'desc' => '',
    'type' => 'lainnya', // backup | siswa | lainnya
])

@php
    [$icon, $iconWrap] = match ($type) {
        'backup' => ['clock', 'bg-[#F5F6FD] text-[#3B4FE0] dark:bg-white/10 dark:text-[#B58CF5]'],
        'siswa' => ['users', 'bg-[#FDF1EF] text-[#FF7A2F] dark:bg-white/10 dark:text-[#FFA65C]'],
        default => ['bell', 'bg-ink-100 text-[#8A8FA3] dark:bg-white/10 dark:text-[#8A8FA3]'],
    };
@endphp

{{-- Item aktivitas terbaru --}}
<div class="flex items-start gap-3 px-2 py-3 transition-colors hover:bg-ink-50 dark:hover:bg-white/5">
    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $iconWrap }}">
        <flux:icon :name="$icon" class="h-4 w-4" />
    </div>

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-semibold text-[#3B4255] dark:text-white">{{ $title }}</p>
        <p class="mt-0.5 line-clamp-2 text-xs text-[#8A8FA3] dark:text-white/50">{{ $desc }}</p>
        @if ($time !== '')
            <p class="mt-1 text-[10px] font-medium text-[#8A8FA3] dark:text-white/40">{{ $time }}</p>
        @endif
    </div>

    <svg class="mt-1 h-4 w-4 shrink-0 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
    </svg>
</div>
