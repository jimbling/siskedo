@props([
    'label' => '',
    'value' => '',
    'hint' => '',
    'icon' => 'chart-bar',
    'tone' => 'default', // default | urgent
])

@php
    $isUrgent = $tone === 'urgent';
    $cardClasses = $isUrgent
        ? 'bg-[#35318A] text-white shadow-[#35318A]/40'
        : 'bg-white text-[#3B4255] shadow-[#35318A]/15 dark:bg-[#0B1024] dark:text-white';
    $iconClasses = $isUrgent ? 'h-5 w-5 text-[#FF7A2F]' : 'h-5 w-5 text-[#35318A] dark:text-[#B58CF5]';
    $labelClasses = $isUrgent ? 'text-white/60' : 'text-[#8A8FA3] dark:text-white/50';
    $hintClasses = $isUrgent ? 'text-white/60' : 'text-[#8A8FA3] dark:text-white/50';
@endphp

<div class="flex flex-col rounded-3xl p-5 shadow-[0_18px_40px_-24px_rgba(53,49,138,0.18)] {{ $cardClasses }}">
    <div class="mb-3 flex items-center gap-3">
        <flux:icon :name="$icon" :class="$iconClasses" />
        <p class="text-xs font-medium uppercase tracking-wide {{ $labelClasses }}">{{ $label }}</p>
    </div>

    <p class="text-lg font-bold tracking-tight">{{ $value }}</p>
    <p class="mt-auto pt-1 text-xs {{ $hintClasses }}">{{ $hint }}</p>
</div>
