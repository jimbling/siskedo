<div class="space-y-4" x-data="{ draggingIds: [], dragFrom: null }">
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
            <label for="kelas-asal" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kelas / Rombel</label>
            <select id="kelas-asal" wire:model.live="kelasId"
                    class="mt-1 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="">-- Pilih Kelas --</option>
                @foreach($kelasOptions as $k)
                    <option value="{{ $k->id }}">{{ $k->labelLengkap() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="ta-tujuan" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran Tujuan (Naik/Tinggal/Lulus)</label>
            <select id="ta-tujuan" wire:model="tahunAjaranTujuanId"
                    class="mt-1 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                @foreach($tahunAjarans as $ta)
                    <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <p class="text-xs text-ink-500 dark:text-ink-400">
        Centang siswa (bisa banyak) lalu gunakan tombol aksi. Bisa juga tarik kartu yang sudah dicentang ke panel seberang.
    </p>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        {{-- Panel kiri: Belum Ditempatkan --}}
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900"
             @dragover.prevent
             @drop.prevent="if (dragFrom === 'assigned' && draggingIds.length) { $wire.keluarkanTerpilih(draggingIds) } draggingIds = []; dragFrom = null">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">Siswa Belum Ditempatkan</h3>
                    <p class="text-xs text-ink-400">Siswa aktif yang belum punya rombel di tahun ajaran terpilih.</p>
                </div>
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-900/30 dark:text-amber-200">
                    {{ $belumDitempatkan->count() }} siswa
                </span>
            </div>

            <div class="mb-3 flex flex-wrap items-center gap-2">
                <button type="button" wire:click="pilihSemuaBelumDitempatkan"
                        class="rounded-siskedo-md border border-ink-200 px-2.5 py-1.5 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-white/5">
                    Pilih Semua
                </button>
                <button type="button" wire:click="bersihkanPilihanBelumDitempatkan"
                        class="rounded-siskedo-md border border-ink-200 px-2.5 py-1.5 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-white/5">
                    Bersihkan Pilihan
                </button>
                <span class="text-xs text-ink-400">{{ count($selectedUnassigned) }} dipilih</span>
            </div>

            <div class="max-h-[420px] space-y-2 overflow-y-auto pr-1">
                @forelse($belumDitempatkan as $s)
                    <label class="flex cursor-pointer items-center gap-3 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 transition hover:border-brand-300 dark:border-ink-700 dark:bg-ink-800 {{ in_array($s->id, $selectedUnassigned) ? 'ring-2 ring-brand-400 bg-brand-50/60 dark:bg-brand-900/20' : '' }}"
                           draggable="true"
                           @dragstart="dragFrom='unassigned'; draggingIds = @js($selectedUnassigned).includes({{ $s->id }}) && @js($selectedUnassigned).length ? @js($selectedUnassigned) : [{{ $s->id }}]; $event.dataTransfer.effectAllowed='move'"
                           @dragend="draggingIds=[]; dragFrom=null"
                           wire:key="unassigned-{{ $s->id }}">
                        <input type="checkbox" value="{{ $s->id }}" wire:model.live="selectedUnassigned"
                               class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-medium text-ink-800 dark:text-ink-100">{{ $s->nama_lengkap }}</div>
                            <div class="text-xs text-ink-400">NISN: {{ $s->nisn ?? '-' }}</div>
                        </div>
                    </label>
                @empty
                    <div class="rounded-siskedo-md border border-dashed border-ink-200 px-3 py-8 text-center text-sm text-ink-400 dark:border-ink-700">
                        Semua siswa aktif sudah punya rombel di tahun ajaran ini.
                    </div>
                @endforelse
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-ink-100 pt-3 dark:border-ink-800">
                <button type="button" wire:click="tempatkanTerpilih"
                        class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-60"
                        @disabled(count($selectedUnassigned) === 0 || ! $kelasId)>
                    Tempatkan Terpilih ke Kelas
                </button>
                <button type="button" wire:click="tempatkanSemua"
                        class="rounded-siskedo-md border border-brand-200 bg-brand-50 px-3 py-2 text-sm font-medium text-brand-700 hover:bg-brand-100 dark:border-brand-800 dark:bg-brand-900/20 dark:text-brand-300 disabled:cursor-not-allowed disabled:opacity-60"
                        @disabled($belumDitempatkan->isEmpty() || ! $kelasId)>
                    Tempatkan Semua
                </button>
                @if(! $kelasId)
                    <span class="text-xs text-ink-400">Pilih kelas tujuan dulu.</span>
                @endif
            </div>
        </div>

        {{-- Panel kanan: Siswa di Rombel --}}
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900"
             @dragover.prevent
             @drop.prevent="if (dragFrom === 'unassigned' && draggingIds.length) { $wire.tempatkanTerpilih(draggingIds) } draggingIds = []; dragFrom = null">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">Siswa di Rombel</h3>
                    <p class="text-xs text-ink-400">
                        @if($kelasId)
                            Centang siswa lalu keluarkan, atau tarik ke panel kiri untuk mengeluarkan.
                        @else
                            Pilih kelas untuk melihat dan mengelola isi rombel.
                        @endif
                    </p>
                </div>
                <span class="rounded-full bg-ink-100 px-2 py-0.5 text-xs text-ink-600 dark:bg-white/5 dark:text-ink-300">{{ $siswaDiRombel->count() }} siswa</span>
            </div>

            @if(! $kelasId)
                <div class="rounded-siskedo-md border border-dashed border-ink-200 px-3 py-10 text-center text-sm text-ink-400 dark:border-ink-700">
                    Pilih <strong>Kelas / Rombel</strong> dulu.
                </div>
            @else
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="pilihSemuaDiRombel"
                            class="rounded-siskedo-md border border-ink-200 px-2.5 py-1.5 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-white/5">
                        Pilih Semua
                    </button>
                    <button type="button" wire:click="bersihkanPilihanDiRombel"
                            class="rounded-siskedo-md border border-ink-200 px-2.5 py-1.5 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-white/5">
                        Bersihkan Pilihan
                    </button>
                    <span class="text-xs text-ink-400">{{ count($selectedAssigned) }} dipilih</span>
                </div>

                <div class="max-h-[420px] space-y-2 overflow-y-auto pr-1">
                    @forelse($siswaDiRombel as $s)
                        <label class="flex cursor-pointer items-center gap-3 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 transition hover:border-brand-300 dark:border-ink-700 dark:bg-ink-800 {{ in_array($s->id, $selectedAssigned) ? 'ring-2 ring-brand-400 bg-brand-50/60 dark:bg-brand-900/20' : '' }}"
                               draggable="true"
                               @dragstart="dragFrom='assigned'; draggingIds = @js($selectedAssigned).includes({{ $s->id }}) && @js($selectedAssigned).length ? @js($selectedAssigned) : [{{ $s->id }}]; $event.dataTransfer.effectAllowed='move'"
                               @dragend="draggingIds=[]; dragFrom=null"
                               wire:key="assigned-{{ $s->id }}">
                            <input type="checkbox" value="{{ $s->id }}" wire:model.live="selectedAssigned"
                                   class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium text-ink-800 dark:text-ink-100">{{ $s->nama_lengkap }}</div>
                                <div class="text-xs text-ink-400">NISN: {{ $s->nisn ?? '-' }}</div>
                            </div>
                            @php $aksi = $assignments[$s->id] ?? null; @endphp
                            @if($aksi)
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800 dark:bg-amber-900/30 dark:text-amber-200">
                                    {{ ['naik' => 'Naik', 'tinggal' => 'Tinggal', 'lulus' => 'Lulus', 'pindah' => 'Pindah', 'keluar' => 'Keluar'][$aksi] ?? $aksi }}
                                </span>
                            @endif
                            <button type="button"
                                    wire:click.prevent="keluarkanIndividu({{ $s->id }})"
                                    @click.stop
                                    class="shrink-0 rounded px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-900/20">
                                Keluarkan
                            </button>
                        </label>
                    @empty
                        <div class="rounded-siskedo-md border border-dashed border-ink-200 px-3 py-8 text-center text-sm text-ink-400 dark:border-ink-700">
                            Belum ada siswa di kelas ini.
                        </div>
                    @endforelse
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-ink-100 pt-3 dark:border-ink-800">
                    <button type="button" wire:click="keluarkanTerpilih"
                            wire:confirm="Keluarkan siswa terpilih dari rombel ini? Mapping rombel tahun ajaran ini akan dihapus."
                            class="rounded-siskedo-md border border-red-200 bg-red-50 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-100 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300 disabled:cursor-not-allowed disabled:opacity-60"
                            @disabled(count($selectedAssigned) === 0)>
                        Keluarkan Terpilih dari Rombel
                    </button>
                    <button type="button" wire:click="keluarkanSemuaDiKelas"
                            wire:confirm="Keluarkan SEMUA siswa dari rombel kelas ini?"
                            class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-white/5 disabled:cursor-not-allowed disabled:opacity-60"
                            @disabled($siswaDiRombel->isEmpty())>
                        Keluarkan Semua dari Kelas Ini
                    </button>
                </div>
            @endif
        </div>
    </div>

    {{-- Aksi promosi massal (opsional) --}}
    @if($kelasId && $siswaDiRombel->isNotEmpty())
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">Proses Naik / Tinggal / Lulus (Opsional)</h3>
                    <p class="text-xs text-ink-400">Centang siswa di panel kanan, lalu tandai aksi. Tahun ajaran tujuan harus berbeda dari sumber.</p>
                </div>
                <div class="text-xs text-ink-500">{{ count($assignments) }} ditandai</div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="tandaiTerpilih('naik')"
                        class="rounded-siskedo-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300">
                    Tandai Naik Kelas
                </button>
                <button type="button" wire:click="tandaiTerpilih('tinggal')"
                        class="rounded-siskedo-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-700 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300">
                    Tandai Tinggal Kelas
                </button>
                <button type="button" wire:click="tandaiTerpilih('lulus')"
                        class="rounded-siskedo-md border border-sky-200 bg-sky-50 px-3 py-2 text-sm font-medium text-sky-700 hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-900/20 dark:text-sky-300">
                    Tandai Lulus
                </button>
                @if(count($assignments) > 0)
                    <button type="button" wire:click="$set('assignments', [])"
                            class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-white/5">
                        Bersihkan Tanda
                    </button>
                    <button type="button" wire:click="bukaKonfirmasi"
                            class="ml-auto rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                        Proses {{ count($assignments) }} Siswa
                    </button>
                @endif
            </div>

            @if(count($assignments) > 0)
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach($assignments as $sid => $aksi)
                        @php $siswa = $siswaDiRombel->firstWhere('id', (int) $sid); @endphp
                        @if($siswa)
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-xs font-medium text-ink-700 dark:bg-white/10 dark:text-ink-200">
                                {{ $siswa->nama_lengkap }}
                                <span class="text-ink-400">· {{ ucfirst($aksi) }}</span>
                                <button type="button" wire:click="hapusKeTarget({{ $siswa->id }})" class="ml-1 text-ink-400 hover:text-red-500" aria-label="Batalkan">×</button>
                            </span>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Konfirmasi --}}
    @if($showConfirm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
                <h3 class="text-lg font-semibold text-ink-800 dark:text-ink-100">Konfirmasi Proses Rombel</h3>
                <p class="mt-2 text-sm text-ink-500 dark:text-ink-400">
                    {{ count($assignments) }} siswa akan diproses ke tahun ajaran tujuan.
                    Tindakan ini akan mengubah status rombel sumber dan membuat rombel baru sesuai aksi.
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
