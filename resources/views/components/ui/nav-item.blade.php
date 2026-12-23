@props(['item', 'level' => 1])

@php
    $hasChildren = $item->children->isNotEmpty();
    $isAvailable = $item->isAvailable();
    $active = $item->hasActiveChild();
    $url = ($item->route && \Illuminate\Support\Facades\Route::has($item->route)) ? route($item->route) : '#';
    $isSoon = ! $isAvailable;

    $base = 'group flex w-full items-center gap-3 rounded-siskedo-md px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400';
    $state = $active
        ? 'bg-brand-500 text-navy-900 shadow-[0_8px_18px_-10px_rgba(255,122,26,0.95)]'
        : ($isSoon
            ? 'cursor-default text-cream-200/40'
            : 'text-cream-100/80 hover:bg-white/10 hover:text-white');
    $iconWrap = $active
        ? 'bg-navy-900/15 text-navy-900'
        : 'bg-white/10 text-cream-200/70 group-hover:bg-white/15 group-hover:text-white';
    $padding = $level >= 2 ? 'pl-11' : '';

    $icon = function (?string $name, int $size = 17): string {
        $s = $size;
        $a = 'xmlns="http://www.w3.org/2000/svg" width="'.$s.'" height="'.$s.'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"';
        return match ($name) {
            'home' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-9Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 21v-7h6v7"/></svg>',
            'users' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
            'user' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
            'user-plus' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M19 8v6m3-3h-6"/></svg>',
            'wallet' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M20 12V8H6a2 2 0 0 1 0-4h12v4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 6v12a2 2 0 0 0 2 2h14v-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>',
            'book' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>',
            'calendar' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>',
            'settings' => '<svg '.$a.'><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1.08-1.51 1.65 1.65 0 0 0-1.82.33l-.06-.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>',
            'download' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>',
            'arrows-path' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M20 11a8 8 0 0 0-14.9-3M4 4v4h4M4 13a8 8 0 0 0 14.9 3M20 20v-4h-4"/></svg>',
            'grid' => '<svg '.$a.'><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>',
            'check' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>',
            'building-office' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/></svg>',
            'briefcase' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.1a2.25 2.25 0 0 1-2.25 2.25h-12A2.25 2.25 0 0 1 3.75 18.25v-4.1m16.5 0a2.25 2.25 0 0 0-2.25-2.25h-12a2.25 2.25 0 0 0-2.25 2.25m16.5 0v-2.4A2.25 2.25 0 0 0 18 9.5h-1.5m-9 0H6a2.25 2.25 0 0 0-2.25 2.25v2.4m12.75-4.65V7.5A2.25 2.25 0 0 0 14.25 5.25h-4.5A2.25 2.25 0 0 0 7.5 7.5v2m9 0h-9"/></svg>',
            'graduation-cap' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="m4.26 10.147 7.04-3.52a1.5 1.5 0 0 1 1.342 0l7.04 3.52a.75.75 0 0 1 0 1.342l-7.04 3.52a1.5 1.5 0 0 1-1.342 0l-7.04-3.52a.75.75 0 0 1 0-1.342Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m6.75 12.3v3.45c0 .414.248.787.63.947l3.99 1.662c.403.168.857.168 1.26 0l3.99-1.662a1.03 1.03 0 0 0 .63-.947V12.3"/><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 10.818V15"/></svg>',
            'pray' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z"/></svg>',
            'heart' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>',
            'car' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>',
            'clipboard-document' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15a2.25 2.25 0 0 1 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z"/></svg>',
            'gift' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.25v8.25a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5v-8.25M12 4.875A2.625 2.625 0 1 0 9.375 7.5H12m0-2.625V7.5m0-2.625A2.625 2.625 0 1 1 14.625 7.5H12m0 0V21m-8.625-9.75h18c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125h-18c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>',
            'folder' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z"/></svg>',
            'chart-bar' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>',
            'list' => '<svg '.$a.'><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>',
            default => '<svg '.$a.'><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="2" fill="currentColor" stroke="none"/></svg>',
        };
    };

    $iconSvg = $icon($item->icon, 17);
    $soonBadge = '<span x-show="!collapsed" x-cloak x-transition.opacity class="rounded-full bg-white/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-cream-100/70 transition-opacity duration-200">Segera</span>';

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
                ? 'bg-brand-500 text-navy-900 shadow-[0_8px_18px_-10px_rgba(255,122,26,0.95)]'
                : ($cSoon
                    ? 'cursor-default text-cream-200/40'
                    : 'text-cream-100/75 hover:bg-white/10 hover:text-white');

            $disabled = $cSoon ? ' aria-disabled="true" tabindex="-1"' : '';
            $current = $cActive ? ' aria-current="page"' : '';
            $cIconColor = $cActive
                ? 'text-navy-900'
                : ($cSoon ? 'text-cream-200/30' : 'text-cream-200/60 group-hover:text-white');
            $badge = $cSoon ? $soonBadge : '';
            $cIcon = '<span class="flex h-5 w-5 shrink-0 items-center justify-center '.$cIconColor.'">'.$icon($child->icon, 16).'</span>';

            $out .= '<a href="'.e($cSoon ? '#' : $cUrl).'"'
                .($cSoon ? '' : ' wire:navigate').$disabled
                .' class="group flex items-center gap-3 rounded-siskedo-md px-3 py-2 text-sm font-medium transition-colors '.$cState.'"'.$current.'>'
                .$cIcon
                .'<span class="flex-1 truncate transition-opacity duration-200" x-show="!collapsed" x-cloak x-transition.opacity>'.e($child->label).'</span>'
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
            :aria-expanded="(open && !collapsed).toString()">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-siskedo-sm {{ $iconWrap }}">{!! $iconSvg !!}</span>
            <span class="flex-1 truncate text-left transition-opacity duration-200" x-show="!collapsed" x-cloak x-transition.opacity>{{ $item->label }}</span>
            <svg x-show="!collapsed" x-cloak x-transition.opacity class="h-4 w-4 shrink-0 transition-transform duration-200" :class="open ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/></svg>
        </button>
        <div class="grid"
             style="transition: grid-template-rows 200ms ease-out; grid-template-rows: {{ $active ? '1fr' : '0fr' }};"
             x-bind:style="{ gridTemplateRows: (open && !collapsed) ? '1fr' : '0fr', transition: 'grid-template-rows 200ms ease-out' }"
             :aria-hidden="(!open || collapsed).toString()">
            <div class="overflow-hidden" :class="(open && !collapsed) ? '' : 'pointer-events-none'">
                <div class="mt-1 space-y-1 pl-3">
                    {!! $childrenHtml !!}
                </div>
            </div>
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
            @php $leafColor = $active ? 'text-navy-900' : ($isSoon ? 'text-cream-200/30' : 'text-cream-200/60 group-hover:text-white'); @endphp
            <span class="flex h-5 w-5 shrink-0 items-center justify-center {{ $leafColor }}">{!! $icon($item->icon, 16) !!}</span>
        @endif
        <span class="flex-1 truncate transition-opacity duration-200" x-show="!collapsed" x-cloak x-transition.opacity>{{ $item->label }}</span>
        @if ($isSoon)
            {!! $soonBadge !!}
        @endif
    </a>
@endif
