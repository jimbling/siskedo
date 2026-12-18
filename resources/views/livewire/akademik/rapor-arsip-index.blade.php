<div class="space-y-6">
    <x-ui.page-header
        title="Arsip PDF Rapor"
        description="Temukan dan unduh berkas PDF rapor peserta didik yang tersimpan berdasarkan tahun ajaran, semester, dan kelas."
    />

    {{-- Filter --}}
    <x-ui.card>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran</label>
                <select wire:model.live="tahunAjaranId" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua</option>
                    @foreach($tahunAjarans as $ta)
                        <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Semester</label>
                <select wire:model.live="semester" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua</option>
                    <option value="Ganjil">Ganjil</option>
                    <option value="Genap">Genap</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kelas</label>
                <select wire:model.live="kelasId" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua Kelas</option>
                    @foreach($kelasOptions as $k)
                        <option value="{{ $k->id }}">{{ $k->labelLengkap() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Cari Nama File</label>
                <input type="text" wire:model.live="search" placeholder="Nama siswa / kelas..." class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
            </div>
        </div>
        @php
            $totalArsip = $arsip->count();
        @endphp
        <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-ink-500 dark:text-ink-400">
            <span>Total arsip: <strong>{{ $totalArsip }}</strong> berkas</span>
            @if(auth()->user()->can('rapor.manage'))
                <a href="{{ route('akademik.rapor') }}" class="hover:text-brand-600 dark:hover:text-brand-400">← Kembali ke Analisa Hasil Belajar</a>
            @else
                <a href="{{ route('akademik.rapor') }}" class="hover:text-brand-600 dark:hover:text-brand-400">→ Analisa Hasil Belajar</a>
            @endif
        </div>
    </x-ui.card>

    {{-- Daftar Arsip --}}
    @forelse($arsip as $a)
        <x-ui.card>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $a->nama_file_asli }}</h3>
                    <div class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                        <span class="font-medium">{{ $a->tahunAjaran?->tahun_ajaran ?? '-' }}</span> — 
                        <span class="font-medium">{{ $a->semester }}</span> — 
                        <span class="font-medium">{{ $a->kelas?->labelLengkap() ?? 'Kelas ' . $a->kelas_id ?? '-' }}</span> — 
                        <span class="font-medium">{{ $a->jumlah_siswa }} siswa</span> — 
                        Ukuran: <span class="font-medium">{{ $a->ukuranLabel() }}</span>
                    </div>
                    <div class="mt-1 text-xs text-ink-400 dark:text-ink-400">
                        Diunggah: {{ $a->diunggah_oleh?->name ?? 'Sistem' }} pada {{ $a->created_at?->translatedFormat('d M Y H:i') }}
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('rapor.arsip.download', $a) }}" class="inline-flex items-center gap-1.5 rounded-siskedo-md border border-ink-200 bg-white px-3 py-1.5 text-xs font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H6a2 2 0 00-2-2V6M7 10l2 2m0 0l2-2m-2 2v9"></path></svg>
                        Unduh PDF
                    </a>
                    @can('rapor.manage')
                        <button type="button" wire:click="$set('deleteTarget', '{{ $a->uuid }}')" class="rounded-siskedo-md border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-800/50 dark:text-rose-300">Hapus</button>
                    @endcan
                </div>
            </div>
        </x-ui.card>
    @empty
        <x-ui.card>
            <div class="py-6 text-center text-ink-500 dark:text-ink-400">
                <p class="text-sm font-medium">Belum ada arsip PDF rapor.</p>
                <p class="mt-1 text-xs">Unggah rapor melalui tab <strong>Impor Leger / PDF</strong> di halaman Analisa Hasil Belajar.</p>
            </div>
        </x-ui.card>
    @endforelse

    {{-- Modal Hapus --}}
    <flux:modal name="konfirmasi-hapus-arsip" class="max-w-sm">
        <div class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Hapus Berkas Arsip?</flux:heading>
                <flux:description>Arsip rapor ini akan dihapus permanen dari storage dan tidak dapat dikembalikan.</flux:description>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('deleteTarget', null)" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300">Batal</button>
                <button type="button" wire:click="hapus" class="rounded-siskedo-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">Ya, Hapus</button>
            </div>
        </div>
    </flux:modal>
</div>