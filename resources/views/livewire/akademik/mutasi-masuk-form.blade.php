<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
        <a href="{{ route('akademik.mutasi-masuk') }}" wire:navigate class="hover:text-brand-600 dark:hover:text-brand-400">Mutasi Masuk</a>
        <span>/</span>
        <span class="font-medium text-ink-700 dark:text-ink-200">{{ $isEdit ? 'Ubah Data' : 'Catat Baru' }}</span>
    </div>

    <x-ui.page-header
        :title="$isEdit ? 'Ubah Mutasi Masuk' : 'Catat Mutasi Masuk'"
        description="Data siswa pindahan diinput manual dan disimpan terpisah dari database induk sampai dicocokkan lewat NISN."
    />

    <form wire:submit="simpan" class="space-y-6">
        {{-- Identitas calon peserta didik --}}
        <x-ui.card>
            <div>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Identitas Calon Peserta Didik</h3>
                <p class="text-xs text-ink-500 dark:text-ink-400">Sesuai dokumen resmi siswa. NISN berupa angka maksimal 10 digit dan belum terdaftar pada mutasi masuk lain.</p>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="nisn" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">NISN <span class="text-rose-500">*</span></label>
                    <input id="nisn" type="text" wire:model="nisn" inputmode="numeric" maxlength="10" placeholder="Angka, maksimal 10 digit"
                           class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('nisn') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="lg:col-span-2">
                    <label for="nama_lengkap" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input id="nama_lengkap" type="text" wire:model="nama_lengkap"
                           class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('nama_lengkap') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="jenis_kelamin" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Jenis Kelamin <span class="text-rose-500">*</span></label>
                    <select id="jenis_kelamin" wire:model="jenis_kelamin"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                    @error('jenis_kelamin') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tempat_lahir" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Tempat Lahir <span class="text-rose-500">*</span></label>
                    <input id="tempat_lahir" type="text" wire:model="tempat_lahir"
                           class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('tempat_lahir') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tanggal_lahir" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Tanggal Lahir <span class="text-rose-500">*</span></label>
                    <input id="tanggal_lahir" type="date" wire:model="tanggal_lahir"
                           class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('tanggal_lahir') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="nama_ayah" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Nama Ayah <span class="text-rose-500">*</span></label>
                    <input id="nama_ayah" type="text" wire:model="nama_ayah"
                           class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('nama_ayah') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="nama_ibu" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Nama Ibu <span class="text-rose-500">*</span></label>
                    <input id="nama_ibu" type="text" wire:model="nama_ibu"
                           class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('nama_ibu') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-ui.card>

        {{-- Sekolah asal --}}
        <x-ui.card>
            <div>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Sekolah Asal</h3>
                <p class="text-xs text-ink-500 dark:text-ink-400">Data sekolah asal sesuai surat pindah / Dapodik.</p>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label for="sekolah_asal" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Nama Sekolah Asal <span class="text-rose-500">*</span></label>
                    <input id="sekolah_asal" type="text" wire:model="sekolah_asal"
                           class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('sekolah_asal') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="npsn_sekolah_asal" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">NPSN Sekolah Asal <span class="text-rose-500">*</span></label>
                    <input id="npsn_sekolah_asal" type="text" wire:model="npsn_sekolah_asal" inputmode="numeric" maxlength="20"
                           class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('npsn_sekolah_asal') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-3">
                    <label for="alamat_sekolah_asal" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Alamat Sekolah Asal <span class="text-rose-500">*</span></label>
                    <textarea id="alamat_sekolah_asal" wire:model="alamat_sekolah_asal" rows="3"
                              class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                    @error('alamat_sekolah_asal') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-ui.card>

        {{-- Surat & penerimaan --}}
        <x-ui.card>
            <div>
                <h3 class="text-base font-bold text-ink-900 dark:text-white">Surat Rekomendasi &amp; Penerimaan</h3>
                <p class="text-xs text-ink-500 dark:text-ink-400">Nomor surat diisi manual. Surat rekomendasi dapat dicetak kapan saja dari halaman detail.</p>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label for="nomor_surat" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Nomor Surat <span class="text-rose-500">*</span></label>
                    <input id="nomor_surat" type="text" wire:model="nomor_surat" placeholder="Contoh: 400.3.5/034"
                           class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('nomor_surat') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tanggal_surat" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Tanggal Surat <span class="text-rose-500">*</span></label>
                    <input id="tanggal_surat" type="date" wire:model="tanggal_surat"
                           class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('tanggal_surat') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tahun_ajaran_id" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Diterima pada Tahun Pelajaran <span class="text-rose-500">*</span></label>
                    <select id="tahun_ajaran_id" wire:model="tahun_ajaran_id"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        <option value="">Pilih tahun pelajaran</option>
                        @foreach ($tahunAjaranOptions as $ta)
                            <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}@if ($ta->aktif) (Aktif)@endif</option>
                        @endforeach
                    </select>
                    @error('tahun_ajaran_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-3">
                    <label for="keterangan" class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Keterangan (opsional)</label>
                    <textarea id="keterangan" wire:model="keterangan" rows="2" placeholder="Catatan tambahan, mis. kendala sinkron Dapodik"
                              class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                    @error('keterangan') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-ui.card>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <a href="{{ $isEdit && $mutasi ? route('akademik.mutasi-masuk.show', ['mutasiMasuk' => $mutasi->uuid]) : route('akademik.mutasi-masuk') }}" wire:navigate
               class="rounded-siskedo-md border border-ink-200 bg-white px-4 py-2 text-sm font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800">
                Batal
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                    class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700 disabled:opacity-50">
                <span wire:loading.remove wire:target="simpan">Simpan</span>
                <span wire:loading wire:target="simpan">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
