<div class="space-y-6">
    <x-ui.page-header
        title="Analisa Hasil Belajar"
        description="Rekap rapor peserta didik per kelas & semester, impor leger Excel atau PDF rapor, dan pantau mapel di bawah ambang perlu perhatian."
    >
        @can('rapor.manage')
            <a href="{{ route('akademik.rapor.pengaturan') }}" wire:navigate class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200">
                Pengaturan &amp; Mapel
            </a>
        @endcan
        @can('rapor.import')
            <button type="button" wire:click="bukaImport" class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                Impor Rapor
            </button>
        @endcan
    </x-ui.page-header>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="setTab('rekap')" class="rounded-siskedo-md px-4 py-2 text-sm font-medium {{ $tab === 'rekap' ? 'bg-brand-600 text-white' : 'border border-ink-200 bg-white text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200' }}">Rekap Hasil Belajar</button>
        <button type="button" wire:click="setTab('analitik')" class="rounded-siskedo-md px-4 py-2 text-sm font-medium {{ $tab === 'analitik' ? 'bg-brand-600 text-white' : 'border border-ink-200 bg-white text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200' }}">Analitik &amp; Grafik</button>
        @can('rapor.import')
            <button type="button" wire:click="setTab('impor')" class="rounded-siskedo-md px-4 py-2 text-sm font-medium {{ $tab === 'impor' ? 'bg-brand-600 text-white' : 'border border-ink-200 bg-white text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200' }}">Impor Leger / PDF</button>
            <button type="button" wire:click="bukaErap" class="rounded-siskedo-md px-4 py-2 text-sm font-medium {{ $tab === 'erapor' ? 'bg-brand-600 text-white' : 'border border-ink-200 bg-white text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200' }}">Tarik e-Rapor</button>
        @endcan
        @can('rapor.manage')
            <button type="button" wire:click="bukaKoneksi" class="rounded-siskedo-md px-4 py-2 text-sm font-medium {{ $tab === 'koneksi' ? 'bg-brand-600 text-white' : 'border border-ink-200 bg-white text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200' }}">Koneksi e-Rapor</button>
        @endcan
        <button type="button" wire:click="setTab('arsip-pdf')" class="rounded-siskedo-md px-4 py-2 text-sm font-medium {{ $tab === 'arsip-pdf' ? 'bg-brand-600 text-white' : 'border border-ink-200 bg-white text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200' }}">Arsip PDF</button>
    </div>

    @if($tab === 'rekap')
        {{-- Filter --}}
        <x-ui.card>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
                <div class="xl:col-span-2">
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Cari Siswa (nama/NISN/NIS)</label>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Ketik nama atau NISN..." class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                </div>
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran</label>
                    <select wire:model.live="tahunAjaranId" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        <option value="">Semua</option>
                        @foreach($tahunAjarans as $ta)
                            <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}{{ $ta->aktif ? ' (aktif)' : '' }}</option>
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
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-ink-500 dark:text-ink-400">
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" wire:model.live="filterPerhatian" class="rounded border-ink-300 text-brand-600">
                    Hanya siswa dengan nilai di bawah {{ rtrim(rtrim(number_format($ambang, 2, ',', '.'), '0'), ',') }}
                </label>
                <span>Ambang "perlu perhatian" saat ini: <strong>{{ rtrim(rtrim(number_format($ambang, 2, ',', '.'), '0'), ',') }}</strong> (dapat diubah di Pengaturan).</span>
            </div>
        </x-ui.card>

        {{-- Ringkasan --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
                <div class="text-xs uppercase tracking-wide text-ink-400">Rapor Tersedia</div>
                <div class="mt-2 text-2xl font-bold text-ink-900 dark:text-white">{{ $stats['total_rapor'] }}</div>
                <div class="text-xs text-ink-500">sesuai filter</div>
            </div>
            <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
                <div class="text-xs uppercase tracking-wide text-ink-400">Rata-rata Keseluruhan</div>
                <div class="mt-2 text-2xl font-bold text-ink-900 dark:text-white">{{ $stats['rata_rata'] !== null ? number_format($stats['rata_rata'], 2, ',', '.') : '-' }}</div>
                <div class="text-xs text-ink-500">seluruh mapel</div>
            </div>
            <div class="rounded-siskedo-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-800/50 dark:bg-amber-900/10">
                <div class="text-xs uppercase tracking-wide text-amber-700 dark:text-amber-300">Perlu Perhatian</div>
                <div class="mt-2 text-2xl font-bold text-amber-900 dark:text-amber-100">{{ $stats['perlu_perhatian'] }}</div>
                <div class="text-xs text-amber-700/80 dark:text-amber-300/80">siswa dengan mapel &lt; {{ rtrim(rtrim(number_format($ambang, 2, ',', '.'), '0'), ',') }}</div>
            </div>
            <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
                <div class="text-xs uppercase tracking-wide text-ink-400">Mapel Rata-rata Terendah</div>
                <div class="mt-2 truncate text-sm font-bold text-ink-900 dark:text-white" title="{{ $stats['mapel_terendah']['nama'] ?? '-' }}">{{ $stats['mapel_terendah']['nama'] ?? '-' }}</div>
                <div class="text-xs text-ink-500">{{ $stats['mapel_terendah']['rata_rata'] !== null ? number_format($stats['mapel_terendah']['rata_rata'], 2, ',', '.') : '-' }}</div>
            </div>
        </div>

        <x-ui.card>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            <th class="py-2 pr-3">Siswa</th>
                            <th class="py-2 pr-3">Tahun / Semester</th>
                            <th class="py-2 pr-3">Kelas</th>
                            <th class="py-2 pr-3">Rata-rata</th>
                            <th class="py-2 pr-3">Terendah</th>
                            <th class="py-2 pr-3">Perlu Perhatian</th>
                            <th class="py-2 pr-3">Kehadiran</th>
                            <th class="py-2 pr-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $rapor)
                            @php
                                $rata = $rapor->rataRata();
                                $min = $analytics->nilaiMin($rapor);
                                $perhatianList = $analytics->mapelPerluPerhatian($rapor, $ambang);
                            @endphp
                            <tr class="border-b border-ink-100 align-top dark:border-ink-800">
                                <td class="py-3 pr-3">
                                    <div class="font-medium text-ink-800 dark:text-ink-100">{{ $rapor->siswa?->nama_lengkap ?? '-' }}</div>
                                    <div class="text-xs text-ink-500">NISN {{ $rapor->siswa?->nisn ?: '-' }}</div>
                                </td>
                                <td class="py-3 pr-3 text-ink-600 dark:text-ink-300">
                                    <div>{{ $rapor->tahunAjaran?->tahun_ajaran ?? '-' }}</div>
                                    <div class="text-xs text-ink-500">{{ $rapor->semester }}</div>
                                </td>
                                <td class="py-3 pr-3 text-ink-600 dark:text-ink-300">
                                    <div>{{ $rapor->kelas?->labelLengkap() ?? '-' }}</div>
                                    <div class="text-xs text-ink-500">Tingkat {{ $rapor->tingkat }} · Fase {{ $rapor->fase ?: '-' }}</div>
                                </td>
                                <td class="py-3 pr-3 font-semibold text-ink-800 dark:text-ink-100">{{ $rata !== null ? number_format($rata, 2, ',', '.') : '-' }}</td>
                                <td class="py-3 pr-3">
                                    @if($min !== null)
                                        <span class="{{ $min < $ambang ? 'font-semibold text-rose-600 dark:text-rose-400' : 'text-ink-600 dark:text-ink-300' }}">{{ number_format($min, 2, ',', '.') }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="py-3 pr-3">
                                    @if($perhatianList->isNotEmpty())
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($perhatianList as $pn)
                                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:bg-amber-900/20 dark:text-amber-300">{{ $pn->mataPelajaran?->kode ?? '?' }}: {{ number_format((float) $pn->nilai, 2, ',', '.') }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <x-ui.badge color="green">Baik</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-3 pr-3 text-xs text-ink-500">
                                    S {{ $rapor->sakit }} · I {{ $rapor->izin }} · A {{ $rapor->alpa }}
                                </td>
                                <td class="py-3 pr-3 text-right">
                                    <a href="{{ route('akademik.rapor.show', $rapor) }}" wire:navigate class="text-xs font-medium text-brand-600 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center">
                                    <p class="text-sm font-medium text-ink-700 dark:text-ink-200">Belum ada rapor sesuai filter.</p>
                                    <p class="mt-1 text-xs text-ink-400">Gunakan tab Impor Leger / PDF untuk menambahkan data rapor, atau ubah filter tahun ajaran/semester/kelas.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($records->hasPages())
                <div class="mt-4">{{ $records->links() }}</div>
            @endif
        </x-ui.card>
    @endif

    @if($tab === 'analitik')
        @php
            $maxDistribusi = max(1, collect($distribusi)->max('jumlah') ?? 1);
            $maxTren = max(1, collect($trenSemester)->max('rata_rata') ?? 1);
        @endphp

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            {{-- Distribusi rata-rata --}}
            <x-ui.card>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Distribusi Rata-rata Rapor</h3>
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Sebaran siswa berdasarkan rata-rata seluruh mapel pada filter aktif.</p>
                <div class="mt-4 space-y-2.5">
                    @foreach($distribusi as $bucket)
                        @php $lebar = (int) round(($bucket['jumlah'] / $maxDistribusi) * 100); @endphp
                        <div class="flex items-center gap-3">
                            <span class="w-24 shrink-0 text-xs text-ink-500 dark:text-ink-400">{{ $bucket['label'] }}</span>
                            <div class="h-6 flex-1 overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                                <div class="flex h-6 items-center justify-end rounded-full px-2 text-[11px] font-semibold text-white {{ $bucket['warna'] }}" style="width: {{ $lebar }}%; min-width: {{ $bucket['jumlah'] > 0 ? '1.75rem' : '0' }}">{{ $bucket['jumlah'] > 0 ? $bucket['jumlah'] : '' }}</div>
                            </div>
                            <span class="w-8 shrink-0 text-right text-xs font-semibold text-ink-600 dark:text-ink-300">{{ $bucket['jumlah'] }}</span>
                        </div>
                    @endforeach
                </div>
                @if(collect($distribusi)->sum('jumlah') === 0)
                    <p class="mt-3 text-sm text-ink-500">Belum ada data rapor pada filter ini.</p>
                @endif
            </x-ui.card>

            {{-- Tren per semester --}}
            <x-ui.card>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Tren Rata-rata per Semester</h3>
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Perkembangan rata-rata nilai seluruh mapel lintas tahun ajaran &amp; semester.</p>
                @if($trenSemester->isNotEmpty())
                    <div class="mt-5 flex h-52 items-end gap-3 overflow-x-auto border-b border-ink-100 pb-1 dark:border-ink-800">
                        @foreach($trenSemester as $tren)
                            @php $tinggi = max(6, (int) round(((float) $tren['rata_rata'] / 100) * 180)); @endphp
                            <div class="flex min-w-[72px] flex-1 flex-col items-center justify-end gap-1">
                                <span class="text-xs font-semibold text-ink-700 dark:text-ink-200">{{ number_format((float) $tren['rata_rata'], 1, ',', '.') }}</span>
                                <div class="w-full max-w-[64px] rounded-t-md {{ (float) $tren['rata_rata'] < $ambang ? 'bg-amber-500' : 'bg-brand-600' }}" style="height: {{ $tinggi }}px"></div>
                                <div class="mt-1 text-center text-[10px] leading-tight text-ink-500 dark:text-ink-400">{{ $tren['label'] }}</div>
                                <div class="text-[10px] text-ink-400">{{ $tren['jumlah_rapor'] }} rapor</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-4 text-sm text-ink-500">Belum ada data untuk menampilkan tren.</p>
                @endif
            </x-ui.card>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            {{-- Rata-rata per mapel --}}
            <x-ui.card>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Rata-rata per Mata Pelajaran</h3>
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Diurutkan dari yang terendah. Warna merah menandakan rata-rata mapel di bawah ambang {{ rtrim(rtrim(number_format($ambang, 2, ',', '.'), '0'), ',') }}.</p>
                <div class="mt-4 space-y-2.5">
                    @forelse($perMapel as $mapel)
                        @php
                            $diBawah = (float) $mapel['rata_rata'] < $ambang;
                            $lebar = max(2, min(100, (int) round((float) $mapel['rata_rata'])));
                        @endphp
                        <div>
                            <div class="flex items-center justify-between gap-3 text-xs">
                                <span class="min-w-0 truncate text-ink-700 dark:text-ink-200" title="{{ $mapel['nama'] }}">{{ $mapel['kode'] }} · {{ $mapel['nama'] }}</span>
                                <span class="shrink-0 font-semibold {{ $diBawah ? 'text-rose-600 dark:text-rose-400' : 'text-ink-700 dark:text-ink-200' }}">{{ number_format((float) $mapel['rata_rata'], 2, ',', '.') }}</span>
                            </div>
                            <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800">
                                <div class="h-2.5 rounded-full {{ $diBawah ? 'bg-rose-500' : 'bg-emerald-500' }}" style="width: {{ $lebar }}%"></div>
                            </div>
                            <div class="mt-0.5 text-[10px] text-ink-400">{{ $mapel['jumlah'] }} nilai · {{ $mapel['di_bawah_ambang'] }} di bawah ambang</div>
                        </div>
                    @empty
                        <p class="text-sm text-ink-500">Belum ada nilai mapel pada filter ini.</p>
                    @endforelse
                </div>
            </x-ui.card>

            {{-- Ringkasan per kelas --}}
            <x-ui.card>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Ringkasan per Kelas</h3>
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Jumlah rapor, rata-rata, dan siswa perlu perhatian per kelas.</p>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                                <th class="py-2 pr-3">Kelas</th>
                                <th class="py-2 pr-3">Rapor</th>
                                <th class="py-2 pr-3">Rata-rata</th>
                                <th class="py-2 pr-3">Perlu Perhatian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ringkasanKelas as $kelas)
                                <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                    <td class="py-2.5 pr-3 font-medium text-ink-800 dark:text-ink-100">{{ $kelas['label'] }}</td>
                                    <td class="py-2.5 pr-3 text-ink-600 dark:text-ink-300">{{ $kelas['jumlah'] }}</td>
                                    <td class="py-2.5 pr-3 text-ink-600 dark:text-ink-300">{{ $kelas['rata_rata'] !== null ? number_format((float) $kelas['rata_rata'], 2, ',', '.') : '-' }}</td>
                                    <td class="py-2.5 pr-3">
                                        @if($kelas['perlu_perhatian'] > 0)
                                            <x-ui.badge color="amber">{{ $kelas['perlu_perhatian'] }} siswa</x-ui.badge>
                                        @else
                                            <x-ui.badge color="green">Aman</x-ui.badge>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-5 text-center text-sm text-ink-500">Belum ada data kelas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>

        {{-- Siswa perlu perhatian --}}
        <x-ui.card>
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Siswa Perlu Perhatian</h3>
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Diurutkan berdasarkan jumlah mapel di bawah ambang, lalu nilai terendah. Maksimal 20 siswa pada filter aktif.</p>
                </div>
                <span class="text-xs font-medium text-ink-500">{{ $siswaPerhatian->count() }} siswa</span>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-3 lg:grid-cols-2">
                @forelse($siswaPerhatian as $rapor)
                    @php
                        $mapelBawah = $analytics->mapelPerluPerhatian($rapor, $ambang);
                    @endphp
                    <div class="rounded-siskedo-md border border-amber-100 bg-amber-50/50 p-3 dark:border-amber-900/40 dark:bg-amber-900/10">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $rapor->siswa?->nama_lengkap ?? '-' }}</div>
                                <div class="text-xs text-ink-500">NISN {{ $rapor->siswa?->nisn ?: '-' }} · {{ $rapor->kelas?->labelLengkap() ?? '-' }} · {{ $rapor->semester }}</div>
                            </div>
                            <a href="{{ route('akademik.rapor.show', $rapor) }}" wire:navigate class="shrink-0 text-xs font-medium text-brand-600 hover:underline">Detail</a>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach($mapelBawah->take(6) as $pn)
                                <span class="inline-flex items-center rounded-full bg-white px-2 py-0.5 text-[11px] font-medium text-rose-700 ring-1 ring-rose-100 dark:bg-ink-900 dark:text-rose-300 dark:ring-rose-900/40">{{ $pn->mataPelajaran?->kode ?? '?' }}: {{ number_format((float) $pn->nilai, 2, ',', '.') }}</span>
                            @endforeach
                            @if($mapelBawah->count() > 6)
                                <span class="text-[11px] text-ink-500">+{{ $mapelBawah->count() - 6 }} lainnya</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-ink-500">Tidak ada siswa dengan nilai di bawah ambang pada filter ini.</p>
                @endforelse
            </div>
        </x-ui.card>
    @endif

    @if($tab === 'impor')
        <x-ui.card>
            <h3 class="text-base font-semibold text-ink-900 dark:text-white">Unggah Leger Excel / PDF Rapor</h3>
            <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Pilih tahun ajaran, semester, dan kelas tujuan sebelum mengunggah. Pencocokan siswa menggunakan NISN; nama hanya diverifikasi. Data belum disimpan sebelum Anda meninjau pratinjau dan mengonfirmasi.</p>
            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran</label>
                    <select wire:model="importTahunAjaranId" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        <option value="">Pilih tahun ajaran</option>
                        @foreach($tahunAjarans as $ta)
                            <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}{{ $ta->aktif ? ' (aktif)' : '' }}</option>
                        @endforeach
                    </select>
                    @error('importTahunAjaranId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Semester</label>
                    <select wire:model="importSemester" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                    @error('importSemester') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kelas Tujuan</label>
                    <select wire:model="importKelasId" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        <option value="">Pilih kelas</option>
                        @foreach($kelasOptions as $k)
                            <option value="{{ $k->id }}">{{ $k->labelLengkap() }}</option>
                        @endforeach
                    </select>
                    @error('importKelasId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Berkas Leger (.xlsx/.xls) atau PDF Rapor</label>
                    <input type="file" wire:model="importFile" accept=".xlsx,.xls,.pdf" class="mt-1 block w-full text-xs text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-ink-300 dark:file:bg-brand-900/30 dark:file:text-brand-300">
                    @error('importFile') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <button type="button" wire:click="unggahImport" wire:loading.attr="disabled" wire:target="unggahImport,importFile" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                    <span wire:loading.remove wire:target="unggahImport">Unggah &amp; Pratinjau</span>
                    <span wire:loading wire:target="unggahImport">Memproses berkas...</span>
                </button>
                @if($pratinjau !== [])
                    <button type="button" wire:click="batalPratinjau" class="rounded-siskedo-md border border-ink-200 px-4 py-2 text-sm font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300">Batalkan Pratinjau</button>
                @endif
                <span class="text-xs text-ink-400">Berkas Excel hanya diproses untuk pratinjau. Bila impor disimpan, berkas PDF diarsipkan otomatis di server. Maksimal {{ number_format(((int) config('rapor.max_import_kb', 10240)) / 1024, 0) }} MB.</span>
            </div>
            @if($importError)
                <div class="mt-4 rounded-siskedo-md border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-800/50 dark:bg-rose-900/10 dark:text-rose-300">{{ $importError }}</div>
            @endif
        </x-ui.card>
    @endif

    @if($tab === 'koneksi')
        @can('rapor.manage')
            @php
                $labelSumber = ['db' => 'Pengaturan Aplikasi', 'env' => '.env', 'default' => 'Bawaan'];
                $sumberPull = $koneksiPullInfo['sumber'] ?? [];
                $sumberPush = $koneksiPushInfo['sumber'] ?? [];
                $kelasInput = 'mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900';
                $kelasLabel = 'block text-xs font-medium text-ink-500 dark:text-ink-400';
            @endphp
            <div class="space-y-4">
                {{-- Kartu tarik (pull) --}}
                <x-ui.card>
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-ink-900 dark:text-white">Tarik dari Bridge e-Rapor (SISKEDO &rarr; Bridge)</h3>
                            <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Dipakai untuk mode lokal (bridge di komputer yang sama) maupun pull lewat Tailscale / Cloudflare Tunnel. Secret disimpan terenkripsi dan tidak pernah ditampilkan lagi setelah disimpan.</p>
                        </div>
                        <span class="rounded-full bg-ink-100 px-2.5 py-1 text-xs font-medium text-ink-700 dark:bg-ink-800 dark:text-ink-200">
                            URL: {{ $labelSumber[$sumberPull['url'] ?? 'default'] ?? '-' }} &middot; Secret: {{ $labelSumber[$sumberPull['client_secret'] ?? 'env'] ?? '-' }}
                        </span>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="{{ $kelasLabel }}">URL Bridge</label>
                            <input type="url" wire:model="koneksiPullUrl" placeholder="http://127.0.0.1:8536" class="{{ $kelasInput }}">
                            <p class="mt-1 text-[11px] text-ink-400">Lokal: <code>http://127.0.0.1:8536</code>. Homelab/VPS: alamat HTTPS bridge (mis. Tailscale Serve atau Cloudflare Tunnel).</p>
                            @error('koneksiPullUrl') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="{{ $kelasLabel }}">Client ID</label>
                            <input type="text" wire:model="koneksiPullClientId" autocomplete="off" class="{{ $kelasInput }}">
                            @error('koneksiPullClientId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="{{ $kelasLabel }}">Client Secret</label>
                            <input type="password" wire:model="koneksiPullSecret" autocomplete="new-password" class="{{ $kelasInput }}"
                                placeholder="{{ ($koneksiPullInfo['client_secret_terisi'] ?? false) ? 'Sudah diisi — biarkan kosong bila tidak diubah' : 'Belum diisi' }}">
                            @error('koneksiPullSecret') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="{{ $kelasLabel }}">Timeout (detik)</label>
                            <input type="number" min="1" max="120" wire:model="koneksiPullTimeout" class="{{ $kelasInput }}">
                            @error('koneksiPullTimeout') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="md:col-span-2 border-t border-ink-100 pt-3 dark:border-ink-800">
                            <div class="text-xs font-semibold text-ink-600 dark:text-ink-300">Opsional: Cloudflare Access service token</div>
                            <p class="mt-0.5 text-[11px] text-ink-400">Isi hanya bila bridge di VPS diekspos lewat Cloudflare Tunnel yang dilindungi Access.</p>
                        </div>
                        <div>
                            <label class="{{ $kelasLabel }}">Access Client ID</label>
                            <input type="text" wire:model="koneksiPullAccessId" autocomplete="off" class="{{ $kelasInput }}" @disabled($koneksiPullHapusAccess)>
                            @error('koneksiPullAccessId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="{{ $kelasLabel }}">Access Client Secret</label>
                            <input type="password" wire:model="koneksiPullAccessSecret" autocomplete="new-password" class="{{ $kelasInput }}" @disabled($koneksiPullHapusAccess)
                                placeholder="{{ ($koneksiPullInfo['access_client_secret_terisi'] ?? false) ? 'Sudah diisi — biarkan kosong bila tidak diubah' : 'Belum diisi' }}">
                            @error('koneksiPullAccessSecret') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs text-ink-600 dark:text-ink-300 md:col-span-2">
                            <input type="checkbox" wire:model="koneksiPullHapusAccess" class="rounded border-ink-300 text-brand-600">
                            <span>Hapus pengaturan Cloudflare Access (kosongkan token)</span>
                        </label>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="simpanKoneksiPull" wire:loading.attr="disabled" wire:target="simpanKoneksiPull" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">Simpan Konfigurasi Tarik</button>
                        <button type="button" wire:click="ujiKoneksi" wire:loading.attr="disabled" wire:target="ujiKoneksi" class="rounded-siskedo-md border border-ink-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 disabled:opacity-50 dark:border-ink-700 dark:text-ink-200 dark:hover:bg-ink-800">
                            <span wire:loading.remove wire:target="ujiKoneksi">Uji Koneksi</span>
                            <span wire:loading wire:target="ujiKoneksi">Menghubungi bridge...</span>
                        </button>
                        <span class="text-xs text-ink-400">Uji Koneksi memakai nilai yang sedang tampil di formulir (belum tentu tersimpan).</span>
                    </div>

                    @if($koneksiPullUji !== [])
                        @if(!empty($koneksiPullUji['ok']))
                            <div class="mt-3 rounded-siskedo-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800 dark:border-emerald-800/50 dark:bg-emerald-900/10 dark:text-emerald-300">
                                <div class="font-semibold">{{ $koneksiPullUji['pesan'] }}</div>
                                <div class="mt-1 grid grid-cols-2 gap-x-4 gap-y-0.5 sm:grid-cols-3">
                                    <div>URL: {{ $koneksiPullUji['url'] ?? '-' }}</div>
                                    <div>Status: {{ $koneksiPullUji['status'] ?? '-' }}</div>
                                    <div>Adapter: {{ $koneksiPullUji['adapter'] ?? '-' }}</div>
                                    <div>Versi API: {{ $koneksiPullUji['api_version'] ?? '-' }}</div>
                                    <div>Semester tersedia: {{ $koneksiPullUji['jumlah_semester'] ?? 0 }}</div>
                                    <div>Latensi: {{ $koneksiPullUji['latensi_ms'] ?? '-' }} ms</div>
                                </div>
                            </div>
                        @else
                            <div class="mt-3 rounded-siskedo-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-800/50 dark:bg-rose-900/10 dark:text-rose-300">
                                <div class="font-semibold">Koneksi gagal</div>
                                <div class="mt-0.5">{{ $koneksiPullUji['pesan'] ?? 'Terjadi kesalahan.' }}</div>
                            </div>
                        @endif
                    @endif
                </x-ui.card>

                {{-- Kartu unggah (push) --}}
                <x-ui.card>
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-ink-900 dark:text-white">Unggah ke SISKEDO (Bridge &rarr; SISKEDO)</h3>
                            <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Laptop/sekolah mengirim data rapor ke endpoint ini lewat Tailscale atau HTTPS. Data masuk antrean pratinjau dulu dan baru tersimpan setelah admin meninjau.</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ ($koneksiPushInfo['siap'] ?? false) ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/20 dark:text-amber-300' }}">
                            {{ ($koneksiPushInfo['siap'] ?? false) ? 'Siap menerima push' : 'Belum siap menerima push' }}
                        </span>
                    </div>

                    <div class="mt-4 rounded-siskedo-md border border-ink-200 bg-ink-50 p-3 text-xs text-ink-700 dark:border-ink-700 dark:bg-ink-900/50 dark:text-ink-200">
                        <div class="font-semibold">Endpoint penerimaan push</div>
                        <code class="mt-1 block break-all rounded bg-white px-2 py-1 font-mono text-[11px] text-ink-800 dark:bg-ink-950 dark:text-ink-100">{{ $pushEndpoint }}</code>
                        <div class="mt-2 font-semibold">Isi di <code>C:\erapor-bridge\.env</code> pada laptop:</div>
                        <pre class="mt-1 overflow-x-auto rounded bg-white p-2 font-mono text-[11px] leading-relaxed text-ink-800 dark:bg-ink-950 dark:text-ink-100">BRIDGE_PUSH_URL={{ $pushEndpoint }}
BRIDGE_PUSH_CLIENT_ID={{ ($koneksiPushInfo['client_id'] ?? '') !== '' ? $koneksiPushInfo['client_id'] : 'siskedo-laptop' }}
BRIDGE_PUSH_CLIENT_SECRET=&lt;secret yang dibuat di kartu ini&gt;
BRIDGE_ERAPOR_PDF_DIR=C:\newappraporsd2025\wwwroot\public</pre>
                        <div class="mt-2">Uji dari laptop: <code>push-rapor.bat --ping</code> &middot; <code>push-rapor.bat 20261 --dry-run</code> &middot; <code>push-rapor.bat 20261</code></div>
                        <div class="mt-2">Jika <code>BRIDGE_ERAPOR_PDF_DIR</code> diisi folder <code>public</code> e-Rapor, Bridge juga mengunggah berkas PDF rapor tiap siswa agar diarsipkan otomatis per kelas di SISKEDO.</div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="inline-flex items-center gap-2 text-sm text-ink-700 dark:text-ink-200">
                                <input type="checkbox" wire:model="koneksiPushEnabled" class="rounded border-ink-300 text-brand-600">
                                <span>Aktifkan penerimaan push e-Rapor</span>
                            </label>
                            @error('koneksiPushEnabled') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="{{ $kelasLabel }}">Client ID pengirim</label>
                            <input type="text" wire:model="koneksiPushClientId" autocomplete="off" placeholder="siskedo-laptop" class="{{ $kelasInput }}">
                            <p class="mt-1 text-[11px] text-ink-400">Harus sama dengan <code>BRIDGE_PUSH_CLIENT_ID</code> di laptop.</p>
                            @error('koneksiPushClientId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="{{ $kelasLabel }}">Client Secret pengirim</label>
                            <input type="password" wire:model="koneksiPushSecret" autocomplete="new-password" class="{{ $kelasInput }}"
                                placeholder="{{ ($koneksiPushInfo['client_secret_terisi'] ?? false) ? 'Sudah diisi — biarkan kosong bila tidak diubah' : 'Belum diisi — klik Buat Secret Acak' }}">
                            <p class="mt-1 text-[11px] text-ink-400">Sumber: {{ $labelSumber[$sumberPush['client_secret'] ?? 'env'] ?? '-' }}. Secret tidak bisa dilihat lagi setelah halaman ditutup.</p>
                            @error('koneksiPushSecret') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    @if($pushSecretBaru)
                        <div class="mt-3 rounded-siskedo-md border border-emerald-300 bg-emerald-50 p-3 text-xs text-emerald-900 dark:border-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-200">
                            <div class="font-semibold">Secret push baru (tampil sekali — salin sekarang):</div>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <code class="break-all rounded bg-white px-2 py-1 font-mono text-[11px] text-ink-900">{{ $pushSecretBaru }}</code>
                                <button type="button" x-data="{ copied: false }" x-on:click="navigator.clipboard.writeText(@js($pushSecretBaru)); copied = true; setTimeout(() => copied = false, 1500)" class="rounded-siskedo-md border border-emerald-300 bg-white px-2.5 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-100">
                                    <span x-text="copied ? 'Tersalin' : 'Salin Secret'">Salin Secret</span>
                                </button>
                            </div>
                            <p class="mt-2">Salin Client ID &amp; Secret ini ke <code>C:\erapor-bridge\.env</code> pada laptop, lalu uji dengan <code>push-rapor.bat --ping</code>.</p>
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="simpanKoneksiPush" wire:loading.attr="disabled" wire:target="simpanKoneksiPush" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">Simpan Konfigurasi Unggah</button>
                        <button type="button" wire:click="buatSecretPush" wire:confirm="Buat secret push baru? Secret lama yang terpasang di laptop tidak akan berlaku lagi sampai diganti." wire:loading.attr="disabled" wire:target="buatSecretPush" class="rounded-siskedo-md border border-ink-200 px-4 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 disabled:opacity-50 dark:border-ink-700 dark:text-ink-200 dark:hover:bg-ink-800">Buat Secret Acak</button>
                    </div>

                    <div class="mt-4 border-t border-ink-100 pt-3 text-xs text-ink-500 dark:border-ink-800 dark:text-ink-400">
                        @if($inboxTerakhir)
                            <span class="font-semibold text-ink-700 dark:text-ink-200">Terakhir menerima push:</span>
                            {{ $inboxTerakhir->diterima_pada?->format('d/m/Y H:i') ?? '-' }} &middot;
                            pengirim {{ $inboxTerakhir->client_id ?: '-' }} &middot;
                            semester {{ $inboxTerakhir->semester_id }} &middot;
                            {{ $inboxTerakhir->jumlah_siswa }} siswa &middot;
                            status {{ $inboxTerakhir->status }}
                        @else
                            Belum ada data push yang diterima.
                        @endif
                    </div>
                </x-ui.card>
            </div>
        @endcan
    @endif

    @if($tab === 'erapor')
        @can('rapor.import')
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-ink-900 dark:text-white">Antrean dari Laptop (Push e-Rapor)</h3>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Data rapor yang dikirim Bridge e-Rapor dari laptop/sekolah masuk ke antrean ini dulu. Tinjau pratinjau, pilih tahun ajaran &amp; semester tujuan, baru simpan.</p>
                    </div>
                    <button type="button" wire:click="$refresh" class="rounded-siskedo-md border border-ink-200 px-3 py-1.5 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Muat Ulang</button>
                </div>

                @if($inboxPending->isEmpty())
                    <p class="mt-3 text-sm text-ink-500 dark:text-ink-400">Belum ada antrean menunggu. Kirim dari laptop dengan perintah <code>push-rapor.bat 20261</code> (isi kredensial push di tab Koneksi e-Rapor).</p>
                @else
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                                    <th class="py-2 pr-3">Diterima</th>
                                    <th class="py-2 pr-3">Semester e-Rapor</th>
                                    <th class="py-2 pr-3">Pengirim</th>
                                    <th class="py-2 pr-3">Siswa</th>
                                    <th class="py-2 pr-3">Tujuan</th>
                                    <th class="py-2 pr-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($inboxPending as $item)
                                    <tr wire:key="inbox-{{ $item->uuid }}" class="border-b border-ink-100 align-top dark:border-ink-800 {{ $eraporInboxAktif === $item->uuid ? 'bg-brand-50/50 dark:bg-brand-900/10' : '' }}">
                                        <td class="py-2.5 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $item->diterima_pada?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td class="py-2.5 pr-3">
                                            <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $item->semester_id }}</div>
                                            <div class="text-[11px] text-ink-400">{{ $item->tahun_ajaran_erapor ?? '-' }} &middot; {{ $item->semester_label_erapor ?? '-' }}</div>
                                        </td>
                                        <td class="py-2.5 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $item->client_id ?: '-' }}</td>
                                        <td class="py-2.5 pr-3 text-sm text-ink-800 dark:text-ink-100">
                                            {{ $item->jumlah_siswa }}
                                            @php $pdfTerkirim = (int) ($pdfStagingCounts[$item->uuid] ?? 0); @endphp
                                            @if($pdfTerkirim > 0)
                                                <div class="text-[11px] font-normal text-emerald-700 dark:text-emerald-300">{{ $pdfTerkirim }} PDF siap</div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                            {{ $item->tahunAjaran?->tahun_ajaran ?? '-' }} &middot; {{ $item->semester ?? '-' }}
                                        </td>
                                        <td class="py-2.5 pr-0 text-right">
                                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                <button type="button" wire:click="tinjauInbox('{{ $item->uuid }}')" wire:loading.attr="disabled" class="rounded-siskedo-md bg-brand-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">Tinjau</button>
                                                <button type="button" wire:click="bukaTolakInbox('{{ $item->uuid }}')" wire:loading.attr="disabled" wire:target="bukaTolakInbox" class="rounded-siskedo-md border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50 disabled:opacity-50 dark:border-rose-800/60 dark:text-rose-300 dark:hover:bg-rose-900/20">Tolak</button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if($inboxRiwayat->isNotEmpty())
                    <div class="mt-4 border-t border-ink-100 pt-3 dark:border-ink-800">
                        <div class="text-xs font-semibold text-ink-600 dark:text-ink-300">Riwayat antrean terakhir</div>
                        <ul class="mt-1.5 space-y-1 text-[11px] text-ink-500 dark:text-ink-400">
                            @foreach($inboxRiwayat as $r)
                                <li>
                                    {{ $r->diproses_pada?->format('d/m/Y H:i') ?? '-' }} &mdash; {{ $r->semester_id }} &mdash; {{ $r->jumlah_siswa }} siswa &mdash;
                                    <span class="font-medium {{ $r->status === 'committed' ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">{{ $r->status === 'committed' ? 'Disimpan' : 'Ditolak' }}</span>
                                    @if($r->pemroses) oleh {{ $r->pemroses->name }}@endif
                                    @if(is_array($r->hasil)) ({{ $r->hasil['baru'] ?? 0 }} baru, {{ $r->hasil['ditimpa'] ?? 0 }} ditimpa, {{ $r->hasil['dilewati'] ?? 0 }} dilewati)@endif
                                    @if($r->catatan && $r->status === 'rejected') &mdash; {{ $r->catatan }}@endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-ui.card>
        @endcan

        @if($eraporInboxAktif)
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-ink-900 dark:text-white">Tinjau Antrean dari Laptop</h3>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">
                            Antrean semester {{ $inboxAktif?->semester_id ?? '-' }} &middot; {{ $inboxAktif?->jumlah_siswa ?? 0 }} siswa &middot;
                            {{ $inboxPdfStagingCount }} PDF terunggah &middot;
                            dikirim {{ $inboxAktif?->diterima_pada?->format('d/m/Y H:i') ?? '-' }} oleh {{ $inboxAktif?->client_id ?: '-' }}.
                        </p>
                    </div>
                    <button type="button" wire:click="batalPratinjauErap" class="rounded-siskedo-md border border-ink-200 px-4 py-2 text-sm font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300">Batalkan Tinjauan</button>
                </div>

                @if($eraporError)
                    <div class="mt-3 rounded-siskedo-md border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-800/50 dark:bg-rose-900/10 dark:text-rose-300">{{ $eraporError }}</div>
                @endif

                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran SISKEDO</label>
                        <select wire:model.live="eraporTahunAjaranId" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                            <option value="">Pilih tahun ajaran</option>
                            @foreach($tahunAjarans as $ta)
                                <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}{{ $ta->aktif ? ' (aktif)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('eraporTahunAjaranId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Semester SISKEDO</label>
                        <select wire:model.live="eraporSemester" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                            <option value="Ganjil">Ganjil</option>
                            <option value="Genap">Genap</option>
                        </select>
                        @error('eraporSemester') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                </div>
                <p class="mt-2 text-xs text-ink-400">Pratinjau dimuat ulang otomatis saat target diubah. Data belum disimpan sampai Anda menekan tombol Simpan di bawah pratinjau.</p>
            </x-ui.card>
        @else
            <x-ui.card>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Tarik Rapor dari e-Rapor (Bridge Lokal)</h3>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Ambil data rapor langsung dari Bridge e-Rapor di loopback (read-only, HMAC). Pilih semester e-Rapor dan tahun ajaran SISKEDO, lalu tinjau pratinjau sebelum menyimpan.</p>

                @if($eraporError)
                    <div class="mt-4 rounded-siskedo-md border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-800/50 dark:bg-rose-900/10 dark:text-rose-300">
                        {{ $eraporError }}
                        @if($eraporSemesters === [])
                            <button type="button" wire:click="bukaErap" class="ml-2 rounded-siskedo-md border border-rose-300 px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100 dark:border-rose-700 dark:text-rose-200">Coba Lagi</button>
                        @endif
                        @can('rapor.manage')
                            <button type="button" wire:click="bukaKoneksi" class="ml-2 rounded-siskedo-md border border-rose-300 px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100 dark:border-rose-700 dark:text-rose-200">Buka Koneksi e-Rapor</button>
                        @endcan
                    </div>
                @endif

                @if($eraporSemesters !== [])
                    <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                        <div>
                            <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Semester e-Rapor</label>
                            <select wire:model.live="eraporSemesterId" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                @foreach($eraporSemesters as $s)
                                    <option value="{{ $s['semester_id'] ?? '' }}">{{ $s['nama_semester'] ?? '-' }} (ID {{ $s['semester_id'] ?? '-' }})</option>
                                @endforeach
                            </select>
                            @error('eraporSemesterId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran SISKEDO</label>
                            <select wire:model="eraporTahunAjaranId" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="">Pilih tahun ajaran</option>
                                @foreach($tahunAjarans as $ta)
                                    <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}{{ $ta->aktif ? ' (aktif)' : '' }}</option>
                                @endforeach
                            </select>
                            @error('eraporTahunAjaranId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Semester SISKEDO</label>
                            <select wire:model="eraporSemester" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                            @error('eraporSemester') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="pratinjauErap" wire:loading.attr="disabled" wire:target="pratinjauErap" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                            <span wire:loading.remove wire:target="pratinjauErap">Cek &amp; Pratinjau</span>
                            <span wire:loading wire:target="pratinjauErap">Menarik data e-Rapor...</span>
                        </button>
                        @if($eraporPratinjau !== [])
                            <button type="button" wire:click="batalPratinjauErap" class="rounded-siskedo-md border border-ink-200 px-4 py-2 text-sm font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300">Batalkan Pratinjau</button>
                        @endif
                        <span class="text-xs text-ink-400">Data diambil lewat Bridge e-Rapor lokal (read-only). Tidak ada data yang disimpan sebelum Anda mengonfirmasi.</span>
                    </div>
                @endif
            </x-ui.card>
        @endif
    @endif

    @if($tab === 'arsip-pdf')
            <x-ui.card>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-ink-900 dark:text-white">Arsip PDF Rapor</h3>
                        <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">Berkas PDF hasil impor maupun tarik/unggah e-Rapor yang diarsipkan otomatis per kelas. {{ $arsip->count() }} berkas tersimpan.</p>
                    </div>
                    <a href="{{ route('akademik.rapor.arsip') }}" wire:navigate class="rounded-siskedo-md border border-ink-200 px-3 py-1.5 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Buka Halaman Arsip (filter &amp; unduh massal)</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                                <th class="py-2 pr-3">Nama File Asli</th>
                                <th class="py-2 pr-3">Tahun Ajaran</th>
                                <th class="py-2 pr-3">Semester</th>
                                <th class="py-2 pr-3">Kelas</th>
                                <th class="py-2 pr-3">Siswa</th>
                                <th class="py-2 pr-3">Ukuran</th>
                                <th class="py-2 pr-3">Diunggah</th>
                                <th class="py-2 pr-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($arsip as $a)
                                <tr class="border-b border-ink-100 align-top dark:border-ink-800">
                                    <td class="py-3 pr-3"><div class="font-medium text-ink-800 dark:text-ink-100">{{ $a->nama_file_asli }}</div></td>
                                    <td class="py-3 pr-3 text-ink-600 dark:text-ink-300"><div>{{ $a->tahunAjaran?->tahun_ajaran ?? '-' }}</div></td>
                                    <td class="py-3 pr-3 text-ink-600 dark:text-ink-300"><div>{{ $a->semester }}</div></td>
                                    <td class="py-3 pr-3 text-ink-600 dark:text-ink-300"><div>{{ $a->kelas?->labelLengkap() ?? '-' }}</div></td>
                                    <td class="py-3 pr-3 text-ink-600 dark:text-ink-300"><div>{{ $a->jumlah_siswa }} siswa</div></td>
                                    <td class="py-3 pr-3 text-ink-500"><div>{{ $a->ukuranLabel() }}</div></td>
                                    <td class="py-3 pr-3 text-ink-500"><div>{{ $a->created_at?->translatedFormat('d M Y H:i') ?? '-' }}</div></td>
                                    <td class="py-3 pr-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('rapor.arsip.download', $a) }}" wire:navigate class="text-xs font-medium text-brand-600 hover:underline">Unduh PDF</a>
                                            @can('rapor.manage')
                                                <button type="button" wire:click="konfirmasiHapusArsip('{{ $a->uuid }}')" class="rounded-siskedo-md border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-800/50 dark:text-rose-300 dark:hover:bg-rose-900/20">Hapus</button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-8 text-center">
                                        <p class="text-sm font-medium text-ink-700 dark:text-ink-200">Belum ada arsip PDF rapor.</p>
                                        <p class="mt-1 text-xs text-ink-400">Unggah rapor PDF melalui tab Impor Leger / PDF di halaman Analisa Hasil Belajar.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endif

    @if($tab === 'impor')
        @if($pratinjau !== [])
            <x-ui.card>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-ink-900 dark:text-white">Pratinjau Impor ({{ count($pratinjau) }} siswa)</h3>
                        <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                            Sumber: {{ $importSumber === 'pdf' ? 'PDF Rapor' : 'Leger Excel' }}.
                            Konflik nama & NISN tidak ditemukan tidak disimpan otomatis — perbaiki NISN, centang konfirmasi nama, atau lewati baris.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-ink-100 px-2.5 py-1 text-xs font-medium text-ink-700 dark:bg-ink-800 dark:text-ink-200">{{ $jumlahSiap }} siap disimpan</span>
                        @if($jumlahMenimpa > 0)
                            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 dark:bg-amber-900/20 dark:text-amber-300">{{ $jumlahMenimpa }} akan ditimpa</span>
                        @endif
                    </div>
                </div>

                @if($importPeringatan !== [])
                    <div class="mt-3 rounded-siskedo-md border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-800/50 dark:bg-amber-900/10 dark:text-amber-300">
                        <div class="font-semibold">Catatan pembacaan berkas:</div>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4">
                            @foreach($importPeringatan as $w)
                                <li>{{ $w }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                                <th class="py-2 pr-3">Lewati</th>
                                <th class="py-2 pr-3">NISN Berkas</th>
                                <th class="py-2 pr-3">Nama di Berkas</th>
                                <th class="py-2 pr-3">Siswa Terdaftar</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 pr-3">Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pratinjau as $i => $row)
                                @php
                                    $statusNamaBeda = !empty($row['nama_beda']);
                                    $adaMasalah = empty($row['ditemukan']) || $statusNamaBeda || !empty($row['duplikat']) || empty($row['nilai']);
                                    $lewati = !empty($row['lewati']);
                                @endphp
                                <tr wire:key="pratinjau-{{ $i }}" class="border-b border-ink-100 align-top dark:border-ink-800 {{ $lewati ? 'opacity-60' : '' }}">
                                    <td class="py-3 pr-3">
                                        <input type="checkbox" wire:model.live="pratinjau.{{ $i }}.lewati" class="rounded border-ink-300 text-brand-600" title="Centang untuk melewati baris ini">
                                    </td>
                                    <td class="py-3 pr-3">
                                        <div class="flex items-center gap-1">
                                            <input type="text" wire:model="pratinjau.{{ $i }}.nisn_input" class="w-28 rounded-siskedo-md border border-ink-200 bg-white px-2 py-1 text-xs dark:border-ink-700 dark:bg-ink-900" maxlength="10">
                                            <button type="button" wire:click="cocokkanUlang({{ $i }})" class="rounded-siskedo-md border border-ink-200 px-2 py-1 text-[11px] font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300">Cocokkan</button>
                                        </div>
                                        <div class="mt-1 text-[11px] text-ink-400">{{ $row['kelas'] ?? '' }}</div>
                                    </td>
                                    <td class="py-3 pr-3">
                                        <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $row['nama'] ?: '(tanpa nama)' }}</div>
                                        <div class="text-[11px] text-ink-400">NIS {{ $row['nis'] ?: '-' }}</div>
                                        @if($statusNamaBeda)
                                            <label class="mt-2 inline-flex items-start gap-1.5 text-[11px] text-amber-700 dark:text-amber-300">
                                                <input type="checkbox" wire:model.live="pratinjau.{{ $i }}.terima_nama_beda" class="mt-0.5 rounded border-ink-300 text-brand-600">
                                                <span>Nama berbeda — tetap cocokkan dengan siswa ini</span>
                                            </label>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-3">
                                        @if(!empty($row['ditemukan']))
                                            <div class="font-medium text-ink-800 dark:text-ink-100">{{ $row['siswa_nama'] }}</div>
                                            @if(!empty($row['siswa_uuid']))
                                                <a href="{{ route('buku-induk.show', ['siswa' => $row['siswa_uuid']]) }}" target="_blank" class="text-[11px] text-brand-600 hover:underline">Lihat profil</a>
                                            @endif
                                        @else
                                            <span class="text-xs text-rose-600 dark:text-rose-400">Tidak ditemukan</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-3">
                                        <div class="flex flex-wrap gap-1">
                                            @if(empty($row['ditemukan']))
                                                <x-ui.badge color="red">NISN tidak ditemukan</x-ui.badge>
                                            @endif
                                            @if($statusNamaBeda)
                                                <x-ui.badge color="amber">Nama berbeda</x-ui.badge>
                                            @endif
                                            @if(!empty($row['akan_menimpa']))
                                                <x-ui.badge color="amber">Akan ditimpa</x-ui.badge>
                                            @endif
                                            @if(!empty($row['duplikat']))
                                                <x-ui.badge color="red">Duplikat</x-ui.badge>
                                            @endif
                                            @if(!empty($row['ditemukan']) && !$adaMasalah && empty($row['akan_menimpa']))
                                                <x-ui.badge color="green">Siap</x-ui.badge>
                                            @endif
                                        </div>
                                        @if(!empty($row['peringatan']))
                                            <ul class="mt-1 max-w-xs list-disc space-y-0.5 pl-3 text-[11px] text-ink-500 dark:text-ink-400">
                                                @foreach($row['peringatan'] as $p)
                                                    <li>{{ $p }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        @if(!empty($row['mapel_tak_dikenal']))
                                            @can('rapor.manage')
                                                <a href="{{ route('akademik.rapor.pengaturan') }}" target="_blank" class="mt-1 inline-block text-[11px] font-medium text-brand-600 hover:underline">Atur mapel di Pengaturan Analisa Hasil Belajar</a>
                                            @endcan
                                        @endif
                                    </td>
                                    <td class="py-3 pr-3">
                                        <div class="flex max-w-xs flex-wrap gap-1">
                                            @foreach($row['nilai'] as $n)
                                                <span class="inline-flex items-center rounded-full bg-ink-100 px-2 py-0.5 text-[11px] text-ink-700 dark:bg-ink-800 dark:text-ink-200">{{ $n['kode'] }}: {{ rtrim(rtrim(number_format((float) $n['nilai'], 2, ',', '.'), '0'), ',') }}</span>
                                            @endforeach
                                        </div>
                                        <div class="mt-1 text-[11px] text-ink-400">
                                            Sakit {{ $row['sakit'] ?? 0 }} · Izin {{ $row['izin'] ?? 0 }} · Alpa {{ $row['alpa'] ?? 0 }}
                                            @if(($row['ekstrakurikuler'] ?? []) !== []) · {{ count($row['ekstrakurikuler']) }} ekskul @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-ink-100 pt-4 dark:border-ink-800">
                    <p class="text-xs text-ink-500 dark:text-ink-400">Data disimpan setelah konfirmasi. Rapor yang sudah ada pada siswa + tahun ajaran + semester yang sama akan ditimpa dan tercatat di log audit.</p>
                    <button type="button" wire:click="bukaKonfirmasiSimpan" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50" @disabled($jumlahSiap === 0)>
                        Simpan {{ $jumlahSiap }} Rapor
                    </button>
                </div>
            </x-ui.card>
        @endif
    @endif

    @if($tab === 'erapor')
        @if($eraporPratinjau !== [])
            <x-ui.card>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-ink-900 dark:text-white">{{ $eraporInboxAktif ? 'Pratinjau Antrean e-Rapor' : 'Pratinjau Tarik e-Rapor' }} ({{ count($eraporPratinjau) }} siswa)</h3>
                        <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                            @if($eraporInboxAktif)
                                Sumber: Antrean push dari laptop ({{ $eraporMeta['client_id'] ?? '-' }}) semester {{ $eraporMeta['semester_id'] ?? '-' }}.
                            @else
                                Sumber: Bridge e-Rapor lokal ({{ $eraporMeta['semester_id'] ?? '-' }}).
                            @endif
                            Konflik nama &amp; NISN tidak ditemukan tidak disimpan otomatis — centang konfirmasi nama, lewati baris, atau batalkan.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-ink-100 px-2.5 py-1 text-xs font-medium text-ink-700 dark:bg-ink-800 dark:text-ink-200">{{ $jumlahSiapErap }} siap disimpan</span>
                        @if($jumlahMenimpaErap > 0)
                            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 dark:bg-amber-900/20 dark:text-amber-300">{{ $jumlahMenimpaErap }} akan ditimpa</span>
                        @endif
                    </div>
                </div>

                @if($eraporPeringatan !== [])
                    <div class="mt-3 rounded-siskedo-md border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-800/50 dark:bg-amber-900/10 dark:text-amber-300">
                        <div class="font-semibold">Catatan dari Bridge e-Rapor:</div>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4">
                            @foreach($eraporPeringatan as $w)
                                <li>{{ $w }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                                <th class="py-2 pr-3">Lewati</th>
                                <th class="py-2 pr-3">NISN / Kelas e-Rapor</th>
                                <th class="py-2 pr-3">Nama di e-Rapor</th>
                                <th class="py-2 pr-3">Siswa SISKEDO</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 pr-3">Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($eraporPratinjau as $i => $row)
                                @php
                                    $statusNamaBeda = !empty($row['nama_beda']);
                                    $adaMasalah = empty($row['ditemukan']) || $statusNamaBeda || !empty($row['duplikat']) || empty($row['nilai']) || empty($row['kelas_id']);
                                    $lewati = !empty($row['lewati']);
                                @endphp
                                <tr wire:key="erapor-{{ $i }}" class="border-b border-ink-100 align-top dark:border-ink-800 {{ $lewati ? 'opacity-60' : '' }}">
                                    <td class="py-3 pr-3">
                                        <input type="checkbox" wire:model.live="eraporPratinjau.{{ $i }}.lewati" class="rounded border-ink-300 text-brand-600" title="Centang untuk melewati baris ini">
                                    </td>
                                    <td class="py-3 pr-3">
                                        <div class="text-xs font-medium text-ink-800 dark:text-ink-100">{{ $row['nisn'] ?? '-' }}</div>
                                        <div class="mt-1 text-[11px] text-ink-400">{{ $row['kelas'] ?? '-' }}</div>
                                        @if(!empty($row['pdf_tersedia']))
                                            <span class="mt-1 inline-block rounded-full bg-emerald-50 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300">PDF tersedia</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-3">
                                        <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ ($row['nama'] ?? '') !== '' ? $row['nama'] : '(tanpa nama)' }}</div>
                                        <div class="text-[11px] text-ink-400">NIS {{ ($row['nis'] ?? '') !== '' ? $row['nis'] : '-' }}</div>
                                        @if($statusNamaBeda)
                                            <label class="mt-2 inline-flex items-start gap-1.5 text-[11px] text-amber-700 dark:text-amber-300">
                                                <input type="checkbox" wire:model.live="eraporPratinjau.{{ $i }}.terima_nama_beda" class="mt-0.5 rounded border-ink-300 text-brand-600">
                                                <span>Nama berbeda — tetap cocokkan dengan siswa ini</span>
                                            </label>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-3">
                                        @if(!empty($row['ditemukan']))
                                            <div class="font-medium text-ink-800 dark:text-ink-100">{{ $row['siswa_nama'] }}</div>
                                            @if(!empty($row['siswa_uuid']))
                                                <a href="{{ route('buku-induk.show', ['siswa' => $row['siswa_uuid']]) }}" target="_blank" class="text-[11px] text-brand-600 hover:underline">Lihat profil</a>
                                            @endif
                                        @else
                                            <span class="text-xs text-rose-600 dark:text-rose-400">Tidak ditemukan</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-3">
                                        <div class="flex flex-wrap gap-1">
                                            @if(empty($row['ditemukan']))
                                                <x-ui.badge color="red">NISN tidak ditemukan</x-ui.badge>
                                            @endif
                                            @if($statusNamaBeda)
                                                <x-ui.badge color="amber">Nama berbeda</x-ui.badge>
                                            @endif
                                            @if(!empty($row['akan_menimpa']))
                                                <x-ui.badge color="amber">Akan ditimpa</x-ui.badge>
                                            @endif
                                            @if(!empty($row['duplikat']))
                                                <x-ui.badge color="red">Duplikat</x-ui.badge>
                                            @endif
                                            @if(empty($row['kelas_id']))
                                                <x-ui.badge color="red">Kelas tidak ada</x-ui.badge>
                                            @endif
                                            @if(!empty($row['ditemukan']) && !$adaMasalah && empty($row['akan_menimpa']))
                                                <x-ui.badge color="green">Siap</x-ui.badge>
                                            @endif
                                        </div>
                                        @if(!empty($row['peringatan']))
                                            <ul class="mt-1 max-w-xs list-disc space-y-0.5 pl-3 text-[11px] text-ink-500 dark:text-ink-400">
                                                @foreach($row['peringatan'] as $p)
                                                    <li>{{ $p }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        @if(!empty($row['mapel_tak_dikenal']))
                                            @can('rapor.manage')
                                                <a href="{{ route('akademik.rapor.pengaturan') }}" target="_blank" class="mt-1 inline-block text-[11px] font-medium text-brand-600 hover:underline">Atur mapel di Pengaturan Analisa Hasil Belajar</a>
                                            @endcan
                                        @endif
                                    </td>
                                    <td class="py-3 pr-3">
                                        <div class="flex max-w-xs flex-wrap gap-1">
                                            @foreach($row['nilai'] as $n)
                                                <span class="inline-flex items-center rounded-full bg-ink-100 px-2 py-0.5 text-[11px] text-ink-700 dark:bg-ink-800 dark:text-ink-200">{{ $n['kode'] }}: {{ rtrim(rtrim(number_format((float) $n['nilai'], 2, ',', '.'), '0'), ',') }}</span>
                                            @endforeach
                                        </div>
                                        <div class="mt-1 text-[11px] text-ink-400">
                                            Sakit {{ $row['sakit'] ?? 0 }} · Izin {{ $row['izin'] ?? 0 }} · Alpa {{ $row['alpa'] ?? 0 }}
                                            @if(($row['ekstrakurikuler'] ?? []) !== []) · {{ count($row['ekstrakurikuler']) }} ekskul @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-ink-100 pt-4 dark:border-ink-800">
                    <p class="text-xs text-ink-500 dark:text-ink-400">Data disimpan setelah konfirmasi. Rapor yang sudah ada pada siswa + tahun ajaran + semester yang sama akan ditimpa dan tercatat di log audit.</p>
                    <button type="button" wire:click="bukaKonfirmasiSimpanErap" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50" @disabled($jumlahSiapErap === 0)>
                        Simpan {{ $jumlahSiapErap }} Rapor
                    </button>
                </div>
            </x-ui.card>
        @endif
    @endif

    {{-- Modal konfirmasi impor --}}
    <flux:modal name="konfirmasi-impor" class="max-w-md">
        <form wire:submit="simpanImport" class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Simpan Hasil Impor Rapor?</flux:heading>
                <flux:description>
                    {{ $jumlahSiap }} rapor siap disimpan untuk tahun ajaran & semester yang dipilih. Data yang tersimpan dapat diubah melalui halaman detail rapor dan tercatat di log audit.
                </flux:description>
            </div>
            @if($jumlahMenimpa > 0)
                <div class="rounded-siskedo-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-800/50 dark:bg-amber-900/10 dark:text-amber-300">
                    <strong>Perhatian:</strong> {{ $jumlahMenimpa }} rapor sudah ada sebelumnya untuk siswa + tahun ajaran + semester yang sama dan akan <strong>ditimpa</strong> (nilai lama diganti).
                </div>
            @endif
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupKonfirmasiSimpan" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="simpanImport" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">Ya, Simpan Rapor</button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal konfirmasi tarik / antrean e-Rapor --}}
    <flux:modal name="konfirmasi-erapor" class="max-w-lg">
        <form wire:submit="simpanErap" class="space-y-4 p-2">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700 dark:bg-brand-900/30 dark:text-brand-300" aria-hidden="true">
                    &#10003;
                </div>
                <div>
                    <flux:heading size="lg">{{ $eraporInboxAktif ? 'Setujui & Simpan Antrean e-Rapor?' : 'Setujui & Simpan Hasil Tarik e-Rapor?' }}</flux:heading>
                    <flux:description>
                        {{ $eraporInboxAktif ? 'Antrean dari laptop ini akan disetujui dan datanya disimpan ke SISKEDO. Status antrean berubah menjadi selesai.' : 'Data hasil tarik dari Bridge e-Rapor akan disimpan ke SISKEDO.' }}
                        Perubahan tercatat di log audit dan dapat diubah melalui halaman detail rapor.
                    </flux:description>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div class="rounded-siskedo-md border border-ink-100 bg-ink-50/60 px-3 py-2.5 dark:border-ink-800 dark:bg-ink-900/40">
                    <div class="text-[11px] font-medium uppercase tracking-wide text-ink-400">Siap disimpan</div>
                    <div class="mt-0.5 text-xl font-semibold text-ink-900 dark:text-white">{{ $jumlahSiapErap }}</div>
                    <div class="text-[11px] text-ink-500 dark:text-ink-400">rapor siswa</div>
                </div>
                <div class="rounded-siskedo-md border px-3 py-2.5 {{ $jumlahMenimpaErap > 0 ? 'border-amber-200 bg-amber-50/70 dark:border-amber-800/50 dark:bg-amber-900/10' : 'border-ink-100 bg-ink-50/60 dark:border-ink-800 dark:bg-ink-900/40' }}">
                    <div class="text-[11px] font-medium uppercase tracking-wide {{ $jumlahMenimpaErap > 0 ? 'text-amber-600 dark:text-amber-300' : 'text-ink-400' }}">Akan ditimpa</div>
                    <div class="mt-0.5 text-xl font-semibold {{ $jumlahMenimpaErap > 0 ? 'text-amber-800 dark:text-amber-200' : 'text-ink-900 dark:text-white' }}">{{ $jumlahMenimpaErap }}</div>
                    <div class="text-[11px] text-ink-500 dark:text-ink-400">rapor lama</div>
                </div>
                <div class="rounded-siskedo-md border px-3 py-2.5 {{ $jumlahPdfErapSiap > 0 ? 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-800/50 dark:bg-emerald-900/10' : 'border-ink-100 bg-ink-50/60 dark:border-ink-800 dark:bg-ink-900/40' }}">
                    <div class="text-[11px] font-medium uppercase tracking-wide {{ $jumlahPdfErapSiap > 0 ? 'text-emerald-600 dark:text-emerald-300' : 'text-ink-400' }}">PDF siap</div>
                    <div class="mt-0.5 text-xl font-semibold {{ $jumlahPdfErapSiap > 0 ? 'text-emerald-800 dark:text-emerald-200' : 'text-ink-900 dark:text-white' }}">{{ $jumlahPdfErapSiap }}</div>
                    <div class="text-[11px] text-ink-500 dark:text-ink-400">berkas siswa</div>
                </div>
            </div>

            <div class="rounded-siskedo-md border border-ink-100 bg-white px-3 py-2.5 text-xs dark:border-ink-800 dark:bg-ink-900/30">
                <div class="text-[11px] font-medium uppercase tracking-wide text-ink-400">Tujuan penyimpanan</div>
                <div class="mt-0.5 text-sm font-semibold text-ink-800 dark:text-ink-100">
                    {{ $eraporTujuanTahunAjaran?->tahun_ajaran ?? '-' }} &middot; {{ $eraporSemester }}
                </div>
                @if($eraporInboxAktif && $inboxAktif)
                    <div class="mt-0.5 text-[11px] text-ink-500 dark:text-ink-400">
                        Antrean {{ $inboxAktif->semester_id }} &middot; {{ $inboxAktif->jumlah_siswa }} siswa &middot; dikirim {{ $inboxAktif->diterima_pada?->format('d/m/Y H:i') ?? '-' }} oleh {{ $inboxAktif->client_id ?: '-' }}
                    </div>
                @endif
            </div>

            @if($jumlahMenimpaErap > 0)
                <div class="flex items-start gap-2 rounded-siskedo-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-800/50 dark:bg-amber-900/10 dark:text-amber-300">
                    <span class="mt-0.5 font-bold" aria-hidden="true">!</span>
                    <span><strong>Perhatian:</strong> {{ $jumlahMenimpaErap }} rapor sudah ada sebelumnya untuk siswa + tahun ajaran + semester yang sama dan akan <strong>ditimpa</strong> (nilai lama diganti).</span>
                </div>
            @endif

            @if($jumlahPdfErapSiap > 0)
                <div class="rounded-siskedo-md border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs text-emerald-800 dark:border-emerald-800/50 dark:bg-emerald-900/10 dark:text-emerald-300">
                    PDF rapor tiap siswa akan digabung per kelas menjadi satu arsip PDF otomatis setelah data disimpan.
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-ink-100 pt-3 dark:border-ink-800">
                <button type="button" wire:click="tutupKonfirmasiSimpanErap" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="simpanErap" class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                    <span wire:loading.remove wire:target="simpanErap">Setujui &amp; Simpan {{ $jumlahSiapErap }} Rapor</span>
                    <span wire:loading wire:target="simpanErap">Menyimpan...</span>
                </button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal konfirmasi tolak antrean e-Rapor --}}
    <flux:modal name="tolak-inbox" class="max-w-lg">
        <form wire:submit="tolakInbox('{{ $tolakInboxUuid }}')" class="space-y-4 p-2">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-base font-bold text-rose-600 dark:bg-rose-900/30 dark:text-rose-300" aria-hidden="true">
                    !
                </div>
                <div>
                    <flux:heading size="lg">Tolak Antrean e-Rapor?</flux:heading>
                    <flux:description>
                        Antrean ini tidak akan disimpan ke SISKEDO dan tidak dapat diproses ulang. PDF staging yang sudah terunggah untuk antrean ini ikut dihapus.
                    </flux:description>
                </div>
            </div>

            @if($tolakInboxUuid && $tolakInboxInfo !== [])
                <div class="rounded-siskedo-md border border-rose-100 bg-rose-50/60 px-3 py-2.5 dark:border-rose-800/40 dark:bg-rose-900/10">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-ink-900 dark:text-white">Semester {{ $tolakInboxInfo['semester_id'] ?? '-' }}</span>
                        <span class="text-[11px] text-ink-500 dark:text-ink-400">{{ $tolakInboxInfo['tahun_ajaran_erapor'] ?? '-' }}</span>
                    </div>
                    <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                        <div>
                            <dt class="text-ink-400">Jumlah siswa</dt>
                            <dd class="font-medium text-ink-800 dark:text-ink-100">{{ $tolakInboxInfo['jumlah_siswa'] ?? 0 }} siswa</dd>
                        </div>
                        <div>
                            <dt class="text-ink-400">PDF staging</dt>
                            <dd class="font-medium {{ ($tolakInboxInfo['pdf'] ?? 0) > 0 ? 'text-rose-700 dark:text-rose-300' : 'text-ink-800 dark:text-ink-100' }}">{{ $tolakInboxInfo['pdf'] ?? 0 }} berkas akan dihapus</dd>
                        </div>
                        <div>
                            <dt class="text-ink-400">Pengirim</dt>
                            <dd class="font-medium text-ink-800 dark:text-ink-100">{{ $tolakInboxInfo['pengirim'] ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-400">Diterima</dt>
                            <dd class="font-medium text-ink-800 dark:text-ink-100">{{ $tolakInboxInfo['diterima'] ?? '-' }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-ink-400">Tujuan saat ini</dt>
                            <dd class="font-medium text-ink-800 dark:text-ink-100">{{ $tolakInboxInfo['tujuan'] ?? '-' }}</dd>
                        </div>
                    </dl>
                </div>
            @endif

            <div>
                <label for="tolak-catatan-erapor" class="block text-xs font-medium text-ink-600 dark:text-ink-300">Catatan penolakan (opsional)</label>
                <textarea id="tolak-catatan-erapor" wire:model="tolakCatatan" rows="3" maxlength="500" placeholder="Contoh: data semester belum final, mohon diperbaiki di e-Rapor lalu kirim ulang." class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm text-ink-800 placeholder:text-ink-400 focus:border-rose-400 focus:outline-none focus:ring-2 focus:ring-rose-100 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"></textarea>
                <p class="mt-1 text-[11px] text-ink-400">Catatan akan tersimpan pada riwayat antrean agar terlihat oleh admin lain.</p>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-ink-100 pt-3 dark:border-ink-800">
                <button type="button" wire:click="tutupTolakInbox" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="tolakInbox" class="inline-flex items-center gap-2 rounded-siskedo-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50">
                    <span wire:loading.remove wire:target="tolakInbox">Ya, Tolak Antrean</span>
                    <span wire:loading wire:target="tolakInbox">Menolak...</span>
                </button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal konfirmasi hapus arsip PDF --}}
    <flux:modal name="hapus-arsip" class="max-w-md">
        <form wire:submit="hapusArsip" class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Hapus Arsip PDF Rapor?</flux:heading>
                <flux:description>
                    Berkas PDF akan dihapus permanen dari server dan metadata arsipnya dihapus. Data rapor siswa tidak ikut terhapus.
                </flux:description>
            </div>
            @if($arsipTarget)
                <div class="rounded-siskedo-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-800/50 dark:bg-rose-900/10 dark:text-rose-300">
                    <div class="font-semibold">{{ $arsipTarget->nama_file_asli }}</div>
                    <div class="mt-0.5">{{ $arsipTarget->tahunAjaran?->tahun_ajaran ?? '-' }} · {{ $arsipTarget->semester }} · {{ $arsipTarget->kelas?->labelLengkap() ?? 'Umum' }} · {{ $arsipTarget->jumlah_siswa }} siswa · {{ $arsipTarget->ukuranLabel() }}</div>
                </div>
            @endif
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupHapusArsip" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="hapusArsip" class="rounded-siskedo-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50">Ya, Hapus Berkas</button>
            </div>
        </form>
    </flux:modal>
</div>
