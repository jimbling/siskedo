@props([
    'count' => 0,
    'href' => '#',
])

{{-- Kartu "Dokumen Siswa" (gaya databerry, isi data nyata) --}}
<div class="flex flex-col rounded-3xl bg-[#FDF1EF] p-6 shadow-[0_18px_40px_-24px_rgba(53,49,138,0.35)] dark:bg-[#2A1630]">
    {{-- Ilustrasi --}}
    <div class="relative mb-4 flex h-44 w-full items-center justify-center overflow-hidden rounded-2xl bg-gradient-to-br from-[#7ADBD5] to-[#B58CF5]">
        <div class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/20" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-8 -left-6 h-28 w-28 rounded-full bg-white/10" aria-hidden="true"></div>
        <svg class="h-16 w-16 text-white/90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 11v5m0-5 2 2m-2-2-2 2"/>
        </svg>
    </div>

    <div class="flex items-end justify-between gap-3">
        <div>
            <h3 class="text-sm font-medium text-[#8A8FA3] dark:text-white/60">Dokumen Siswa</h3>
            <p class="mt-1 text-2xl font-bold text-[#3B4255] dark:text-white">
                {{ number_format($count) }} <span class="text-sm font-medium text-[#8A8FA3]">berkas</span>
            </p>
        </div>

        <a href="{{ $href }}"
           class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#3B4FE0] text-white shadow-lg shadow-[#3B4FE0]/30 transition-transform hover:scale-105"
           aria-label="Buka arsip dokumen">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
        </a>
    </div>
</div>
