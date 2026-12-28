@php
    $tanggalDefault = now()->format('Y-m-d');
    $rombelAktif = $siswa->rombelAktif;
    $statusRaw = (string) ($siswa->status ?? '');
    $statusLabel = match($statusRaw) {
        'aktif' => 'Aktif',
        'lulus' => 'Lulus',
        'pindah' => 'Pindah',
        'keluar' => 'Keluar',
        'mutasi_keluar' => 'Mutasi Keluar',
        'mutasi_masuk' => 'Mutasi Masuk',
        'nonaktif' => 'Nonaktif',
        'do' => 'Drop Out',
        default => $statusRaw !== '' ? ucfirst(str_replace('_', ' ', $statusRaw)) : '-',
    };
    $statusColor = match($statusRaw) {
        'aktif' => 'green',
        'lulus' => 'blue',
        'pindah', 'mutasi_keluar', 'mutasi_masuk', 'keluar' => 'amber',
        'nonaktif', 'do' => 'red',
        default => 'zinc',
    };
    $jkLabel = $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : ($siswa->jenis_kelamin === 'P' ? 'Perempuan' : '-');
    $tglLahir = $siswa->tanggal_lahir ? \Carbon\Carbon::parse($siswa->tanggal_lahir)->translatedFormat('d F Y') : '-';
    $tglMasuk = $siswa->tanggal_masuk ? \Carbon\Carbon::parse($siswa->tanggal_masuk)->translatedFormat('d F Y') : '-';
    $trendBadge = function ($label, $delta, $unit) {
        $color = match ($label) { 'Naik' => 'green', 'Turun' => 'red', 'Stagnan' => 'amber', default => 'zinc' };
        $text = $label;
        if ($delta !== null && $label !== '-') {
            $sign = $delta > 0 ? '+' : '';
            $text .= ' (' . $sign . number_format($delta, 1) . ' ' . $unit . ')';
        }
        return [$color, $text];
    };
    [$tbColor, $tbText] = $trendBadge($kesehatanStats['tinggi_label'], $kesehatanStats['tinggi_delta'], 'cm');
    [$bbColor, $bbText] = $trendBadge($kesehatanStats['berat_label'], $kesehatanStats['berat_delta'], 'kg');
    [$lkColor, $lkText] = $trendBadge($kesehatanStats['lingkar_label'], $kesehatanStats['lingkar_delta'], 'cm');
@endphp

<div class="space-y-6">
    {{-- Breadcrumb --}}
    <div class="flex flex-wrap items-center gap-2 text-sm text-ink-500 dark:text-ink-400">
        <a href="{{ route('buku-induk.index') }}" wire:navigate class="hover:text-brand-600 dark:hover:text-brand-400">Buku Induk</a>
        <span>/</span>
        <span class="font-medium text-ink-700 dark:text-ink-200">{{ $siswa->nama_lengkap }}</span>
    </div>

    {{-- Hero profil --}}
    <div class="overflow-hidden rounded-siskedo-lg border border-ink-200 bg-white dark:border-ink-700 dark:bg-ink-900">
        <div class="h-24 bg-gradient-to-r from-brand-700 via-brand-600 to-emerald-500"></div>
        <div class="px-5 pb-5">
            <div class="-mt-12 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
                    @php
                        $slotFoto = [
                            ['jenis' => \App\Models\FotoSiswa::JENIS_MASUK, 'foto' => $fotoMasuk ?? null],
                            ['jenis' => \App\Models\FotoSiswa::JENIS_LULUS, 'foto' => $fotoLulus ?? null],
                        ];
                    @endphp
                    <div class="flex flex-wrap gap-3">
                        @foreach($slotFoto as $slot)
                            @php $fotoSlot = $slot['foto']; @endphp
                            <div wire:key="foto-slot-{{ $slot['jenis'] }}" class="w-32 shrink-0 rounded-siskedo-lg border border-ink-200 bg-white p-2 shadow-sm dark:border-ink-700 dark:bg-ink-900">
                                <div class="aspect-[3/4] w-full overflow-hidden rounded-siskedo-md bg-ink-100 dark:bg-ink-800">
                                    @if($fotoSlot)
                                        <img src="{{ route('siswa.foto.jenis', [$siswa, $slot['jenis']]) }}"
                                             alt="{{ \App\Models\FotoSiswa::labelJenis($slot['jenis']) }} {{ $siswa->nama_lengkap }}"
                                             class="h-full w-full object-cover" loading="lazy" decoding="async"
                                             onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden')">
                                        <div class="hidden h-full w-full items-center justify-center p-1 text-center text-[10px] text-ink-400">Foto tidak tersedia</div>
                                    @else
                                        <div class="flex h-full w-full flex-col items-center justify-center gap-1 text-ink-400">
                                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                                            <span class="text-[10px] font-medium">Belum ada</span>
                                        </div>
                                    @endif
                                </div>
                                <div class="mt-2">
                                    <div class="text-[11px] font-semibold leading-tight text-ink-800 dark:text-ink-100">{{ \App\Models\FotoSiswa::labelSingkat($slot['jenis']) }}</div>
                                    <div class="text-[10px] text-ink-400">
                                        {{ \App\Models\FotoSiswa::labelKelas($slot['jenis']) }}@if($fotoSlot?->tahunAjaran?->tahun_ajaran) · {{ $fotoSlot->tahunAjaran->tahun_ajaran }}@endif
                                    </div>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-1">
                                    @can('siswa.uploadFoto')
                                        <button type="button" wire:click="bukaModalFoto('{{ $slot['jenis'] }}')"
                                                class="rounded-siskedo-md bg-brand-50 px-2 py-1 text-[10px] font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-900/30 dark:text-brand-300 dark:hover:bg-brand-900/50">
                                            {{ $fotoSlot ? 'Ganti' : 'Unggah' }}
                                        </button>
                                    @endcan
                                    @if($fotoSlot)
                                        @can('siswa.delete')
                                            <button type="button" wire:click="konfirmasiHapusFoto('{{ $slot['jenis'] }}')"
                                                    class="rounded-siskedo-md border border-red-200 px-2 py-1 text-[10px] font-medium text-red-600 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20">
                                                Hapus
                                            </button>
                                        @endcan
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="pb-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-bold tracking-tight text-ink-900 dark:text-white">{{ $siswa->nama_lengkap }}</h1>
                            <x-ui.badge :color="$statusColor">{{ $statusLabel }}</x-ui.badge>
                            @if ($siswa->jenis_pendaftaran === 'pindah' || $siswa->mutasiMasuk)
                                <x-ui.badge color="green" :solid="true">Siswa Pindahan</x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">{{ $jkLabel }} - {{ $tglLahir }} - {{ $siswa->tempat_lahir ?: 'Tempat lahir belum diisi' }}</p>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200"><span class="text-ink-400">NISN</span> {{ $siswa->nisn ?: '-' }}</span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200"><span class="text-ink-400">NIPD</span> {{ $siswa->nipd ?: '-' }}</span>
                            @can('siswa.view.niik')
                                <span class="inline-flex items-center gap-1 rounded-full bg-ink-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200"><span class="text-ink-400">NIK</span> {{ $siswa->nikMasked() ?: '-' }}</span>
                            @endcan
                            @if($rombelAktif)
                                <span class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-1 text-brand-700 dark:bg-brand-900/20 dark:text-brand-300"><span class="text-brand-500/80">Rombel</span> {{ $rombelAktif->kelas?->labelLengkap() ?? '-' }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('buku-induk.index') }}" wire:navigate class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200 dark:hover:bg-ink-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                        Kembali
                    </a>
                    <button type="button" wire:click="bukaModalCetak" class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200 dark:hover:bg-ink-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659"/></svg>
                        Unduh PDF
                    </button>
                    @can('siswa.uploadFoto')
                        <button type="button" wire:click="bukaModalFoto" class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                            Foto
                        </button>
                    @endcan
                    <a href="{{ route('siswa.edit', $siswa) }}" wire:navigate class="inline-flex items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200 dark:hover:bg-ink-700">
                        Edit Identitas
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan cepat --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs font-medium uppercase tracking-wide text-ink-400">Kelengkapan Dokumen</div>
            <div class="mt-2 flex items-end gap-2">
                <span class="text-2xl font-bold text-ink-900 dark:text-white">{{ $dokumenWajibTerisi }}/{{ $dokumenWajibTotal }}</span>
                <span class="pb-1 text-xs text-ink-500">wajib</span>
            </div>
            <div class="mt-2"><x-ui.badge :color="$dokumenWajibTerisi >= $dokumenWajibTotal ? 'green' : 'amber'">{{ $dokumenWajibTerisi >= $dokumenWajibTotal ? 'Lengkap' : 'Belum lengkap' }}</x-ui.badge></div>
        </div>
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs font-medium uppercase tracking-wide text-ink-400">Pemeriksaan Kesehatan</div>
            <div class="mt-2 flex items-end gap-2">
                <span class="text-2xl font-bold text-ink-900 dark:text-white">{{ $kesehatanStats['total_pemeriksaan'] }}</span>
                <span class="pb-1 text-xs text-ink-500">kali</span>
            </div>
            <div class="mt-2 text-xs text-ink-500 dark:text-ink-400">Terakhir: {{ $kesehatanTerakhir?->tanggal_periode?->format('d/m/Y') ?? '-' }}</div>
        </div>
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs font-medium uppercase tracking-wide text-ink-400">Rombel Aktif</div>
            <div class="mt-2 text-lg font-bold text-ink-900 dark:text-white">{{ $rombelAktif?->kelas?->labelLengkap() ?? '-' }}</div>
            <div class="mt-2 text-xs text-ink-500 dark:text-ink-400">{{ $rombelAktif?->tahunAjaran?->tahun_ajaran ?? 'Belum ditempatkan' }}</div>
        </div>
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs font-medium uppercase tracking-wide text-ink-400">Tanggal Masuk</div>
            <div class="mt-2 text-lg font-bold text-ink-900 dark:text-white">{{ $siswa->tanggal_masuk ? \Carbon\Carbon::parse($siswa->tanggal_masuk)->format('d/m/Y') : '-' }}</div>
            <div class="mt-2 text-xs text-ink-500 dark:text-ink-400">{{ $siswa->jenis_pendaftaran ?: 'Jenis pendaftaran -' }}</div>
        </div>
    </div>

    {{-- Peringatan dokumen wajib --}}
    @if(!$aktaTerisi || !$kkTerisi)
        <div class="flex gap-3 rounded-siskedo-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-800/60 dark:bg-amber-900/20">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
            <div>
                <p class="text-sm font-semibold text-amber-900 dark:text-amber-200">Dokumen wajib belum lengkap</p>
                <p class="mt-1 text-xs text-amber-800/90 dark:text-amber-300/90">Lengkapi dokumen berikut agar data siswa siap untuk keperluan administrasi:
                    @if(!$aktaTerisi) <span class="ml-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Akta Kelahiran</span> @endif
                    @if(!$kkTerisi) <span class="ml-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Kartu Keluarga</span> @endif
                </p>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Kolom utama --}}
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card title="Identitas Pribadi" subtitle="Data pokok peserta didik">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach([
                        ['Nama Lengkap', $siswa->nama_lengkap],
                        ['Nama Panggilan', $siswa->nama_panggilan],
                        ['Jenis Kelamin', $jkLabel],
                        ['Tempat Lahir', $siswa->tempat_lahir],
                        ['Tanggal Lahir', $tglLahir],
                        ['Agama', $agama?->label ?? '-'],
                    ] as [$label, $value])
                        <div class="rounded-siskedo-md bg-ink-50/70 p-3 dark:bg-ink-800/50">
                            <div class="text-xs text-ink-500 dark:text-ink-400">{{ $label }}</div>
                            <div class="mt-1 text-sm font-medium text-ink-800 dark:text-ink-100">{{ $value ?: '-' }}</div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Alamat & Kontak" subtitle="Domisili dan informasi kontak siswa">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach([
                        ['Alamat Jalan', $siswa->alamat_jalan],
                        ['RT / RW', ($siswa->rt || $siswa->rw) ? (($siswa->rt ?: '-') . ' / ' . ($siswa->rw ?: '-')) : '-'],
                        ['Dusun / Kelurahan', trim(($siswa->nama_dusun ?: '') . (($siswa->nama_dusun && $siswa->kelurahan) ? ' / ' : '') . ($siswa->kelurahan ?: ''), ' /')],
                        ['Kecamatan', $siswa->kecamatan],
                        ['Kode Pos', $siswa->kode_pos],
                        ['Telepon Rumah', $siswa->telepon_rumah],
                        ['No. HP', $siswa->no_hp],
                        ['Email', $siswa->email],
                    ] as [$label, $value])
                        <div class="rounded-siskedo-md bg-ink-50/70 p-3 dark:bg-ink-800/50">
                            <div class="text-xs text-ink-500 dark:text-ink-400">{{ $label }}</div>
                            <div class="mt-1 break-words text-sm font-medium text-ink-800 dark:text-ink-100">{{ $value ?: '-' }}</div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Data Ayah / Ibu / Wali" subtitle="Informasi orang tua atau wali siswa">
                @if($ortuWali->isNotEmpty())
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @foreach($ortuWali as $ortu)
                            <div class="rounded-siskedo-md border border-ink-200 p-4 dark:border-ink-700">
                                <div class="mb-3 flex items-center justify-between gap-2">
                                    <div class="text-sm font-semibold text-ink-900 dark:text-white">{{ $ortu->nama ?: '-' }}</div>
                                    <x-ui.badge color="zinc">{{ ucfirst((string) $ortu->hubungan) }}</x-ui.badge>
                                </div>
                                <dl class="space-y-2 text-sm">
                                    @foreach([
                                        ['NIK', $ortu->nikMasked() ?: '-'],
                                        ['Tahun Lahir', $ortu->tahun_lahir ?: '-'],
                                        ['Pendidikan', $ortu->pendidikan?->label ?? '-'],
                                        ['Pekerjaan', $ortu->pekerjaan?->label ?? '-'],
                                        ['Penghasilan', $ortu->penghasilan?->label ?? '-'],
                                        ['Status', $ortu->masih_hidup ? 'Masih hidup' : 'Meninggal'],
                                    ] as [$k, $v])
                                        <div class="flex justify-between gap-3">
                                            <dt class="text-ink-500 dark:text-ink-400">{{ $k }}</dt>
                                            <dd class="text-right font-medium text-ink-800 dark:text-ink-100">{{ $v }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                                @if($ortu->keterangan)
                                    <p class="mt-3 text-xs text-ink-500 dark:text-ink-400">Keterangan: {{ $ortu->keterangan }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-siskedo-md bg-ink-50 p-8 text-center text-sm text-ink-500 dark:bg-ink-800/50 dark:text-ink-400">Belum ada data ayah/ibu/wali.</div>
                @endif
            </x-ui.card>

            <x-ui.card title="Riwayat Rombel" subtitle="Riwayat penempatan kelas per tahun ajaran">
                @if($siswa->rombelRiwayat->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[520px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                                    <th class="py-2 pr-3">Tahun Pelajaran</th>
                                    <th class="py-2 pr-3">Kelas</th>
                                    <th class="py-2 pr-3">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($siswa->rombelRiwayat as $r)
                                    <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                        <td class="py-2.5 pr-3 text-ink-800 dark:text-ink-100">{{ $r->tahunAjaran?->tahun_ajaran ?? '-' }}</td>
                                        <td class="py-2.5 pr-3 text-ink-800 dark:text-ink-100">{{ $r->kelas?->labelLengkap() ?? '-' }}</td>
                                        <td class="py-2.5 pr-3">
                                            @php $rColor = $r->status === \App\Models\SiswaRombel::STATUS_AKTIF ? 'green' : 'zinc'; @endphp
                                            <x-ui.badge :color="$rColor">{{ \App\Models\SiswaRombel::statusLabel($r->status) }}</x-ui.badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="rounded-siskedo-md bg-ink-50 p-8 text-center text-sm text-ink-500 dark:bg-ink-800/50 dark:text-ink-400">Belum ada riwayat rombel.</div>
                @endif
            </x-ui.card>
        </div>

        {{-- Kolom samping --}}
        <div class="space-y-6">
            <x-ui.card title="Status & Pendaftaran" subtitle="Informasi keaktifan siswa">
                <dl class="space-y-3 text-sm">
                    @foreach([
                        ['Status', $statusLabel],
                        ['Tanggal Masuk', $tglMasuk],
                        ['Jenis Pendaftaran', $siswa->jenis_pendaftaran ?: '-'],
                        ['Sekolah Asal', $siswa->sekolah_asal ?: '-'],
                    ] as [$k, $v])
                        <div class="flex items-start justify-between gap-3 border-b border-ink-100 pb-3 last:border-0 last:pb-0 dark:border-ink-800">
                            <dt class="text-ink-500 dark:text-ink-400">{{ $k }}</dt>
                            <dd class="text-right font-medium text-ink-800 dark:text-ink-100">{{ $v }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>

            <x-ui.card title="Prestasi & Beasiswa" subtitle="Pencapaian dan bantuan belajar">
                <div class="space-y-4">
                    <div>
                        <div class="mb-2 text-xs font-medium uppercase tracking-wide text-ink-400">Prestasi Terakhir</div>
                        @if($prestasi)
                            <div class="rounded-siskedo-md bg-ink-50 p-3 dark:bg-ink-800/50">
                                <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $prestasi->jenis ?: 'Prestasi' }}</div>
                                <div class="mt-1 text-sm text-ink-600 dark:text-ink-300">{{ $prestasi->nama_prestasi ?: '-' }}</div>
                                <div class="mt-1 text-xs text-ink-500 dark:text-ink-400">Tahun: {{ $prestasi->tahun ?: '-' }}</div>
                            </div>
                        @else
                            <p class="text-sm text-ink-500 dark:text-ink-400">Belum ada data prestasi.</p>
                        @endif
                    </div>
                    <div class="border-t border-ink-100 pt-4 dark:border-ink-800">
                        <div class="mb-2 text-xs font-medium uppercase tracking-wide text-ink-400">Beasiswa</div>
                        @if($beasiswa)
                            <div class="rounded-siskedo-md bg-ink-50 p-3 dark:bg-ink-800/50">
                                <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $beasiswa->jenis ?: 'Beasiswa' }}</div>
                                <div class="mt-1 text-xs text-ink-500 dark:text-ink-400">Mulai: {{ $beasiswa->tahun_mulai ? \Carbon\Carbon::parse($beasiswa->tahun_mulai)->format('Y') : '-' }} - Selesai: {{ $beasiswa->tahun_selesai ? \Carbon\Carbon::parse($beasiswa->tahun_selesai)->format('Y') : 'S/d sekarang' }}</div>
                            </div>
                        @else
                            <p class="text-sm text-ink-500 dark:text-ink-400">Belum ada data beasiswa.</p>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        </div>
    </div>


    {{-- Data Pendukung Siswa --}}
    @php $canEditSiswa = auth()->user()?->can('siswa.edit'); @endphp
    <div class="grid gap-4 lg:grid-cols-2">
        {{-- Prestasi --}}
        <x-ui.card>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Prestasi</h3>
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Riwayat prestasi akademik dan non-akademik siswa.</p>
                </div>
                @if ($canEditSiswa)
                    <button type="button" wire:click="bukaModalPrestasi()" class="inline-flex shrink-0 items-center gap-1.5 rounded-siskedo-md bg-brand-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">+ Tambah</button>
                @endif
            </div>
            <div class="mt-4 space-y-2">
                @forelse ($prestasiList as $item)
                    <div wire:key="prestasi-{{ $item->id }}" class="rounded-siskedo-md border border-ink-100 p-3 dark:border-ink-800">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $item->nama_prestasi }}</div>
                                <div class="mt-1 flex flex-wrap gap-1.5">
                                    <x-ui.badge color="brand">{{ $item->jenis }}</x-ui.badge>
                                    <x-ui.badge color="blue">{{ $item->tingkat }}</x-ui.badge>
                                    @if ($item->tahun)<x-ui.badge>{{ $item->tahun }}</x-ui.badge>@endif
                                    @if ($item->peringkat)<x-ui.badge color="green">{{ $item->peringkat }}</x-ui.badge>@endif
                                </div>
                                @if ($item->penyelenggara)
                                    <div class="mt-1 text-xs text-ink-500 dark:text-ink-400">{{ $item->penyelenggara }}</div>
                                @endif
                            </div>
                            @if ($canEditSiswa)
                                <div class="flex shrink-0 gap-1.5">
                                    <button type="button" wire:click="bukaModalPrestasi({{ $item->id }})" class="rounded border border-ink-200 px-2 py-1 text-[11px] text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Edit</button>
                                    <button type="button" wire:click="konfirmasiHapusPrestasi({{ $item->id }})" class="rounded border border-rose-200 px-2 py-1 text-[11px] text-rose-600 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-900/20">Hapus</button>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="rounded-siskedo-md bg-ink-50 p-4 text-center text-sm text-ink-500 dark:bg-ink-800/50 dark:text-ink-400">Belum ada data prestasi.</p>
                @endforelse
            </div>
        </x-ui.card>

        {{-- Beasiswa --}}
        <x-ui.card>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Beasiswa</h3>
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Beasiswa atau bantuan belajar yang pernah diterima.</p>
                </div>
                @if ($canEditSiswa)
                    <button type="button" wire:click="bukaModalBeasiswa()" class="inline-flex shrink-0 items-center gap-1.5 rounded-siskedo-md bg-brand-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">+ Tambah</button>
                @endif
            </div>
            <div class="mt-4 space-y-2">
                @forelse ($beasiswaList as $item)
                    <div wire:key="beasiswa-{{ $item->id }}" class="flex items-start justify-between gap-3 rounded-siskedo-md border border-ink-100 p-3 dark:border-ink-800">
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $item->jenis }}</div>
                            <div class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                                {{ $item->tahun_mulai ?: '-' }} — {{ $item->tahun_selesai ?: 'sekarang' }}
                            </div>
                            @if ($item->keterangan)
                                <div class="mt-1 text-xs text-ink-600 dark:text-ink-300">{{ $item->keterangan }}</div>
                            @endif
                        </div>
                        @if ($canEditSiswa)
                            <div class="flex shrink-0 gap-1.5">
                                <button type="button" wire:click="bukaModalBeasiswa({{ $item->id }})" class="rounded border border-ink-200 px-2 py-1 text-[11px] text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Edit</button>
                                <button type="button" wire:click="konfirmasiHapusBeasiswa({{ $item->id }})" class="rounded border border-rose-200 px-2 py-1 text-[11px] text-rose-600 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-900/20">Hapus</button>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="rounded-siskedo-md bg-ink-50 p-4 text-center text-sm text-ink-500 dark:bg-ink-800/50 dark:text-ink-400">Belum ada data beasiswa.</p>
                @endforelse
            </div>
        </x-ui.card>

        {{-- Kesejahteraan --}}
        <x-ui.card>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Kartu Kesejahteraan</h3>
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">PKH, KPS, KKS, atau kartu kesejahteraan lain milik keluarga.</p>
                </div>
                @if ($canEditSiswa)
                    <button type="button" wire:click="bukaModalKesejahteraan()" class="inline-flex shrink-0 items-center gap-1.5 rounded-siskedo-md bg-brand-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">+ Tambah</button>
                @endif
            </div>
            <div class="mt-4 space-y-2">
                @forelse ($kesejahteraanList as $item)
                    <div wire:key="kesejahteraan-{{ $item->id }}" class="flex items-start justify-between gap-3 rounded-siskedo-md border border-ink-100 p-3 dark:border-ink-800">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $item->jenis }}</span>
                                @if ($item->nomor_kartu)<x-ui.badge>{{ $item->nomor_kartu }}</x-ui.badge>@endif
                            </div>
                            @if ($item->nama_di_kartu)
                                <div class="mt-1 text-xs text-ink-500 dark:text-ink-400">Nama di kartu: {{ $item->nama_di_kartu }}</div>
                            @endif
                        </div>
                        @if ($canEditSiswa)
                            <div class="flex shrink-0 gap-1.5">
                                <button type="button" wire:click="bukaModalKesejahteraan({{ $item->id }})" class="rounded border border-ink-200 px-2 py-1 text-[11px] text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Edit</button>
                                <button type="button" wire:click="konfirmasiHapusKesejahteraan({{ $item->id }})" class="rounded border border-rose-200 px-2 py-1 text-[11px] text-rose-600 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-900/20">Hapus</button>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="rounded-siskedo-md bg-ink-50 p-4 text-center text-sm text-ink-500 dark:bg-ink-800/50 dark:text-ink-400">Belum ada data kesejahteraan.</p>
                @endforelse
            </div>
        </x-ui.card>

        {{-- Rekening Bank --}}
        <x-ui.card>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Rekening Bank</h3>
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Nomor rekening tersimpan terenkripsi dan ditampilkan tersamar.</p>
                </div>
                @if ($canEditSiswa)
                    <button type="button" wire:click="bukaModalRekening()" class="inline-flex shrink-0 items-center gap-1.5 rounded-siskedo-md bg-brand-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">{{ $rekeningBank ? 'Ubah' : '+ Tambah' }}</button>
                @endif
            </div>
            <div class="mt-4">
                @if ($rekeningBank)
                    <div class="rounded-siskedo-md border border-ink-100 p-3 dark:border-ink-800">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $rekeningBank->bank_name }}</div>
                                <div class="mt-1 font-mono text-sm text-ink-700 dark:text-ink-200">{{ $rekeningBank->nomorMasked() }}</div>
                                <div class="mt-1 text-xs text-ink-500 dark:text-ink-400">a.n. {{ $rekeningBank->atas_nama }}</div>
                            </div>
                            @if ($canEditSiswa)
                                <button type="button" wire:click="konfirmasiHapusRekening()" class="rounded border border-rose-200 px-2 py-1 text-[11px] text-rose-600 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-900/20">Hapus</button>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="rounded-siskedo-md bg-ink-50 p-4 text-center text-sm text-ink-500 dark:bg-ink-800/50 dark:text-ink-400">Belum ada data rekening bank.</p>
                @endif
            </div>
        </x-ui.card>
    </div>

    {{-- Riwayat Kesehatan --}}
    <x-ui.card>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Riwayat Kesehatan</h3>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Pantau perkembangan tinggi badan, berat badan, dan lingkar kepala siswa per periode pemeriksaan.</p>
            </div>
            @can('kesehatan.manage')
                <button type="button" wire:click="bukaModalKesehatan" class="inline-flex shrink-0 items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Tambah Pemeriksaan
                </button>
            @endcan
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-siskedo-md bg-ink-50 p-3 dark:bg-ink-800/60">
                <div class="text-xs text-ink-500 dark:text-ink-400">Total Pemeriksaan</div>
                <div class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $kesehatanStats['total_pemeriksaan'] }}</div>
            </div>
            <div class="rounded-siskedo-md bg-ink-50 p-3 dark:bg-ink-800/60">
                <div class="text-xs text-ink-500 dark:text-ink-400">Tren Tinggi Badan</div>
                <div class="mt-2"><x-ui.badge :color="$tbColor">{{ $tbText }}</x-ui.badge></div>
            </div>
            <div class="rounded-siskedo-md bg-ink-50 p-3 dark:bg-ink-800/60">
                <div class="text-xs text-ink-500 dark:text-ink-400">Tren Berat Badan</div>
                <div class="mt-2"><x-ui.badge :color="$bbColor">{{ $bbText }}</x-ui.badge></div>
            </div>
            <div class="rounded-siskedo-md bg-ink-50 p-3 dark:bg-ink-800/60">
                <div class="text-xs text-ink-500 dark:text-ink-400">Tren Lingkar Kepala</div>
                <div class="mt-2"><x-ui.badge :color="$lkColor">{{ $lkText }}</x-ui.badge></div>
            </div>
        </div>

        @if($kesehatanKronologis->count() >= 2)
            @php
                $chartW = 720; $chartH = 240; $padL = 42; $padR = 18; $padT = 16; $padB = 34;
                $series = [
                    ['key' => 'tinggi_badan', 'label' => 'Tinggi (cm)', 'color' => '#16a34a', 'unit' => 'cm'],
                    ['key' => 'berat_badan', 'label' => 'Berat (kg)', 'color' => '#0284c7', 'unit' => 'kg'],
                    ['key' => 'lingkar_kepala', 'label' => 'Lingkar Kepala (cm)', 'color' => '#d97706', 'unit' => 'cm'],
                ];
                $n = max($kesehatanKronologis->count() - 1, 1);
                $makePoints = function ($key) use ($kesehatanKronologis, $chartW, $chartH, $padL, $padR, $padT, $padB, $n) {
                    $vals = $kesehatanKronologis->pluck($key)->filter(fn($v) => $v !== null && $v !== '')->values();
                    if ($vals->isEmpty()) return [[], null, null];
                    $min = (float) $vals->min(); $max = (float) $vals->max();
                    if ($max == $min) { $min -= 1; $max += 1; }
                    $pts = [];
                    foreach ($kesehatanKronologis->values() as $i => $r) {
                        $v = $r->{$key};
                        if ($v === null || $v === '') continue;
                        $x = $padL + ($i / $n) * ($chartW - $padL - $padR);
                        $y = $chartH - $padB - (((float)$v - $min) / ($max - $min)) * ($chartH - $padT - $padB);
                        $pts[] = ['x' => round($x,1), 'y' => round($y,1), 'v' => (float)$v, 'label' => $r->tanggal_periode?->format('d/m/y') ?? ('#'.($i+1))];
                    }
                    return [$pts, $min, $max];
                };
                $chartData = [];
                foreach ($series as $s) { [$pts,$min,$max] = $makePoints($s['key']); $chartData[$s['key']] = ['points'=>$pts,'min'=>$min,'max'=>$max]+$s; }
            @endphp
            <div class="mt-5 rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-950/20">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-semibold text-ink-800 dark:text-ink-100">Grafik Perkembangan Fisik</div>
                        <div class="text-xs text-ink-500 dark:text-ink-400">Berdasarkan {{ $kesehatanKronologis->count() }} catatan pemeriksaan (kronologis).</div>
                    </div>
                    <div class="flex flex-wrap gap-3 text-xs text-ink-600 dark:text-ink-300">
                        @foreach($series as $s)
                            <span class="inline-flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-full" style="background: {{ $s['color'] }}"></span>{{ $s['label'] }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}" class="min-w-[640px] w-full h-64">
                        @for($g=0;$g<=4;$g++)
                            @php $gy = $padT + ($g/4)*($chartH-$padT-$padB); @endphp
                            <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $chartW-$padR }}" y2="{{ $gy }}" stroke="currentColor" class="text-ink-100 dark:text-ink-800" stroke-dasharray="4 4" />
                        @endfor
                        <line x1="{{ $padL }}" y1="{{ $padT }}" x2="{{ $padL }}" y2="{{ $chartH-$padB }}" stroke="currentColor" class="text-ink-300 dark:text-ink-600" />
                        <line x1="{{ $padL }}" y1="{{ $chartH-$padB }}" x2="{{ $chartW-$padR }}" y2="{{ $chartH-$padB }}" stroke="currentColor" class="text-ink-300 dark:text-ink-600" />
                        @foreach($kesehatanKronologis->values() as $i => $r)
                            @php $x = $padL + ($i / $n) * ($chartW - $padL - $padR); @endphp
                            <text x="{{ $x }}" y="{{ $chartH - 10 }}" text-anchor="middle" font-size="10" fill="currentColor" class="text-ink-400">{{ $r->tanggal_periode?->format('d/m/y') ?? '' }}</text>
                        @endforeach
                        @foreach($chartData as $ds)
                            @if(count($ds['points']) > 1)
                                <polyline fill="none" stroke="{{ $ds['color'] }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ collect($ds['points'])->map(fn($p)=>$p['x'].','.$p['y'])->implode(' ') }}" />
                            @endif
                            @foreach($ds['points'] as $p)
                                <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="3.5" fill="{{ $ds['color'] }}" />
                                <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="2" fill="white" />
                            @endforeach
                        @endforeach
                    </svg>
                </div>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    @foreach($chartData as $ds)
                        @php $last = collect($ds['points'])->last(); @endphp
                        <div class="rounded-siskedo-md bg-ink-50 px-3 py-2 dark:bg-ink-800/60">
                            <div class="flex items-center gap-2 text-xs text-ink-500 dark:text-ink-400"><span class="inline-block h-2.5 w-2.5 rounded-full" style="background: {{ $ds['color'] }}"></span>{{ $ds['label'] }}</div>
                            <div class="mt-1 text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $last ? number_format($last['v'], 1).' '.$ds['unit'] : '-' }} <span class="text-xs font-normal text-ink-400">terakhir</span></div>
                        </div>
                    @endforeach
                </div>
            </div>
        @elseif($kesehatanKronologis->count() === 1)
            <div class="mt-5 rounded-siskedo-md border border-dashed border-ink-300 bg-ink-50/50 p-4 text-sm text-ink-600 dark:border-ink-700 dark:bg-ink-800/30 dark:text-ink-300">
                Grafik perkembangan akan muncul setelah ada minimal <strong>2 pemeriksaan</strong>. Saat ini baru ada 1 catatan.
            </div>
        @endif

        @if($riwayatKesehatan->isNotEmpty())
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            <th class="py-2 pr-3">Semester</th>
                            <th class="py-2 pr-3">Tahun Ajaran</th>
                            <th class="py-2 pr-3">Tanggal</th>
                            <th class="py-2 pr-3">Tinggi (cm)</th>
                            <th class="py-2 pr-3">Berat (kg)</th>
                            <th class="py-2 pr-3">L. Kepala (cm)</th>
                            <th class="py-2 pr-3">Catatan</th>
                            @can('kesehatan.manage')<th class="py-2 text-right">Aksi</th>@endcan
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($riwayatKesehatan as $row)
                            <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                <td class="py-2.5 pr-3 font-medium text-ink-800 dark:text-ink-100">{{ $row->semester ?: '-' }}</td>
                                <td class="py-2.5 pr-3">{{ $row->tahunAjaran?->tahun_ajaran ?? ($row->tahun_ajaran ?: '-') }}</td>
                                <td class="py-2.5 pr-3">{{ $row->tanggal_periode ? \Carbon\Carbon::parse($row->tanggal_periode)->format('d/m/Y') : '-' }}</td>
                                <td class="py-2.5 pr-3">{{ $row->tinggi_badan !== null ? number_format((float)$row->tinggi_badan, 1) : '-' }}</td>
                                <td class="py-2.5 pr-3">{{ $row->berat_badan !== null ? number_format((float)$row->berat_badan, 1) : '-' }}</td>
                                <td class="py-2.5 pr-3">{{ $row->lingkar_kepala !== null ? number_format((float)$row->lingkar_kepala, 1) : '-' }}</td>
                                <td class="max-w-[220px] truncate py-2.5 pr-3 text-xs text-ink-500 dark:text-ink-400" title="{{ $row->catatan }}">{{ $row->catatan ?: '-' }}</td>
                                @can('kesehatan.manage')
                                    <td class="py-2.5 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button" wire:click="editKesehatan({{ $row->id }})" class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Edit</button>
                                            <button type="button" wire:click="hapusKesehatan({{ $row->id }})" class="rounded border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20">Hapus</button>
                                        </div>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="mt-5 rounded-siskedo-md bg-ink-50 p-8 text-center dark:bg-ink-800/50">
                <p class="text-sm font-medium text-ink-700 dark:text-ink-200">Belum ada riwayat kesehatan.</p>
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Tambahkan pemeriksaan pertama untuk mulai memantau perkembangan fisik siswa.</p>
            </div>
        @endif
    </x-ui.card>

    @can('rapor.view')
        {{-- Riwayat Rapor --}}
        <x-ui.card>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h3 class="text-base font-semibold text-ink-900 dark:text-white">Riwayat Rapor (Analisa Hasil Belajar)</h3>
                    <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Perkembangan nilai rapor siswa lintas semester dan kelas. Nilai mapel di bawah ambang {{ rtrim(rtrim(number_format($ambangRapor, 2, ',', '.'), '0'), ',') }} ditandai perlu perhatian.</p>
                </div>
                <a href="{{ route('akademik.rapor') }}" wire:navigate class="inline-flex shrink-0 items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200">
                    Buka Analisa Hasil Belajar
                </a>
            </div>

            @if($rapors->isNotEmpty())
                <div class="mt-5 space-y-4">
                    @foreach($rapors as $rapor)
                        @php
                            $rata = $rapor->rataRata();
                            $perhatianList = $raporAnalytics->mapelPerluPerhatian($rapor, $ambangRapor);
                        @endphp
                        <div class="rounded-siskedo-md border border-ink-100 p-4 dark:border-ink-800">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div class="text-sm font-semibold text-ink-800 dark:text-ink-100">
                                        {{ $rapor->tahunAjaran?->tahun_ajaran ?? '-' }} · Semester {{ $rapor->semester }}
                                        <span class="font-normal text-ink-500">— {{ $rapor->kelas?->labelLengkap() ?? 'Kelas -' }} (Tingkat {{ $rapor->tingkat }}, Fase {{ $rapor->fase ?: '-' }})</span>
                                    </div>
                                    <div class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                                        Rata-rata <strong>{{ $rata !== null ? number_format($rata, 2, ',', '.') : '-' }}</strong>
                                        · Sakit {{ $rapor->sakit }} · Izin {{ $rapor->izin }} · Alpa {{ $rapor->alpa }}
                                        · {{ $rapor->sumberLabel() }}
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($perhatianList->isNotEmpty())
                                        <x-ui.badge color="amber">{{ $perhatianList->count() }} mapel perlu perhatian</x-ui.badge>
                                    @else
                                        <x-ui.badge color="green">Semua mapel baik</x-ui.badge>
                                    @endif
                                    <a href="{{ route('akademik.rapor.show', $rapor) }}" wire:navigate class="text-xs font-medium text-brand-600 hover:underline">Detail</a>
                                </div>
                            </div>

                            <div class="mt-3 overflow-x-auto">
                                <table class="w-full min-w-[520px] text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-ink-100 text-xs uppercase tracking-wide text-ink-400 dark:border-ink-800">
                                            <th class="py-1.5 pr-3">Mata Pelajaran</th>
                                            <th class="w-24 py-1.5 pr-3">Nilai</th>
                                            <th class="py-1.5 pr-3">Capaian Kompetensi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($rapor->nilai as $nilai)
                                            @php $diBawah = $nilai->nilai !== null && (float) $nilai->nilai < $ambangRapor; @endphp
                                            <tr class="border-b border-ink-50 last:border-0 dark:border-ink-800/60">
                                                <td class="py-1.5 pr-3 text-ink-700 dark:text-ink-200">{{ $nilai->mataPelajaran?->nama ?? '-' }}</td>
                                                <td class="py-1.5 pr-3">
                                                    <span class="font-semibold {{ $diBawah ? 'text-rose-600 dark:text-rose-400' : 'text-ink-700 dark:text-ink-200' }}">{{ $nilai->nilai !== null ? number_format((float) $nilai->nilai, 2, ',', '.') : '-' }}</span>
                                                </td>
                                                <td class="py-1.5 pr-3 text-xs text-ink-500 dark:text-ink-400">{{ $nilai->capaian_kompetensi ?: '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @if($rapor->catatan_wali_kelas)
                                <div class="mt-3 rounded-siskedo-md bg-ink-50 p-3 text-xs text-ink-600 dark:bg-ink-800/50 dark:text-ink-300">
                                    <span class="font-semibold">Catatan Wali Kelas:</span> {{ $rapor->catatan_wali_kelas }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-5 rounded-siskedo-md bg-ink-50 p-8 text-center dark:bg-ink-800/50">
                    <p class="text-sm font-medium text-ink-700 dark:text-ink-200">Belum ada riwayat rapor untuk siswa ini.</p>
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Impor leger Excel atau PDF rapor melalui menu Analisa Hasil Belajar agar nilai lintas semester tampil di sini.</p>
                </div>
            @endif
        </x-ui.card>
    @endcan

    {{-- Dokumen Arsip --}}
    <x-ui.card>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h3 class="text-base font-semibold text-ink-900 dark:text-white">Dokumen Arsip</h3>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Kelola dokumen identitas siswa (Akta Kelahiran, KK, Ijazah, dan lainnya).</p>
            </div>
            <button type="button" wire:click="bukaModalDokumen" class="inline-flex shrink-0 items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-medium text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200 dark:hover:bg-ink-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                Unggah Dokumen
            </button>
        </div>

        <div class="mt-4 flex items-center gap-2 text-xs text-ink-500 dark:text-ink-400">
            @if($dokumenWajibTerisi >= $dokumenWajibTotal)
                <x-ui.badge color="green">Dokumen wajib lengkap</x-ui.badge>
            @else
                <x-ui.badge color="amber">Dokumen wajib: {{ $dokumenWajibTerisi }}/{{ $dokumenWajibTotal }}</x-ui.badge>
                <span>@if(!$aktaTerisi) Akta Kelahiran @endif @if(!$aktaTerisi && !$kkTerisi) &middot; @endif @if(!$kkTerisi) Kartu Keluarga @endif belum diunggah.</span>
            @endif
        </div>

        @if($dokumens->isNotEmpty())
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[620px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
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
                                <td class="py-2.5 pr-3">
                                    <div class="font-medium text-ink-800 dark:text-ink-100">{{ $dokumen->jenis_label }}</div>
                                    <div class="text-xs text-ink-400">{{ $dokumen->siswa?->nama_lengkap }}</div>
                                </td>
                                <td class="py-2.5 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $dokumen->nomor ?: '-' }}</td>
                                <td class="py-2.5 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $dokumen->tanggal_terbit ? \Carbon\Carbon::parse($dokumen->tanggal_terbit)->format('d/m/Y') : '-' }}</td>
                                <td class="py-2.5 pr-3">
                                    @if($dokumen->is_verified)
                                        <x-ui.badge color="green">Terverifikasi</x-ui.badge>
                                    @else
                                        <x-ui.badge color="amber">Belum diverifikasi</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-2.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        @if($dokumen->file_path)
                                            <a href="{{ route('dokumen.download', $dokumen) }}" class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Unduh</a>
                                        @else
                                            <span class="text-xs text-ink-400">Tidak ada file</span>
                                        @endif
                                        <button type="button" wire:click="hapusDokumen('{{ $dokumen->id }}')" wire:confirm="Hapus dokumen ini? Tindakan ini tidak dapat dibatalkan." class="rounded border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="mt-4 rounded-siskedo-md bg-ink-50 p-8 text-center dark:bg-ink-800/50">
                <p class="text-sm font-medium text-ink-700 dark:text-ink-200">Belum ada dokumen yang diunggah.</p>
                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Unggah Akta Kelahiran dan KK untuk melengkapi data siswa.</p>
            </div>
        @endif
    </x-ui.card>

{{-- Modal Cetak Buku Induk --}}
<flux:modal name="cetak-buku-induk">
    <div class="max-w-md p-4">
        <flux:heading size="lg">Unduh Buku Induk PDF</flux:heading>

        <flux:description>Pilih tanggal cetak untuk {{ $siswa->nama_lengkap }}. PDF akan diunduh setelah dikonfirmasi.</flux:description>

        <form action="{{ route('buku-induk.cetak-process', $siswa) }}" method="POST" class="mt-4 space-y-4">
            @csrf
            <flux:input type="date"
                name="tanggal"
                value="{{ old('tanggal', $tanggalDefault) }}"
                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"
                required>
                <flux:label>Tanggal Cetak</flux:label>
            </flux:input>

            <div class="flex gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <button type="submit"
                    class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                    Generate & Download PDF
                </button>
            </div>
        </form>
    </div>
</flux:modal>

{{-- Modal unggah foto siswa (foto masuk / lulus) --}}
<flux:modal name="foto-siswa" class="md:w-[28rem]">
    <div class="space-y-4">
        <div>
            <flux:heading size="lg">Unggah {{ \App\Models\FotoSiswa::labelJenis($fotoJenis) }}</flux:heading>
            <flux:description>Pilih foto siswa (JPG/PNG/WebP, maks 2 MB). Foto disimpan di storage privat dan hanya dapat diakses pengguna berwenang.</flux:description>
        </div>

        <form wire:submit="uploadFoto" class="space-y-4">
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Jenis Foto</span>
                <select wire:model.live="fotoJenis"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    @foreach(\App\Models\FotoSiswa::JENIS as $jenisKey => $jenisLabel)
                        <option value="{{ $jenisKey }}">{{ $jenisLabel }}</option>
                    @endforeach
                </select>
                @error('fotoJenis') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Tahun Ajaran / Sesi Foto</span>
                <select wire:model="fotoTahunAjaranId"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Tidak diketahui</option>
                    @foreach($tahunAjaran as $ta)
                        <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}{{ $ta->aktif ? ' (aktif)' : '' }}</option>
                    @endforeach
                </select>
                @error('fotoTahunAjaranId') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <div class="flex items-center justify-center">
                @if($foto)
                    <img src="{{ $foto->temporaryUrl() }}" alt="Pratinjau foto" class="h-40 w-32 rounded-siskedo-md border border-ink-200 object-cover dark:border-ink-700" />
                @else
                    <div class="flex h-40 w-32 items-center justify-center rounded-siskedo-md border border-dashed border-ink-300 bg-ink-50 text-center text-[11px] text-ink-400 dark:border-ink-700 dark:bg-ink-800/50">
                        Pratinjau foto 3x4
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

            <div class="flex justify-end gap-2 pt-2">
                <flux:modal.close>
                    <flux:button type="button" variant="ghost" wire:click="tutupModalFoto">Batal</flux:button>
                </flux:modal.close>
                <button type="submit" wire:loading.attr="disabled" wire:target="uploadFoto"
                        class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                    Simpan Foto
                </button>
            </div>
        </form>
    </div>
</flux:modal>

{{-- Modal konfirmasi hapus foto --}}
<flux:modal name="hapus-foto" class="md:w-[26rem]">
    <div class="space-y-4">
        <div>
            <flux:heading size="lg">Hapus {{ $hapusFotoJenis ? \App\Models\FotoSiswa::labelJenis($hapusFotoJenis) : 'Foto' }}?</flux:heading>
            <flux:text class="mt-1">Berkas foto akan dihapus permanen dari penyimpanan. Tindakan ini tidak dapat dibatalkan.</flux:text>
        </div>
        <div class="flex justify-end gap-2">
            <flux:modal.close>
                <flux:button type="button" variant="ghost" wire:click="batalHapusFoto">Batal</flux:button>
            </flux:modal.close>
            <flux:button type="button" wire:click="hapusFotoConfirmed" variant="danger">Hapus Foto</flux:button>
        </div>
    </div>
</flux:modal>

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

{{-- Modal riwayat kesehatan --}}
@if($showKesehatanModal)
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-lg rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">
                {{ $editingKesehatanId ? 'Edit Riwayat Kesehatan' : 'Tambah Riwayat Kesehatan' }}
            </h3>
            <button type="button" wire:click="tutupModalKesehatan" class="text-ink-400 hover:text-ink-600">&times;</button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Semester <span class="text-red-500">*</span></span>
                <select wire:model="kesehatanSemester"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Pilih semester</option>
                    <option value="Ganjil">Ganjil</option>
                    <option value="Genap">Genap</option>
                </select>
                @error('kesehatanSemester') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Tahun Ajaran <span class="text-red-500">*</span></span>
                <select wire:model="kesehatanTahunAjaranId"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Pilih tahun ajaran</option>
                    @foreach($tahunAjaran as $ta)
                        <option value="{{ $ta->id }}">{{ $ta->tahun_ajaran }}{{ $ta->aktif ? ' (Aktif)' : '' }}</option>
                    @endforeach
                </select>
                @error('kesehatanTahunAjaranId') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block sm:col-span-2">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Tanggal Pemeriksaan <span class="text-red-500">*</span></span>
                <input type="date" wire:model="kesehatanTanggal"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('kesehatanTanggal') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Tinggi Badan (cm)</span>
                <input type="number" step="0.1" min="50" max="250" wire:model="kesehatanTinggi" placeholder="Opsional"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('kesehatanTinggi') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Berat Badan (kg)</span>
                <input type="number" step="0.1" min="20" max="150" wire:model="kesehatanBerat" placeholder="Opsional"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('kesehatanBerat') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block sm:col-span-2">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Lingkar Kepala (cm)</span>
                <input type="number" step="0.1" min="40" max="60" wire:model="kesehatanLingkar" placeholder="Opsional"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('kesehatanLingkar') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block sm:col-span-2">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Catatan</span>
                <textarea wire:model="kesehatanCatatan" rows="2" placeholder="Catatan gizi, alergi, atau kondisi khusus (opsional)"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                @error('kesehatanCatatan') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>

        <p class="mt-3 text-xs text-ink-400">Minimal isi salah satu dari tinggi, berat, atau lingkar kepala. Data dapat diperbaiki kapan saja.</p>

        <div class="mt-4 flex justify-end gap-2">
            <button type="button" wire:click="tutupModalKesehatan"
                class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
            <button type="button" wire:click="simpanKesehatan" wire:loading.attr="disabled" wire:target="simpanKesehatan"
                class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                {{ $editingKesehatanId ? 'Perbarui' : 'Simpan' }}
            </button>
        </div>
    </div>
</div>
@endif

{{-- Modal Hapus Konfirmasi Kesehatan --}}
<flux:modal name="hapus-kesehatan">
    <div>
        <flux:heading size="lg">Konfirmasi Hapus</flux:heading>
        <flux:text class="mt-2">Yakin ingin menghapus riwayat kesehatan ini? Tindakan ini tidak dapat dibatalkan.</flux:text>
        <div class="flex gap-2">
            <flux:modal.close>
                <flux:button variant="ghost">Batal</flux:button>
            </flux:modal.close>
            <flux:button type="button" wire:click="hapusKesehatanConfirmed" variant="danger">Hapus</flux:button>
        </div>
    </div>
</flux:modal>

{{-- ===== Modal data pendukung siswa ===== --}}

{{-- Modal prestasi --}}
@if($showPrestasiModal)
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-lg rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $editingPrestasiId ? 'Edit Prestasi' : 'Tambah Prestasi' }}</h3>
            <button type="button" wire:click="tutupModalPrestasi" class="text-ink-400 hover:text-ink-600">&times;</button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Jenis <span class="text-rose-500">*</span></span>
                <input type="text" list="prestasi-jenis" wire:model="prestasiForm.jenis" placeholder="mis. Sains"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                <datalist id="prestasi-jenis">
                    <option>Sains</option><option>Seni</option><option>Olahraga</option>
                    <option>Akademik</option><option>Keagamaan</option><option>Lainnya</option>
                </datalist>
                @error('prestasiForm.jenis') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Tingkat <span class="text-rose-500">*</span></span>
                <input type="text" list="prestasi-tingkat" wire:model="prestasiForm.tingkat" placeholder="mis. Kabupaten/Kota"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                <datalist id="prestasi-tingkat">
                    <option>Sekolah</option><option>Kecamatan</option><option>Kabupaten/Kota</option>
                    <option>Provinsi</option><option>Nasional</option><option>Internasional</option>
                </datalist>
                @error('prestasiForm.tingkat') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block sm:col-span-2">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Nama Prestasi <span class="text-rose-500">*</span></span>
                <input type="text" wire:model="prestasiForm.nama_prestasi" placeholder="mis. Juara 1 Lomba Cerdas Cermat"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('prestasiForm.nama_prestasi') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Tahun</span>
                <input type="number" min="1900" max="{{ now()->year + 1 }}" wire:model="prestasiForm.tahun"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('prestasiForm.tahun') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Peringkat</span>
                <input type="text" wire:model="prestasiForm.peringkat" placeholder="mis. Juara 1"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('prestasiForm.peringkat') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block sm:col-span-2">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Penyelenggara</span>
                <input type="text" wire:model="prestasiForm.penyelenggara" placeholder="Instansi/lembaga penyelenggara (opsional)"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('prestasiForm.penyelenggara') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
        </div>

        <div class="mt-4 flex justify-end gap-2">
            <button type="button" wire:click="tutupModalPrestasi" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
            <button type="button" wire:click="simpanPrestasi" wire:loading.attr="disabled" wire:target="simpanPrestasi"
                class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                {{ $editingPrestasiId ? 'Perbarui' : 'Simpan' }}
            </button>
        </div>
    </div>
</div>
@endif

{{-- Modal beasiswa --}}
@if($showBeasiswaModal)
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-lg rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $editingBeasiswaId ? 'Edit Beasiswa' : 'Tambah Beasiswa' }}</h3>
            <button type="button" wire:click="tutupModalBeasiswa" class="text-ink-400 hover:text-ink-600">&times;</button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label class="block sm:col-span-2">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Jenis Beasiswa <span class="text-rose-500">*</span></span>
                <input type="text" wire:model="beasiswaForm.jenis" placeholder="mis. Beasiswa Prestasi Siswa SD"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('beasiswaForm.jenis') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Tahun Mulai</span>
                <input type="number" min="1900" max="{{ now()->year + 5 }}" wire:model="beasiswaForm.tahun_mulai"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('beasiswaForm.tahun_mulai') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Tahun Selesai</span>
                <input type="number" min="1900" max="{{ now()->year + 10 }}" wire:model="beasiswaForm.tahun_selesai" placeholder="Kosongkan bila masih berjalan"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('beasiswaForm.tahun_selesai') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block sm:col-span-2">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Keterangan</span>
                <textarea rows="2" wire:model="beasiswaForm.keterangan" placeholder="Nomor SK, nominal, atau catatan lain (opsional)"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"></textarea>
                @error('beasiswaForm.keterangan') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
        </div>

        <div class="mt-4 flex justify-end gap-2">
            <button type="button" wire:click="tutupModalBeasiswa" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
            <button type="button" wire:click="simpanBeasiswa" wire:loading.attr="disabled" wire:target="simpanBeasiswa"
                class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                {{ $editingBeasiswaId ? 'Perbarui' : 'Simpan' }}
            </button>
        </div>
    </div>
</div>
@endif

{{-- Modal kesejahteraan --}}
@if($showKesejahteraanModal)
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-md rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $editingKesejahteraanId ? 'Edit Kartu Kesejahteraan' : 'Tambah Kartu Kesejahteraan' }}</h3>
            <button type="button" wire:click="tutupModalKesejahteraan" class="text-ink-400 hover:text-ink-600">&times;</button>
        </div>

        <div class="grid grid-cols-1 gap-3">
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Jenis Kartu <span class="text-rose-500">*</span></span>
                <input type="text" list="kesejahteraan-jenis" wire:model="kesejahteraanForm.jenis" placeholder="mis. PKH"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                <datalist id="kesejahteraan-jenis">
                    <option>PKH</option><option>KPS</option><option>KKS</option>
                    <option>KIP</option><option>Kartu Kesehatan</option><option>Lainnya</option>
                </datalist>
                @error('kesejahteraanForm.jenis') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Nomor Kartu</span>
                <input type="text" wire:model="kesejahteraanForm.nomor_kartu" placeholder="Nomor pada kartu (opsional)"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('kesejahteraanForm.nomor_kartu') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Nama di Kartu</span>
                <input type="text" wire:model="kesejahteraanForm.nama_di_kartu" placeholder="Nama pemegang kartu (opsional)"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('kesejahteraanForm.nama_di_kartu') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
        </div>

        <div class="mt-4 flex justify-end gap-2">
            <button type="button" wire:click="tutupModalKesejahteraan" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
            <button type="button" wire:click="simpanKesejahteraan" wire:loading.attr="disabled" wire:target="simpanKesejahteraan"
                class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                {{ $editingKesejahteraanId ? 'Perbarui' : 'Simpan' }}
            </button>
        </div>
    </div>
</div>
@endif

{{-- Modal rekening bank --}}
@if($showRekeningModal)
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-md rounded-siskedo-lg bg-white p-5 shadow-xl dark:bg-ink-900">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-ink-800 dark:text-ink-100">{{ $siswa->rekeningBank ? 'Ubah Rekening Bank' : 'Tambah Rekening Bank' }}</h3>
            <button type="button" wire:click="tutupModalRekening" class="text-ink-400 hover:text-ink-600">&times;</button>
        </div>

        <p class="mb-3 rounded-siskedo-md bg-sky-50 p-2.5 text-[11px] text-sky-700 dark:bg-sky-900/20 dark:text-sky-300">
            Nomor rekening disimpan terenkripsi. Kolom nomor sengaja dikosongkan saat mengedit agar nomor lama tidak terunggah.
            Isi hanya bila ingin mengganti nomor rekening.
        </p>

        <div class="grid grid-cols-1 gap-3">
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Nama Bank <span class="text-rose-500">*</span></span>
                <input type="text" list="bank-names" wire:model="rekeningForm.bank_name" placeholder="mis. BRI"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                <datalist id="bank-names">
                    <option>BCA</option><option>BRI</option><option>BNI</option><option>Mandiri</option>
                    <option>BSI</option><option>BPD DIY</option><option>Bank Jateng</option><option>Lainnya</option>
                </datalist>
                @error('rekeningForm.bank_name') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">
                    Nomor Rekening
                    @unless ($siswa->rekeningBank)<span class="text-rose-500">*</span>@endunless
                </span>
                <input type="text" wire:model="rekeningForm.no_rekening" autocomplete="off"
                    placeholder="{{ $siswa->rekeningBank ? 'Kosongkan bila tidak diubah ('.$siswa->rekeningBank->nomorMasked().')' : 'Nomor rekening siswa/ortu' }}"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 font-mono text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('rekeningForm.no_rekening') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Atas Nama <span class="text-rose-500">*</span></span>
                <input type="text" wire:model="rekeningForm.atas_nama" placeholder="Nama pemilik rekening"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('rekeningForm.atas_nama') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </label>
        </div>

        <div class="mt-4 flex justify-end gap-2">
            <button type="button" wire:click="tutupModalRekening" class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
            <button type="button" wire:click="simpanRekening" wire:loading.attr="disabled" wire:target="simpanRekening"
                class="rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                {{ $siswa->rekeningBank ? 'Perbarui' : 'Simpan' }}
            </button>
        </div>
    </div>
</div>
@endif

{{-- Modal hapus prestasi --}}
<flux:modal name="hapus-prestasi">
    <div>
        <flux:heading size="lg">Konfirmasi Hapus</flux:heading>
        <flux:text class="mt-2">Yakin ingin menghapus prestasi ini? Tindakan ini tercatat di jejak audit.</flux:text>
        <div class="flex gap-2">
            <flux:modal.close>
                <flux:button variant="ghost">Batal</flux:button>
            </flux:modal.close>
            <flux:button type="button" wire:click="hapusPrestasiConfirmed" variant="danger">Hapus</flux:button>
        </div>
    </div>
</flux:modal>

{{-- Modal hapus beasiswa --}}
<flux:modal name="hapus-beasiswa">
    <div>
        <flux:heading size="lg">Konfirmasi Hapus</flux:heading>
        <flux:text class="mt-2">Yakin ingin menghapus beasiswa ini? Tindakan ini tercatat di jejak audit.</flux:text>
        <div class="flex gap-2">
            <flux:modal.close>
                <flux:button variant="ghost">Batal</flux:button>
            </flux:modal.close>
            <flux:button type="button" wire:click="hapusBeasiswaConfirmed" variant="danger">Hapus</flux:button>
        </div>
    </div>
</flux:modal>

{{-- Modal hapus kesejahteraan --}}
<flux:modal name="hapus-kesejahteraan">
    <div>
        <flux:heading size="lg">Konfirmasi Hapus</flux:heading>
        <flux:text class="mt-2">Yakin ingin menghapus data kesejahteraan ini? Tindakan ini tercatat di jejak audit.</flux:text>
        <div class="flex gap-2">
            <flux:modal.close>
                <flux:button variant="ghost">Batal</flux:button>
            </flux:modal.close>
            <flux:button type="button" wire:click="hapusKesejahteraanConfirmed" variant="danger">Hapus</flux:button>
        </div>
    </div>
</flux:modal>

{{-- Modal hapus rekening bank --}}
<flux:modal name="hapus-rekening">
    <div>
        <flux:heading size="lg">Konfirmasi Hapus</flux:heading>
        <flux:text class="mt-2">Yakin ingin menghapus rekening bank siswa ini? Tindakan ini tercatat di jejak audit.</flux:text>
        <div class="flex gap-2">
            <flux:modal.close>
                <flux:button variant="ghost">Batal</flux:button>
            </flux:modal.close>
            <flux:button type="button" wire:click="hapusRekeningConfirmed" variant="danger">Hapus</flux:button>
        </div>
    </div>
</flux:modal>

</div>

