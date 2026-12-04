@props(['item', 'level' => 1])

@php
    $hasChildren = $item->children->isNotEmpty();
    $isAvailable = $item->isAvailable();
    $active = $item->hasActiveChild();
    $url = ($item->route && \Illuminate\Support\Facades\Route::has($item->route)) ? route($item->route) : '#';
    $isSoon = ! $isAvailable;

    $base = 'group flex w-full items-center gap-3 rounded-siskedo-md px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300';
    $state = $active
        ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/30 dark:text-brand-300'
        : ($isSoon
            ? 'cursor-default text-ink-400 dark:text-ink-500'
            : 'text-ink-600 hover:bg-ink-100 hover:text-ink-900 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-white');
    $iconWrap = $active
        ? 'bg-brand-100 text-brand-700 dark:bg-brand-800/50 dark:text-brand-200'
        : 'bg-ink-100 text-ink-500 group-hover:text-ink-700 dark:bg-ink-800 dark:text-ink-400 dark:group-hover:text-ink-200';
    $padding = $level >= 2 ? 'pl-11' : '';

    $iconSvg = match($item->icon) {
        'home' => '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-9Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 21v-7h6v7"/></svg>',
        'users' => '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'wallet' => '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12V8H6a2 2 0 0 1 0-4h12v4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 6v12a2 2 0 0 0 2 2h14v-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>',
        'book' => '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>',
        'settings' => '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1.08-1.51 1.65 1.65 0 0 0-1.82.33l-.06-.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2 2h.09a1.65 1.65 0 0 0-.34-1.87l-.06.06a2 2 0 1 1 2 2h.09a1.65 1.65 0 0 0-.34-1.87l.06.06A1.65 1.65 0 0 0 19.4 9c.29.52.76.92 1.32 1.1.35.11.72.15 1.09.12H22a2 2 0 0 1 0 4h-.09c-.37-.03-.74.01-1.09.12-.56.18-1.03.58-1.32 1.1Z"/></svg>',
        'download' => '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>',
        default => '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="8"/></svg>',
    };

    $soonBadge = '<span x-show="!collapsed" x-cloak class="rounded-full bg-ink-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-ink-500 dark:bg-ink-800 dark:text-ink-400">Segera</span>';

    // Pre-render children links (level 1 with children only).
    $childrenHtml = '';
    if ($hasChildren && $level === 1) {
        $out = '';
        foreach ($item->children as $child) {
            $cAvailable = $child->isAvailable();
            $cUrl = ($child->route && \Illuminate\Support\Facades\Route::has($child->route)) ? route($child->route) : '#';
            $cActive = $child->hasActiveChild();
            $cSoon = ! $cAvailable;
            $cState = $cActive
                ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/30 dark:text-brand-300'
                : ($cSoon
                    ? 'cursor-default text-ink-400 dark:text-ink-500'
                    : 'text-ink-600 hover:bg-ink-100 hover:text-ink-900 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-white');

            $disabled = $cSoon ? ' aria-disabled="true" tabindex="-1"' : '';
            $current = $cActive ? ' aria-current="page"' : '';
            $dot = $cActive ? 'bg-brand-500' : 'bg-ink-300 dark:bg-ink-600';
            $badge = $cSoon ? $soonBadge : '';

            $out .= '<a href="'.e($cSoon ? '#' : $cUrl).'"'
                .($cSoon ? '' : ' wire:navigate').$disabled
                .' class="group flex items-center gap-3 rounded-siskedo-md px-3 py-2 text-sm font-medium transition-colors '.$cState.'"'.$current.'>'
                .'<span class="h-1.5 w-1.5 shrink-0 rounded-full '.$dot.'"></span>'
                .'<span class="flex-1 truncate" x-show="!collapsed" x-cloak>'.e($child->label).'</span>'
                .$badge
                .'</a>';
        }
        $childrenHtml = $out;
    }
@endphp

{{-- Branch A: top-level item with children (toggle + flyout) --}}
@if ($hasChildren && $level === 1)
    <div x-data="{ open: {{ $active ? 'true' : 'false' }} }" class="relative">
        <button type="button"
            x-on:click="if (collapsed) { collapsed = false; try { localStorage.setItem('siskedo.sidebar','0') } catch(e) {} open = true; } else { open = !open }"
            {{ $attributes->merge(['class' => $base.' '.$state]) }}
            :aria-expanded="open.toString()">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-siskedo-sm {{ $iconWrap }}">{!! $iconSvg !!}</span>
            <span class="flex-1 truncate text-left" x-show="!collapsed" x-cloak>{{ $item->label }}</span>
            <svg x-show="!collapsed" x-cloak class="h-4 w-4 shrink-0 transition-transform duration-200" :class="open ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/></svg>
        </button>
        <div x-show="open && !collapsed" x-cloak class="mt-1 space-y-1 pl-3">
            {!! $childrenHtml !!}
        </div>
    </div>
@endif

{{-- Branch B: leaf / child item (plain link) --}}
@if (! ($hasChildren && $level === 1))
    <a href="{{ $isSoon ? '#' : $url }}"
       @if (! $isSoon) wire:navigate @endif
       @if ($isSoon) aria-disabled="true" tabindex="-1" @endif
       {{ $attributes->merge(['class' => $base.' '.$state.' '.$padding]) }}
       @if ($active) aria-current="page" @endif>
        @if ($level === 1)
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-siskedo-sm {{ $iconWrap }}">{!! $iconSvg !!}</span>
        @else
            <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $active ? 'bg-brand-500' : 'bg-ink-300 dark:bg-ink-600' }}"></span>
        @endif
        <span class="flex-1 truncate" x-show="!collapsed" x-cloak>{{ $item->label }}</span>
        @if ($isSoon)
            {!! $soonBadge !!}
        @endif
    </a>
@endif
