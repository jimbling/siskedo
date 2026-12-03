<div class="space-y-6">
    {{-- Header tanpa tombol "+ Tambah Siswa" di sini --}}
    <x-ui.page-header title="Buku Induk" description="Daftar peserta didik SD Negeri Kedungrejo.">
        {{-- Tombol Tambah Siswa telah dipertahankan di /siswa, bukan di halaman ini --}}
    </x-ui.page-header>

    <x-ui.card>
        {{-- Info pagination --}}
        <div class="mb-4 flex items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
            <span>Menampilkan {{ $siswas->firstItem() }}&ndash;{{ $siswas->lastItem() }} dari {{ $siswas->total() }} data</span>

            {{-- Pilih jumlah data per halaman --}}
            <select wire:model.live="perPage"
                    class="rounded-siskedo-md border border-ink-200 bg-white px-2 py-1 text-ink-700 dark:text-white dark:bg-ink-900 w-24">
                <option value="10">10</option>
                <option value="25" selected>25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>

        {{-- Pencarian nama / NISN / NIPD + Filter status --}}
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
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2 pr-3">Nama</th>
                        <th class="py-2 pr-3">NISN</th>
                        <th class="py-2 pr-3">NIPD</th>
                        <th class="py-2 pr-3">Agama</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswas as $siswa)
                        <tr wire:key="siswa-{{ $siswa->uuid }}" class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                            <td class="py-2 pr-3">
                                <div class="font-medium text-ink-800 dark:text-ink-100">{{ $siswa->nama_lengkap }}</div>
                                <div class="text-xs text-ink-400">{{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }} · {{ $siswa->tempat_lahir }}</div>
                            </td>
                            <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                {{ $siswa->nisn ?: '—' }}
                            </td>
                            <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                {{ $siswa->nipd ?: '—' }}
                            </td>
                            <td class="py-2 pr-3 text-xs">{{ $siswa->agama?->label ?? '—' }}</td>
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
                            <td class="py-2 text-right">
                                <a href="{{ route('buku-induk.show', $siswa) }}"
                                   class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                                    Lihat Buku Induk
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-ink-500">
                                Belum ada data siswa.
                                <a href="{{ route('siswa.create') }}" class="font-medium text-brand-600 hover:underline">Tambah siswa pertama</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination nav --}}
        <div class="mt-4 flex items-center justify-between">
            {{ $siswas->links() }}
        </div>
    </x-ui.card>
</div>