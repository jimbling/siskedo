<div class="space-y-6">

    <x-ui.page-header
        title="Import Data Siswa"
        description="Impor data peserta didik dari file Excel (hasil unduh Dapodik). Referensi (agama, pendidikan, pekerjaan, dll.) dicocokkan otomatis berdasarkan kode/label."
    />

    {{-- Upload --}}
    <x-ui.card>
        <div class="flex flex-col gap-1 border-b border-ink-100 pb-4 dark:border-ink-800">
            <h2 class="text-base font-semibold text-ink-900 dark:text-white">Upload File Excel</h2>
            <p class="text-sm text-ink-500 dark:text-ink-400">
                Gunakan template SISKEDO atau salin-tempel data dari hasil unduh Dapodik. Baris pertama harus header kolom.
            </p>
        </div>

        <form wire:submit="import" class="mt-4 space-y-4">
            <div class="max-w-xl">
                <label for="import-file" class="mb-1.5 block text-sm font-medium text-ink-700 dark:text-ink-200">
                    File Excel <span class="font-normal text-ink-400">(.xlsx / .xls / .csv, maks. 10 MB)</span>
                </label>
                <input
                    id="import-file"
                    type="file"
                    wire:model="file"
                    accept=".xlsx,.xls,.csv"
                    class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-700 file:mr-3 file:rounded-siskedo-sm file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:file:bg-brand-900/30 dark:file:text-brand-300"
                />
                @error('file')
                    <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror

                <div wire:loading wire:target="file" class="mt-2 text-xs text-ink-500 dark:text-ink-400">
                    Mengunggah file...
                </div>
            </div>

            <div class="rounded-siskedo-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-800/50 dark:bg-amber-900/20 dark:text-amber-200">
                <p class="font-semibold">Catatan</p>
                <ul class="mt-1 list-disc space-y-1 pl-5 text-xs sm:text-sm">
                    <li>Kolom wajib: <span class="font-medium">nama_lengkap, nik, nisn, tempat_lahir, tanggal_lahir, agama, alamat, status</span>.</li>
                    <li>Referensi boleh pakai nama/label seperti di Dapodik (contoh: Agama "Islam") — sistem mencocokkan otomatis.</li>
                    <li>Baris tidak valid / referensi tidak ditemukan / NIK-NISN duplikat akan <span class="font-medium">dilewati</span> dan dicatat di log.</li>
                </ul>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="import,file"
                    class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="import">Proses Import</span>
                    <span wire:loading wire:target="import">Memproses...</span>
                </button>

                @if ($file)
                    <span class="text-xs text-ink-500 dark:text-ink-400">File dipilih: {{ $file->getClientOriginalName() }}</span>
                @endif
            </div>
        </form>
    </x-ui.card>

    {{-- Template --}}
    <x-ui.card>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">Template Excel</h2>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">
                    Unduh template, lalu isi / copas data dari Dapodik sesuai kolom yang tersedia.
                </p>
            </div>
            <a
                href="{{ route('siswa.import.template') }}"
                class="inline-flex items-center justify-center gap-2 rounded-siskedo-md border border-brand-200 bg-brand-50 px-4 py-2 text-sm font-medium text-brand-700 transition hover:bg-brand-100 dark:border-brand-800 dark:bg-brand-900/20 dark:text-brand-300 dark:hover:bg-brand-900/40"
            >
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Unduh Template
            </a>
        </div>

        <div class="mt-4 rounded-siskedo-md bg-ink-50 p-3 dark:bg-ink-800/40">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">Kolom header yang didukung</p>
            <p class="mt-2 text-xs leading-relaxed text-ink-600 dark:text-ink-300">
                nama_lengkap, nik, nisn, nipd, jenis_kelamin, tempat_lahir, tanggal_lahir, agama, kewarganegaraan, anak_ke, jumlah_saudara, no_kk, alamat, rt, rw, dusun, kelurahan, kecamatan, kode_pos, no_telepon, email, nama_ayah, nama_ibu, nama_wali, pekerjaan_ayah, pekerjaan_ibu, pendidikan_ayah, pendidikan_ibu, penghasilan_ortu, asal_sekolah, status, tanggal_masuk
            </p>
        </div>
    </x-ui.card>

    {{-- Hasil Import --}}
    <x-ui.card>
        <div class="flex flex-col gap-3 border-b border-ink-100 pb-4 dark:border-ink-800 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">Hasil Import</h2>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Ringkasan proses import terakhir.</p>
            </div>

            @if (!empty($errorLogFilename))
                <a
                    href="{{ route('siswa.import.download-log', $errorLogFilename) }}"
                    class="siskedo-link text-brand-600 dark:text-brand-300 text-sm font-medium"
                    download>
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16c1.1 0 2 .9 2 2v10c0 1.1-.9 2-2 2H6c-1.1 0-2-.9-2-2V9c0-1.1.9-2 2-2zm-1 4h2m0 0h2m0 0h2m0 0h2m0 0h2m0 0h2m0 0h2m0 0h2m0 0h2M4 7c1.1 0 2 .9 2 2v10c0 1.1-.9 2-2 2H6c-1.1 0-2-.9-2-2V9c0-1.1.9-2 2-2zm5.5 5.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7zM8.5 4a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5zm7 0a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z"/></svg>
                    Unduh Log Error (CSV)
                </a>
            @endif
        </div>

        @if (empty($importResult))
            <div class="pt-4">
                <x-ui.empty-state
                    title="Belum ada proses import"
                    description="Unggah file Excel lalu klik Proses Import untuk melihat ringkasan hasil di sini."
                    icon="inbox"
                />
            </div>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-siskedo-md border border-ink-100 bg-ink-50 p-4 dark:border-ink-800 dark:bg-ink-800/40">
                    <p class="text-xs font-medium uppercase tracking-wide text-ink-500 dark:text-ink-400">Total Baris</p>
                    <p class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $importResult['totalRows'] ?? 0 }}</p>
                </div>
                <div class="rounded-siskedo-md border border-brand-100 bg-brand-50 p-4 dark:border-brand-900/40 dark:bg-brand-900/20">
                    <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">Berhasil</p>
                    <p class="mt-1 text-2xl font-bold text-brand-700 dark:text-brand-300">{{ $importResult['success'] ?? 0 }}</p>
                </div>
                <div class="rounded-siskedo-md border border-amber-100 bg-amber-50 p-4 dark:border-amber-900/40 dark:bg-amber-900/20">
                    <p class="text-xs font-medium uppercase tracking-wide text-amber-700 dark:text-amber-300">Dilewati / Gagal</p>
                    <p class="mt-1 text-2xl font-bold text-amber-700 dark:text-amber-300">{{ $importResult['errors'] ?? 0 }}</p>
                </div>
                <div class="rounded-siskedo-md border border-ink-100 bg-white p-4 dark:border-ink-800 dark:bg-ink-900">
                    <p class="text-xs font-medium uppercase tracking-wide text-ink-500 dark:text-ink-400">Baris Kosong</p>
                    <p class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $importResult['skippedEmpty'] ?? 0 }}</p>
                </div>
            </div>

            @if (($importResult['mutasiMasukCocok'] ?? 0) > 0)
                <div class="mt-4 rounded-siskedo-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800/50 dark:bg-emerald-900/20 dark:text-emerald-200">
                    <p class="font-semibold">{{ $importResult['mutasiMasukCocok'] }} mutasi masuk berhasil dicocokkan berdasarkan NISN.</p>
                    <p class="mt-1 text-xs sm:text-sm">Siswa terkait otomatis ditandai sebagai <strong>Siswa Pindahan</strong>. Surat pindah Dapodik tetap dapat diunggah menyusul dari menu Mutasi Masuk.</p>
                </div>
            @endif

            @if (($importResult['errors'] ?? 0) > 0)
                <div class="mt-4 rounded-siskedo-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-800/50 dark:bg-amber-900/20 dark:text-amber-200">
                    <p class="font-semibold">Ada baris yang dilewati.</p>
                    <p class="mt-1 text-xs sm:text-sm">Penyebab umum: referensi tidak ditemukan, NIK/NISN sudah terdaftar, atau kolom wajib kosong. Unduh log error (CSV) untuk detail per baris, lalu perbaiki dan impor ulang.</p>
                </div>
            @endif

            @if (($importResult['success'] ?? 0) > 0)
                <div class="mt-4">
                    <a href="{{ route('siswa.index') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-medium text-brand-700 hover:text-brand-800 dark:text-brand-300 dark:hover:text-brand-200">
                        Lihat Daftar Siswa
                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </a>
                </div>
            @endif
        @endif
    </x-ui.card>

</div>
