<div class="space-y-6">
    <x-ui.page-header title="Jejak Audit" description="Pantau riwayat perubahan data dan aktivitas penting pengguna di SISKEDO." />

    <x-ui.card>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <label for="audit-q" class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Cari</label>
                <input id="audit-q" type="search" wire:model.live.debounce.300ms="q" placeholder="Event, pengguna, email, IP..."
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
            </div>
            <div>
                <label for="audit-kategori" class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Kategori</label>
                <select id="audit-kategori" wire:model.live="kategori"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua kategori</option>
                    @foreach ($prefixes as $prefix)
                        <option value="{{ $prefix }}">{{ $prefix }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="audit-user" class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Pengguna</label>
                <select id="audit-user" wire:model.live="userId"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900">
                    <option value="">Semua pengguna</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="audit-dari" class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Dari</label>
                    <input id="audit-dari" type="date" wire:model.live="dari"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-2 py-2 text-xs dark:border-ink-700 dark:bg-ink-900" />
                </div>
                <div>
                    <label for="audit-sampai" class="mb-1 block text-xs font-medium text-ink-500 dark:text-ink-400">Sampai</label>
                    <input id="audit-sampai" type="date" wire:model.live="sampai"
                        class="w-full rounded-siskedo-md border border-ink-200 bg-white px-2 py-2 text-xs dark:border-ink-700 dark:bg-ink-900" />
                </div>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-ink-500 dark:text-ink-400">{{ number_format($totalLogs, 0, ',', '.') }} total catatan audit tersimpan.</p>
            @if ($q || $kategori || $userId || $dari || $sampai)
                <button type="button" wire:click="resetFilter" class="text-xs font-medium text-brand-600 hover:underline">Reset filter</button>
            @endif
        </div>
    </x-ui.card>

    <x-ui.card>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead>
                    <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                        <th class="py-2 pr-3">Waktu</th>
                        <th class="py-2 pr-3">Pengguna</th>
                        <th class="py-2 pr-3">Aktivitas</th>
                        <th class="py-2 pr-3">Objek</th>
                        <th class="py-2 pr-3">IP</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr wire:key="log-{{ $log->id }}" class="border-b border-ink-100 align-top last:border-0 dark:border-ink-800">
                            <td class="py-2.5 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                <div class="font-medium">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</div>
                                <div class="text-[11px] text-ink-400">WIB</div>
                            </td>
                            <td class="py-2.5 pr-3 text-xs">
                                <div class="font-medium text-ink-800 dark:text-ink-100">{{ $log->user?->name ?? 'Sistem' }}</div>
                                <div class="text-[11px] text-ink-400">{{ $log->user?->email ?? '-' }}</div>
                            </td>
                            <td class="py-2.5 pr-3">
                                <div class="text-xs font-medium text-ink-800 dark:text-ink-100">{{ \App\Livewire\Settings\AuditLogIndex::eventLabel($log->event) }}</div>
                                <code class="mt-0.5 inline-block rounded bg-ink-100 px-1.5 py-0.5 text-[10px] text-ink-500 dark:bg-ink-800 dark:text-ink-300">{{ $log->event }}</code>
                            </td>
                            <td class="py-2.5 pr-3 text-xs text-ink-600 dark:text-ink-300">
                                @if ($log->auditable_type)
                                    {{ \App\Livewire\Settings\AuditLogIndex::subjectLabel($log->auditable_type) }} #{{ $log->auditable_id }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-2.5 pr-3 font-mono text-[11px] text-ink-500 dark:text-ink-400">{{ $log->ip_address ?: '-' }}</td>
                            <td class="py-2.5 text-right">
                                <button type="button" wire:click="bukaDetail({{ $log->id }})"
                                    class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Detail</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-ink-500">Belum ada catatan audit yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </x-ui.card>

    <flux:modal name="detail-audit" class="max-w-2xl">
        @if ($selected)
            <div class="space-y-4 p-2">
                <div>
                    <flux:heading size="lg">{{ \App\Livewire\Settings\AuditLogIndex::eventLabel($selected->event) }}</flux:heading>
                    <flux:description>
                        {{ $selected->created_at?->timezone('Asia/Jakarta')->format('d F Y, H:i:s') }} WIB
                        · {{ $selected->user?->name ?? 'Sistem' }}
                        · IP {{ $selected->ip_address ?: '-' }}
                    </flux:description>
                </div>

                <dl class="grid grid-cols-1 gap-2 rounded-siskedo-md bg-ink-50 p-3 text-xs dark:bg-ink-800/60 sm:grid-cols-2">
                    <div><dt class="text-ink-400">Event</dt><dd class="font-mono text-ink-800 dark:text-ink-100">{{ $selected->event }}</dd></div>
                    <div><dt class="text-ink-400">Objek</dt><dd class="text-ink-800 dark:text-ink-100">{{ \App\Livewire\Settings\AuditLogIndex::subjectLabel($selected->auditable_type) }} #{{ $selected->auditable_id ?: '-' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-ink-400">Perangkat / Peramban</dt><dd class="break-all text-ink-600 dark:text-ink-300">{{ $selected->user_agent ?: '-' }}</dd></div>
                </dl>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-siskedo-md border border-ink-200 p-3 dark:border-ink-700">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">Data Sebelum</h4>
                        @if (empty($selectedLama))
                            <p class="mt-2 text-xs text-ink-400">Tidak ada data sebelum perubahan.</p>
                        @else
                            <dl class="mt-2 space-y-2 text-xs">
                                @foreach ($selectedLama as $key => $value)
                                    <div>
                                        <dt class="font-medium text-ink-500 dark:text-ink-400">{{ $key }}</dt>
                                        <dd class="break-words text-ink-800 dark:text-ink-100">{{ \App\Livewire\Settings\AuditLogIndex::formatValue($value) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                    <div class="rounded-siskedo-md border border-ink-200 p-3 dark:border-ink-700">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">Data Sesudah</h4>
                        @if (empty($selectedBaru))
                            <p class="mt-2 text-xs text-ink-400">Tidak ada data sesudah perubahan.</p>
                        @else
                            <dl class="mt-2 space-y-2 text-xs">
                                @foreach ($selectedBaru as $key => $value)
                                    <div>
                                        <dt class="font-medium text-ink-500 dark:text-ink-400">{{ $key }}</dt>
                                        <dd class="break-words text-ink-800 dark:text-ink-100">{{ \App\Livewire\Settings\AuditLogIndex::formatValue($value) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="button" wire:click="tutupDetail"
                        class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Tutup</button>
                </div>
            </div>
        @endif
    </flux:modal>
</div>
