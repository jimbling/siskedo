<div class="space-y-6">
    {{-- Header --}}
    <x-ui.page-header title="Identitas Sekolah"
        description="Pengaturan data persuratan dan tampilan resmi sekolah untuk kebutuhan legalitas dokumen.">
        <x-ui.badge color="brand">settings.manage</x-ui.badge>
    </x-ui.page-header>

    {{-- Form identitas --}}
    <x-ui.card class="p-6">
        <form wire:submit="simpan" class="space-y-6">
            {{-- Data utama --}}
            <div>
                <h3 class="text-sm font-semibold text-ink-900 dark:text-white">Data Satuan Pendidikan</h3>
                <div class="mt-3 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {{-- Nama Satuan Pendidikan --}}
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Nama Satuan Pendidikan <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="nama_satuan_pendidikan"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('nama_satuan_pendidikan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- NPSN --}}
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">NPSN <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="npsn"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('npsn') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Email --}}
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Email <span class="text-red-500">*</span></label>
                        <input type="email" wire:model="email"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- No Telp --}}
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">No. Telepon <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="no_telp"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('no_telp') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Alamat (jalan/detail) --}}
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Alamat (Jalan/Detail) <span class="text-red-500">*</span></label>
                        <textarea wire:model="alamat" rows="2"
                            class="block w-full resize-none rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                        @error('alamat') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Wilayah administratif --}}
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Dusun</label>
                        <input type="text" wire:model="dusun"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('dusun') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Kelurahan/Kalurahan</label>
                        <input type="text" wire:model="kelurahan"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('kelurahan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Kecamatan</label>
                        <input type="text" wire:model="kecamatan"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('kecamatan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Kabupaten/Kota</label>
                        <input type="text" wire:model="kabupaten"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('kabupaten') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Provinsi</label>
                        <input type="text" wire:model="provinsi"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('provinsi') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Kode Pos</label>
                        <input type="text" wire:model="kode_pos" inputmode="numeric" maxlength="5"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('kode_pos') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Kepala Sekolah --}}
            <div>
                <h3 class="text-sm font-semibold text-ink-900 dark:text-white">Kepala Sekolah</h3>
                <div class="mt-3 grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Nama Kepala Sekolah <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="nama_kepala_sekolah"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('nama_kepala_sekolah') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">NIP Kepala Sekolah <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="nip_kepala_sekolah"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('nip_kepala_sekolah') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Pangkat/Gol. Ru</label>
                        <input type="text" wire:model="pangkat_golongan_kepala_sekolah" placeholder="Contoh: Penata Muda Tk.1 / IIIb"
                            class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        @error('pangkat_golongan_kepala_sekolah') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Upload Gambar --}}
            <div>
                <h3 class="text-sm font-semibold text-ink-900 dark:text-white">Berkas Identitas Visual</h3>
                <div class="mt-3 grid gap-4 md:grid-cols-3">
                    {{-- KOP --}}
                    <div class="rounded-siskedo-md border border-ink-100 p-4 dark:border-ink-800">
                        <label class="mb-2 block text-sm font-medium text-ink-600 dark:text-ink-300">KOP Surat (.png)</label>
                        @if ($school->kopExists())
                            <img src="{{ route('school-identity.kop') }}" alt="KOP sekolah"
                                class="mb-3 max-h-24 w-auto rounded border border-ink-200 bg-white object-contain dark:border-ink-700" />
                        @else
                            <p class="mb-3 text-xs text-ink-500 dark:text-ink-400">Belum ada KOP.</p>
                        @endif
                        <input type="file" wire:model="uploadKop" accept=".png"
                            class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-ink-300 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
                        <p class="mt-1 text-xs text-ink-400 dark:text-ink-500">PNG, maks 2 MB.</p>
                        @error('uploadKop') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        <div wire:loading wire:target="uploadKop" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
                    </div>

                    {{-- Logo --}}
                    <div class="rounded-siskedo-md border border-ink-100 p-4 dark:border-ink-800">
                        <label class="mb-2 block text-sm font-medium text-ink-600 dark:text-ink-300">Logo Sekolah (.png)</label>
                        @if ($school->logoExists())
                            <img src="{{ route('school-identity.logo') }}" alt="Logo sekolah"
                                class="mb-3 h-20 w-20 rounded border border-ink-200 bg-white object-contain dark:border-ink-700" />
                        @else
                            <p class="mb-3 text-xs text-ink-500 dark:text-ink-400">Belum ada logo.</p>
                        @endif
                        <input type="file" wire:model="uploadLogo" accept=".png"
                            class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-ink-300 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
                        <p class="mt-1 text-xs text-ink-400 dark:text-ink-500">PNG, maks 2 MB.</p>
                        @error('uploadLogo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        <div wire:loading wire:target="uploadLogo" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
                    </div>

                    {{-- Favicon --}}
                    <div class="rounded-siskedo-md border border-ink-100 p-4 dark:border-ink-800">
                        <label class="mb-2 block text-sm font-medium text-ink-600 dark:text-ink-300">Favicon (.ico)</label>
                        @if ($school->faviconExists())
                            <img src="{{ route('school-identity.favicon') }}" alt="Favicon sekolah"
                                class="mb-3 h-10 w-10 rounded border border-ink-200 bg-white object-contain dark:border-ink-700" />
                        @else
                            <p class="mb-3 text-xs text-ink-500 dark:text-ink-400">Favicon default dipakai.</p>
                        @endif
                        <input type="file" wire:model="uploadFavicon" accept=".ico"
                            class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-ink-300 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
                        <p class="mt-1 text-xs text-ink-400 dark:text-ink-500">ICO, maks 2 MB. Berlaku di semua halaman.</p>
                        @error('uploadFavicon') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        <div wire:loading wire:target="uploadFavicon" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
                    </div>
                </div>
            </div>

            {{-- Aksi --}}
            <div class="flex items-center justify-end gap-2 border-t border-ink-100 pt-4 dark:border-ink-800">
                <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                    class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700 disabled:opacity-50">
                    <span wire:loading.remove wire:target="simpan">Simpan Perubahan</span>
                    <span wire:loading wire:target="simpan">Menyimpan...</span>
                </button>
            </div>
        </form>
    </x-ui.card>
</div>