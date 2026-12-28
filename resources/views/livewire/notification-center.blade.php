<div class="space-y-6">
    <x-ui.page-header
        title="Pusat Notifikasi"
        description="Ringkasan hal yang perlu ditindaklanjuti berdasarkan data SISKEDO. Hanya kategori yang sesuai hak akses Anda yang ditampilkan."
    >
        <a href="{{ route('dashboard') }}" wire:navigate
            class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m9 5-7 7 7 7"/>
            </svg>
            Dashboard
        </a>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-ui.stat-card label="Kategori Perlu Tindak Lanjut" :value="$activeCount" icon="exclamation" tone="amber" />
        <x-ui.stat-card label="Total Temuan" :value="$totalTemuan" icon="document" tone="brand" />
        <x-ui.stat-card label="Kategori Aman" :value="$zeroCount" icon="check" tone="sky" />
    </div>

    @if ($totalCategories === 0)
        <x-ui.card>
            <x-ui.empty-state
                title="Belum ada notifikasi untuk peran Anda"
                description="Peran Anda belum memiliki akses ke modul yang dipantau atau semua data dalam kondisi aman."
                icon="bell"
            />
        </x-ui.card>
    @else
        @foreach ($grouped as $group => $items)
            <section class="space-y-3" wire:key="group-{{ \Illuminate\Support\Str::slug($group) }}">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">{{ $group }}</h2>
                    <span class="rounded-full bg-ink-100 px-2 py-0.5 text-[10px] font-semibold text-ink-500 dark:bg-ink-800 dark:text-ink-300">
                        {{ $items->where('count', '>', 0)->count() }} perlu tindak lanjut
                    </span>
                </div>

                <div class="space-y-3">
                    @foreach ($items as $item)
                        @php
                            $isActive = $item['count'] > 0;
                            $tone = match ($item['severity']) {
                                'danger' => 'bg-rose-50 text-rose-600 ring-rose-100 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-900/40',
                                'warning' => 'bg-amber-50 text-amber-600 ring-amber-100 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-900/40',
                                default => 'bg-sky-50 text-sky-600 ring-sky-100 dark:bg-sky-900/30 dark:text-sky-300 dark:ring-sky-900/40',
                            };
                            $pillTone = match ($item['severity']) {
                                'danger' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-200',
                                'warning' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
                                default => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-200',
                            };
                            $detail = $details[$item['key']] ?? null;
                        @endphp
                        <div wire:key="item-{{ $item['key'] }}"
                            class="siskedo-card p-4 sm:p-5 {{ $isActive ? '' : 'opacity-70' }}">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-siskedo-md ring-1 ring-inset {{ $tone }}">
                                    <x-notification-icon :name="$item['icon']" class="h-5 w-5" />
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-semibold text-ink-900 dark:text-white">{{ $item['title'] }}</h3>
                                            <p class="mt-1 text-xs leading-relaxed text-ink-500 dark:text-ink-400">{{ $item['description'] }}</p>
                                        </div>
                                        <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold {{ $isActive ? $pillTone : 'bg-ink-100 text-ink-500 dark:bg-ink-800 dark:text-ink-300' }}">
                                            {{ number_format($item['count']) }}
                                            <span class="font-medium opacity-80">{{ $item['unit'] }}</span>
                                        </span>
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <a href="{{ $item['url'] }}" wire:navigate
                                            class="inline-flex items-center gap-1.5 rounded-siskedo-md bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-brand-700">
                                            {{ $isActive ? 'Tindak lanjuti' : 'Buka halaman' }}
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                                            </svg>
                                        </a>

                                        @if ($isActive)
                                            <button type="button" wire:click="toggleDetail('{{ $item['key'] }}')"
                                                wire:loading.attr="disabled" wire:target="toggleDetail('{{ $item['key'] }}')"
                                                class="inline-flex items-center gap-1.5 rounded-siskedo-md border border-ink-200 bg-white px-3 py-1.5 text-xs font-medium text-ink-600 transition hover:bg-ink-50 disabled:opacity-60 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800">
                                                @if ($detail)
                                                    Sembunyikan daftar
                                                @else
                                                    Lihat daftar
                                                @endif
                                                <svg class="h-3.5 w-3.5 transition-transform {{ $detail ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                                                </svg>
                                            </button>
                                        @endif
                                    </div>

                                    @if ($detail)
                                        <div class="mt-3 rounded-siskedo-lg border border-ink-100 bg-ink-50/60 p-3 dark:border-ink-800 dark:bg-ink-800/30">
                                            @if ($detail['items'] === [])
                                                <p class="text-xs text-ink-500 dark:text-ink-400">Tidak ada rincian yang dapat ditampilkan.</p>
                                            @else
                                                <ul class="divide-y divide-ink-100 dark:divide-ink-800">
                                                    @foreach ($detail['items'] as $row)
                                                        <li class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0">
                                                            <div class="min-w-0">
                                                                <p class="truncate text-xs font-medium text-ink-800 dark:text-ink-100">{{ $row['label'] }}</p>
                                                                <p class="mt-0.5 truncate text-[11px] text-ink-500 dark:text-ink-400">{{ $row['sub'] }}</p>
                                                            </div>
                                                            @if (! empty($row['url']))
                                                                <a href="{{ $row['url'] }}" wire:navigate
                                                                    class="shrink-0 rounded border border-ink-200 bg-white px-2 py-1 text-[11px] font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800">
                                                                    Buka
                                                                </a>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                                @if ($detail['total'] > count($detail['items']))
                                                    <p class="mt-2 border-t border-ink-100 pt-2 text-[11px] text-ink-400 dark:border-ink-800">
                                                        Menampilkan {{ count($detail['items']) }} dari {{ number_format($detail['total']) }}. Buka halaman terkait untuk melihat seluruhnya.
                                                    </p>
                                                @endif
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
</div>
