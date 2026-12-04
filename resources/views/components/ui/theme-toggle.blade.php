@props([
    'label' => 'Ganti tema',
])

<button
    type="button"
    x-data
    x-on:click="
        let next = ! document.documentElement.classList.contains('dark');

        // Keep Flux's reactive appearance state in sync so its built-in
        // `livewire:navigated` handler re-applies the correct mode on navigation.
        if (window.Flux && ('dark' in window.Flux)) {
            try { window.Flux.dark = next; } catch (e) {}
        }

        // Ensure DOM + localStorage are updated immediately (fallback / redundancy).
        document.documentElement.classList.toggle('dark', next);
        try { localStorage.setItem('flux.appearance', next ? 'dark' : 'light'); } catch (e) {}
    "
    aria-label="{{ $label }}"
    {{ $attributes->merge(['class' => 'inline-flex h-9 w-9 items-center justify-center rounded-full border border-ink-200 bg-white text-ink-500 transition-colors hover:bg-ink-50 hover:text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-white']) }}
>
    {{-- Matahari: tampil saat mode gelap aktif (html.dark) --}}
    <svg class="hidden dark:block" xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
        <circle cx="12" cy="12" r="5"/>
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 1v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
    </svg>

    {{-- Bulan: tampil saat mode terang aktif --}}
    <svg class="block dark:hidden" xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/>
    </svg>
</button>
