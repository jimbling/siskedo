<div class="space-y-6">
    <x-ui.page-header title="Arsip Dokumen" description="Arsip dokumen kependudukan dan identitas peserta didik SD Negeri Kedungrejo.">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1 rounded-siskedo-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">
                <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                @can('dokumen.verify')
                    Lihat, Unduh &amp; Verifikasi
                @else
                    Dokumen Terkunci (Hanya Lihat &amp; Unduh)
                @endcan
            </span>
        </div>
    </x-ui.page-header>

    <x-ui.card>
        {{-- Filter --}}
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
            <input wire:model.live.debounce.300ms="q" type="search"
                   placeholder="Cari nama siswa, NIPD..."
                   class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 sm:max-w-sm" />

            <select wire:model.live="jenis_filter"
                    class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                <option value="">Semua jenis dokumen</option>
                @foreach(\App\Models\DokumenSiswa::JENIS as $kode => $label)
                    <option value="{{ $kode }}">{{ $label }}</option>
                @endforeach
            </select>

            <label class="flex items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
                <input wire:model.live="show_verified_only" type="checkbox" class="rounded border-ink-300 text-brand-600" />
                Hanya terverifikasi
            </label>
        </div>

        {{-- Tabel dokumen --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2 pr-3">Siswa</th>
                        <th class="py-2 pr-3">Jenis</th>
                        <th class="py-2 pr-3">Nomor</th>
                        <th class="py-2 pr-3">Tgl Terbit</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dokumens as $dokumen)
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

                                    @can('dokumen.verify')
                                        @if($dokumen->is_verified)
                                            <button type="button"
                                                    wire:click="batalkanVerifikasi('{{ $dokumen->id }}')"
                                                    class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                                                Batalkan
                                            </button>
                                        @else
                                            <button type="button"
                                                    wire:click="verifikasi('{{ $dokumen->id }}')"
                                                    class="rounded border border-green-200 px-2 py-1 text-xs text-green-700 hover:bg-green-50 dark:border-green-800 dark:text-green-300 dark:hover:bg-green-900/20">
                                                Verifikasi
                                            </button>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-ink-500">
                                Belum ada dokumen yang diunggah.
                                <p class="mt-1 text-xs text-ink-400">Unggah dokumen dari halaman Buku Induk → detail siswa → Arsip Dokumen.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="mt-4 flex items-center justify-between text-sm">
            <div class="text-ink-500">
                Menampilkan {{ $dokumens->firstItem() }}&ndash;{{ $dokumens->lastItem() }} dari {{ $dokumens->total() }} dokumen
            </div>
            {{ $dokumens->links() }}
        </div>
    </x-ui.card>
</div>