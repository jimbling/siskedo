@props([
    'quote' => 'Pendidikan bukan sekadar mengisi wadah, tetapi menyalakan api. Setiap data siswa yang rapi adalah langkah kecil menuju layanan yang lebih manusiawi.',
    'author' => 'Catatan SISKEDO',
])

<div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.200ms
     class="relative rounded-2xl border border-emerald-100 bg-emerald-50/70 px-5 py-4 pr-12 dark:border-emerald-900/40 dark:bg-emerald-950/20">
    <div class="flex items-start gap-3">
        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-600 shadow-sm dark:bg-ink-900 dark:text-emerald-400">
            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/></svg>
        </div>
        <div>
            <p class="text-sm italic leading-relaxed text-ink-700 dark:text-ink-200">“{{ $quote }}”</p>
            <p class="mt-2 text-xs font-medium tracking-wide text-emerald-700 dark:text-emerald-400">— {{ $author }}</p>
        </div>
    </div>
    <button type="button" @click="show = false" class="absolute right-3 top-3 inline-flex h-7 w-7 items-center justify-center rounded-full text-ink-400 transition hover:bg-white hover:text-ink-700 dark:hover:bg-ink-800 dark:hover:text-ink-200" aria-label="Tutup kutipan">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
    </button>
</div>
