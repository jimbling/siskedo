<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink-900 dark:text-white">Riwayat Kesehatan Siswa</h1>
            <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Pantau perkembangan fisik siswa, impor data massal, dan unduh rekap per siswa/kelas.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('akademik.kesehatan.template') }}" class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200">
                Unduh Template
            </a>
        </div>
    </div>

    {{-- Filter --}}
    <x-ui.card>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-6">
            <div class="xl:col-span-2">
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Cari Siswa (nama/NISN/NIPD)</label>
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
            <div>
                <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kategori BMI (indikator)</label>
                <select wire:model.live="kategoriBmi" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua Kategori</option>
                    <option value="sangat_kurus">Sangat Kurus</option>
                    <option value="kurus">Kurus</option>
                    <option value="normal">Normal</option>
                    <option value="gemuk">Berisiko Gemuk</option>
                    <option value="obesitas">Obesitas</option>
                </select>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-ink-500 dark:text-ink-400">
            <span>Filter aktif diterapkan ke ringkasan, tabel data, dan ekspor. Kategori BMI dihitung dari pengukuran terakhir (indikator sederhana, bukan diagnosis klinis).</span>
            @if($siswaId)
                <span class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-2.5 py-1 text-brand-700 dark:bg-brand-900/20 dark:text-brand-300">
                    Fokus 1 siswa
                    <button type="button" wire:click="clearSiswa" class="font-semibold underline">Reset</button>
                </span>
            @endif
        </div>
    </x-ui.card>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        @foreach(['dashboard' => 'Ringkasan', 'data' => 'Data Riwayat', 'impor' => 'Impor Excel'] as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')" class="rounded-siskedo-md px-4 py-2 text-sm font-medium {{ $tab === $key ? 'bg-brand-600 text-white' : 'border border-ink-200 bg-white text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if($tab === 'dashboard')
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-6">
            <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
                <div class="text-xs uppercase tracking-wide text-ink-400">Siswa Aktif</div>
                <div class="mt-2 text-2xl font-bold text-ink-900 dark:text-white">{{ $totalSiswaAktif }}</div>
            </div>
            <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
                <div class="text-xs uppercase tracking-wide text-ink-400">Sudah Diukur</div>
                <div class="mt-2 text-2xl font-bold text-ink-900 dark:text-white">{{ $sudahDiukur }}</div>
                <div class="text-xs text-ink-500">sesuai filter</div>
            </div>
            <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
                <div class="text-xs uppercase tracking-wide text-ink-400">Belum Diukur</div>
                <div class="mt-2 text-2xl font-bold text-ink-900 dark:text-white">{{ $belumDiukur }}</div>
                <div class="text-xs text-ink-500">indikasi global</div>
            </div>
            <div class="rounded-siskedo-lg border border-green-200 bg-green-50 p-4 dark:border-green-800/50 dark:bg-green-900/10">
                <div class="text-xs uppercase tracking-wide text-green-700 dark:text-green-300">Normal</div>
                <div class="mt-2 text-2xl font-bold text-green-900 dark:text-green-100">{{ $normal->count() }}</div>
            </div>
            <div class="rounded-siskedo-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-800/50 dark:bg-amber-900/10">
                <div class="text-xs uppercase tracking-wide text-amber-700 dark:text-amber-300">Kurus / Sangat Kurus</div>
                <div class="mt-2 text-2xl font-bold text-amber-900 dark:text-amber-100">{{ $kurus->count() }}</div>
            </div>
            <div class="rounded-siskedo-lg border border-red-200 bg-red-50 p-4 dark:border-red-800/50 dark:bg-red-900/10">
                <div class="text-xs uppercase tracking-wide text-red-700 dark:text-red-300">Gemuk / Obesitas</div>
                <div class="mt-2 text-2xl font-bold text-red-900 dark:text-red-100">{{ $gemuk->count() }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <x-ui.card title="Perlu Perhatian: Kurus" subtitle="Berdasarkan pengukuran terakhir (indikator BMI sederhana)">
                <div class="space-y-2">
                    @forelse($kurus->take(10) as $row)
                        <div class="flex items-center justify-between gap-3 rounded-siskedo-md bg-ink-50 px-3 py-2 dark:bg-ink-800/50">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-ink-800 dark:text-ink-100">{{ $row->siswa_nama }}</div>
                                <div class="text-xs text-ink-500">NISN: {{ $row->siswa_nisn ?: '-' }} · BMI: {{ $row->bmi_nilai ?? '-' }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-ui.badge :color="$row->bmi_kategori['color'] ?? 'zinc'">{{ $row->bmi_kategori['label'] ?? '-' }}</x-ui.badge>
                                <button type="button" wire:click="pilihSiswa({{ $row->siswa_id }})" class="text-xs font-medium text-brand-600 hover:underline">Lihat</button>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-ink-500">Tidak ada siswa pada kategori ini (sesuai filter).</p>
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card title="Perlu Perhatian: Gemuk / Obesitas" subtitle="Berdasarkan pengukuran terakhir (indikator BMI sederhana)">
                <div class="space-y-2">
                    @forelse($gemuk->take(10) as $row)
                        <div class="flex items-center justify-between gap-3 rounded-siskedo-md bg-ink-50 px-3 py-2 dark:bg-ink-800/50">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-ink-800 dark:text-ink-100">{{ $row->siswa_nama }}</div>
                                <div class="text-xs text-ink-500">NISN: {{ $row->siswa_nisn ?: '-' }} · BMI: {{ $row->bmi_nilai ?? '-' }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-ui.badge :color="$row->bmi_kategori['color'] ?? 'zinc'">{{ $row->bmi_kategori['label'] ?? '-' }}</x-ui.badge>
                                <button type="button" wire:click="pilihSiswa({{ $row->siswa_id }})" class="text-xs font-medium text-brand-600 hover:underline">Lihat</button>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-ink-500">Tidak ada siswa pada kategori ini (sesuai filter).</p>
                    @endforelse
                </div>
            </x-ui.card>
        </div>

        <p class="text-xs text-ink-400">Catatan: daftar "Perlu Perhatian" menampilkan siswa kategori kurus/gemuk (indikator sederhana, bukan diagnosis klinis/BMI-for-age WHO). Untuk melihat siswa kategori Normal atau seluruh data, gunakan filter <strong>Kategori BMI</strong> dan buka tab <strong>Data Riwayat</strong>.</p>
    @endif

    @if($tab === 'data')
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <div class="xl:col-span-2 space-y-6">
                <x-ui.card title="Data Riwayat Pengukuran" subtitle="Fokus pada indikator BMI dan perkembangan fisik siswa (tanpa perlu scroll).">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                                    <th class="py-2 pr-3">Siswa</th>
                                    <th class="py-2 pr-3">Status BMI</th>
                                    <th class="py-2 pr-3">Perkembangan Fisik</th>
                                    <th class="hidden py-2 pr-3 md:table-cell">Periode</th>
                                    <th class="py-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($records as $row)
                                    @php
                                        $kelasNama = trim(($row->kelas_nama ?? '') . (($row->rombel ?? '') ? ' ' . $row->rombel : ''));
                                        $bmiColor = $row->bmi_kategori['color'] ?? 'zinc';
                                        $bmiLabel = $row->bmi_kategori['label'] ?? 'Belum ada BMI';
                                    @endphp
                                    <tr class="border-b border-ink-100 align-top last:border-0 dark:border-ink-800">
                                        <td class="py-3 pr-3">
                                            <div class="font-medium text-ink-800 dark:text-ink-100">{{ $row->siswa_nama }}</div>
                                            <div class="mt-0.5 text-xs text-ink-400">NISN: {{ $row->siswa_nisn ?: '-' }}</div>
                                            @if($kelasNama !== '')
                                                <div class="mt-0.5 text-xs text-ink-500">{{ $kelasNama }}</div>
                                            @endif
                                            <div class="mt-1 text-[11px] text-ink-400 md:hidden">{{ $row->tanggal_periode?->format('d/m/Y') ?? '-' }} &middot; {{ $row->ta_label ?? $row->tahun_ajaran ?? '-' }} &middot; {{ $row->semester ?? '-' }}</div>
                                        </td>
                                        <td class="py-3 pr-3">
                                            @if($row->bmi_nilai !== null)
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-base font-bold text-ink-900 dark:text-white">{{ number_format((float)$row->bmi_nilai, 2) }}</span>
                                                    <x-ui.badge :color="$bmiColor">{{ $bmiLabel }}</x-ui.badge>
                                                </div>
                                                <div class="mt-1 text-[11px] text-ink-400">BMI (indikator)</div>
                                            @else
                                                <x-ui.badge color="zinc">Belum ada BMI</x-ui.badge>
                                                <div class="mt-1 text-[11px] text-ink-400">TB/BB belum lengkap</div>
                                            @endif
                                        </td>
                                        <td class="py-3 pr-3">
                                            <div class="flex flex-wrap gap-x-3 gap-y-1 text-xs">
                                                <span class="inline-flex items-center gap-1 rounded-full bg-ink-50 px-2 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200"><span class="text-ink-400">TB</span> <strong>{{ $row->tinggi_badan !== null ? number_format((float)$row->tinggi_badan,1) : '-' }}</strong> <span class="text-ink-400">cm</span></span>
                                                <span class="inline-flex items-center gap-1 rounded-full bg-ink-50 px-2 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200"><span class="text-ink-400">BB</span> <strong>{{ $row->berat_badan !== null ? number_format((float)$row->berat_badan,1) : '-' }}</strong> <span class="text-ink-400">kg</span></span>
                                                <span class="inline-flex items-center gap-1 rounded-full bg-ink-50 px-2 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200"><span class="text-ink-400">LK</span> <strong>{{ $row->lingkar_kepala !== null ? number_format((float)$row->lingkar_kepala,1) : '-' }}</strong> <span class="text-ink-400">cm</span></span>
                                            </div>
                                        </td>
                                        <td class="hidden py-3 pr-3 text-xs text-ink-600 dark:text-ink-300 md:table-cell">
                                            <div class="font-medium text-ink-700 dark:text-ink-200">{{ $row->tanggal_periode?->format('d/m/Y') ?? '-' }}</div>
                                            <div class="mt-0.5 text-ink-400">{{ $row->ta_label ?? $row->tahun_ajaran ?? '-' }} &middot; {{ $row->semester ?? '-' }}</div>
                                        </td>
                                        <td class="py-3 text-right">
                                            <button type="button" wire:click="pilihSiswa({{ $row->siswa_id }})" class="inline-flex rounded-siskedo-md border border-ink-200 px-2.5 py-1.5 text-xs font-medium text-brand-700 hover:bg-brand-50 dark:border-ink-700 dark:text-brand-300 dark:hover:bg-brand-900/20">Fokus</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-8 text-center text-sm text-ink-500">Belum ada data riwayat kesehatan untuk filter ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">{{ $records->links() }}</div>
                </x-ui.card>
            </div>

            <div class="space-y-6">
                <x-ui.card title="Fokus 1 Siswa" subtitle="Pilih siswa untuk melihat riwayat dan grafiknya">
                    <select wire:model.live="siswaId" class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                        <option value="">-- Pilih siswa --</option>
                        @foreach($siswaOptions as $s)
                            <option value="{{ $s->id }}">{{ $s->nama_lengkap }} ({{ $s->nisn ?: $s->nipd ?: 'tanpa ID' }})</option>
                        @endforeach
                    </select>

                    @if($selectedSiswa)
                        <div class="mt-4 rounded-siskedo-md bg-ink-50 p-3 dark:bg-ink-800/50">
                            <div class="font-semibold text-ink-900 dark:text-white">{{ $selectedSiswa->nama_lengkap }}</div>
                            <div class="text-xs text-ink-500">NISN: {{ $selectedSiswa->nisn ?: '-' }} · NIPD: {{ $selectedSiswa->nipd ?: '-' }}</div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ route('akademik.kesehatan.export.siswa', ['siswa' => $selectedSiswa, 'tahun_ajaran_id' => $tahunAjaranId, 'format' => 'pdf']) }}" class="inline-flex rounded-siskedo-md border border-ink-200 bg-white px-2.5 py-1.5 text-xs font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200">Unduh PDF</a>
                                <a href="{{ route('akademik.kesehatan.export.siswa', ['siswa' => $selectedSiswa, 'tahun_ajaran_id' => $tahunAjaranId, 'format' => 'xlsx']) }}" class="inline-flex rounded-siskedo-md border border-ink-200 bg-white px-2.5 py-1.5 text-xs font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200">Unduh Excel</a>
                                <a href="{{ route('buku-induk.show', $selectedSiswa) }}" wire:navigate class="inline-flex rounded-siskedo-md border border-ink-200 bg-white px-2.5 py-1.5 text-xs font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200">Buka Buku Induk</a>
                            </div>
                        </div>

                        <div class="mt-4 space-y-2">
                            @forelse($selectedRiwayat->sortByDesc('tanggal_periode')->take(12) as $r)
                                <div class="rounded-siskedo-md border border-ink-200 px-3 py-2 dark:border-ink-700">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $r->tanggal_periode?->format('d/m/Y') }}</div>
                                        <div class="text-xs text-ink-500">{{ $r->tahunAjaran?->tahun_ajaran ?? $r->tahun_ajaran }} · {{ $r->semester }}</div>
                                    </div>
                                    <div class="mt-1 text-xs text-ink-600 dark:text-ink-300">TB: {{ $r->tinggi_badan ?? '-' }} cm · BB: {{ $r->berat_badan ?? '-' }} kg · LK: {{ $r->lingkar_kepala ?? '-' }} cm</div>
                                    <div class="mt-1 text-xs">BMI: <span class="font-medium">{{ $r->bmi_nilai ?? '-' }}</span> @if($r->bmi_kategori)<span class="ml-1 text-ink-500">({{ $r->bmi_kategori['label'] }})</span>@endif</div>
                                </div>
                            @empty
                                <p class="text-sm text-ink-500">Belum ada riwayat untuk siswa ini pada filter tahun ajaran terpilih.</p>
                            @endforelse
                        </div>
                    @else
                        <p class="mt-4 text-sm text-ink-500">Belum ada siswa dipilih.</p>
                    @endif
                </x-ui.card>

                <x-ui.card title="Unduh Rekap Kelas (1-6)" subtitle="Ekspor seluruh riwayat kesehatan per kelas/tahun ajaran">
                    <form method="GET" action="{{ route('akademik.kesehatan.export.kelas') }}" class="space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Tahun Ajaran</label>
                            <select name="tahun_ajaran_id" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="">Semua</option>
                                @foreach($tahunAjarans as $ta)
                                    <option value="{{ $ta->id }}" @selected((string)$tahunAjaranId === (string)$ta->id)>{{ $ta->tahun_ajaran }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Kelas</label>
                            <select name="kelas_id" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="">Semua Kelas (1-6)</option>
                                @foreach($kelasOptions as $k)
                                    <option value="{{ $k->id }}" @selected((string)$kelasId === (string)$k->id)>{{ $k->labelLengkap() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">Semester</label>
                            <select name="semester" class="mt-1 w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                                <option value="">Semua</option>
                                <option value="Ganjil" @selected($semester==='Ganjil')>Ganjil</option>
                                <option value="Genap" @selected($semester==='Genap')>Genap</option>
                            </select>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" name="format" value="xlsx" class="inline-flex items-center rounded-siskedo-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700">Unduh Excel</button>
                            <button type="submit" name="format" value="pdf" class="inline-flex items-center rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200">Unduh PDF</button>
                        </div>
                    </form>
                </x-ui.card>
            </div>
        </div>
    @endif

    @if($tab === 'impor')
        <x-ui.card title="Impor Riwayat Kesehatan dari Excel" subtitle="Impor massal TB, BB, dan lingkar kepala agar tidak input satu per satu.">
            <div class="space-y-4">
                <div class="rounded-siskedo-md bg-ink-50 p-4 text-sm text-ink-700 dark:bg-ink-800/50 dark:text-ink-200">
                    <p class="font-medium">Panduan singkat</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-ink-600 dark:text-ink-300">
                        <li>Gunakan template agar header kolom sesuai.</li>
                        <li>Kunci siswa: <strong>NISN</strong> (utama) atau NIPD.</li>
                        <li>Kolom wajib: NISN/NIPD, Semester, Tahun Ajaran, Tanggal Pemeriksaan, dan minimal salah satu ukuran (TB/BB/LK).</li>
                        <li>Jika baris dengan kunci sama sudah ada, data akan <strong>diperbarui (upsert)</strong>.</li>
                    </ul>
                    <a href="{{ route('akademik.kesehatan.template') }}" class="mt-3 inline-flex text-xs font-medium text-brand-600 underline">Unduh template Excel</a>
                </div>

                <div class="max-w-xl">
                    <label class="block text-xs font-medium text-ink-500 dark:text-ink-400">File Excel/CSV</label>
                    <input type="file" wire:model="importFile" accept=".xlsx,.xls,.csv" class="mt-1 block w-full text-sm text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-ink-300">
                    @error('importFile') <div class="mt-1 text-xs text-red-600">{{ $message }}</div> @enderror
                    <div wire:loading wire:target="importFile" class="mt-1 text-xs text-ink-400">Mengunggah file...</div>
                </div>

                <div class="flex gap-2">
                    <button type="button" wire:click="import" wire:loading.attr="disabled" wire:target="import" class="inline-flex items-center rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                        <span wire:loading.remove wire:target="import">Proses Impor</span>
                        <span wire:loading wire:target="import">Memproses...</span>
                    </button>
                </div>

                @if($importError)
                    <div class="rounded-siskedo-md border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300">{{ $importError }}</div>
                @endif

                @if(!empty($importResult))
                    <div class="rounded-siskedo-md border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
                        <div class="text-sm font-semibold text-ink-900 dark:text-white">Hasil Impor</div>
                        <div class="mt-2 grid grid-cols-2 gap-3 text-sm md:grid-cols-4">
                            <div><div class="text-ink-500">Total baris</div><div class="font-semibold">{{ $importResult['total'] ?? 0 }}</div></div>
                            <div><div class="text-ink-500">Ditambah</div><div class="font-semibold text-green-700">{{ $importResult['success'] ?? 0 }}</div></div>
                            <div><div class="text-ink-500">Diperbarui</div><div class="font-semibold text-amber-700">{{ $importResult['updated'] ?? 0 }}</div></div>
                            <div><div class="text-ink-500">Dilewati/Gagal</div><div class="font-semibold text-red-700">{{ $importResult['skipped'] ?? 0 }}</div></div>
                        </div>
                        @if(!empty($importResult['errors']))
                            <div class="mt-4">
                                <div class="text-xs font-medium text-ink-600 dark:text-ink-300">Detail error (maks 20):</div>
                                <ul class="mt-2 space-y-1 text-xs text-red-600 dark:text-red-400">
                                    @foreach(array_slice($importResult['errors'], 0, 20) as $err)
                                        <li>Baris {{ $err['row'] }}: {{ $err['reason'] }} @if(!empty($err['value'])) ({{ $err['value'] }}) @endif</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </x-ui.card>
    @endif
</div>
