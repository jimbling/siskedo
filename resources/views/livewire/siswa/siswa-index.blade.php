<div class="space-y-6">
    <x-ui.page-header title="Data Siswa" description="Buku induk peserta didik SD Negeri Kedungrejo.">
        <a href="{{ route('siswa.create') }}" wire:navigate
           class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-700">
            + Tambah Siswa
        </a>

        @can('siswa.view')
            @can('exporter.run')
                <a href="{{ route('siswa.export') }}" wire:navigate
                   class="inline-flex items-center gap-2 rounded-siskedo-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-emerald-700"
                   title="Ekspor ke Excel">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v6l4 2"/><path stroke-linecap="round" stroke-linejoin="round" d="M18 5h6v2h-6V5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 10a2 2 0 002 2h4a2 2 0 002-2h-4a2 2 0 00-2-2H6z"/></svg>
                    Ekspor Excel
                </a>
            @endcan
        @endcan
    </x-ui.page-header>

    <x-ui.card>
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
            <input wire:model.live.debounce.300ms="q" type="search"
                   placeholder="Cari nama, NISN, NIPD, alamat, HP…"
                   class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 sm:max-w-sm" />

            <select wire:model.live="status"
                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="semua">Semua status</option>
                <option value="aktif">Aktif</option>
                <option value="lulus">Lulus</option>
                <option value="pindah">Pindah</option>
                <option value="keluar">Keluar</option>
            </select>

            <select wire:model.live="kelasId"
                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="">Semua kelas</option>
                @foreach ($kelasOptions as $kelas)
                    <option value="{{ $kelas->id }}">{{ $kelas->labelLengkap() }}</option>
                @endforeach
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2 pr-3">Nama</th>
                        <th class="py-2 pr-3">NISN / NIPD</th>
                        <th class="py-2 pr-3">Kelas</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 pr-3">Ortu/Wali</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswas as $siswa)
                        <tr wire:key="siswa-{{ $siswa->id }}" class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                            <td class="py-2 pr-3">
                                <div class="font-medium text-ink-800 dark:text-ink-100">{{ $siswa->nama_lengkap }}</div>
                                <div class="text-xs text-ink-400">{{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }} · {{ $siswa->tempat_lahir }}</div>
                            </td>
                            <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                {{ $siswa->nisn ?: '—' }} / {{ $siswa->nipd ?: '—' }}
                            </td>
                            <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                @php $rombelAktif = $siswa->rombelAktif; @endphp
                                {{ $rombelAktif?->kelas?->labelLengkap() ?? '—' }}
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
                            <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                {{ $siswa->orangTuaWali->count() }} orang
                            </td>
                            <td class="py-2 text-right">
                                <a href="{{ route('siswa.edit', $siswa) }}" wire:navigate
                                   class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                                    Ubah
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-ink-500">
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
</div>