@props([
    'date' => null,
    'tahunAjaran' => 'T.A. 2025/2026',
])

@php
    $date ??= now()->translatedFormat('d F Y');
    $user = auth()->user();
    $role = $user?->getRoleNames()->first() ?? 'Pengguna';
@endphp

{{-- Info hari ini (konteks sekolah, gaya databerry) --}}
<div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#35318A] to-[#5B53D3] p-6 text-white shadow-2xl shadow-[#35318A]/40">
    <div class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-white/10" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-10 -left-8 h-28 w-28 rounded-full bg-[#FF7A2F]/20" aria-hidden="true"></div>

    <div class="relative z-10 flex h-full flex-col justify-between gap-6">
        {{-- Header --}}
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-widest text-[#F78FC8]">Info Hari Ini</p>
                <p class="mt-2 text-2xl font-semibold leading-tight">{{ $date }}</p>
                <p class="mt-2 text-sm text-white/80">Tahun ajaran: {{ $tahunAjaran }}</p>
            </div>
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/10">
                <svg class="h-6 w-6 text-[#FFA65C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 3"/>
                </svg>
            </div>
        </div>

        {{-- User block --}}
        <div class="flex items-center gap-3 rounded-2xl bg-white/10 p-3 backdrop-blur">
            <flux:avatar :initials="strtoupper(substr($user->name ?? 'U', 0, 1))" size="sm" circle class="text-white" />
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-white">{{ $user->name ?? 'Pengguna' }}</p>
                <p class="truncate text-xs text-white/70">{{ $role }}</p>
            </div>
        </div>
    </div>
</div>
