<!-- ROMBEL_DUAL_LIST_V3: Dual List Box modern klik-to-select stabil (tanpa checkbox native) -->
<div class="space-y-4">
    {{-- Flash message --}}
    @if(! empty($message))
        @php
            $tone = match($messageType) {
                'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300',
                'error' => 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300',
                'warning' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300',
                default => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-900/20 dark:text-sky-300',
            };
        @endphp
        <div class="rounded-lg border px-3 py-2 text-sm {{ $tone }}">{{ $message }}</div>
    @endif

    {{-- Filter --}}
    <div class="flex flex-wrap items-end gap-3">
        <div>
            <label for="ta-asal" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran</label>
            <select id="ta-asal" wire:model.live="tahunAjaranId"
                    class="mt-1 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                @foreach($tahunAjarans as $ta)
                    <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}{{ $ta->aktif ? ' (aktif)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="kelas-asal" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kelas / Rombel Tujuan</label>
            <select id="kelas-asal" wire:model.live="kelasId"
                    class="mt-1 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="">-- Pilih Kelas --</option>
                @foreach($kelasOptions as $k)
                    <option value="{{ $k->id }}">{{ $k->labelLengkap() }}</option>
                @endforeach
            </select>
        </div>
        <div class="pb-2 text-xs text-ink-400">Klik nama siswa untuk memilih (bisa banyak). Gunakan panah tengah untuk memindahkan.</div>
    </div>

    {{-- Dual List Box --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[1fr_auto_1fr] lg:items-stretch">
        {{-- KIRI: Belum Ditempatkan --}}
        <div class="flex min-w-0 flex-col rounded-siskedo-lg border border-ink-200 bg-white dark:border-ink-700 dark:bg-ink-900">
            <div class="flex items-center justify-between gap-3 border-b border-ink-100 px-4 py-3 dark:border-ink-800">
                <div>
                    <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">Belum Ditempatkan</h3>
                    <p class="text-xs text-ink-400">Siswa aktif tanpa rombel di TA ini</p>
                </div>
                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/30 dark:text-amber-200">{{ $belumDitempatkanTotal }}</span>
            </div>

            <div class="flex items-center justify-between gap-2 border-b border-ink-100 px-4 py-2 text-xs dark:border-ink-800">
                <div class="flex items-center gap-2">
                    <input type="text" wire:model.live.debounce.300ms="cariBelum" placeholder="Cari nama / NISN..." class="rounded border border-ink-200 bg-white px-2 py-1.5 text-xs dark:border-ink-700 dark:bg-ink-800 w-44">
                    <button type="button" wire:click="pilihSemuaBelumDitempatkan" class="font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">Pilih semua</button>
                    <span class="text-ink-300">|</span>
                    <button type="button" wire:click="bersihkanPilihanBelumDitempatkan" class="text-ink-500 hover:text-ink-700 dark:text-ink-400">Bersihkan</button>
                </div>
                <span class="text-ink-400">{{ count($selectedUnassigned) }} dipilih</span>
            </div>

            <div class="min-h-[320px] max-h-[480px] overflow-y-auto p-2">
                @forelse($belumDitempatkan as $s)
                    @php $selected = in_array((int) $s->id, array_map('intval', $selectedUnassigned), true); @endphp
                    <button type="button"
                            wire:click="toggleUnassigned({{ (int) $s->id }})"
                            wire:key="unassigned-{{ $s->id }}"
                            class="flex w-full items-center gap-3 rounded-siskedo-md px-3 py-2.5 text-left transition {{ $selected ? 'bg-brand-50 text-brand-900 ring-1 ring-inset ring-brand-300 dark:bg-brand-900/20 dark:text-brand-100 dark:ring-brand-700' : 'text-ink-700 hover:bg-ink-50 dark:text-ink-200 dark:hover:bg-white/5' }}">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $selected ? 'bg-brand-500' : 'bg-ink-300 dark:bg-ink-600' }}"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium">{{ $s->nama_lengkap }}</span>
                            <span class="block truncate text-xs {{ $selected ? 'text-brand-700/80 dark:text-brand-300/80' : 'text-ink-400' }}">NISN: {{ $s->nisn ?? '-' }}</span>
                        </span>
                    </button>
                @empty
                    <div class="flex h-full min-h-[280px] items-center justify-center px-4 text-center text-sm text-ink-400">
                        @if($cariBelum !== '') Tidak ditemukan. @else Semua siswa aktif sudah punya rombel di tahun ajaran ini. @endif
                    </div>
                @endforelse
            </div>
        </div>

        {{-- TENGAH: Aksi --}}
        <div class="flex flex-row items-center justify-center gap-2 lg:flex-col lg:px-1">
            <button type="button" wire:click="tempatkanTerpilih" wire:loading.attr="disabled" title="Masukkan terpilih ke kelas"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-siskedo-md bg-brand-600 text-white shadow-sm transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-40"
                    @disabled(count($selectedUnassigned) === 0 || ! $kelasId)>
                <svg class="h-4 w-4 rotate-90 lg:rotate-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </button>
            <button type="button" wire:click="tempatkanSemua" wire:loading.attr="disabled" title="Masukkan semua ke kelas"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-siskedo-md border border-brand-200 bg-brand-50 text-brand-700 transition hover:bg-brand-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-brand-800 dark:bg-brand-900/20 dark:text-brand-300"
                    @disabled($belumDitempatkan->isEmpty() || ! $kelasId)>
                <svg class="h-4 w-4 rotate-90 lg:rotate-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m5.25 4.5 7.5 7.5-7.5 7.5m6-15 7.5 7.5-7.5 7.5"/></svg>
            </button>

            <div class="my-1 h-px w-8 bg-ink-200 dark:bg-ink-700 lg:h-8 lg:w-px"></div>

            <button type="button" wire:click="konfirmasiKeluarkanTerpilih" wire:loading.attr="disabled" title="Keluarkan terpilih dari kelas"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-siskedo-md border border-red-200 bg-red-50 text-red-700 transition hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300"
                    @disabled(count($selectedAssigned) === 0 || ! $kelasId)>
                <svg class="h-4 w-4 rotate-90 lg:rotate-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
            </button>

            <button type="button" wire:click="konfirmasiKeluarkanSemua" wire:loading.attr="disabled" title="Keluarkan semua dari kelas"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-siskedo-md border border-ink-200 bg-white text-ink-600 transition hover:bg-ink-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300"
                    @disabled($siswaDiRombel->isEmpty() || ! $kelasId)>
                <svg class="h-4 w-4 rotate-90 lg:rotate-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m18.75 4.5-7.5 7.5 7.5 7.5m-6-15L5.25 12l7.5 7.5"/></svg>
            </button>
        </div>

        {{-- KANAN: Siswa di Rombel --}}
        <div class="flex min-w-0 flex-col rounded-siskedo-lg border border-ink-200 bg-white dark:border-ink-700 dark:bg-ink-900">
            <div class="flex items-center justify-between gap-3 border-b border-ink-100 px-4 py-3 dark:border-ink-800">
                <div>
                    <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">
                        @if($kelasId) Siswa di {{ $kelasOptions->firstWhere('id', $kelasId)?->labelLengkap() ?? 'Kelas' }} @else Siswa di Rombel @endif
                    </h3>
                    <p class="text-xs text-ink-400">@if($kelasId) Anggota rombel tahun ajaran terpilih @else Pilih kelas dulu @endif</p>
                </div>
                <span class="rounded-full bg-ink-100 px-2.5 py-0.5 text-xs font-semibold text-ink-700 dark:bg-white/10 dark:text-ink-200">{{ $siswaDiRombelTotal }}</span>
            </div>

            <div class="flex items-center justify-between gap-2 border-b border-ink-100 px-4 py-2 text-xs dark:border-ink-800">
                <div class="flex items-center gap-2">
                    <input type="text" wire:model.live.debounce.300ms="cariRombel" placeholder="Cari nama / NISN..." class="rounded border border-ink-200 bg-white px-2 py-1.5 text-xs dark:border-ink-700 dark:bg-ink-800 w-44">
                    @if($kelasId)
                        <button type="button" wire:click="pilihSemuaDiRombel" class="font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">Pilih semua</button>
                        <span class="text-ink-300">|</span>
                        <button type="button" wire:click="bersihkanPilihanDiRombel" class="text-ink-500 hover:text-ink-700 dark:text-ink-400">Bersihkan</button>
                    @endif
                </div>
                <span class="text-ink-400">{{ count($selectedAssigned) }} dipilih</span>
            </div>

            <div class="min-h-[320px] max-h-[480px] overflow-y-auto p-2">
                @if(! $kelasId)
                    <div class="flex h-full min-h-[280px] items-center justify-center px-4 text-center text-sm text-ink-400">
                        Pilih <span class="mx-1 font-medium text-ink-600 dark:text-ink-300">Kelas / Rombel Tujuan</span> dulu untuk melihat isi rombel.
                    </div>
                @else
                    @forelse($siswaDiRombel as $s)
                        @php $selected = in_array((int) $s->id, array_map('intval', $selectedAssigned), true); @endphp
                        <button type="button"
                                wire:click="toggleAssigned({{ (int) $s->id }})"
                                wire:key="assigned-{{ $s->id }}"
                                class="flex w-full items-center gap-3 rounded-siskedo-md px-3 py-2.5 text-left transition {{ $selected ? 'bg-brand-50 text-brand-900 ring-1 ring-inset ring-brand-300 dark:bg-brand-900/20 dark:text-brand-100 dark:ring-brand-700' : 'text-ink-700 hover:bg-ink-50 dark:text-ink-200 dark:hover:bg-white/5' }}">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $selected ? 'bg-brand-500' : 'bg-ink-300 dark:bg-ink-600' }}"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium">{{ $s->nama_lengkap }}</span>
                                <span class="block truncate text-xs {{ $selected ? 'text-brand-700/80 dark:text-brand-300/80' : 'text-ink-400' }}">NISN: {{ $s->nisn ?? '-' }}</span>
                            </span>
                        </button>
                    @empty
                        <div class="flex h-full min-h-[280px] items-center justify-center px-4 text-center text-sm text-ink-400">
                            @if($cariRombel !== '') Tidak ditemukan. @else Belum ada siswa di kelas ini. @endif
                        </div>
                    @endforelse
                @endif
            </div>
        </div>
    </div>

    @if(! $kelasId)
        <div class="rounded-siskedo-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-200">
            Pilih <strong>Kelas / Rombel Tujuan</strong> untuk mengaktifkan tombol pemindahan.
        </div>
    @endif

    <flux:modal name="konfirmasi-keluarkan-rombel">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $konfirmasiJudul ?: 'Konfirmasi Keluarkan Siswa' }}</flux:heading>
                <flux:text class="mt-2">{{ $konfirmasiPesan ?: 'Yakin ingin mengeluarkan siswa dari rombel ini?' }}</flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="button" wire:click="jalankanKeluarkan" variant="danger">Ya, Keluarkan</flux:button>
            </div>
        </div>
    </flux:modal>
</div>