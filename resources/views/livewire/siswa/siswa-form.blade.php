<div class="space-y-6">

    <x-ui.page-header :title="$siswa?->nama_lengkap ?? 'Tambah Siswa'"
                       :description="$isEdit ? 'Ubah data siswa' : 'Masukkan data siswa baru'">
    </x-ui.page-header>

    {{-- Ringkasan error validasi --}}
    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 dark:border-rose-900/50 dark:bg-rose-950/30">
            <div class="flex items-start gap-3">
                <div class="mt-0.5 shrink-0 text-rose-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-rose-800 dark:text-rose-200">Periksa kembali isian form</p>
                    <p class="mt-1 text-xs text-rose-700 dark:text-rose-300">Ada beberapa data yang belum valid. Silakan perbaiki field yang ditandai merah di bawah ini.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-rose-700 dark:text-rose-300">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form wire:submit.prevent="save">
        <!-- ========================= SEKSI 1: DATA PRIBADI ========================= -->
        <x-ui.card>
            <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Data Pribadi</label>

            <div class="grid gap-4 sm:grid-cols-2">

                <!-- Kolom kiri -->
                <!-- Nama Lengkap -->
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Nama Lengkap</label>
                    <input wire:model="form.nama_lengkap" type="text"
                           class="w-full rounded-siskedo-md border bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none {{ $errors->has('form.nama_lengkap') ? 'border-red-500' : '' }}"
                           placeholder="Contoh: Ahmad Dimas"
                           aria-required="true" />
                    @error('form.nama_lengkap') <p class="mt-1 text-xs text-rose-600 capitalize">{{ $message }}</p> @enderror
                </div>

                <!-- Jenis Kelamin -->
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Jenis Kelamin</label>
                    <select wire:model="form.jenis_kelamin"
                            class="w-full rounded-siskedo-md border bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none {{ $errors->has('form.jenis_kelamin') ? 'border-red-500' : '' }}">
                        <option value="">-- Pilih --</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                    @error('form.jenis_kelamin') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <!-- NISN -->
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">NISN</label>
                    <input wire:model="form.nisn" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none"
                           placeholder="10 digit (opsional)" />
                    @error('form.nisn') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <!-- NIPD -->
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">NIPD</label>
                    <input wire:model="form.nipd" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none"
                           placeholder="20 digit (opsional)" />
                    @error('form.nipd') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <!-- NIK -->
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">NIK</label>
                    <input wire:model="form.nik" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none"
                           placeholder="16 digit (opsional, terenkripsi)" />
                    @error('form.nik') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <!-- No. KK -->
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">No. KK</label>
                    <input wire:model="form.no_kk" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none"
                           placeholder="16 digit (opsional, terenkripsi)" />
                    @error('form.no_kk') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <!-- Tempat Lahir -->
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Tempat Lahir</label>
                    <input wire:model="form.tempat_lahir" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none"
                           placeholder="Kota/Kabupaten" />
                    @error('form.tempat_lahir') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <!-- Tanggal Lahir -->
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Tanggal Lahir</label>
                    <input type="date" wire:model="form.tanggal_lahir"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
                    @error('form.tanggal_lahir') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Format: YYYY-MM-DD, harus sebelum hari ini</p>
                </div>

                <!-- No. Registrasi Akta Lahir -->
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">No. Registrasi Akta Lahir</label>
                    <input wire:model="form.no_registrasi_akta_lahir" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none"
                           placeholder="Nomor registrasi akta lahir" />
                    @error('form.no_registrasi_akta_lahir') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Agama</label>
                    <select wire:model="form.agama_id"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none">
                        <option value="">-- Pilih Agama --</option>
                        @foreach ($agamas as $agama)
                            <option value="{{ $agama->id }}">{{ $agama->label }}</option>
                        @endforeach
                    </select>
                    @error('form.agama_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Kewarganegaraan</label>
                    <select wire:model="form.kewarganegaraan"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none">
                        <option value="">-- Pilih --</option>
                        <option value="WNI">WNI</option>
                        <option value="WNA">WNA</option>
                    </select>
                    @error('form.kewarganegaraan') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Nama Negara</label>
                    <input wire:model="form.nama_negara" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"
                           placeholder="Contoh: Malaysia (untuk WNA)" />
                </div>

            </div>
    </x-ui.card>

    <!-- ========================= SEKSI 2: ALAMAT & KONTAK ========================= -->
    <x-ui.card>
        <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Alamat & Kontak</label>
        <div class="grid gap-4 sm:grid-cols-2">

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Alamat Jalan</label>
                <textarea wire:model="form.alamat_jalan" rows="2"
                      class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none"
                      aria-required="true"></textarea>
                @error('form.alamat_jalan') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">RT / RW</label>
                <div class="grid grid-cols-2 gap-2">
                    <input wire:model="form.rt" type="text"
                           placeholder="RT" class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
                    <input wire:model="form.rw" type="text"
                           placeholder="RW" class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Dusun / Kelurahan</label>
                <div class="grid grid-cols-2 gap-2">
                    <input wire:model="form.nama_dusun" type="text"
                           placeholder="Nama Dusun" class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
                    <input wire:model="form.kelurahan" type="text"
                           placeholder="Kelurahan/Desa" class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Kecamatan</label>
                <input wire:model="form.kecamatan" type="text"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none"
                       placeholder="Contoh: Kec. Pengasih" />
                @error('form.kecamatan') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Kode Pos</label>
                <input wire:model="form.kode_pos" type="text"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus-border-brand-600 focus:outline-none"
                       placeholder="5 digit" />
                @error('form.kode_pos') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Lintang</label>
                <input type="number" wire:model="form.lintang"
                       min="-90" max="90" step="0.000001"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Desimal, negatif untuk barat</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Bujur</label>
                <input type="number" wire:model="form.bujur"
                       min="-180" max="180" step="0.000001"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Desimal, negatif untuk selatan</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Telepon Rumah</label>
                <input wire:model="form.telepon_rumah" type="text"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus-border-brand-600 focus:outline-none" />
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">No. HP</label>
                <input wire:model="form.no_hp" type="text"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus-border-brand-600 focus:outline-none" />
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Email</label>
                <input wire:model="form.email" type="text"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none"
                       placeholder="contoh: siswa@sekolah.sidik" />
                @error('form.email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

        </div>
    </x-ui.card>

    <!-- ========================= SEKSI 3: TEMPAT TINGGIL & TRANSPORTASI ========================= -->
    <x-ui.card>
        <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Tempat Tinggal & Transportasi</label>
        <div class="grid gap-4 sm:grid-cols-2">

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Tempat Tinggal</label>
                <select wire:model="form.tempat_tinggal_id"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none">
                    <option value="">-- Pilih --</option>
                    @foreach ($tempatTinggalOptions as $tt)
                        <option value="{{ $tt->id }}">{{ $tt->label }}</option>
                    @endforeach
                </select>
                @error('form.tempat_tinggal_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Moda Transportasi</label>
                <select wire:model="form.moda_transportasi_id"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none">
                    <option value="">-- Pilih --</option>
                    @foreach ($modaTransportasiOptions as $mt)
                        <option value="{{ $mt->id }}">{{ $mt->label }}</option>
                    @endforeach
                </select>
                @error('form.moda_transportasi_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Jarak Rumah ke Sekolah (km)</label>
                <input wire:model="form.jarak_rumah_ke_sekolah" type="number"
                       min="0" step="0.1"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Waktu Tempuh (jam)</label>
                    <input wire:model="form.waktu_tempuh_jam" type="number"
                           min="0" step="1"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Waktu Tempuh (menit)</label>
                    <input wire:model="form.waktu_tempuh_menit" type="number"
                           min="0" step="1"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Jumlah Saudara Kandung</label>
                <input wire:model="form.jumlah_saudara_kandung" type="number"
                       min="0"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus:border-brand-600 focus:outline-none" />
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Anak ke Berapa</label>
                <input wire:model="form.anak_ke_berapa" type="number"
                       min="1"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus-border-brand-600 focus:outline-none" />
            </div>

        </div>
    </x-ui.card>

    <!-- ========================= SEKSI 4: RIWAYAT & KESEJAHTERAAAN ========================= -->
    <x-ui.card>
        <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Riwayat & Kesejahteraan</label>
        <div class="grid gap-4 sm:grid-cols-2">

            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Jenis Pendaftaran</label>
                <select wire:model="form.jenis_pendaftaran"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="baru">Baru</option>
                    <option value="pindah">Pindah</option>
                    <option value="kembali">Kembali bersekolah</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Tahun Masuk</label>
                <input wire:model="form.tahun_masuk" type="number"
                       min="2000" max="2100"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Tanggal Masuk</label>
                <input type="date" wire:model="form.tanggal_masuk"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Sekolah Asal</label>
                <input wire:model="form.sekolah_asal" type="text"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"
                       placeholder="Nama sekolah asal" />
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">No. Seri Ijazah</label>
                <input wire:model="form.no_seri_ijazah" type="text"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"
                       placeholder="Nomor seri ijazah" />
            </div>

            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Status</label>
                <select wire:model="form.status"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="aktif">Aktif</option>
                    <option value="lulus">Lulus</option>
                    <option value="pindah">Pindah</option>
                    <option value="keluar">Keluar</option>
                </select>
                @error('form.status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Catatan</label>
                <textarea wire:model="form.catatan" rows="3"
                      class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
            </div>

            <div class="sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Penerima KIP?</label>
                    <input type="checkbox" wire:model="form.penerima_kip"
                           class="h-4 w-4 rounded-siskedo-sm accent-brand-600" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Nomor KIP</label>
                    <input wire:model="form.nomor_kip" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                </div>
            </div>

            <div class="sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Penerima KPS?</label>
                    <input type="checkbox" wire:model="form.penerima_kps"
                           class="h-4 w-4 rounded-siskedo-sm accent-brand-600" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">No. KPS</label>
                    <input wire:model="form.no_kps" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                </div>
            </div>

            <div class="sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Nomor KKS</label>
                    <input wire:model="form.nomor_kks" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Layak PIP?</label>
                    <input type="checkbox" wire:model="form.layak_pip"
                           class="h-4 w-4 rounded-siskedo-sm accent-brand-600" />
                </div>
            </div>

            <div class="sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Alasan Layak PIP</label>
                    <select wire:model="form.alasan_layak_pip_id"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        <option value="">-- Pilih --</option>
                        @foreach ($alasanLayakPipOptions as $alasan)
                            <option value="{{ $alasan->id }}">{{ $alasan->label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Alasan Menolak PIP</label>
                    <input wire:model="form.alasan_menolak_pip" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Kebutuhan Khusus</label>
                <select wire:model="kebutuhanKhususId"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 focus-border-brand-600 focus:outline-none">
                    <option value="">-- Pilih --</option>
                    @foreach ($kebutuhanKhususOptions as $kk) 
                        <option value="{{ $kk->id }}">{{ $kk->label }}</option>
                    @endforeach
                </select>
                @error('kebutuhanKhususId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

        </div>
    </x-ui.card>

    <!-- ========================= SEKSI 5: DATA AYAH/IBu/WALI ========================= -->
    <x-ui.card>
        <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-4">Data Ayah / Ibu / Wali</label>

        <div class="grid gap-6 lg:grid-cols-3">
            @foreach ($orangTuaWali as $index => $ortu)
                @php
                    $label = match ($ortu['hubungan']) {
                        'ayah' => 'Ayah',
                        'ibu' => 'Ibu',
                        'wali' => 'Wali',
                        default => ucfirst($ortu['hubungan']),
                    };
                @endphp

                <div class="rounded-siskedo-lg border border-ink-200 bg-ink-50/60 p-4 dark:border-ink-800 dark:bg-ink-950/40">
                    <div class="mb-4 flex items-center gap-2">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 text-xs font-semibold text-brand-700 dark:bg-brand-900/40 dark:text-brand-300">{{ $index + 1 }}</span>
                        <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $label }}</h3>
                    </div>

                    <input type="hidden" wire:model="orangTuaWali.{{ $index }}.hubungan" value="{{ $ortu['hubungan'] }}" />

                    <div class="space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Nama</label>
                            <input wire:model="orangTuaWali.{{ $index }}.nama" type="text"
                                   placeholder="Nama {{ strtolower($label) }}"
                                   class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                            @error("orangTuaWali.{$index}.nama") <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">NIK</label>
                            <input wire:model="orangTuaWali.{{ $index }}.nik" type="text"
                                   placeholder="16 digit (opsional)"
                                   class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                            @error("orangTuaWali.{$index}.nik") <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Lahir</label>
                            <input type="number" wire:model="orangTuaWali.{{ $index }}.tahun_lahir"
                                   min="1900" max="{{ date('Y') }}" placeholder="Contoh: 1980"
                                   class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                            @error("orangTuaWali.{$index}.tahun_lahir") <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Pendidikan</label>
                            <select wire:model="orangTuaWali.{{ $index }}.pendidikan_id"
                                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="">-- Pilih pendidikan --</option>
                                @foreach ($pendidikanOptions as $pd)
                                    <option value="{{ $pd->id }}">{{ $pd->label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Pekerjaan</label>
                            <select wire:model="orangTuaWali.{{ $index }}.pekerjaan_id"
                                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="">-- Pilih pekerjaan --</option>
                                @foreach ($pekerjaanOptions as $pk)
                                    <option value="{{ $pk->id }}">{{ $pk->label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Penghasilan</label>
                            <select wire:model="orangTuaWali.{{ $index }}.penghasilan_id"
                                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="">-- Pilih penghasilan --</option>
                                @foreach ($penghasilanRangkaianOptions as $pn)
                                    <option value="{{ $pn->id }}">{{ $pn->label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <input type="checkbox" id="ortu-hidup-{{ $index }}" wire:model="orangTuaWali.{{ $index }}.masih_hidup"
                                   class="h-4 w-4 rounded-siskedo-sm accent-brand-600" />
                            <label for="ortu-hidup-{{ $index }}" class="text-xs text-ink-600 dark:text-ink-300">Masih hidup</label>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Keterangan</label>
                            <input wire:model="orangTuaWali.{{ $index }}.keterangan" type="text"
                                   placeholder="Catatan tambahan (opsional)"
                                   class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    <!-- ========================= SEKSI 6: PENDAFTARAN & BANTUAN ========================= -->
    <x-ui.card>
        <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Pendaftaran & Bantuan</label>
        <div class="grid gap-4 sm:grid-cols-2">

            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Jenis Pendaftaran</label>
                <select wire:model="form.jenis_pendaftaran"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="baru">Baru</option>
                    <option value="pindah">Pindah</option>
                    <option value="kembali">Kembali bersekolah</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Tahun Masuk</label>
                <input wire:model="form.tahun_masuk" type="number"
                       min="2000" max="2100"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Tanggal Masuk</label>
                <input type="date" wire:model="form.tanggal_masuk"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Sekolah Asal</label>
                <input wire:model="form.sekolah_asal" type="text"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"
                       placeholder="Nama sekolah asal" />
            </div>

            <div>
                <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">No. Seri Ijazah</label>
                <input wire:model="form.no_seri_ijazah" type="text"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"
                       placeholder="Nomor seri ijazah" />
            </div>

            <div class="sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Penerima KIP</label>
                    <input type="checkbox" wire:model="form.penerima_kip"
                           class="h-4 w-4 rounded-siskedo-sm accent-brand-600" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Nomor KIP</label>
                    <input wire:model="form.nomor_kip" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                </div>
            </div>

            <div class="sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Penerima KPS</label>
                    <input type="checkbox" wire:model="form.penerima_kps"
                           class="h-4 w-4 rounded-siskedo-sm accent-brand-600" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">No. KPS</label>
                    <input wire:model="form.no_kps" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                </div>
            </div>

            <div class="sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Nomor KKS</label>
                    <input wire:model="form.nomor_kks" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Layak PIP</label>
                    <input type="checkbox" wire:model="form.layak_pip"
                           class="h-4 w-4 rounded-siskedo-sm accent-brand-600" />
                </div>
            </div>

            <div class="sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Alasan Layak PIP</label>
                    <select wire:model="form.alasan_layak_pip_id"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        <option value="">-- Pilih --</option>
                        @foreach ($alasanLayakPipOptions as $alasan)
                            <option value="{{ $alasan->id }}">{{ $alasan->label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-1">Alasan Menolak PIP</label>
                    <input wire:model="form.alasan_menolak_pip" type="text"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                </div>
            </div>

        </div>
    </x-ui.card>

    <!-- Error summary -->
    @if ($errors->any())
        <div class="rounded-siskedo-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
            <p class="font-semibold">Periksa kembali isian form:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <hr class="my-6 border-ink-200 dark:border-ink-700">

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <button type="button" wire:click="cancel" wire:loading.attr="disabled"
                class="rounded-siskedo-md border border-ink-200 px-4 py-2.5 text-sm font-medium text-ink-600 transition-colors hover:bg-ink-50 disabled:cursor-not-allowed disabled:opacity-60 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
            Batal
        </button>

        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="inline-flex items-center justify-center gap-2 rounded-siskedo-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-70">
            <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span wire:loading.remove wire:target="save">{{ $isEdit ? 'Perbarui Data' : 'Simpan Data' }}</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </div>
</form>
</div>