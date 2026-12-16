<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
        <a href="{{ route('akademik.non-aktif') }}" wire:navigate class="hover:text-brand-600 dark:hover:text-brand-400">Peserta Didik Non-Aktif</a>
        <span>/</span>
        <span class="font-medium text-ink-700 dark:text-ink-200">Kelulusan Massal</span>
    </div>

    <x-ui.page-header
        title="Kelulusan Massal"
        description="Tandai siswa kelas akhir sebagai lulus sesuai rombel dan tahun ajaran."
    />

    @if ($hasil)
        <x-ui.alert :type="$hasil['processed'] > 0 ? 'success' : 'warning'">
            <div class="space-y-1">
                <p class="font-semibold">Hasil pemrosesan kelulusan</p>
                <p>{{ $hasil['processed'] }} siswa berhasil dicatat lulus, {{ $hasil['skipped'] }} dilewati.</p>
                @if (! empty($hasil['errors']))
                    <ul class="mt-2 list-disc space-y-0.5 pl-5 text-xs">
                        @foreach ($hasil['errors'] as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                @endif
                <p class="pt-1">
                    <a href="{{ route('akademik.non-aktif') }}" wire:navigate class="font-semibold underline">Lihat daftar peserta didik non-aktif</a>
                </p>
            </div>
        </x-ui.alert>
    @endif

    <x-ui.card>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            <div>
                <label for="ta-kelulusan" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran</label>
                <select id="ta-kelulusan" wire:model.live="tahunAjaranId"
                        class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Pilih tahun ajaran</option>
                    @foreach ($tahunAjarans as $ta)
                        <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}{{ $ta->aktif ? ' (aktif)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="kelas-kelulusan" class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kelas</label>
                <select id="kelas-kelulusan" wire:model.live="kelasId"
                        class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Pilih kelas</option>
                    @foreach ($kelasOptions as $k)
                        <option value="{{ $k->id }}">{{ $k->labelLengkap() }} (Tingkat {{ $k->tingkat }})</option>
                    @endforeach
                </select>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Pilih Siswa</h3>
                <p class="text-xs text-ink-500 dark:text-ink-400">
                    {{ $siswas->count() }} siswa aktif di rombel terpilih &middot; {{ count($selected) }} dipilih
                </p>
            </div>
            <div class="flex gap-2">
                <button type="button" wire:click="pilihSemua"
                        class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-1.5 text-xs font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200">
                    Pilih Semua
                </button>
                <button type="button" wire:click="kosongkanPilihan"
                        class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-1.5 text-xs font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200">
                    Kosongkan
                </button>
            </div>
        </div>

        @error('selected')
            <p class="mb-3 rounded-siskedo-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-900/40 dark:bg-rose-900/20 dark:text-rose-300">{{ $message }}</p>
        @enderror

        @if ($siswas->isEmpty())
            <x-ui.empty-state
                title="Tidak ada siswa aktif di rombel ini"
                description="Pilih tahun ajaran dan kelas yang memiliki siswa aktif, atau pastikan penempatan rombel sudah benar."
                icon="search"
            />
        @else
            <div class="max-h-[420px] overflow-auto rounded-siskedo-md border border-ink-100 dark:border-ink-800">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="sticky top-0 bg-ink-50/95 text-[11px] uppercase tracking-wide text-ink-500 backdrop-blur dark:bg-ink-800/95 dark:text-ink-400">
                        <tr>
                            <th class="w-10 px-3 py-2.5"></th>
                            <th class="px-3 py-2.5">Nama Siswa</th>
                            <th class="px-3 py-2.5">NISN</th>
                            <th class="px-3 py-2.5">NIPD</th>
                            <th class="px-3 py-2.5">JK</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($siswas as $s)
                            <tr wire:key="siswa-{{ $s->id }}" class="border-t border-ink-100 hover:bg-brand-50/30 dark:border-ink-800 dark:hover:bg-brand-900/10">
                                <td class="px-3 py-2.5">
                                    <input type="checkbox" value="{{ $s->id }}" wire:model="selected"
                                           class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500" />
                                </td>
                                <td class="px-3 py-2.5 font-medium text-ink-800 dark:text-ink-100">{{ $s->nama_lengkap }}</td>
                                <td class="px-3 py-2.5 text-xs text-ink-600 dark:text-ink-300">{{ $s->nisn ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-xs text-ink-600 dark:text-ink-300">{{ $s->nipd ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-xs text-ink-600 dark:text-ink-300">{{ $s->jenis_kelamin ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.card>
        <h3 class="text-base font-bold text-ink-900 dark:text-white">Data Kelulusan</h3>
        <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Data ini berlaku untuk seluruh siswa yang dipilih.</p>

        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div>
                <label for="tanggal-kelulusan" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Tanggal Kelulusan <span class="text-rose-500">*</span></label>
                <input id="tanggal-kelulusan" type="date" wire:model="tanggalKejadian"
                       class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('tanggalKejadian') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="tahun-lulus" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Tahun Lulus</label>
                <input id="tahun-lulus" type="text" wire:model="tahunLulus" maxlength="4" placeholder="2026"
                       class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('tahunLulus') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="no-ijazah" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Nomor Ijazah</label>
                <input id="no-ijazah" type="text" wire:model="noIjazah" placeholder="Opsional"
                       class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('noIjazah') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="tanggal-ijazah" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Tanggal Ijazah</label>
                <input id="tanggal-ijazah" type="date" wire:model="tanggalIjazah"
                       class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('tanggalIjazah') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="no-skhun" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Nomor SKHUN / Transkrip</label>
                <input id="no-skhun" type="text" wire:model="noSkhun" placeholder="Opsional"
                       class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('noSkhun') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div class="md:col-span-2 xl:col-span-3">
                <label for="keterangan-kelulusan" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Keterangan</label>
                <textarea id="keterangan-kelulusan" wire:model="keterangan" rows="2" placeholder="Catatan tambahan (opsional)"
                          class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                @error('keterangan') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-ink-100 pt-4 dark:border-ink-800">
            <p class="text-xs text-ink-500 dark:text-ink-400">
                Status siswa akan berubah menjadi <strong>Lulus</strong> dan rombel aktif ditutup. Tindakan dapat dibatalkan dari halaman detail dengan alasan.
            </p>
            <button type="button" wire:click="bukaKonfirmasi" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">
                Proses Kelulusan ({{ count($selected) }})
            </button>
        </div>
    </x-ui.card>

    <flux:modal name="konfirmasi-kelulusan" class="max-w-lg">
        <div class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Konfirmasi Kelulusan Massal</flux:heading>
                <flux:description>
                    {{ count($selected) }} siswa akan ditandai lulus per {{ $tanggalKejadian ? \Illuminate\Support\Carbon::parse($tanggalKejadian)->translatedFormat('d F Y') : '-' }}
                    (tahun lulus {{ $tahunLulus ?: '-' }}).
                </flux:description>
            </div>

            <div class="max-h-48 overflow-auto rounded-siskedo-md border border-ink-100 bg-ink-50/50 p-3 text-xs dark:border-ink-800 dark:bg-ink-800/40">
                <ul class="space-y-1">
                    @foreach ($selectedSiswas as $s)
                        <li class="flex items-center justify-between gap-2">
                            <span class="font-medium text-ink-700 dark:text-ink-200">{{ $s->nama_lengkap }}</span>
                            <span class="text-ink-400">{{ $s->nisn ?: '-' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupKonfirmasi"
                        class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                    Batal
                </button>
                <button type="button" wire:click="proses" wire:loading.attr="disabled"
                        class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                    Ya, Proses Kelulusan
                </button>
            </div>
        </div>
    </flux:modal>
</div>
