<div class="space-y-4" x-data="{ dragged: null }">
    {{-- Flash message --}}
    @if(! empty($message))
        @php
            $tone = match($messageType) {
                'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300',
                'error' => 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300',
                default => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300',
            };
        @endphp
        <div class="rounded-lg border px-3 py-2 text-sm {{ $tone }}">{{ $message }}</div>
    @endif

    {{-- Filter --}}
    <div class="flex flex-wrap items-end gap-3">
        <div>
            <label for="ta-asal" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran Sumber</label>
            <select id="ta-asal" wire:model.live="tahunAjaranId"
                    class="mt-1 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                @foreach($tahunAjarans as $ta)
                    <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="kelas-asal" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kelas Sumber</label>
            <select id="kelas-asal" wire:model.live="kelasId"
                    class="mt-1 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="">-- Pilih Kelas --</option>
                @foreach($kelasOptions as $k)
                    <option value="{{ $k->id }}">{{ $k->labelLengkap() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="ta-tujuan" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran Tujuan</label>
            <select id="ta-tujuan" wire:model="tahunAjaranTujuanId"
                    class="mt-1 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                @foreach($tahunAjarans as $ta)
                    <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if(! $tahunAjaranId || ! $kelasId)
        <x-ui.empty-state title="Pilih Tahun Ajaran dan Kelas"
                          description="Pilih tahun ajaran dan kelas sumber terlebih dahulu untuk menampilkan daftar siswa dan memulai proses rombel."
                          icon="users" />
    @else
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            {{-- Sumber --}}
            <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">Siswa di Kelas Sumber</h3>
                        <p class="text-xs text-ink-400">Tarik kartu siswa ke panel kanan (Naik/Tinggal/Lulus).</p>
                    </div>
                    <span class="rounded-full bg-ink-100 px-2 py-0.5 text-xs text-ink-600 dark:bg-white/5 dark:text-ink-300">{{ $siswaDiRombel->count() }}</span>
                </div>

                <div class="space-y-2">
                    @forelse($siswaDiRombel as $s)
                        <div class="cursor-grab rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 shadow-sm transition hover:border-brand-300 hover:shadow dark:border-ink-700 dark:bg-ink-800"
                             draggable="true"
                             @dragstart="dragged = {{ $s->id }}; $event.dataTransfer.effectAllowed = 'move'"
                             @dragend="dragged = null"
                             wire:key="siswa-{{ $s->id }}">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $s->nama_lengkap }}</div>
                                    <div class="text-xs text-ink-400">{{ $s->nisn ?? '-' }}</div>
                                </div>
                                @php $aksi = $assignments[$s->id] ?? null; @endphp
                                @if($aksi)
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800 dark:bg-amber-900/30 dark:text-amber-200">
                                        {{ ['naik' => 'Naik', 'tinggal' => 'Tinggal', 'lulus' => 'Lulus'][$aksi] ?? $aksi }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="rounded-siskedo-md border border-dashed border-ink-200 px-3 py-6 text-center text-sm text-ink-400 dark:border-ink-700">
                            Belum ada siswa ditempatkan di kelas ini.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Target --}}
            <div class="space-y-3">
                @foreach([
                    ['aksi' => 'naik', 'label' => 'Naik Kelas', 'tone' => 'emerald'],
                    ['aksi' => 'tinggal', 'label' => 'Tinggal Kelas', 'tone' => 'amber'],
                    ['aksi' => 'lulus', 'label' => 'Lulus', 'tone' => 'blue'],
                ] as $target)
                    <div class="rounded-siskedo-lg border-2 border-dashed border-ink-200 bg-ink-50/50 p-3 transition dark:border-ink-700 dark:bg-white/[0.02]"
                         @dragover.prevent="$event.dataTransfer.dropEffect = 'move'"
                         @drop.prevent="if (dragged) { $wire.tambahKeTarget(dragged, '{{ $target['aksi'] }}'); dragged = null }">
                        <div class="mb-2 flex items-center justify-between">
                            <h4 class="text-sm font-semibold text-ink-700 dark:text-ink-200">{{ $target['label'] }}</h4>
                            <span class="text-xs text-ink-400">Lepas di sini</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($assignments as $sid => $aksi)
                                @if($aksi === $target['aksi'])
                                    @php $siswa = $siswaDiRombel->firstWhere('id', $sid); @endphp
                                    @if($siswa)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1 text-xs font-medium text-ink-700 shadow-sm dark:bg-ink-800 dark:text-ink-200">
                                            {{ $siswa->nama_lengkap }}
                                            <button type="button" wire:click="hapusKeTarget({{ $siswa->id }})"
                                                    class="text-ink-400 hover:text-red-500" aria-label="Batalkan">×</button>
                                        </span>
                                    @endif
                                @endif
                            @endforeach
                            @if(! $assignments || ! in_array($target['aksi'], $assignments, true))
                                <span class="text-xs text-ink-400">Belum ada siswa.</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-ink-500 dark:text-ink-400">
                {{ count($assignments) }} siswa siap diproses.
            </div>
            <div class="flex items-center gap-2">
                @if(count($assignments) > 0)
                    <button type="button" wire:click="$set('assignments', [])"
                            class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-white/5">
                        Bersihkan
                    </button>
                @endif
                <button type="button" wire:click="bukaKonfirmasi"
                        class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-60"
                        @disabled(count($assignments) === 0)>
                    Simpan Perubahan
                </button>
            </div>
        </div>

        {{-- Siswa belum ditempatkan --}}
        @if($belumDitempatkan->isNotEmpty())
            <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">Siswa belum ditempatkan</h3>
                        <p class="text-xs text-ink-400">{{ $belumDitempatkan->count() }} siswa aktif belum punya rombel di tahun ajaran ini.</p>
                    </div>
                    <button type="button" wire:click="tempatkanSemua"
                            class="rounded-siskedo-md border border-brand-200 bg-brand-50 px-3 py-2 text-sm font-medium text-brand-700 hover:bg-brand-100 dark:border-brand-800 dark:bg-brand-900/20 dark:text-brand-300">
                        Tempatkan Semua ke Kelas Ini
                    </button>
                </div>
            </div>
        @endif
    @endif

    {{-- Konfirmasi --}}
    @if($showConfirm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
                <h3 class="text-lg font-semibold text-ink-800 dark:text-ink-100">Konfirmasi Proses Rombel</h3>
                <p class="mt-2 text-sm text-ink-500 dark:text-ink-400">
                    {{ count($assignments) }} siswa akan diproses ke tahun ajaran tujuan.
                    Tindakan ini akan mengubah status rombel sumber dan membuat rombel baru.
                </p>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showConfirm', false)"
                            class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-white/5">
                        Batal
                    </button>
                    <button type="button" wire:click="simpanMassal"
                            class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                        Ya, Proses
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>