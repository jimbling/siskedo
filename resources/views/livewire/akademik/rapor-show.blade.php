<div class="space-y-6">
    {{-- Breadcrumb --}}
    <div class="flex flex-wrap items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
        <a href="{{ route('akademik.rapor') }}" wire:navigate class="hover:text-brand-600 dark:hover:text-brand-400">Analisa Hasil Belajar</a>
        <span>/</span>
        <span class="font-medium text-ink-700 dark:text-ink-200">{{ $rapor->siswa?->nama_lengkap ?? 'Rapor' }}</span>
    </div>

    @php
        $rata = $rapor->rataRata();
        $min = $analytics->nilaiMin($rapor);
    @endphp

    {{-- Hero --}}
    <div class="overflow-hidden rounded-siskedo-lg border border-ink-200 bg-white dark:border-ink-700 dark:bg-ink-900">
        <div class="h-20 bg-gradient-to-r from-brand-700 via-brand-600 to-emerald-500"></div>
        <div class="p-5">
            <div class="-mt-12 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div class="flex items-end gap-4">
                    <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-siskedo-lg border-4 border-white bg-ink-100 text-2xl font-bold text-ink-500 shadow-sm dark:border-ink-900 dark:bg-ink-800">
                        {{ mb_substr($rapor->siswa?->nama_lengkap ?? '?', 0, 1) }}
                    </div>
                    <div class="pb-1">
                        <h1 class="text-xl font-bold tracking-tight text-ink-900 dark:text-white sm:text-2xl">{{ $rapor->siswa?->nama_lengkap ?? 'Siswa tidak ditemukan' }}</h1>
                        <div class="mt-2 flex flex-wrap gap-2 text-xs">
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200"><span class="text-ink-400">NISN</span> {{ $rapor->siswa?->nisn ?: '-' }}</span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-1 text-brand-700 dark:bg-brand-900/20 dark:text-brand-300">{{ $rapor->kelas?->labelLengkap() ?? 'Kelas -' }}</span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200">{{ $rapor->tahunAjaran?->tahun_ajaran ?? '-' }} · {{ $rapor->semester }}</span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200">Tingkat {{ $rapor->tingkat }} · Fase {{ $rapor->fase ?: '-' }}</span>
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($rapor->siswa)
                        <a href="{{ route('buku-induk.show', $rapor->siswa) }}" wire:navigate class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200">Profil Siswa</a>
                    @endif
                    @if($bisaKelola && ! $editMode)
                        <button type="button" wire:click="aktifkanEdit" class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700">Edit Rapor</button>
                    @endif
                    @if($editMode)
                        <button type="button" wire:click="batalEdit" class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200">Batal Edit</button>
                        <button type="button" wire:click="bukaKonfirmasiSimpan" class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700">Simpan Perubahan</button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs uppercase tracking-wide text-ink-400">Rata-rata</div>
            <div class="mt-2 text-2xl font-bold text-ink-900 dark:text-white">{{ $rata !== null ? number_format($rata, 2, ',', '.') : '-' }}</div>
        </div>
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs uppercase tracking-wide text-ink-400">Nilai Terendah</div>
            <div class="mt-2 text-2xl font-bold {{ $min !== null && $min < $ambang ? 'text-rose-600 dark:text-rose-400' : 'text-ink-900 dark:text-white' }}">{{ $min !== null ? number_format($min, 2, ',', '.') : '-' }}</div>
            <div class="text-xs text-ink-500">ambang {{ rtrim(rtrim(number_format($ambang, 2, ',', '.'), '0'), ',') }}</div>
        </div>
        <div class="rounded-siskedo-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-800/50 dark:bg-amber-900/10">
            <div class="text-xs uppercase tracking-wide text-amber-700 dark:text-amber-300">Mapel Perlu Perhatian</div>
            <div class="mt-2 text-2xl font-bold text-amber-900 dark:text-amber-100">{{ $perluPerhatian->count() }}</div>
        </div>
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs uppercase tracking-wide text-ink-400">Sumber Data</div>
            <div class="mt-2 text-sm font-semibold text-ink-900 dark:text-white">{{ $rapor->sumberLabel() }}</div>
            <div class="text-xs text-ink-500">{{ $rapor->diimpor_pada ? 'Diimpor '.$rapor->diimpor_pada->translatedFormat('d M Y H:i') : 'Diinput manual' }}</div>
        </div>
    </div>

    {{-- Tren siswa lintas semester --}}
    @if($trenSiswa->count() >= 1)
        <x-ui.card>
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Tren Hasil Belajar Siswa</h3>
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Perbandingan rata-rata rapor {{ $rapor->siswa?->nama_lengkap ?? 'siswa' }} lintas semester yang tersimpan.</p>
                </div>
                <span class="text-xs text-ink-400">{{ $trenSiswa->count() }} semester</span>
            </div>
            <div class="mt-4 flex items-end gap-3 overflow-x-auto border-b border-ink-100 pb-2 dark:border-ink-800">
                @foreach($trenSiswa as $tren)
                    @php
                        $tinggi = max(8, (int) round(((float) $tren['rata_rata'] / 100) * 120));
                        $diBawah = (float) $tren['rata_rata'] < $ambang;
                    @endphp
                    <div class="flex min-w-[88px] flex-1 flex-col items-center justify-end gap-1">
                        <span class="text-xs font-semibold text-ink-700 dark:text-ink-200">{{ number_format((float) $tren['rata_rata'], 2, ',', '.') }}</span>
                        <div class="w-full max-w-[72px] rounded-t-md {{ $diBawah ? 'bg-amber-500' : 'bg-brand-600' }}" style="height: {{ $tinggi }}px"></div>
                        <div class="text-center text-[10px] leading-tight text-ink-500 dark:text-ink-400">{{ $tren['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- Nilai mapel --}}
    <x-ui.card>
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Nilai Mata Pelajaran</h3>
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Nilai di bawah ambang {{ rtrim(rtrim(number_format($ambang, 2, ',', '.'), '0'), ',') }} ditandai sebagai perlu perhatian.</p>
            </div>
            @if($editMode)
                <span class="text-xs text-ink-400">Kosongkan nilai &amp; capaian untuk menghapus mapel dari rapor ini.</span>
            @endif
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2 pr-3">Mata Pelajaran</th>
                        <th class="w-32 py-2 pr-3">Nilai</th>
                        <th class="py-2 pr-3">Capaian Kompetensi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($nilaiInput as $mapelId => $row)
                        @php
                            $nilaiTampil = $row['nilai'] !== '' ? (float) $row['nilai'] : null;
                            $existing = $rapor->nilai->firstWhere('mata_pelajaran_id', (int) $mapelId);
                        @endphp
                        <tr wire:key="nilai-{{ $mapelId }}" class="border-b border-ink-100 align-top dark:border-ink-800">
                            <td class="py-3 pr-3">
                                <div class="font-medium text-ink-800 dark:text-ink-100">{{ $row['nama'] }}</div>
                                <div class="text-xs text-ink-400">{{ $row['kode'] }}</div>
                            </td>
                            <td class="py-3 pr-3">
                                @if($editMode)
                                    <input type="number" step="0.01" min="0" max="100" wire:model="nilaiInput.{{ $mapelId }}.nilai" class="w-24 rounded-siskedo-md border border-ink-200 bg-white px-2 py-1 text-sm dark:border-ink-700 dark:bg-ink-900">
                                    @error('nilaiInput.'.$mapelId.'.nilai') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                @elseif($existing && $existing->nilai !== null)
                                    @php $diBawah = (float) $existing->nilai < $ambang; @endphp
                                    <span class="inline-flex min-w-[3rem] justify-center rounded-full px-2.5 py-1 text-sm font-semibold {{ $diBawah ? 'bg-rose-50 text-rose-700 dark:bg-rose-900/20 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300' }}">{{ number_format((float) $existing->nilai, 2, ',', '.') }}</span>
                                @else
                                    <span class="text-ink-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 pr-3 text-sm text-ink-600 dark:text-ink-300">
                                @if($editMode)
                                    <textarea rows="2" wire:model="nilaiInput.{{ $mapelId }}.capaian_kompetensi" class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" placeholder="Capaian kompetensi (opsional)"></textarea>
                                    @error('nilaiInput.'.$mapelId.'.capaian_kompetensi') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                @else
                                    <span class="whitespace-pre-line">{{ $row['capaian_kompetensi'] ?: '-' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Kehadiran & catatan --}}
        <x-ui.card>
            <h3 class="text-base font-semibold text-ink-900 dark:text-white">Kehadiran &amp; Catatan Wali Kelas</h3>
            <div class="mt-4 grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Sakit</label>
                    @if($editMode)
                        <input type="number" min="0" max="365" wire:model="sakit" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        @error('sakit') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
                    @else
                        <div class="mt-1 text-lg font-semibold text-ink-800 dark:text-ink-100">{{ $rapor->sakit }} hari</div>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Izin</label>
                    @if($editMode)
                        <input type="number" min="0" max="365" wire:model="izin" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        @error('izin') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
                    @else
                        <div class="mt-1 text-lg font-semibold text-ink-800 dark:text-ink-100">{{ $rapor->izin }} hari</div>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Alpa</label>
                    @if($editMode)
                        <input type="number" min="0" max="365" wire:model="alpa" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        @error('alpa') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
                    @else
                        <div class="mt-1 text-lg font-semibold text-ink-800 dark:text-ink-100">{{ $rapor->alpa }} hari</div>
                    @endif
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Catatan Wali Kelas</label>
                @if($editMode)
                    <textarea rows="4" wire:model="catatanWaliKelas" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                    @error('catatanWaliKelas') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
                @else
                    <p class="mt-1 whitespace-pre-line text-sm text-ink-700 dark:text-ink-200">{{ $rapor->catatan_wali_kelas ?: '-' }}</p>
                @endif
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kokurikuler — Nama</label>
                    @if($editMode)
                        <input type="text" wire:model="kokurikulerNama" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    @else
                        <div class="mt-1 text-sm text-ink-700 dark:text-ink-200">{{ $rapor->kokurikuler_nama ?: '-' }}</div>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tanggal Rapor</label>
                    @if($editMode)
                        <input type="date" wire:model="tanggalRapor" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        @error('tanggalRapor') <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
                    @else
                        <div class="mt-1 text-sm text-ink-700 dark:text-ink-200">{{ $rapor->tanggal_rapor ? $rapor->tanggal_rapor->translatedFormat('d F Y') : '-' }}</div>
                    @endif
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Deskripsi Kokurikuler</label>
                    @if($editMode)
                        <textarea rows="2" wire:model="kokurikulerDeskripsi" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                    @else
                        <p class="mt-1 whitespace-pre-line text-sm text-ink-700 dark:text-ink-200">{{ $rapor->kokurikuler_deskripsi ?: '-' }}</p>
                    @endif
                </div>
            </div>
        </x-ui.card>

        <div class="space-y-6">
            {{-- Ekstrakurikuler --}}
            <x-ui.card>
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Ekstrakurikuler</h3>
                    @if($editMode)
                        <button type="button" wire:click="tambahEkskul" class="rounded-siskedo-md border border-ink-200 px-2.5 py-1 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300">+ Tambah</button>
                    @endif
                </div>
                <div class="mt-3 space-y-3">
                    @forelse(($editMode ? $ekskulInput : $rapor->ekstrakurikuler) as $idx => $ekskul)
                        @if($editMode)
                            @php $row = $ekskul; @endphp
                            <div wire:key="ekskul-{{ $idx }}" class="rounded-siskedo-md border border-ink-100 p-3 dark:border-ink-800">
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                    <input type="text" wire:model="ekskulInput.{{ $idx }}.nama" placeholder="Nama ekskul" class="rounded-siskedo-md border border-ink-200 bg-white px-2 py-1.5 text-sm dark:border-ink-700 dark:bg-ink-900">
                                    <input type="text" wire:model="ekskulInput.{{ $idx }}.nilai" placeholder="Nilai/Predikat (B/SB)" class="rounded-siskedo-md border border-ink-200 bg-white px-2 py-1.5 text-sm dark:border-ink-700 dark:bg-ink-900">
                                    <button type="button" wire:click="hapusEkskul({{ $idx }})" class="rounded-siskedo-md border border-rose-200 px-2 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-800/50 dark:text-rose-300">Hapus Baris</button>
                                </div>
                                <textarea rows="2" wire:model="ekskulInput.{{ $idx }}.keterangan" placeholder="Keterangan" class="mt-2 w-full rounded-siskedo-md border border-ink-200 bg-white px-2 py-1.5 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                            </div>
                        @else
                            <div class="rounded-siskedo-md bg-ink-50 p-3 dark:bg-ink-800/50">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $ekskul->nama }}</span>
                                    @if($ekskul->nilai)
                                        <x-ui.badge color="blue">{{ $ekskul->nilai }}</x-ui.badge>
                                    @endif
                                </div>
                                @if($ekskul->keterangan)
                                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">{{ $ekskul->keterangan }}</p>
                                @endif
                            </div>
                        @endif
                    @empty
                        <p class="text-sm text-ink-500 dark:text-ink-400">Belum ada data ekstrakurikuler.</p>
                    @endforelse
                </div>
            </x-ui.card>

            {{-- Pengesahan --}}
            <x-ui.card>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Pengesahan</h3>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach([
                        ['waliKelasNama', 'wali_kelas_nama', 'Nama Wali Kelas', 'text'],
                        ['waliKelasNip', 'wali_kelas_nip', 'NIP Wali Kelas', 'text'],
                        ['kepalaSekolahNama', 'kepala_sekolah_nama', 'Nama Kepala Sekolah', 'text'],
                        ['kepalaSekolahNip', 'kepala_sekolah_nip', 'NIP Kepala Sekolah', 'text'],
                    ] as [$prop, $field, $label, $type])
                        <div>
                            <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">{{ $label }}</label>
                            @if($editMode)
                                <input type="{{ $type }}" wire:model="{{ $prop }}" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                @error($prop) <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span> @enderror
                            @else
                                <div class="mt-1 text-sm text-ink-700 dark:text-ink-200">{{ $rapor->{$field} ?: '-' }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    </div>

    {{-- Modal konfirmasi simpan --}}
    <flux:modal name="konfirmasi-simpan-rapor" class="max-w-md">
        <form wire:submit="simpanRapor" class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Simpan Perubahan Rapor?</flux:heading>
                <flux:description>Nilai, capaian, kehadiran, catatan, dan pengesahan rapor {{ $rapor->siswa?->nama_lengkap ?? 'siswa' }} akan diperbarui. Perubahan tercatat di log audit.</flux:description>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupKonfirmasiSimpan" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="simpanRapor" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">Ya, Simpan Perubahan</button>
            </div>
        </form>
    </flux:modal>
</div>
