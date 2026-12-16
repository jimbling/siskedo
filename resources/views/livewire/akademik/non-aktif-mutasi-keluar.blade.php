<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
        <a href="{{ route('akademik.non-aktif') }}" wire:navigate class="hover:text-brand-600 dark:hover:text-brand-400">Peserta Didik Non-Aktif</a>
        <span>/</span>
        <span class="font-medium text-ink-700 dark:text-ink-200">Catat Mutasi Keluar</span>
    </div>

    <x-ui.page-header
        title="Catat Mutasi Keluar"
        description="Catat siswa yang pindah atau keluar dari SD Negeri Kedungrejo."
    />

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <x-ui.card>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">1. Pilih Siswa Aktif</h3>

                @if ($siswa)
                    @php
                        $rombel = $siswa->rombelAktif;
                    @endphp
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-siskedo-lg border border-brand-200 bg-brand-50/60 p-4 dark:border-brand-900/40 dark:bg-brand-900/10">
                        <div>
                            <p class="text-base font-bold text-ink-900 dark:text-white">{{ $siswa->nama_lengkap }}</p>
                            <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">
                                NISN {{ $siswa->nisn ?: '-' }} &middot; NIPD {{ $siswa->nipd ?: '-' }}
                            </p>
                            <div class="mt-2 flex flex-wrap gap-2 text-[11px]">
                                <span class="rounded-full bg-white px-2.5 py-1 text-ink-600 ring-1 ring-ink-200 dark:bg-ink-900 dark:text-ink-300 dark:ring-ink-700">
                                    {{ $rombel?->kelas?->labelLengkap() ?? 'Belum ada rombel' }}
                                </span>
                                @if ($rombel?->tahunAjaran)
                                    <span class="rounded-full bg-white px-2.5 py-1 text-ink-600 ring-1 ring-ink-200 dark:bg-ink-900 dark:text-ink-300 dark:ring-ink-700">
                                        TA {{ $rombel->tahunAjaran->tahun_ajaran }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <button type="button" wire:click="batalPilih"
                                class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-1.5 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300">
                            Ganti Siswa
                        </button>
                    </div>
                @else
                    <div class="mt-4">
                        <label for="cari-siswa-mutasi" class="sr-only">Cari siswa</label>
                        <input id="cari-siswa-mutasi" type="search" wire:model.live.debounce.300ms="q"
                               placeholder="Cari nama, NISN, atau NIPD siswa aktif..."
                               class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        @error('siswaId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror

                        <div class="mt-3 max-h-80 divide-y divide-ink-100 overflow-auto rounded-siskedo-md border border-ink-100 dark:divide-ink-800 dark:border-ink-800">
                            @forelse ($siswaOptions as $s)
                                <button type="button" wire:key="pilih-siswa-{{ $s->id }}" wire:click="pilihSiswa({{ $s->id }})"
                                        class="flex w-full items-center justify-between gap-3 px-3 py-2.5 text-left transition-colors hover:bg-brand-50/60 dark:hover:bg-brand-900/10">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-ink-800 dark:text-ink-100">{{ $s->nama_lengkap }}</p>
                                        <p class="text-xs text-ink-500 dark:text-ink-400">NISN {{ $s->nisn ?: '-' }} &middot; {{ $s->rombelAktif?->kelas?->labelLengkap() ?? 'Belum ada rombel' }}</p>
                                    </div>
                                    <span class="shrink-0 text-xs font-semibold text-brand-600 dark:text-brand-400">Pilih</span>
                                </button>
                            @empty
                                <p class="px-3 py-6 text-center text-xs text-ink-500 dark:text-ink-400">Tidak ada siswa aktif yang cocok.</p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card class="mt-6">
                <h3 class="text-base font-bold text-ink-900 dark:text-white">2. Data Mutasi Keluar</h3>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="tipe-mutasi" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Jenis <span class="text-rose-500">*</span></label>
                        <select id="tipe-mutasi" wire:model.live="tipe"
                                class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                            <option value="pindah">Pindah Sekolah (Mutasi)</option>
                            <option value="keluar">Keluar</option>
                        </select>
                        @error('tipe') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="alasan-mutasi" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Alasan <span class="text-rose-500">*</span></label>
                        <select id="alasan-mutasi" wire:model="alasanId"
                                class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                            <option value="">Pilih alasan</option>
                            @foreach ($alasanOptions as $a)
                                <option value="{{ $a->id }}">{{ $a->label }}</option>
                            @endforeach
                        </select>
                        @error('alasanId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="tanggal-mutasi" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Tanggal Kejadian <span class="text-rose-500">*</span></label>
                        <input id="tanggal-mutasi" type="date" wire:model="tanggalKejadian"
                               class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('tanggalKejadian') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="sekolah-tujuan" class="block text-xs font-medium text-ink-600 dark:text-ink-300">
                            Sekolah Tujuan @if ($tipe === 'pindah')<span class="text-rose-500">*</span>@endif
                        </label>
                        <input id="sekolah-tujuan" type="text" wire:model="sekolahTujuan" placeholder="Nama sekolah tujuan"
                               class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('sekolahTujuan') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="no-surat" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Nomor Surat</label>
                        <input id="no-surat" type="text" wire:model="noSurat" placeholder="Opsional"
                               class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('noSurat') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="tanggal-surat" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Tanggal Surat</label>
                        <input id="tanggal-surat" type="date" wire:model="tanggalSurat"
                               class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('tanggalSurat') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="keterangan-mutasi" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Keterangan</label>
                        <textarea id="keterangan-mutasi" wire:model="keterangan" rows="2" placeholder="Catatan tambahan (opsional)"
                                  class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                        @error('keterangan') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-ink-100 pt-4 dark:border-ink-800">
                    <p class="text-xs text-ink-500 dark:text-ink-400">
                        Status siswa akan menjadi non-aktif dan rombel aktif ditutup. Dokumen dapat diunggah pada halaman detail.
                    </p>
                    <button type="button" wire:click="bukaKonfirmasi" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Simpan Mutasi Keluar
                    </button>
                </div>
            </x-ui.card>
        </div>

        <div class="lg:col-span-5">
            <x-ui.card>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Panduan Singkat</h3>
                <ul class="mt-3 space-y-2 text-xs leading-relaxed text-ink-600 dark:text-ink-300">
                    <li>Pastikan siswa yang dipilih masih berstatus <strong>aktif</strong> dan berada di rombel yang benar.</li>
                    <li>Pilih alasan yang sesuai: Mutasi/Pindah, Dikeluarkan, Mengundurkan diri, Putus sekolah, Wafat, atau Hilang.</li>
                    <li>Setelah tersimpan, unggah dokumen pendukung (surat pindah, surat penerimaan, KK, akta) di halaman detail.</li>
                    <li>Jika terjadi kesalahan input, buka halaman detail lalu gunakan tombol <strong>Batalkan</strong> dengan alasan. Status siswa akan kembali aktif dan tercatat di log audit.</li>
                </ul>
            </x-ui.card>
        </div>
    </div>

    <flux:modal name="konfirmasi-mutasi-keluar" class="max-w-md">
        <div class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Konfirmasi Mutasi Keluar</flux:heading>
                <flux:description>
                    @if ($siswa)
                        {{ $siswa->nama_lengkap }} akan dicatat sebagai
                    @endif
                    {{ $tipe === 'pindah' ? 'pindah sekolah' : 'keluar' }} per
                    {{ $tanggalKejadian ? \Illuminate\Support\Carbon::parse($tanggalKejadian)->translatedFormat('d F Y') : '-' }}.
                    Status siswa dan rombel aktif akan ditutup.
                </flux:description>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupKonfirmasi"
                        class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                    Batal
                </button>
                <button type="button" wire:click="simpan" wire:loading.attr="disabled"
                        class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                    Ya, Simpan Mutasi
                </button>
            </div>
        </div>
    </flux:modal>
</div>
