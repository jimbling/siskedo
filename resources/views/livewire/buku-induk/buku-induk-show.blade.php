<div class="space-y-6">
<x-ui.page-header title="Buku Induk" description="Profil lengkap {{ $siswa->nama_lengkap }}">

    {{-- Header profil --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        {{-- Foto profil placeholder --}}
        <div class="col-span-2 md:col-span-1">
            <div class="rounded-siskedo-md bg-ink-100 p-4 dark:bg-ink-900 text-center">
                @if($siswa->foto_path)
                    <img src="{{ route('siswa.foto', $siswa) }}"
                         alt="{{ $siswa->nama_lengkap }} profil"
                         class="h-32 w-32 rounded-full mx-auto my-2 object-cover">
                @else
                    <div class="h-32 w-32 rounded-full mx-auto my-2 border-4 border-ink-300 bg-ink-200 dark:border-ink-700 dark:bg-ink-800 flex items-center justify-center text-xs text-ink-500">
                        <svg class="h-6 w-6 text-ink-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                @endif
            </div>
        </div>

        {{-- Info inti --}}
        <div>
            <div class="text-sm text-ink-600 dark:text-ink-300">NISN</div>
            <div class="font-medium">{{ $siswa->nisn ?: '—' }}</div>
            <div class="text-sm text-ink-600 dark:text-ink-300">NIPD</div>
            <div class="font-medium">{{ $siswa->nipd ?: '—' }}</div>
            @can('siswa.view.niik')
                <div class="text-sm text-ink-600 dark:text-ink-300">NIK (termasker)</div>
                <div class="font-medium text-ink-400">{{ $siswa->nikMasked() }}</div>
            @endcan
        </div>
    </div>

    {{-- Breadcrumbs/navigasi --}}
    <nav class="mt-4 flex gap-2 text-sm text-ink-500 dark:text-ink-400">
        <a href="{{ route('buku-induk.index') }}" class="underline">Buku Induk</a>
        <span>/</span>
        <a href="#" class="underline">{{ $siswa->nama_lengkap }}</a>
    </nav>
</x-ui.page-header>

<!-- ========================= PERINGATAN KELENGKAPAN DOKUMEN ========================= -->
@if(!$aktaTerisi || !$kkTerisi)
<x-ui.card>
    <div class="flex gap-3 items-start">
        <svg class="h-5 w-5 text-amber-500 shrink-0 mt-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
        </svg>
        <div>
            <p class="text-sm font-semibold text-ink-800 dark:text-ink-100">⚠️ Dokumen Wajib Belum Lengkap</p>
            <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                Mohon lengkapi dokumen wajib berikut:
                @if(!$aktaTerisi)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300 text-xs font-medium">
                        <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        Akta Kelahiran
                    </span>
                @endif
                @if(!$kkTerisi)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300 text-xs font-medium">
                        <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        Kartu Keluarga
                    </span>
                @endif
            </p>
        </div>
    </div>
</x-ui.card>
@endif

<!-- ========================= SEKSI 1: IDENTITAS PRIBADI ========================= -->
<x-ui.card>
    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Identitas Pribadi</label>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Nama Lengkap</div>
            <div class="font-medium">{{ $siswa->nama_lengkap }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Nama Panggilan</div>
            <div class="font-medium">{{ $siswa->nama_panggilan }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Jenis Kelamin</div>
            <div class="font-medium text-ink-600 dark:text-ink-300">{{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Tempat Lahir</div>
            <div class="font-medium">{{ $siswa->tempat_lahir }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Tanggal Lahir</div>
            <div class="font-medium">{{ \Carbon\Carbon::parse($siswa->tanggal_lahir)->format('d F Y') }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Agama</div>
            <div class="font-medium">{{ $agama?->label ?? '—' }}</div>
        </div>
    </div>
</x-ui.card>

<!-- ========================= SEKSI 2: ALAMAT & KONTak ========================= -->
<x-ui.card>
    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Alamat & Kontak</label>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Alamat Jalan</div>
            <div class="font-medium">{{ $siswa->alamat_jalan }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">RT/RW</div>
            <div class="font-medium">{{ $siswa->rt }}/{{ $siswa->rw }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Dusun/Kelurahan</div>
            <div class="font-medium">{{ $siswa->nama_dusun }} / {{ $siswa->kelurahan }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Kecamatan</div>
            <div class="font-medium">{{ $siswa->kecamatan }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Kode Pos</div>
            <div class="font-medium">{{ $siswa->kode_pos }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Telepon Rumah</div>
            <div class="font-medium">{{ $siswa->telepon_rumah ?: '—' }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">No HP</div>
            <div class="font-medium">{{ $siswa->no_hp ?: '—' }}</div>
        </div>
        <div>
            <div class="text-xs text-ink-500 dark:text-ink-400">Email</div>
            <div class="font-medium">{{ $siswa->email ?: '—' }}</div>
        </div>
    </div>
</x-ui.card>

<!-- ========================= SEKSI 3: ORANG TUA/WALI ========================= -->
<x-ui.card>
    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Data Ayah/Ibu/Wali</label>

    @if($ortuWali->isNotEmpty())
        <div class="space-y-2">
            @foreach($ortuWali as $ortu)
                <div class="p-3 rounded-siskedo-md bg-ink-50 dark:bg-ink-800">
                    <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ ucfirst($ortu->hubungan) }}</div>
                    <div class="text-xs text-ink-500 dark:text-ink-400">Nama: {{ $ortu->nama }}</div>
                    {{-- NIK termasker --}}
                    <div class="text-xs text-ink-500 dark:text-ink-400">NIK: {{ $ortu->nikMasked() ?: '—' }}</div>
                    <div class="text-xs text-ink-500 dark:text-ink-400">Tahun Lahir: {{ $ortu->tahun_lahir }}</div>
                    <div class="text-xs text-ink-500 dark:text-ink-400">Pendidikan: {{ $ortu->pendidikan?->label ?? '—' }}</div>
                    <div class="text-xs text-ink-500 dark:text-ink-400">Pekerjaan: {{ $ortu->pekerjaan?->label ?? '—' }}</div>
                    <div class="text-xs text-ink-500 dark:text-ink-400">Penghasilan: {{ $ortu->penghasilan?->label ?? '—' }}</div>
                    <div class="text-xs text-ink-500 dark:text-ink-400">Masih Hidup: {{ $ortu->masih_hidup ? 'Ya' : 'Tidak' }}</div>
                    @if($ortu->keterangan)
                        <div class="text-xs text-ink-500 dark:text-ink-400 mt-1">Keterangan: {{ $ortu->keterangan }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="py-8 text-center text-sm text-ink-500">Belum ada data ayah/ibu/wali.</div>
    @endif
</x-ui.card>

<!-- ========================= SEKSI 4: RIWAYAT ROMBEL ========================= -->
<x-ui.card>
    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Riwayat Rombel</label>

    <div class="text-sm text-ink-500 dark:text-ink-400">
        <p>Modul Rombel sedang dalam pengembangan. Riwayat rombel akan muncul di sini setelah tabel master rombel dibuat.</p>
        <p class="mt-2">Saat ini, data rombel masih disimpan di modul terpisah.</p>
    </div>
</x-ui.card>

<!-- ========================= SEKSI 5: RIWAYAT KEAKTIFAN ========================= -->
<x-ui.card>
    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Riwayat Keaktifan</label>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="p-3 rounded-siskedo-md bg-ink-50 dark:bg-ink-800">
            <div class="text-sm font-medium text-ink-800 dark:text-ink-100">Tanggal Masuk</div>
            <div class="font-medium">{{ \Carbon\Carbon::parse($siswa->tanggal_masuk)->format('d F Y') }}</div>
        </div>
        <div class="p-3 rounded-siskedo-md bg-ink-50 dark:bg-ink-800">
            <div class="text-sm font-medium text-ink-800 dark:text-ink-100">Jenis Pendaftaran</div>
            <div class="font-medium">{{ $siswa->jenis_pendaftaran ?: '—' }}</div>
        </div>
        <div class="p-3 rounded-siskedo-md bg-ink-50 dark:bg-ink-800">
            <div class="text-sm font-medium text-ink-800 dark:text-ink-100">Sekolah Asal</div>
            <div class="font-medium">{{ $siswa->sekolah_asal ?: '—' }}</div>
        </div>
    </div>
</x-ui.card>

<!-- ========================= SEKSI 6: KESEHATAN / PRESTASI / BEASISWAH ========================= -->
<x-ui.card class="grid grid-cols-1 md:grid-cols-2 gap-4">
    {{-- Kesehatan/Periodik --}}
    <div>
        <label class="block text-xs text-ink-500 dark:text-ink-400 mb-1">Periodik Terakhir</label>
        @if($periodik)
            <div class="p-3 rounded-siskedo-md bg-ink-50 dark:bg-ink-800">
                <div class="text-sm font-medium text-ink-800 dark:text-ink-100">Tanggal Ukur</div>
                <div class="font-medium">{{ \Carbon\Carbon::parse($periodik->tanggal_periode)->format('d F Y') }}</div>
                <div class="text-sm text-ink-500 dark:text-ink-400 mt-1">Tinggi Badan</div>
                <div class="font-medium">{{ $periodik->tinggi_badan ?: '—' }} cm</div>
                <div class="text-sm text-ink-500 dark:text-ink-400">Berat Badan</div>
                <div class="font-medium">{{ $periodik->berat_badan ?: '—' }} kg</div>
            </div>
        @else
            <div class="py-3 text-center text-sm text-ink-500 dark:text-ink-400">Belum ada data periodik.</div>
        @endif
    </div>

    {{-- Prestasi --}}
    <div>
        <label class="block text-xs text-ink-500 dark:text-ink-400 mb-1">Prestasi Terakhir</label>
        @if($prestasi)
            <div class="p-3 rounded-siskedo-md bg-ink-50 dark:bg-ink-800">
                <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $prestasi->jenis }}</div>
                <div class="text-sm text-ink-500 dark:text-ink-400">{{ $prestasi->nama_prestasi }}</div>
                <div class="text-sm text-ink-500 dark:text-ink-400">Tahun: {{ $prestasi->tahun }}</div>
            </div>
        @else
            <div class="py-3 text-center text-sm text-ink-500 dark:text-ink-400">Belum ada data prestasi.</div>
        @endif
    </div>

    {{-- Beasiswa --}}
    <div>
        <label class="block text-xs text-ink-500 dark:text-ink-400 mb-1">Beasiswa</label>
        @if($beasiswa)
            <div class="p-3 rounded-siskedo-md bg-ink-50 dark:bg-ink-800">
                <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $beasiswa->jenis }}</div>
                <div class="text-sm text-ink-500 dark:text-ink-400">Mulai: {{ \Carbon\Carbon::parse($beasiswa->tahun_mulai)->format('Y') }}</div>
                <div class="text-sm text-ink-500 dark:text-ink-400">Selesai: {{ $beasiswa->tahun_selesai ? \Carbon\Carbon::parse($beasiswa->tahun_selesai)->format('Y') : 'S/d' }}</div>
            </div>
        @else
            <div class="py-3 text-center text-sm text-ink-500 dark:text-ink-400">Belum ada data beasiswa.</div>
        @endif
    </div>
</x-ui.card>

<!-- ========================= SEKSI 7: DOKUMEN ========================= -->
<x-ui.card>
    <label class="block text-sm font-medium text-ink-600 dark:text-ink-300 mb-3">Dokumen Arsip</label>

    {{-- Info kelengkapan --}}
    <div class="flex items-center gap-2 text-xs text-ink-500 dark:text-ink-400 mb-3">
        @if($dokumenWajibTerisi >= $dokumenWajibTotal)
            <x-ui.badge color="green">Dokumen Wajib Lengkap</x-ui.badge>
        @else
            <x-ui.badge color="amber">Dokumen wajib: {{ $dokumenWajibTerisi }}/{{ $dokumenWajibTotal }}</x-ui.badge>
            <span>
                @if(!$aktaTerisi) Akta Kelahiran @endif
                @if(!$aktaTerisi && !$kkTerisi) &middot; @endif
                @if(!$kkTerisi) Kartu Keluarga @endif
                belum diunggah.
            </span>
        @endif
    </div>

    <div class="space-y-3">
        <div class="flex items-center justify-between gap-3">
            <p class="text-xs text-ink-500 dark:text-ink-400">Kelola dokumen identitas siswa (Akta Kelahiran, KK, Ijazah, dll).</p>
        </div>

        @if($dokumens->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            <th class="py-2 pr-3">Siswa</th>
                            <th class="py-2 pr-3">Jenis</th>
                            <th class="py-2 pr-3">Nomor</th>
                            <th class="py-2 pr-3">Tanggal Terbit</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dokumens as $dokumen)
                            <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                <td class="py-2 pr-3">
                                    <a href="{{ route('buku-induk.show', $dokumen->siswa) }}" class="font-medium hover:underline">{{ $dokumen->siswa?->nama_lengkap }}</a>
                                    <div class="text-xs text-ink-400">NIPD: {{ $dokumen->siswa?->nipd ?: '—' }}</div>
                                </td>
                                <td class="py-2 pr-3 font-medium">{{ $dokumen->jenis_label }}</td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $dokumen->nomor ?: '—' }}</td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $dokumen->tanggal_terbit ? \Carbon\Carbon::parse($dokumen->tanggal_terbit)->format('d/m/Y') : '—' }}</td>
                                <td class="py-2 pr-3">
                                    @if($dokumen->is_verified)
                                        <x-ui.badge color="green">Terverifikasi</x-ui.badge>
                                    @else
                                        <x-ui.badge color="amber">Belum diverifikasi</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-2 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        @if($dokumen->file_path)
                                            <a href="{{ route('dokumen.download', $dokumen) }}"
                                               class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                                                Unduh
                                            </a>
                                        @else
                                            <span class="text-xs text-ink-400">Tidak ada file</span>
                                        @endif
                                        <button type="button"
                                                wire:click="hapusDokumen('{{ $dokumen->id }}')"
                                                wire:confirm="Hapus dokumen ini? Tindakan ini tidak dapat dibatalkan."
                                                class="rounded border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="rounded-siskedo-md bg-ink-50 dark:bg-ink-800/50 p-4 text-center">
                <p class="text-sm text-ink-500 dark:text-ink-400">Belum ada dokumen yang diunggah.</p>
                <p class="mt-1 text-xs text-ink-400">Unggah dokumen dari modal di bawah.</p>
            </div>
        @endif

        {{-- Form unggah dokumen --}}
        <div class="pt-3">
            <button type="button" wire:click="bukaModalDokumen"
                    class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-600 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                Unggah Dokumen
            </button>
        </div>
    </div>
</x-ui.card>

<!-- ========================= AKSI ========================= -->
<div class="mt-6 flex gap-3">
    {{-- Edit identitas diarahkan ke halaman /siswa, bukan dari halaman Buku Induk --}}
    <a href="{{ route('siswa.edit', $siswa) }}"
       class="flex-1 rounded-siskedo-md border border-ink-200 px-4 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
        Ubah Identitas (di /siswa)
    </a>

    <button type="button" wire:click="bukaModalFoto"
            class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-700">
        Unggah Foto
    </button>
</div>

{{-- Modal unggah foto --}}
@if($showFotoModal)
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-md rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">Unggah Foto Profil</h3>
            <button type="button" wire:click="tutupModalFoto" class="text-ink-400 hover:text-ink-600">&times;</button>
        </div>

        <p class="text-xs text-ink-500 dark:text-ink-400 mb-4">Pilih foto profil siswa (JPG/PNG/WebP, maks 2 MB). Foto disimpan di storage privat.</p>

        <div class="flex items-center justify-center mb-4">
            @if($foto)
                <img src="{{ $foto->temporaryUrl() }}" alt="Pratinjau foto" class="h-32 w-32 rounded-full object-cover" />
            @else
                <div class="h-32 w-32 rounded-full bg-ink-100 dark:bg-ink-800 flex items-center justify-center text-xs text-ink-400">
                    Belum ada foto
                </div>
            @endif
        </div>

        <label class="block">
            <span class="sr-only">Pilih foto</span>
            <input type="file" wire:model="foto" accept="image/jpeg,image/png,image/webp"
                   class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-ink-300 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
        </label>
        @error('foto') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        <div wire:loading wire:target="foto" class="mt-1 text-xs text-ink-400">Mengunggah...</div>

        <div class="mt-4 flex justify-end gap-2">
            @if($siswa?->foto_path)
                <button type="button" wire:click="hapusFoto" wire:confirm="Hapus foto profil siswa ini?"
                        class="mr-auto rounded-siskedo-md border border-red-200 px-3 py-2 text-xs text-red-600 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20">
                    Hapus Foto
                </button>
            @endif
            <button type="button" wire:click="tutupModalFoto" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
            <button type="button" wire:click="uploadFoto" wire:loading.attr="disabled" wire:target="uploadFoto"
                    class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                Simpan
            </button>
        </div>
    </div>
</div>
@endif

{{-- Modal unggah dokumen --}}
@if($showDokumenModal)
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-md rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">Unggah Dokumen</h3>
            <button type="button" wire:click="tutupModalDokumen" class="text-ink-400 hover:text-ink-600">&times;</button>
        </div>

        <div class="space-y-3">
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Jenis Dokumen <span class="text-red-500">*</span></span>
                <select wire:model="jenisDokumen"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    @foreach(\App\Models\DokumenSiswa::JENIS as $kode => $label)
                        <option value="{{ $kode }}">{{ $label }}@if(in_array($kode, \App\Models\DokumenSiswa::JENIS_WAJIB, true)) (wajib)@endif</option>
                    @endforeach
                </select>
                @error('jenisDokumen') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Nomor Dokumen</span>
                    <input type="text" wire:model="nomorDokumen" placeholder="Opsional"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('nomorDokumen') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Tanggal Terbit</span>
                    <input type="date" wire:model="tanggalDokumen"
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                    @error('tanggalDokumen') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">File Dokumen <span class="text-red-500">*</span></span>
                <input type="file" wire:model="fileDokumen" accept=".pdf,.jpg,.jpeg,.png,.webp"
                       class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-ink-300 dark:file:bg-brand-900/30 dark:file:text-brand-300" />
                <span class="mt-1 block text-xs text-ink-400">PDF/JPG/PNG/WebP, maks 5 MB.</span>
                @error('fileDokumen') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                <div wire:loading wire:target="fileDokumen" class="mt-1 text-xs text-ink-400">Mengunggah...</div>
            </label>
        </div>

        <div class="mt-4 flex justify-end gap-2">
            <button type="button" wire:click="tutupModalDokumen" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
            <button type="button" wire:click="uploadDokumen" wire:loading.attr="disabled" wire:target="uploadDokumen"
                    class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                Unggah
            </button>
        </div>
    </div>
</div>
@endif
</div>