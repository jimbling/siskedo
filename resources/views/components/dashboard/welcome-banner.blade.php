@props([
    'sapaan' => 'Selamat Datang',
    'nama' => 'Administrator',
    'sekolah' => 'SD Negeri Kedungrejo',
    'subSekolah' => '',
    'tahunAjaran' => '',
    'nowTime' => '',
])

@php
    $isNight = $sapaan === 'Selamat Malam';
    $isSore = $sapaan === 'Selamat Sore';
@endphp

<div class="relative overflow-hidden rounded-[2rem] border border-emerald-200/70 bg-gradient-to-br {{ $isNight ? 'from-slate-900 via-indigo-950 to-slate-800 border-indigo-800/50' : ($isSore ? 'from-orange-100 via-amber-50 to-emerald-50 border-amber-200/70' : 'from-emerald-100 via-teal-50 to-white') }} p-6 shadow-sm dark:border-emerald-800/40 dark:from-emerald-950/40 dark:via-teal-950/20 dark:to-ink-900 sm:p-8">
    {{-- dekorasi --}}
    <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full {{ $isNight ? 'bg-indigo-400/10' : 'bg-emerald-200/40 dark:bg-emerald-500/10' }} blur-2xl"></div>
    <div class="pointer-events-none absolute right-24 bottom-0 h-28 w-28 rounded-full {{ $isNight ? 'bg-sky-400/10' : 'bg-teal-200/40 dark:bg-teal-500/10' }} blur-xl"></div>

    <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
        <div class="max-w-2xl">
            <div class="inline-flex items-center gap-2 rounded-full border {{ $isNight ? 'border-white/10 bg-white/10 text-indigo-100' : 'border-white/80 bg-white/80 text-emerald-700 dark:border-emerald-700/40 dark:bg-ink-900/60 dark:text-emerald-300' }} px-3 py-1 text-xs font-semibold tracking-wider shadow-sm backdrop-blur">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full {{ $isNight ? 'bg-indigo-300' : 'bg-emerald-400' }} opacity-75"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full {{ $isNight ? 'bg-indigo-300' : 'bg-emerald-500' }}"></span>
                </span>
                <span class="uppercase">{{ $sapaan }}</span>
            </div>

            <div class="mt-4 flex flex-wrap items-end gap-x-3 gap-y-1">
                <h1 class="text-3xl font-extrabold tracking-tight {{ $isNight ? 'text-white' : 'text-ink-900 dark:text-white' }} sm:text-4xl lg:text-5xl">
                    {{ $nama }}
                </h1>
                <span class="inline-block origin-[70%_70%] animate-[wave_1.8s_ease-in-out_infinite] text-3xl sm:text-4xl" aria-hidden="true">👋</span>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm {{ $isNight ? 'text-indigo-100/80' : 'text-ink-600 dark:text-ink-300' }}">
                <span class="inline-flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg {{ $isNight ? 'bg-white/10 text-indigo-200' : 'bg-emerald-600/10 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/></svg>
                    </span>
                    <span class="font-medium {{ $isNight ? 'text-white' : '' }}">{{ $sekolah }}</span>
                </span>
                @if($subSekolah)
                    <span class="hidden {{ $isNight ? 'text-indigo-300/50' : 'text-ink-300 dark:text-ink-600' }} sm:inline">•</span>
                    <span>{{ $subSekolah }}</span>
                @endif
            </div>

            @if($tahunAjaran)
                <div class="mt-4">
                    <span class="inline-flex items-center rounded-full {{ $isNight ? 'bg-indigo-400/20 text-indigo-100 ring-1 ring-white/10' : 'bg-emerald-600 text-white' }} px-3 py-1 text-xs font-semibold shadow-sm">
                        {{ $tahunAjaran }}
                    </span>
                </div>
            @endif
        </div>

        {{-- Ilustrasi (diam, lebih besar) --}}
        <div class="mx-auto flex shrink-0 items-end justify-center lg:mx-0">
            <div class="h-40 w-40 sm:h-44 sm:w-44 lg:h-52 lg:w-52">
                @if($isNight)
                    {{-- Malam: bulan + bintang + tanaman tenang --}}
                    <svg viewBox="0 0 160 160" fill="none" xmlns="http://www.w3.org/2000/svg" class="h-full w-full drop-shadow-sm">
                        <defs>
                            <radialGradient id="moonGlow" cx="0" cy="0" r="1" gradientTransform="translate(112 38) rotate(90) scale(26)">
                                <stop stop-color="#FDE68A"/>
                                <stop offset="1" stop-color="#FDE68A" stop-opacity="0"/>
                            </radialGradient>
                        </defs>
                        <circle cx="112" cy="38" r="26" fill="url(#moonGlow)"/>
                        <path d="M121 24c-9 2-15 10-15 20 0 8 4 14 10 18-2 .5-4 .7-6 .7-12.15 0-22-9.85-22-22 0-10.3 7.08-18.94 16.64-21.33A21.9 21.9 0 01121 24Z" fill="#FDE68A"/>
                        <circle cx="28" cy="30" r="1.8" fill="#E0E7FF"/>
                        <circle cx="48" cy="20" r="1.2" fill="#C7D2FE"/>
                        <circle cx="70" cy="34" r="1.5" fill="#E0E7FF"/>
                        <circle cx="38" cy="52" r="1" fill="#C7D2FE"/>
                        <circle cx="86" cy="18" r="1.1" fill="#E0E7FF"/>
                        <path d="M18 136h124" stroke="#6366F1" stroke-opacity="0.25" stroke-width="2" stroke-linecap="round"/>
                        <ellipse cx="78" cy="132" rx="30" ry="6" fill="#312E81" fill-opacity="0.5"/>
                        <path d="M60 108h36l-5 24H65l-5-24Z" fill="#8B5E52"/>
                        <path d="M56 102h44v9H56z" fill="#734C43" rx="2"/>
                        <path d="M78 102V58" stroke="#34D399" stroke-width="4" stroke-linecap="round"/>
                        <path d="M78 82c-12-2-22-12-24-24 12 2 22 12 24 24Z" fill="#34D399" fill-opacity="0.9"/>
                        <path d="M78 72c12-2 22-12 24-24-12 2-22 12-24 24Z" fill="#10B981" fill-opacity="0.9"/>
                        <path d="M78 60c-10-8-14-20-12-32 10 8 14 20 12 32Z" fill="#6EE7B7" fill-opacity="0.85"/>
                        <path d="M78 60c10-8 14-20 12-32-10 8-14 20-12 32Z" fill="#34D399" fill-opacity="0.85"/>
                        <path d="M100 126c8-10 18-10 28-6-8 10-18 10-28 6Z" fill="#6366F1" fill-opacity="0.25"/>
                    </svg>
                @else
                    {{-- Siang/Sore: tanaman + matahari/awan --}}
                    <svg viewBox="0 0 160 160" fill="none" xmlns="http://www.w3.org/2000/svg" class="h-full w-full drop-shadow-sm">
                        <defs>
                            <radialGradient id="sunGlow" cx="0" cy="0" r="1" gradientTransform="translate(118 34) rotate(90) scale(24)">
                                <stop stop-color="{{ $isSore ? '#FDBA74' : '#FDE68A' }}"/>
                                <stop offset="1" stop-color="{{ $isSore ? '#FDBA74' : '#FDE68A' }}" stop-opacity="0"/>
                            </radialGradient>
                        </defs>
                        <circle cx="118" cy="34" r="24" fill="url(#sunGlow)"/>
                        <circle cx="118" cy="34" r="13" fill="{{ $isSore ? '#FB923C' : '#FBBF24' }}"/>
                        <g stroke="{{ $isSore ? '#FB923C' : '#F59E0B' }}" stroke-width="2" stroke-linecap="round">
                            <line x1="118" y1="12" x2="118" y2="6"/><line x1="118" y1="62" x2="118" y2="56"/>
                            <line x1="96" y1="34" x2="90" y2="34"/><line x1="146" y1="34" x2="140" y2="34"/>
                            <line x1="102" y1="18" x2="98" y2="14"/><line x1="138" y1="54" x2="134" y2="50"/>
                            <line x1="134" y1="18" x2="138" y2="14"/><line x1="98" y1="54" x2="102" y2="50"/>
                        </g>
                        <path d="M24 54c0-6 4.5-10 10-10 1.5-5 6-8 11-8 6.5 0 11.5 4.5 12.5 10.5 5 .5 9 4.5 9 9.5 0 5.5-4.5 10-10 10H34c-5.5 0-10-4.5-10-12Z" fill="white" fill-opacity="0.85"/>
                        <ellipse cx="78" cy="132" rx="32" ry="7" fill="#059669" fill-opacity="0.12"/>
                        <path d="M60 108h36l-5 24H65l-5-24Z" fill="#D97757"/>
                        <path d="M56 102h44v9H56z" fill="#C86B4A" rx="2"/>
                        <path d="M78 102V56" stroke="#059669" stroke-width="4" stroke-linecap="round"/>
                        <path d="M78 80c-14-2-24-13-26-27 14 2 24 13 26 27Z" fill="#34D399"/>
                        <path d="M78 70c14-2 24-13 26-27-14 2-24 13-26 27Z" fill="#10B981"/>
                        <path d="M78 58c-10-8-16-20-13-34 10 8 16 20 13 34Z" fill="#6EE7B7"/>
                        <path d="M78 58c10-8 16-20 13-34-10 8-16 20-13 34Z" fill="#34D399"/>
                        <circle cx="30" cy="118" r="2.5" fill="#A7F3D0"/>
                        <circle cx="136" cy="110" r="2" fill="#A7F3D0"/>
                    </svg>
                @endif
            </div>
        </div>
    </div>

    <style>
        @keyframes wave { 0%,100%{transform:rotate(0deg)} 15%{transform:rotate(14deg)} 30%{transform:rotate(-8deg)} 45%{transform:rotate(14deg)} 60%{transform:rotate(-4deg)} 75%{transform:rotate(10deg)} }
    </style>
</div>
