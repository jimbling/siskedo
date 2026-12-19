@props([
    'label' => '',
    'value' => 0,
    'unit' => '',
    'icon' => 'users',
    'color' => 'emerald',
    'sub' => '',
])

@php
    $themes = [
        'emerald' => ['card' => 'from-emerald-50 to-white border-emerald-100 dark:from-emerald-950/20 dark:to-ink-900 dark:border-emerald-900/40', 'icon' => 'from-emerald-500 to-teal-500', 'unit' => 'text-emerald-700 dark:text-emerald-400'],
        'indigo'  => ['card' => 'from-indigo-50 to-white border-indigo-100 dark:from-indigo-950/20 dark:to-ink-900 dark:border-indigo-900/40', 'icon' => 'from-indigo-500 to-violet-500', 'unit' => 'text-indigo-700 dark:text-indigo-400'],
        'blue'    => ['card' => 'from-blue-50 to-white border-blue-100 dark:from-blue-950/20 dark:to-ink-900 dark:border-blue-900/40', 'icon' => 'from-blue-500 to-cyan-500', 'unit' => 'text-blue-700 dark:text-blue-400'],
        'sky'     => ['card' => 'from-sky-50 to-white border-sky-100 dark:from-sky-950/20 dark:to-ink-900 dark:border-sky-900/40', 'icon' => 'from-sky-500 to-cyan-500', 'unit' => 'text-sky-700 dark:text-sky-400'],
        'orange'  => ['card' => 'from-orange-50 to-white border-orange-100 dark:from-orange-950/20 dark:to-ink-900 dark:border-orange-900/40', 'icon' => 'from-orange-400 to-amber-500', 'unit' => 'text-orange-700 dark:text-orange-400'],
        'amber'   => ['card' => 'from-amber-50 to-white border-amber-100 dark:from-amber-950/20 dark:to-ink-900 dark:border-amber-900/40', 'icon' => 'from-amber-400 to-yellow-500', 'unit' => 'text-amber-700 dark:text-amber-400'],
        'rose'    => ['card' => 'from-rose-50 to-white border-rose-100 dark:from-rose-950/20 dark:to-ink-900 dark:border-rose-900/40', 'icon' => 'from-rose-500 to-pink-500', 'unit' => 'text-rose-700 dark:text-rose-400'],
        'violet'  => ['card' => 'from-violet-50 to-white border-violet-100 dark:from-violet-950/20 dark:to-ink-900 dark:border-violet-900/40', 'icon' => 'from-violet-500 to-fuchsia-500', 'unit' => 'text-violet-700 dark:text-violet-400'],
    ];
    $t = $themes[$color] ?? $themes['emerald'];
@endphp

<div class="group rounded-2xl border bg-gradient-to-br p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md {{ $t['card'] }}">
    <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-semibold uppercase leading-5 tracking-[0.14em] text-ink-500 dark:text-ink-400">{{ $label }}</p>
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br text-white shadow-sm {{ $t['icon'] }}">
            @switch($icon)
                @case('user')
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                    @break
                @case('users')
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                    @break
                @case('academic')
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5"/></svg>
                    @break
                @case('check')
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @break
                @case('doc')
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                    @break
                @case('gift')
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.25v8.25a1.5 1.5 0 01-1.5 1.5H5.25a1.5 1.5 0 01-1.5-1.5v-8.25M12 4.875A2.625 2.625 0 109.375 7.5H12m0-2.625V7.5m0-2.625A2.625 2.625 0 1114.625 7.5H12m0 0V21m-8.625-9.75h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                    @break
                @case('building')
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/></svg>
                    @break
                @case('shield')
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                    @break
                @default
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
            @endswitch
        </div>
    </div>
    <div class="mt-4 flex items-end gap-2">
        <span class="text-4xl font-extrabold leading-none tracking-tight text-ink-900 dark:text-white">{{ $value }}</span>
        @if($unit)
            <span class="mb-0.5 text-[11px] font-semibold uppercase tracking-[0.14em] {{ $t['unit'] }}">{{ $unit }}</span>
        @endif
    </div>
    @if($sub)
        <p class="mt-2 text-xs text-ink-500 dark:text-ink-400">{{ $sub }}</p>
    @endif
</div>
