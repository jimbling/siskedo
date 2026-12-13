@props([
    'percent' => 0,
    'lengkap' => 0,
    'total' => 0,
])

@php
    $percent = max(0, min(100, (int) $percent));
    $belum = max(0, $total - $lengkap);
@endphp

{{-- Banner ringkasan kelengkapan dokumen (gaya databerry, isi data nyata) --}}
<div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#35318A] via-[#5B53D3] to-[#7A6BE0] p-6 text-white shadow-2xl shadow-[#35318A]/40 sm:p-8">
    <div class="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rounded-full bg-[#FF7A2F]/25" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-14 -left-8 h-36 w-36 rounded-full bg-[#F78FC8]/20" aria-hidden="true"></div>

    <div class="relative z-10 flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-medium uppercase tracking-widest text-[#FFA65C]">Ringkasan Dokumen</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight">Kelengkapan Data Siswa</h2>
            <p class="mt-2 text-sm text-white/85">
                <span class="font-semibold text-white">{{ number_format($lengkap) }}</span> siswa lengkap ·
                <span class="font-semibold text-white">{{ number_format($belum) }}</span> perlu dilengkapi
                <span class="text-white/60">(dari {{ number_format($total) }} siswa)</span>
            </p>

            {{-- Progress bar --}}
            <div class="mt-4 h-2.5 w-full max-w-md overflow-hidden rounded-full bg-white/20">
                <div class="h-full rounded-full bg-gradient-to-r from-[#FF7A2F] to-[#F78FC8] transition-all"
                     style="width: {{ $percent }}%;"></div>
            </div>

            <a href="{{ route('buku-induk.index') }}" wire:navigate
               class="mt-5 inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-[#35318A] transition-transform hover:scale-105">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>
                </svg>
                Lengkapi di Buku Induk
            </a>
        </div>

        {{-- Ring persentase --}}
        <div class="relative flex h-32 w-32 shrink-0 items-center justify-center rounded-full bg-white/10 ring-4 ring-white/20">
            <div class="flex flex-col items-center">
                <span class="text-4xl font-bold leading-none">{{ $percent }}%</span>
                <span class="mt-1 text-[10px] font-medium uppercase tracking-wide text-white/80">lengkap</span>
            </div>
        </div>
    </div>
</div>
