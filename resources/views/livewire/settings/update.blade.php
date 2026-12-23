<div class="space-y-6">

    {{-- Page Header --}}
    <x-ui.page-header title="Pembaruan Aplikasi"
                      description="Unggah paket pembaruan SISKEDO yang sudah ditandatangani. Aplikasi mencadangkan database, berkas, dan .env sebelum memasang, lalu otomatis rollback bila gagal.">
        <div class="hidden sm:flex gap-2">
            <x-ui.badge color="brand" dot>Versi terpasang: v{{ $currentVersion }}</x-ui.badge>
        </div>
    </x-ui.page-header>

    @php
        $failedChecks = collect($checks)->where('ok', false);
        $lastLog = $lastLog?->fresh();
    @endphp

    {{-- Ringkasan: Versi + Pra-cek --}}
    <div class="grid gap-4 lg:grid-cols-3">
        <x-ui.card accent>
            <p class="text-xs font-medium uppercase tracking-wide text-ink-500 dark:text-ink-400">Versi Terpasang</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-ink-900 dark:text-white">v{{ $currentVersion }}</p>
            <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                Paket pembaruan wajib bertanda tangan resmi dan memiliki versi lebih baru.
            </p>
            @if ($failedChecks->isNotEmpty())
                <div class="mt-3 rounded-siskedo-md border border-amber-300 bg-amber-50 p-2.5 text-xs text-amber-800 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-200">
                    {{ $failedChecks->count() }} pra-cek belum terpenuhi. Periksa daftar di samping sebelum memasang pembaruan.
                </div>
            @endif
        </x-ui.card>

        <div class="lg:col-span-2">
            <x-ui.card>
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900 dark:text-white">Pra-cek Server</h2>
                        <p class="text-xs text-ink-500 dark:text-ink-400">Persyaratan agar pembaruan dapat dijalankan aman.</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $failedChecks->isEmpty() ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                        <span class="h-2 w-2 rounded-full {{ $failedChecks->isEmpty() ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                        {{ $failedChecks->isEmpty() ? 'Siap' : 'Perlu diperiksa' }}
                    </span>
                </div>
                <ul class="grid gap-x-6 gap-y-2 sm:grid-cols-2">
                    @foreach ($checks as $check)
                        <li class="flex items-start gap-2 text-xs">
                            @if ($check['ok'])
                                <span class="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                                </span>
                            @else
                                <span class="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                </span>
                            @endif
                            <span>
                                <span class="font-medium text-ink-800 dark:text-ink-100">{{ $check['label'] }}</span>
                                @if (! empty($check['detail']))
                                    <span class="block text-ink-500 dark:text-ink-400">{{ $check['detail'] }}</span>
                                @endif
                                @if (! empty($check['fix_command']))
                                    <span class="mt-1 block rounded-siskedo-md bg-ink-50 p-2 text-[11px] text-ink-600 dark:bg-ink-800/50 dark:text-ink-300">
                                        <code class="block break-all font-mono" data-fix-command>{{ $check['fix_command'] }}</code>
                                        <button type="button"
                                                onclick="copyFixCommand(this)"
                                                class="mt-1 rounded bg-ink-100 px-2 py-1 text-[11px] font-semibold text-ink-600 hover:bg-ink-200 dark:bg-ink-700 dark:text-ink-300 dark:hover:bg-ink-600">
                                            Salin perintah
                                        </button>
                                    </span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>

    {{-- Unggah Paket --}}
    <x-ui.card>
        <div class="mb-3">
            <h2 class="text-base font-semibold text-ink-900 dark:text-white">Unggah Paket Pembaruan</h2>
            <p class="text-xs text-ink-500 dark:text-ink-400">
                Pilih berkas <code class="rounded bg-ink-100 px-1 dark:bg-ink-800">.zip</code> hasil <code class="rounded bg-ink-100 px-1 dark:bg-ink-800">php artisan siskedo:build-update</code>.
                Berkas diunggah per potongan ({{ number_format($chunkBytes / 1024, 0) }} KB) agar aman di shared hosting.
            </p>
        </div>

        <div x-data="{
                uploading: false,
                progress: 0,
                error: null,
                async startUpload(file) {
                    if (!file) return;
                    this.uploading = true;
                    this.progress = 0;
                    this.error = null;
                    const chunkSize = {{ $chunkBytes }};
                    const total = Math.ceil(file.size / chunkSize);
                    const uploadId = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
                        const r = Math.random() * 16 | 0;
                        return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
                    });
                    try {
                        for (let i = 0; i < total; i++) {
                            const fd = new FormData();
                            fd.append('upload_id', uploadId);
                            fd.append('index', i);
                            fd.append('total', total);
                            fd.append('chunk', file.slice(i * chunkSize, Math.min(file.size, (i + 1) * chunkSize)), 'chunk.part');
                            const res = await fetch(@js($uploadUrl), {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                                body: fd,
                            });
                            if (!res.ok) {
                                const data = await res.json().catch(() => ({}));
                                throw new Error(data.message || 'Unggah paket gagal.');
                            }
                            const data = await res.json();
                            this.progress = Math.round(((i + 1) / total) * 100);
                            if (data.complete) {
                                await $wire.inspectUpload(uploadId, file.name);
                            }
                        }
                    } catch (e) {
                        this.error = e.message || 'Unggah paket gagal.';
                    } finally {
                        this.uploading = false;
                    }
                }
            }">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <input type="file" accept=".zip,application/zip" x-ref="file"
                       @change="startUpload($event.target.files[0]); $event.target.value = '';"
                       :disabled="uploading"
                       class="block w-full flex-1 text-sm text-ink-600 file:mr-3 file:rounded-siskedo-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 disabled:opacity-60 dark:text-ink-300 dark:file:bg-brand-900/30 dark:file:text-brand-300">
                <span class="text-xs text-ink-500 dark:text-ink-400" x-show="uploading" x-cloak x-text="'Mengunggah… ' + progress + '%'"></span>
            </div>
            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-ink-100 dark:bg-ink-800" x-show="uploading" x-cloak>
                <div class="h-full rounded-full bg-brand-600 transition-all" :style="'width: ' + progress + '%'"></div>
            </div>
            <p class="mt-2 text-xs text-rose-600 dark:text-rose-400" x-show="error" x-cloak x-text="error"></p>
        </div>
    </x-ui.card>

    {{-- Hasil Terakhir --}}
    @if ($lastLog)
        <x-ui.card>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-ink-900 dark:text-white">
                        Hasil Pembaruan: {{ $lastLog->from_version }} → {{ $lastLog->to_version }}
                    </h2>
                    <p class="text-xs text-ink-500 dark:text-ink-400">
                        {{ $lastLog->statusLabel() }} · {{ $lastLog->finished_at?->format('d/m/Y H:i:s') ?? '—' }}
                        @if ($lastLog->error_message)
                            · {{ $lastLog->error_message }}
                        @endif
                    </p>
                </div>
                <x-ui.badge color="{{ $lastLog->statusColor() }}" dot>{{ $lastLog->statusLabel() }}</x-ui.badge>
            </div>
            <div class="space-y-1.5 text-xs">
                @foreach ($lastLog->steps ?? [] as $step)
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 font-mono text-[10px] text-ink-400">{{ $step['at'] ?? '' }}</span>
                        <span class="text-ink-700 dark:text-ink-200">{{ $step['message'] ?? '' }}</span>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- Riwayat Pembaruan --}}
    <x-ui.card>
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">Riwayat Pembaruan</h2>
                <p class="text-xs text-ink-500 dark:text-ink-400">15 entri terakhir. Rollback manual tersedia selama snapshot masih disimpan.</p>
            </div>
        </div>

        @if ($logs->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            <th class="py-2 pr-3">Versi</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 pr-3">Waktu</th>
                            <th class="py-2 pr-3">Oleh</th>
                            <th class="py-2 pr-3">Keterangan</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr class="border-b border-ink-100 last:border-0 dark:border-ink-800" wire:key="update-{{ $log->uuid }}">
                                <td class="py-2 pr-3 text-xs font-semibold text-ink-800 dark:text-ink-100">
                                    {{ $log->from_version ?? '?' }} → {{ $log->to_version ?? '?' }}
                                </td>
                                <td class="py-2 pr-3">
                                    <x-ui.badge color="{{ $log->statusColor() }}" dot>{{ $log->statusLabel() }}</x-ui.badge>
                                </td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="py-2 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $log->user?->name ?? '—' }}</td>
                                <td class="py-2 pr-3 text-xs text-ink-500 dark:text-ink-400">
                                    @if ($log->error_message)
                                        <span class="text-rose-600 dark:text-rose-400">{{ \Illuminate\Support\Str::limit($log->error_message, 70) }}</span>
                                    @else
                                        {{ $log->manifest['files'] ?? 0 }} berkas · {{ $log->manifest['migrations'] ?? 0 }} migrasi
                                    @endif
                                </td>
                                <td class="py-2 text-right">
                                    @if ($log->canRollback())
                                        <button type="button" wire:click="openRollback('{{ $log->uuid }}')"
                                                wire:loading.attr="disabled" wire:target="openRollback"
                                                class="rounded border border-amber-300 px-2 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-50 disabled:opacity-60 dark:border-amber-700 dark:text-amber-300 dark:hover:bg-amber-900/20">
                                            Rollback
                                        </button>
                                    @else
                                        <span class="text-xs text-ink-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="rounded-siskedo-md bg-ink-50 p-6 text-center dark:bg-ink-800/50">
                <p class="text-sm text-ink-500 dark:text-ink-400">Belum ada riwayat pembaruan.</p>
                <p class="mt-1 text-xs text-ink-400">Unggah paket pembaruan pertama untuk memulai.</p>
            </div>
        @endif
    </x-ui.card>

    {{-- Modal Konfirmasi Pemasangan --}}
    <flux:modal name="konfirmasi-update" class="md:w-[36rem]">
        <div class="space-y-3">
            <flux:heading size="lg">Konfirmasi Pembaruan Aplikasi</flux:heading>
            @if ($pending)
                @php $summary = $pending['summary']; @endphp
                <flux:text class="text-sm text-ink-600 dark:text-ink-400">
                    Paket <strong>{{ $pending['filename'] }}</strong> bertanda tangan valid dan siap dipasang.
                </flux:text>

                <div class="grid grid-cols-2 gap-2 rounded-siskedo-md border border-ink-200 p-3 text-xs dark:border-ink-700">
                    <div>
                        <p class="text-ink-500 dark:text-ink-400">Versi</p>
                        <p class="font-semibold text-ink-900 dark:text-white">{{ $currentVersion }} → {{ $summary['version'] }}</p>
                    </div>
                    <div>
                        <p class="text-ink-500 dark:text-ink-400">Commit</p>
                        <p class="font-mono text-ink-800 dark:text-ink-100">{{ $summary['commit'] ? \Illuminate\Support\Str::limit($summary['commit'], 12, '') : '—' }}</p>
                    </div>
                    <div>
                        <p class="text-ink-500 dark:text-ink-400">Berkas</p>
                        <p class="font-semibold text-ink-900 dark:text-white">{{ $summary['files_count'] }} berkas{{ $summary['deletes_count'] > 0 ? ' · hapus '.$summary['deletes_count'] : '' }}</p>
                    </div>
                    <div>
                        <p class="text-ink-500 dark:text-ink-400">Paket</p>
                        <p class="font-semibold text-ink-900 dark:text-white">
                            {{ $summary['includes_vendor'] ? 'Lengkap (dengan vendor)' : 'Slim (tanpa vendor)' }}
                            · {{ number_format($summary['package_bytes'] / 1048576, 1) }} MB
                        </p>
                    </div>
                    <div>
                        <p class="text-ink-500 dark:text-ink-400">Migrasi database</p>
                        <p class="font-semibold text-ink-900 dark:text-white">{{ $summary['migrations_count'] }} berkas</p>
                    </div>
                    <div>
                        <p class="text-ink-500 dark:text-ink-400">Kunci .env baru</p>
                        <p class="font-semibold text-ink-900 dark:text-white">
                            {{ empty($summary['env_keys']) ? 'Tidak ada' : implode(', ', $summary['env_keys']) }}
                        </p>
                    </div>
                </div>

                <div class="rounded-siskedo-md border border-amber-300 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-200">
                    Selama proses, aplikasi masuk <strong>mode pemeliharaan</strong> dan pengguna lain tidak dapat mengakses.
                    Database, berkas, dan <code class="rounded bg-amber-100 px-1 dark:bg-amber-900/40">.env</code> dicadangkan otomatis; bila ada kegagalan, semuanya dipulihkan (rollback) tanpa menimpa kunci .env yang sudah ada.
                </div>
            @endif

            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost" :disabled="$installing">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="button" wire:click="confirmUpdate" variant="primary"
                             wire:loading.attr="disabled" wire:target="confirmUpdate" :disabled="$installing">
                    <span wire:loading.remove wire:target="confirmUpdate">Konfirmasi &amp; Pasang</span>
                    <span wire:loading wire:target="confirmUpdate">Memasang pembaruan…</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal Konfirmasi Rollback --}}
    <flux:modal name="konfirmasi-rollback" class="md:w-[32rem]">
        <div class="space-y-3">
            <flux:heading size="lg">Konfirmasi Rollback</flux:heading>
            <flux:text class="text-sm text-ink-600 dark:text-ink-400">
                Pulihkan aplikasi ke kondisi sebelum pembaruan <strong>{{ $rollbackLabel }}</strong>?
            </flux:text>
            <div class="rounded-siskedo-md border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300">
                Tindakan ini akan mengembalikan berkas aplikasi, <code class="rounded bg-rose-100 px-1 dark:bg-rose-900/40">.env</code>, dan <strong>database</strong> ke snapshot sebelum pembaruan.
                Data yang dibuat setelah pembaruan akan hilang. Aplikasi masuk mode pemeliharaan sebentar.
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost" :disabled="$installing">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="button" wire:click="confirmRollback" variant="danger"
                             wire:loading.attr="disabled" wire:target="confirmRollback" :disabled="$installing">
                    <span wire:loading.remove wire:target="confirmRollback">Ya, Rollback Sekarang</span>
                    <span wire:loading wire:target="confirmRollback">Memulihkan…</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>

    <script>
        function copyFixCommand(button) {
            function done() {
                const original = button.textContent;
                button.textContent = 'Disalin';
                setTimeout(() => { button.textContent = original; }, 1500);
            }
            const codeEl = button.parentElement.querySelector('code[data-fix-command]');
            const text = codeEl ? codeEl.textContent.trim() : '';
            if (! text) { done(); return; }

            // Coba clipboard API dulu (HTTPS/localhost)
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done).catch(done);
                return;
            }

            // Fallback: gunakan input tersembunyi + execCommand (lebih andal di HTTP)
            const input = document.createElement('input');
            input.value = text;
            input.style.position = 'fixed';
            input.style.opacity = '0';
            input.style.pointerEvents = 'none';
            document.body.appendChild(input);
            input.select();
            try {
                document.execCommand('copy');
                done();
            } catch (e) {
                // Terakhir: prompt user copy manual
                if (window.prompt('Salin manual (Ctrl+C):', text) !== null) {
                    done();
                } else {
                    done();
                }
            }
            document.body.removeChild(input);
        }
    </script>

</div>
