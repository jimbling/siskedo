<div class="space-y-6">

    {{-- Page Header --}}
    <x-ui.page-header title="Backup & Restore Database"
                      description="Buat cadangan database, restore dari riwayat atau file eksternal, dan atur pembersihan otomatis (retensi).">
        <div class="hidden sm:flex gap-2"></div>
    </x-ui.page-header>

    {{-- Banner peringatan APP_KEY (persisten sampai dikonfirmasi) --}}
    @if (empty($appKeyBackedUpAt))
        <div class="rounded-siskedo-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-700 dark:bg-amber-900/20">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-amber-900 dark:text-amber-200">Simpan APP_KEY untuk pemulihan</p>
                        <p class="mt-1 text-xs leading-relaxed text-amber-800 dark:text-amber-300">
                            APP_KEY adalah kunci dekripsi data sensitif (NIK/No. KK). Jika restore database ke instalasi baru / pindah server tanpa APP_KEY yang sama, data terenkripsi tidak dapat dibuka (<code class="rounded bg-amber-100 px-1 dark:bg-amber-900/40">MAC is invalid</code>).
                            Unduh <strong>Kartu Pemulihan</strong> dan simpan di tempat aman (password manager / arsip terenkripsi).
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 gap-2 sm:flex-col">
                    <button type="button" wire:click="openRecoveryModal"
                            class="rounded-siskedo-md border border-amber-600 bg-amber-600 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-700">
                        Unduh Kartu Pemulihan
                    </button>
                    <button type="button" wire:click="markAppKeyBackedUp"
                            class="rounded-siskedo-md border border-amber-300 px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-700 dark:text-amber-200 dark:hover:bg-amber-900/40">
                        Tandai Sudah Disimpan
                    </button>
                </div>
            </div>
        </div>
    @else
        <div class="rounded-siskedo-lg border border-green-200 bg-green-50 p-3 dark:border-green-800 dark:bg-green-900/20">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                    </span>
                    <p class="text-xs font-medium text-green-800 dark:text-green-200">Kartu Pemulihan sudah ditandai disimpan ({{ $appKeyBackedUpAt }}).</p>
                </div>
                <button type="button" wire:click="openRecoveryModal"
                        class="text-xs font-semibold text-green-700 underline hover:text-green-900 dark:text-green-300 dark:hover:text-green-200">
                    Unduh ulang kartu pemulihan
                </button>
            </div>
        </div>
    @endif

    {{-- Ringkasan: Status + Retensi + Aksi --}}
    <div class="grid gap-4 md:grid-cols-1 lg:grid-cols-3">

        <!-- Status Terbaru -->
        <x-ui.card>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-ink-500 dark:text-ink-400">Status Backup Terbaru</p>
                    @if ($latestLog)
                        <p class="mt-1 text-xl font-bold text-ink-900 dark:text-white">{{ $latestLog->statusLabel() }}</p>
                        <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                            {{ $latestLog->type }} · {{ $latestLog->started_at->format('d/m/Y H:i') }}
                        </p>
                        @if ($latestLog->status === 'failed')
                            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $latestLog->error_message }}</p>
                        @endif
                    @else
                        <p class="mt-1 text-xl font-bold text-ink-900 dark:text-white">Belum ada</p>
                        <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Belum pernah menjalankan backup.</p>
                    @endif
                </div>
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-siskedo-lg">
                    @if ($latestLog?->status === 'success')
                        <div class="bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-300">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                        </div>
                    @elseif ($latestLog?->status === 'failed')
                        <div class="bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </div>
                    @else
                        <div class="bg-ink-100 text-ink-500 dark:bg-ink-800 dark:text-ink-400">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/></svg>
                        </div>
                    @endif
                </div>
            </div>
        </x-ui.card>

        <!-- Retensi -->
        <x-ui.card>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-ink-500 dark:text-ink-400">Retensi (Hari)</p>
                    <p class="mt-1 text-xl font-bold text-ink-900 dark:text-white">{{ $retentionDays }} hari</p>
                </div>
                <button type="button" wire:click="saveRetention"
                        class="rounded border border-ink-200 bg-ink-50 px-2.5 py-1 text-xs font-semibold text-ink-700 hover:bg-ink-100 dark:border-ink-700 dark:bg-ink-800 dark:text-ink-200 dark:hover:bg-ink-700">
                    Simpan
                </button>
            </div>
            <form wire:submit="saveRetention" class="mt-3">
                <div class="flex gap-2">
                    <input type="number" name="retentionDays" wire:model="retentionDays"
                           class="flex-1 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900"
                           min="1" max="365" value="{{ $retentionDays }}" required>
                </div>
            </form>
        </x-ui.card>

        <!-- Aksi Manual -->
        <x-ui.card>
            <div class="flex flex-col gap-3">
                <p class="text-xs font-medium uppercase tracking-wide text-ink-500 dark:text-ink-400">Aksi Manual</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" wire:click="triggerBackup"
                            wire:loading.attr="disabled"
                            wire:target="triggerBackup"
                            class="flex-1 md:flex-auto rounded-siskedo-md border border-brand-600 bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-60 disabled:cursor-not-allowed">
                        @if ($isRunning)
                            <span class="flex items-center gap-1.5"><svg class="animate-spin h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Menunggu...
                            </span>
                        @else
                            <span class="flex items-center gap-1.5"><svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4"/></svg> Backup Sekarang</span>
                        @endif
                    </button>
                    <button type="button" wire:click="openExternalRestore"
                            class="flex-1 md:flex-auto rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-semibold text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                        <span class="flex items-center gap-1.5"><svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg> Restore dari File</span>
                    </button>
                    <button type="button" wire:click="runPrune"
                            wire:loading.attr="disabled"
                            wire:target="runPrune"
                            class="flex-1 md:flex-auto rounded-siskedo-md border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-100 disabled:opacity-60 disabled:cursor-not-allowed">
                        <span class="flex items-center gap-1.5"><svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg> Bersihkan &gt; 30 hari</span>
                    </button>
                </div>
            </div>
        </x-ui.card>

    </div>

    {{-- Progress (berjalan) atau Riwayat --}}
    <div class="grid gap-4 md:grid-cols-1 lg:grid-cols-3" @if($isRunning) wire:poll.2s="processStep" @endif>

        <!-- Progress Area -->
        <div class="lg:col-span-2">
            <x-ui.card>
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900 dark:text-white">Progres Backup</h2>
                        <p class="text-xs text-ink-500 dark:text-ink-400">
                            @if ($isRunning)
                                Sedang memproses backup. Jika database MySQL, progres diperbarui per tabel.
                            @else
                                Tampilan progres muncul saat backup sedang berjalan.
                            @endif
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full {{ $isRunning ? 'bg-green-500 animate-pulse' : 'bg-ink-200' }}"></span>
                        <span class="text-xs font-medium text-ink-600 dark:text-ink-300">{{ $isRunning ? 'Berjalan' : 'Siap' }}</span>
                    </span>
                </div>

                @if ($isRunning && $latestLog)
                    <div class="space-y-1 text-xs mb-3">
                        @foreach ($latestLog->steps ?? [] as $step)
                            <div class="flex items-start gap-2">
                                <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-ink-400"></span>
                                <span class="text-ink-600 dark:text-ink-300">{{ $step['message'] }}</span>
                            </div>
                        @endforeach
                        @if ($latestLog->status === 'running')
                            <div class="flex items-start gap-2 mt-2 text-xs text-amber-600 dark:text-amber-400">
                                <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                                <span>Sedang diproses…</span>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="rounded-siskedo-md bg-ink-50 dark:bg-ink-800/50 p-6 text-center">
                        <p class="text-sm text-ink-500 dark:text-ink-400">Belum ada progres backup.</p>
                        <p class="mt-2 text-xs text-ink-400">Klik "Backup Sekarang" untuk memulai.</p>
                    </div>
                @endif

                <div class="mt-4 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 dark:border-ink-700 dark:bg-ink-900">
                    @if ($latestLog)
                        <table class="w-full text-left text-sm">
                            <tbody>
                                <tr class="border-b border-ink-100 dark:border-ink-800">
                                    <td class="py-1.5 pr-3 text-xs text-ink-500 dark:text-ink-400">Tipe</td>
                                    <td class="py-1.5 pr-3 text-xs font-medium">{{ ucfirst($latestLog->type) }}</td>
                                </tr>
                                <tr class="border-b border-ink-100 dark:border-ink-800">
                                    <td class="py-1.5 pr-3 text-xs text-ink-500 dark:text-ink-400">Driver</td>
                                    <td class="py-1.5 pr-3 text-xs font-medium">{{ $latestLog->driver ?: '—' }}</td>
                                </tr>
                                <tr class="border-b border-ink-100 dark:border-ink-800">
                                    <td class="py-1.5 pr-3 text-xs text-ink-500 dark:text-ink-400">Waktu Mulai</td>
                                    <td class="py-1.5 pr-3 text-xs font-medium">{{ $latestLog->started_at->format('d/m/Y H:i:s') }}</td>
                                </tr>
                                @if ($latestLog->finished_at)
                                    <tr class="border-b border-ink-100 dark:border-ink-800">
                                        <td class="py-1.5 pr-3 text-xs text-ink-500 dark:text-ink-400">Waktu Selesai</td>
                                        <td class="py-1.5 pr-3 text-xs font-medium">{{ $latestLog->finished_at->format('d/m/Y H:i:s') }}</td>
                                    </tr>
                                @endif
                                @if ($latestLog->size_bytes)
                                    <tr>
                                        <td class="py-1.5 pr-3 text-xs text-ink-500 dark:text-ink-400">Ukuran</td>
                                        <td class="py-1.5 pr-3 text-xs font-medium">{{ $latestLog->size_bytes }} bytes</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    @endif
                </div>
            </x-ui.card>
        </div>

        <!-- Riwayat -->
        <div class="lg:col-span-1">
            <x-ui.card>
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-ink-900 dark:text-white">Riwayat Backup</h2>
                    <p class="text-xs text-ink-500 dark:text-ink-400">15 entri terakhir.</p>
                </div>

                @if ($logs->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[600px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                                    <th class="py-2 pr-3">Tipe</th>
                                    <th class="py-2 pr-3">Status</th>
                                    <th class="py-2 pr-3">Waktu</th>
                                    <th class="py-2 pr-3">Cadangan</th>
                                    <th class="py-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($logs as $log)
                                    <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                        <td class="py-2 pr-3 font-medium">{{ $log->typeLabel() }}</td>
                                        <td class="py-2 pr-3 text-xs font-medium">
                                            <x-ui.badge color="{{ $log->statusColor() }}">
                                                {{ $log->statusLabel() }}
                                            </x-ui.badge>
                                        </td>
                                        <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $log->started_at->format('d/m/Y H:i') }}</td>
                                        <td class="py-2 pr-3 text-xs">
                                            @if ($log->isBackup())
                                                @if ($log->r2_path)
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2 py-0.5 text-[10px] font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-300">
                                                        Lokal + R2
                                                    </span>
                                                @elseif ($log->status === 'success')
                                                    <button type="button" wire:click="syncToR2('{{ $log->uuid }}')"
                                                            wire:loading.attr="disabled"
                                                            wire:target="syncToR2"
                                                            class="rounded border border-amber-200 px-2 py-0.5 text-[10px] font-semibold text-amber-700 hover:bg-amber-50 disabled:opacity-60 dark:border-amber-800 dark:text-amber-400 dark:hover:bg-amber-900/20">
                                                        Lokal · Kirim ke R2
                                                    </button>
                                                @else
                                                    <span class="text-[10px] text-ink-400">—</span>
                                                @endif
                                            @else
                                                <span class="text-[10px] text-ink-400">—</span>
                                            @endif
                                        </td>
                                        <td class="py-2 text-right">
                                            @if ($log->isBackup())
                                            <div class="inline-flex items-center gap-1">
                                                <a href="{{ route('backup.download', $log->uuid) }}"
                                                   class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                                                    Unduh
                                                </a>
                                                @if ($log->status === 'success')
                                                    <button type="button" wire:click="openRestore('{{ $log->uuid }}')"
                                                            class="rounded border border-brand-200 px-2 py-1 text-xs text-brand-600 hover:bg-brand-50 dark:border-brand-800 dark:text-brand-400 dark:hover:bg-brand-900/20">
                                                        Restore
                                                    </button>
                                                @endif
                                                @if ($log->status === 'success' && ($latestLog === null || $log->id !== $latestLog->id))
                                                    <button type="button" wire:click="confirmDelete('{{ $log->uuid }}')"
                                                            class="rounded border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20">
                                                        Hapus
                                                    </button>
                                                @endif
                                            </div>
                                            @else
                                                <span class="text-xs text-ink-400">{{ $log->steps[0]['message'] ?? '—' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="rounded-siskedo-md bg-ink-50 dark:bg-ink-800/50 p-6 text-center">
                        <p class="text-sm text-ink-500 dark:text-ink-400">Belum ada riwayat backup.</p>
                    </div>
                @endif
            </x-ui.card>
        </div>

    </div>

 {{-- Modal Restore --}}
 <flux:modal name="restore-backup">
    <div class="space-y-3">
        <flux:heading size="lg">Restore Database</flux:heading>
        <flux:text class="mt-2 text-sm text-ink-500 dark:text-ink-400">
            @if ($restoreMode === 'existing')
                Pilih backup dari riwayat lalu masukkan kata sandi admin untuk mengonfirmasi.
            @else
                Unggah file backup (.zip, .sql, .sqlite) lalu masukkan kata sandi admin untuk mengonfirmasi.
            @endif
        </flux:text>

        <div class="space-y-2">
            @if ($restoreMode === 'external')
                <div class="space-y-1">
                    <label class="block text-xs font-medium text-ink-600 dark:text-ink-300">Pilih File Backup</label>
                    <input type="file" wire:model="uploadFile"
                           class="block w-full text-sm text-ink-500 file:mr-2 file:rounded-siskedo-md file:border-0 file:border file:bg-brand-50 file:text-brand-700 file:px-3 file:py-1 dark:file:bg-brand-900/20">
                </div>
            @endif
            <div class="space-y-1">
                <label class="block text-xs font-medium text-ink-600 dark:text-ink-300">Kata Sandi Admin</label>
                <input type="password" wire:model="importPassword"
                       placeholder="Masukkan kata sandi admin"
                       class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                @error('importPassword') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">Batal</flux:button>
            </flux:modal.close>
            <flux:button type="button" wire:click="confirmRestore" variant="danger">
                Konfirmasi Restore
            </flux:button>
        </div>
    </div>
</flux:modal>

 {{-- Modal Hapus Backup --}}
 <flux:modal name="hapus-backup">
    <div class="space-y-3">
        <flux:heading size="lg">Konfirmasi Hapus Backup</flux:heading>
        <flux:text class="mt-2 text-sm text-ink-600 dark:text-ink-400">
            Anda yakin ingin menghapus file backup ini? Tindakan ini tidak dapat dibatalkan dan file fisik akan dihapus dari server.
        </flux:text>
        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">Batal</flux:button>
            </flux:modal.close>
            <flux:button type="button" wire:click="deleteBackup" variant="danger">Hapus Backup</flux:button>
        </div>
    </div>
</flux:modal>

 {{-- Modal Kartu Pemulihan (APP_KEY) --}}
 <flux:modal name="kartu-pemulihan" class="md:w-[32rem]">
    <div class="space-y-3">
        <flux:heading size="lg">Unduh Kartu Pemulihan</flux:heading>
        <flux:text class="mt-2 text-sm text-ink-600 dark:text-ink-400">
            File yang diunduh berisi <strong>APP_KEY</strong> dan informasi instalasi. File ini bersifat <strong>RAHASIA</strong> — setara dengan backup database.
        </flux:text>

        <div class="rounded-siskedo-md border border-rose-200 bg-rose-50 p-3 dark:border-rose-800 dark:bg-rose-900/20">
            <p class="text-xs font-semibold text-rose-800 dark:text-rose-200">Simpan di tempat aman:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs text-rose-700 dark:text-rose-300">
                <li>Password manager sekolah, dan</li>
                <li>Arsip terenkripsi / cetak dan simpan di tempat terkunci.</li>
            </ul>
            <p class="mt-2 text-xs text-rose-700 dark:text-rose-300">
                Jangan simpan di repository/git, jangan bagikan lewat chat publik. APP_KEY dibutuhkan saat restore database ke instalasi baru atau pindah server.
            </p>
        </div>

        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">Batal</flux:button>
            </flux:modal.close>
            <flux:button type="button" wire:click="downloadRecoveryCard" variant="primary">
                Ya, Unduh Sekarang
            </flux:button>
        </div>
    </div>
</flux:modal>

</div>