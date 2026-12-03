<div class="space-y-6">
<x-ui.page-header title="Buku Induk" description="Profil lengkap {{ $siswa->nama_lengkap }}">

    {{-- Header profil --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        {{-- Foto profil placeholder --}}
        <div class="col-span-2 md:col-span-1">
            <div class="rounded-siskedo-md bg-ink-100 p-4 dark:bg-ink-900 text-center">
                @if($siswa->foto_path)
                    <img src="{{ asset('storage/' . $siswa->foto_path) }}"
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
            <div class="text-sm text-ink-600 dark:text-ink-300">NIK (termasker)</div>
            <div class="font-medium text-ink-400">{{ $siswa->nikMasked() }}</div>
        </div>
    </div>

    {{-- Breadcrumbs/navigasi --}}
    <nav class="mt-4 flex gap-2 text-sm text-ink-500 dark:text-ink-400">
        <a href="{{ route('buku-induk.index') }}" class="underline">Buku Induk</a>
        <span>/</span>
        <a href="#" class="underline">{{ $siswa->nama_lengkap }}</a>
    </nav>
</x-ui.page-header>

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

    <div class="text-sm text-ink-500 dark:text-ink-400">
        <p>Arsip dokumen kependudukan akan tersedia melalui menu Arsip Dokumen (Fase C).</p>
        <p class="mt-2">Foto profil dan dokumen lainnya tersimpan di storage privat, dapat diunduh melalui menu Arsip.</p>
    </div>
</x-ui.card>

<!-- ========================= AKSI ========================= -->
<div class="mt-6 flex gap-3">
    {{-- Edit identitas diarahkan ke halaman /siswa, bukan dari halaman Buku Induk --}}
    <a href="{{ route('siswa.edit', $siswa) }}"
       class="flex-1 rounded-siskedo-md border border-ink-200 px-4 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
        Ubah Identitas (di /siswa)
    </a>
</div>
</div>