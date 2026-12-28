<div class="space-y-6">
    <x-ui.page-header title="Buku Induk" description="Daftar peserta didik SD Negeri Kedungrejo. Cetak buku induk per siswa atau massal.">
    </x-ui.page-header>

    <x-ui.card>
        {{-- Bar atas: info + perPage + pilih semua --}}
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
                <span>Menampilkan {{ $siswas->firstItem() ?? 0 }}&ndash;{{ $siswas->lastItem() ?? 0 }} dari {{ $siswas->total() }} data</span>
                <select wire:model.live="perPage"
                        class="rounded-siskedo-md border border-ink-200 bg-white px-2 py-1 text-ink-700 dark:text-white dark:bg-ink-900 w-20">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="button"
                        wire:click="bukaModalGenerate"
                        class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50"
                        @disabled(count($selected) === 0)>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Generate Buku Induk
                </button>
                @if(count($selected) > 0)
                    <span class="text-xs text-ink-500 dark:text-ink-400">{{ count($selected) }} siswa dipilih</span>
                @endif
            </div>
        </div>

        {{-- Pencarian + filter --}}
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
            <input wire:model.live.debounce.300ms="q" type="search"
                   placeholder="Cari nama, NISN, NIPD, alamat, HP..."
                   class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 sm:max-w-sm" />

            <select wire:model.live="status"
                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="semua">Semua status</option>
                <option value="aktif">Aktif</option>
                <option value="lulus">Lulus</option>
                <option value="pindah">Pindah</option>
                <option value="keluar">Keluar</option>
            </select>

            <select wire:model.live="tahunMasuk"
                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="">Semua tahun masuk</option>
                @foreach ($tahunMasukOptions as $tahun => $jumlah)
                    <option value="{{ $tahun }}">Angkatan {{ $tahun }} ({{ $jumlah }} siswa)</option>
                @endforeach
            </select>

            <select wire:model.live="filter" aria-label="Filter kondisi data"
                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="">Semua kondisi data</option>
                <option value="belum-foto">Belum berfoto</option>
                <option value="belum-foto-masuk">Kelas 1 belum foto masuk</option>
                <option value="belum-foto-lulus">Kelas 6 belum foto lulus</option>
                <option value="data-belum">Data pokok belum lengkap</option>
                <option value="belum-rapor">Belum punya rapor</option>
            </select>

            @if ($tahunMasuk !== '')
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700 ring-1 ring-inset ring-brand-200 dark:bg-brand-900/30 dark:text-brand-300 dark:ring-brand-800">
                    {{ $tahunMasukOptions[$tahunMasuk] ?? $siswas->total() }} siswa tercatat masuk tahun {{ $tahunMasuk }}
                </span>
            @endif
        </div>

        {{-- Tabel --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="w-10 py-2 pr-3">
                            <input type="checkbox" wire:model.live="selectAll" class="rounded border-ink-300 cursor-pointer" title="Pilih semua di halaman ini">
                        </th>
                        <th class="w-12 py-2 pr-3"><span class="sr-only">Foto</span></th>
                        <th class="py-2 pr-3">Nama</th>
                        <th class="py-2 pr-3">NISN / NIPD</th>
                        <th class="py-2 pr-3">Tahun Masuk</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 pr-3">Tanggal Cetak</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswas as $siswa)
                        @php
                            $cetak = $cetakMap[$siswa->id] ?? null;
                            $sudahGenerate = (bool) $cetak;
                            $fotoUtama = $siswa->fotoUtama;
                            $fotoUrl = $fotoUtama
                                ? route('siswa.foto.jenis', [$siswa, $fotoUtama->jenis])
                                : (! empty($siswa->foto_path) ? route('siswa.foto', $siswa) : null);
                        @endphp
                        <tr wire:key="siswa-{{ $siswa->uuid }}" class="border-b border-ink-100 last:border-0 dark:border-ink-800 {{ $sudahGenerate ? 'bg-brand-50/40 dark:bg-brand-900/10' : '' }}">
                            <td class="py-2 pr-3">
                                <input type="checkbox"
                                       wire:model.live="selected"
                                       value="{{ $siswa->uuid }}"
                                       class="rounded border-ink-300 cursor-pointer">
                            </td>
                            <td class="py-2 pr-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-siskedo-md bg-ink-100 text-xs font-bold text-ink-500 ring-1 ring-inset ring-ink-200 dark:bg-ink-800 dark:text-ink-300 dark:ring-ink-700">
                                    @if ($fotoUrl)
                                        <img src="{{ $fotoUrl }}"
                                             alt="Foto {{ $siswa->nama_lengkap }}"
                                             loading="lazy" decoding="async"
                                             class="h-full w-full object-cover"
                                             onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden')">
                                        <span class="hidden">{{ strtoupper(\Illuminate\Support\Str::substr($siswa->nama_lengkap, 0, 2)) }}</span>
                                    @else
                                        <span>{{ strtoupper(\Illuminate\Support\Str::substr($siswa->nama_lengkap, 0, 2)) }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-2 pr-3">
                                <div class="flex items-center gap-2">
                                    <div>
                                        <div class="font-medium text-ink-800 dark:text-ink-100">{{ $siswa->nama_lengkap }}</div>
                                        <div class="text-xs text-ink-400">{{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }} · {{ $siswa->tempat_lahir ?: '—' }}</div>
                                    </div>
                                    @if($sudahGenerate)
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300" title="Sudah di-generate">
                                            Sudah generate
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                <div>{{ $siswa->nisn ?: '—' }}</div>
                                <div class="text-ink-400">NIPD: {{ $siswa->nipd ?: '—' }}</div>
                            </td>
                            <td class="py-2 pr-3 text-xs">
                                @php
                                    $angkatan = $siswa->tahunAngkatan();
                                @endphp
                                @if ($angkatan)
                                    <span class="font-medium text-ink-700 dark:text-ink-200">{{ $angkatan }}</span>
                                    @if ($siswa->tahun_masuk && $siswa->tahun_masuk !== $angkatan)
                                        <div class="text-ink-400">{{ $siswa->tahun_masuk }}</div>
                                    @endif
                                @else
                                    <span class="text-ink-400 italic">Belum diisi</span>
                                @endif
                            </td>
                            <td class="py-2 pr-3">
                                @php
                                    $statusColor = match ($siswa->status) {
                                        'aktif' => 'brand',
                                        'lulus' => 'info',
                                        'pindah' => 'amber',
                                        'keluar' => 'red',
                                        default => 'brand',
                                    };
                                @endphp
                                <x-ui.badge :color="$statusColor">{{ ucfirst($siswa->status) }}</x-ui.badge>
                            </td>
                            <td class="py-2 pr-3 text-xs">
                                @if($sudahGenerate)
                                    <span class="font-medium text-ink-700 dark:text-ink-200">
                                        {{ $cetak->tanggal_cetak?->locale('id')->translatedFormat('d F Y') }}
                                    </span>
                                @else
                                    <span class="text-ink-400 italic">Belum ditentukan</span>
                                @endif
                            </td>
                            <td class="py-2 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('buku-induk.show', $siswa) }}" wire:navigate
                                       class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                                        Lihat
                                    </a>
                                    @if($sudahGenerate)
                                        <a href="{{ route('buku-induk.download', $siswa) }}"
                                           class="inline-flex items-center gap-1 rounded border border-brand-200 bg-brand-50 px-2 py-1 text-xs font-medium text-brand-700 hover:bg-brand-100 dark:border-brand-800 dark:bg-brand-900/20 dark:text-brand-300 dark:hover:bg-brand-900/30">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            Unduh
                                        </a>
                                    @else
                                        <button type="button" disabled
                                                class="inline-flex items-center gap-1 rounded border border-ink-100 bg-ink-50 px-2 py-1 text-xs text-ink-300 cursor-not-allowed dark:border-ink-800 dark:bg-ink-900 dark:text-ink-600"
                                                title="Generate dulu dengan memilih siswa dan klik Generate Buku Induk">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            Unduh
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-sm text-ink-500">
                                Belum ada data siswa.
                                <a href="{{ route('siswa.create') }}" wire:navigate class="font-medium text-brand-600 hover:underline">Tambah siswa pertama</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $siswas->links() }}
        </div>
    </x-ui.card>

    {{-- Modal Generate (massal/mandiri, tetap di halaman) --}}
    @if($showGenerateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-base font-semibold text-ink-800 dark:text-ink-100">Generate Buku Induk</h3>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">
                            Tetapkan tanggal cetak untuk <span class="font-semibold text-ink-700 dark:text-ink-200">{{ count($selected) }} siswa</span> terpilih.
                            Siswa yang sudah punya tanggal akan diperbarui ke tanggal ini.
                        </p>
                    </div>
                    <button type="button" wire:click="tutupModalGenerate" class="text-ink-400 hover:text-ink-600 text-xl leading-none">&times;</button>
                </div>

                <div class="space-y-3">
                    <label class="block">
                        <span class="mb-1 block text-sm font-medium text-ink-600 dark:text-ink-300">Tanggal Cetak <span class="text-red-500">*</span></span>
                        <input type="date" wire:model="tanggalCetak"
                               class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        @error('tanggalCetak') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>
                    <p class="text-xs text-ink-400">Tanggal ini akan tercatat sebagai tanggal cetak buku induk dan ditampilkan di daftar.</p>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="tutupModalGenerate"
                            class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                        Batal
                    </button>
                    <button type="button" wire:click="generateMassal" wire:loading.attr="disabled" wire:target="generateMassal"
                            class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">
                        <span wire:loading.remove wire:target="generateMassal">Generate {{ count($selected) }} siswa</span>
                        <span wire:loading wire:target="generateMassal">Memproses...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
