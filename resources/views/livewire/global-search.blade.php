<div
    x-data="{
        open: false,
        buka() { this.open = true; $nextTick(() => { if (this.$refs.input) this.$refs.input.focus(); }); },
        tutup() { this.open = false; $wire.set('q', ''); }
    }"
    x-on:keydown.window.ctrl.k.prevent="buka()"
    x-on:keydown.window.meta.k.prevent="buka()"
    x-on:keydown.escape.window="if (open) tutup()"
    class="relative"
>
    {{-- Tombol pemicu di header --}}
    <button type="button" x-on:click="buka()"
        class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-2.5 py-1.5 text-xs text-ink-500 transition-colors hover:bg-ink-50 hover:text-ink-700 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-white"
        title="Pencarian global (Ctrl+K)" aria-label="Buka pencarian global">
        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/>
        </svg>
        <span class="hidden md:inline">Cari</span>
        <kbd class="hidden rounded border border-ink-200 bg-ink-50 px-1.5 py-0.5 font-sans text-[10px] font-medium text-ink-400 dark:border-ink-700 dark:bg-ink-800 lg:inline">Ctrl K</kbd>
    </button>

    {{-- Panel pencarian --}}
    <div x-show="open" x-cloak x-transition.opacity
        class="fixed inset-0 z-[70] flex items-start justify-center bg-navy-950/50 p-4 pt-[10vh] backdrop-blur-sm"
        x-on:click.self="tutup()" role="dialog" aria-modal="true" aria-label="Pencarian global">
        <div class="w-full max-w-xl overflow-hidden rounded-siskedo-xl border border-ink-200 bg-white shadow-siskedo-float dark:border-ink-700 dark:bg-ink-900">
            <div class="flex items-center gap-3 border-b border-ink-200 px-4 dark:border-ink-700">
                <svg class="h-4 w-4 shrink-0 text-ink-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                </svg>
                <input x-ref="input" type="search" wire:model.live.debounce.250ms="q"
                    placeholder="Cari siswa (nama, NISN, NIPD, NIS) atau halaman..."
                    class="w-full border-0 bg-transparent py-3.5 text-sm text-ink-800 placeholder:text-ink-400 focus:outline-none focus:ring-0 dark:text-ink-100" />
                <span wire:loading wire:target="q" class="h-4 w-4 shrink-0 animate-spin rounded-full border-2 border-brand-500 border-t-transparent"></span>
                <button type="button" x-on:click="tutup()" class="shrink-0 rounded border border-ink-200 px-1.5 py-0.5 text-[10px] text-ink-400 hover:text-ink-600 dark:border-ink-700">Esc</button>
            </div>

            <div class="max-h-[60vh] overflow-y-auto p-2">
                @if ($siswaResults !== [])
                    <div class="px-2 pb-1 pt-2 text-[10px] font-semibold uppercase tracking-wider text-ink-400">Siswa</div>
                    @foreach ($siswaResults as $result)
                        <a href="{{ $result['url'] }}" wire:navigate x-on:click="tutup()"
                            class="flex items-center justify-between gap-3 rounded-siskedo-md px-3 py-2 text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-800 dark:text-ink-200 dark:hover:bg-brand-900/20 dark:hover:text-brand-200">
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ $result['label'] }}</span>
                                <span class="block truncate text-[11px] text-ink-400">{{ $result['sub'] }}</span>
                            </span>
                            <span class="shrink-0 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-700 dark:bg-brand-900/30 dark:text-brand-300">Siswa</span>
                        </a>
                    @endforeach
                @endif

                @if ($menuResults !== [])
                    <div class="px-2 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-wider text-ink-400">{{ $hasQuery ? 'Halaman' : 'Akses Cepat' }}</div>
                    @foreach ($menuResults as $result)
                        <a href="{{ $result['url'] }}" wire:navigate x-on:click="tutup()"
                            class="flex items-center justify-between gap-3 rounded-siskedo-md px-3 py-2 text-sm text-ink-700 hover:bg-ink-50 hover:text-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                            <span class="truncate">{{ $result['label'] }}</span>
                            <svg class="h-3.5 w-3.5 shrink-0 text-ink-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                        </a>
                    @endforeach
                @endif

                @if ($hasQuery && $siswaResults === [] && $menuResults === [])
                    <div class="px-4 py-8 text-center">
                        <p class="text-sm font-medium text-ink-700 dark:text-ink-200">Tidak ada hasil untuk “{{ $term }}”</p>
                        <p class="mt-1 text-xs text-ink-400">Coba kata kunci nama, NISN, NIPD, atau nama halaman lain.</p>
                    </div>
                @elseif (! $hasQuery && $siswaResults === [] && $menuResults === [])
                    <div class="px-4 py-8 text-center text-xs text-ink-400">Ketik minimal 2 karakter untuk mencari siswa.</div>
                @endif
            </div>
        </div>
    </div>
</div>
