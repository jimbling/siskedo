<div class="space-y-6">
    <x-ui.page-header title="Pengguna & Peran" description="Kelola akun pengguna, peran, dan hak akses fitur SISKEDO.">
        @if ($tab === 'users')
            <button type="button" wire:click="bukaFormUser"
                class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                + Tambah Pengguna
            </button>
        @else
            <button type="button" wire:click="bukaFormRole"
                class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                + Tambah Peran
            </button>
        @endif
    </x-ui.page-header>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs font-medium uppercase tracking-wide text-ink-400">Total Pengguna</div>
            <div class="mt-1 text-2xl font-bold text-ink-900 dark:text-white">{{ $stats['total'] }}</div>
        </div>
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs font-medium uppercase tracking-wide text-ink-400">Aktif</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $stats['aktif'] }}</div>
        </div>
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs font-medium uppercase tracking-wide text-ink-400">Nonaktif</div>
            <div class="mt-1 text-2xl font-bold text-ink-500 dark:text-ink-300">{{ $stats['nonaktif'] }}</div>
        </div>
        <div class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
            <div class="text-xs font-medium uppercase tracking-wide text-ink-400">Peran</div>
            <div class="mt-1 text-2xl font-bold text-brand-600 dark:text-brand-400">{{ $stats['peran'] }}</div>
        </div>
    </div>

    {{-- Tab --}}
    <div class="inline-flex rounded-siskedo-md border border-ink-200 bg-white p-1 dark:border-ink-700 dark:bg-ink-900">
        <button type="button" wire:click="setTab('users')"
            class="rounded-siskedo-sm px-4 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'users' ? 'bg-brand-500 text-navy-900' : 'text-ink-500 hover:text-ink-800 dark:text-ink-300 dark:hover:text-white' }}">
            Pengguna
        </button>
        <button type="button" wire:click="setTab('roles')"
            class="rounded-siskedo-sm px-4 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'roles' ? 'bg-brand-500 text-navy-900' : 'text-ink-500 hover:text-ink-800 dark:text-ink-300 dark:hover:text-white' }}">
            Peran &amp; Izin
        </button>
    </div>

    @if ($tab === 'users')
        {{-- Form pengguna --}}
        @if ($showUserForm)
            <x-ui.card>
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900 dark:text-white">
                            {{ $editingUserId ? 'Edit Pengguna' : 'Tambah Pengguna' }}
                        </h2>
                        <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                            @if ($editingUserId === auth()->id())
                                Anda sedang mengedit akun sendiri — peran dan status keaktifan tidak dapat diubah dari sini.
                            @else
                                Tentukan peran pengguna untuk membatasi akses sesuai tugasnya.
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="tutupFormUser" class="text-ink-400 hover:text-ink-600">&times;</button>
                </div>

                <form wire:submit="simpanUser" class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="user-name" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input id="user-name" type="text" wire:model="userForm.name" maxlength="100" required
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        @error('userForm.name') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="user-email" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Email <span class="text-rose-500">*</span></label>
                        <input id="user-email" type="email" wire:model="userForm.email" maxlength="150" required
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        @error('userForm.email') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="user-jabatan" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Jabatan</label>
                        <input id="user-jabatan" type="text" wire:model="userForm.jabatan" maxlength="100" placeholder="mis. Operator Sekolah"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        @error('userForm.jabatan') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="user-telepon" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Nomor Telepon</label>
                        <input id="user-telepon" type="text" wire:model="userForm.nomor_telepon" maxlength="20"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        @error('userForm.nomor_telepon') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="user-alamat" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Alamat</label>
                        <textarea id="user-alamat" wire:model="userForm.alamat" rows="2"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"></textarea>
                        @error('userForm.alamat') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="user-password" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">
                            Kata Sandi {{ $editingUserId ? '(kosongkan bila tidak diubah)' : '' }}
                            @unless ($editingUserId)<span class="text-rose-500">*</span>@endunless
                        </label>
                        <input id="user-password" type="password" wire:model="userForm.password" autocomplete="new-password"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        @error('userForm.password') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="user-password-confirm" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Konfirmasi Kata Sandi</label>
                        <input id="user-password-confirm" type="password" wire:model="userForm.password_confirmation" autocomplete="new-password"
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                    </div>

                    <div class="sm:col-span-2">
                        <span class="mb-2 block text-sm font-medium text-ink-700 dark:text-ink-200">Peran</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($allRoles as $role)
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs text-ink-700 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:has-[:checked]:bg-brand-900/20">
                                    <input type="checkbox" value="{{ $role->name }}" wire:model="userForm.roles"
                                        class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500"
                                        @disabled($editingUserId === auth()->id()) />
                                    <span class="font-medium">{{ $role->name }}</span>
                                    <span class="text-ink-400">({{ $role->permissions_count }} izin)</span>
                                </label>
                            @endforeach
                        </div>
                        @error('userForm.roles') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    @if ($editingUserId !== auth()->id())
                        <div class="sm:col-span-2 flex items-center gap-2">
                            <input id="user-active" type="checkbox" wire:model="userForm.is_active" class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500" />
                            <label for="user-active" class="text-sm text-ink-700 dark:text-ink-200">Akun aktif (dapat login)</label>
                        </div>
                    @endif

                    <div class="sm:col-span-2 flex justify-end gap-2">
                        <button type="button" wire:click="tutupFormUser" class="rounded-siskedo-md border border-ink-200 px-4 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                            {{ $editingUserId ? 'Perbarui Pengguna' : 'Simpan Pengguna' }}
                        </button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        {{-- Daftar pengguna --}}
        <x-ui.card>
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-ink-900 dark:text-white">Daftar Pengguna</h2>
                    <p class="text-xs text-ink-500 dark:text-ink-400">Nonaktifkan akun yang tidak dipakai agar tidak dapat login tanpa menghapus riwayat.</p>
                </div>
                <input type="search" wire:model.live.debounce.300ms="q" placeholder="Cari nama, email, jabatan..."
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900 sm:max-w-xs" />
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-200 text-xs uppercase tracking-wide text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            <th class="py-2 pr-3">Nama &amp; Jabatan</th>
                            <th class="py-2 pr-3">Email</th>
                            <th class="py-2 pr-3">Peran</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 pr-3">Login Terakhir</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr wire:key="user-{{ $user->id }}" class="border-b border-ink-100 last:border-0 dark:border-ink-800">
                                <td class="py-2.5 pr-3">
                                    <div class="font-medium text-ink-800 dark:text-ink-100">
                                        {{ $user->name }}
                                        @if ($user->id === auth()->id())
                                            <span class="ml-1 rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-semibold text-brand-700 dark:bg-brand-900/30 dark:text-brand-300">Anda</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-ink-400">{{ $user->jabatan ?: '-' }}</div>
                                </td>
                                <td class="py-2.5 pr-3 text-xs text-ink-600 dark:text-ink-300">{{ $user->email }}</td>
                                <td class="py-2.5 pr-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($user->roles as $role)
                                            <x-ui.badge :color="$role->name === 'Super Admin' ? 'brand' : 'gray'">{{ $role->name }}</x-ui.badge>
                                        @empty
                                            <span class="text-xs text-ink-400">Tanpa peran</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="py-2.5 pr-3">
                                    <button type="button" wire:click="toggleActiveUser({{ $user->id }})"
                                        @disabled($user->id === auth()->id())
                                        class="rounded px-2 py-1 text-xs disabled:cursor-not-allowed disabled:opacity-50 {{ $user->is_active ? 'border border-emerald-200 text-emerald-600 hover:bg-emerald-50 dark:border-emerald-800 dark:text-emerald-400' : 'border border-ink-200 text-ink-500 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-400' }}">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </td>
                                <td class="py-2.5 pr-3 text-xs text-ink-500 dark:text-ink-400">
                                    {{ $user->last_login_at?->format('d/m/Y H:i') ?? '-' }}
                                </td>
                                <td class="py-2.5 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <button type="button" wire:click="editUser({{ $user->id }})"
                                            class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Edit</button>
                                        <button type="button" wire:click="bukaResetPassword({{ $user->id }})"
                                            class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Reset Sandi</button>
                                        @if ($user->id !== auth()->id())
                                            <button type="button" wire:click="konfirmasiHapusUser({{ $user->id }})"
                                                class="rounded border border-rose-200 px-2 py-1 text-xs text-rose-600 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-900/20">Hapus</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-sm text-ink-500">Belum ada pengguna yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $users->links() }}</div>
        </x-ui.card>
    @else
        {{-- Form peran --}}
        @if ($showRoleForm)
            @php $isSuperAdminRole = $editingRoleId && $roleName === 'Super Admin'; @endphp
            <x-ui.card>
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900 dark:text-white">
                            {{ $editingRoleId ? 'Edit Peran' : 'Tambah Peran' }}
                        </h2>
                        <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Centang izin yang boleh dilakukan oleh pengguna dengan peran ini.</p>
                    </div>
                    <button type="button" wire:click="tutupFormRole" class="text-ink-400 hover:text-ink-600">&times;</button>
                </div>

                <form wire:submit="simpanRole" class="space-y-5">
                    <div class="max-w-md">
                        <label for="role-name" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Nama Peran <span class="text-rose-500">*</span></label>
                        <input id="role-name" type="text" wire:model="roleName" maxlength="80" required @disabled($isSuperAdminRole)
                            class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 disabled:bg-ink-100 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 dark:disabled:bg-ink-800" />
                        @error('roleName') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        @if ($isSuperAdminRole)
                            <p class="mt-1 text-xs text-ink-400">Peran Super Admin selalu memiliki seluruh izin dan tidak dapat diubah.</p>
                        @endif
                    </div>

                    <div class="space-y-4">
                        @foreach ($permissionGroups as $group => $items)
                            <div class="rounded-siskedo-md border border-ink-200 p-4 dark:border-ink-700">
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-ink-400">{{ $group }}</h3>
                                <div class="mt-3 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($items as $perm)
                                        <label class="flex cursor-pointer items-start gap-2 rounded-siskedo-sm p-1.5 text-xs hover:bg-ink-50 dark:hover:bg-ink-800/60">
                                            <input type="checkbox" value="{{ $perm['name'] }}" wire:model="rolePermissions"
                                                class="mt-0.5 h-4 w-4 shrink-0 rounded border-ink-300 text-brand-600 focus:ring-brand-500"
                                                @disabled($isSuperAdminRole) />
                                            <span>
                                                <span class="block font-medium text-ink-800 dark:text-ink-100">{{ $perm['label'] }}</span>
                                                <span class="block text-[11px] text-ink-400">{{ $perm['description'] }} · <code>{{ $perm['name'] }}</code></span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @error('rolePermissions') <span class="block text-xs text-rose-600">{{ $message }}</span> @enderror

                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="tutupFormRole" class="rounded-siskedo-md border border-ink-200 px-4 py-2 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                            {{ $editingRoleId ? 'Perbarui Peran' : 'Simpan Peran' }}
                        </button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        {{-- Daftar peran --}}
        <x-ui.card>
            <div class="mb-4">
                <h2 class="text-base font-semibold text-ink-900 dark:text-white">Daftar Peran</h2>
                <p class="text-xs text-ink-500 dark:text-ink-400">Perubahan izin berlaku langsung bagi seluruh pengguna dengan peran tersebut.</p>
            </div>

            <div class="grid gap-3 md:grid-cols-2">
                @forelse ($roles as $role)
                    <div wire:key="role-{{ $role->id }}" class="rounded-siskedo-lg border border-ink-200 bg-white p-4 dark:border-ink-700 dark:bg-ink-900">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-semibold text-ink-900 dark:text-white">{{ $role->name }}</h3>
                                <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                                    {{ $role->users_count }} pengguna · {{ $role->name === 'Super Admin' ? 'semua izin' : $role->permissions_count.' izin' }}
                                </p>
                            </div>
                            <div class="flex shrink-0 gap-2">
                                <button type="button" wire:click="editRole({{ $role->id }})"
                                    class="rounded border border-ink-200 px-2 py-1 text-xs text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Edit</button>
                                @if ($role->name !== 'Super Admin')
                                    <button type="button" wire:click="konfirmasiHapusRole({{ $role->id }})"
                                        class="rounded border border-rose-200 px-2 py-1 text-xs text-rose-600 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-900/20">Hapus</button>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-sm text-ink-500">Belum ada peran.</div>
                @endforelse
            </div>
        </x-ui.card>
    @endif

    {{-- Modal reset kata sandi --}}
    <flux:modal name="reset-password" class="max-w-md">
        <form wire:submit="simpanResetPassword" class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Reset Kata Sandi</flux:heading>
                <flux:description>Atur kata sandi baru untuk pengguna. Tindakan ini tercatat di jejak audit.</flux:description>
            </div>
            <div>
                <label for="reset-password" class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Kata Sandi Baru <span class="text-rose-500">*</span></label>
                <input id="reset-password" type="password" wire:model="resetPassword" autocomplete="new-password"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
                @error('resetPassword') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="reset-password-confirm" class="mb-1 block text-xs font-medium text-ink-600 dark:text-ink-300">Konfirmasi Kata Sandi Baru <span class="text-rose-500">*</span></label>
                <input id="reset-password-confirm" type="password" wire:model="resetPasswordConfirmation" autocomplete="new-password"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm dark:border-ink-700 dark:bg-ink-900" />
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupResetPassword"
                    class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                <button type="submit" wire:loading.attr="disabled"
                    class="rounded-siskedo-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50">Simpan Kata Sandi</button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal hapus pengguna --}}
    <flux:modal name="hapus-pengguna" class="max-w-sm">
        <div class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Hapus Pengguna?</flux:heading>
                <flux:description>Akun akan dihapus permanen. Riwayat audit tetap tersimpan. Pertimbangkan menonaktifkan akun bila hanya ingin mencabut akses login.</flux:description>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupHapusUser"
                    class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                <button type="button" wire:click="hapusUser"
                    class="rounded-siskedo-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">Ya, Hapus</button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal hapus peran --}}
    <flux:modal name="hapus-peran" class="max-w-sm">
        <div class="space-y-4 p-2">
            <div>
                <flux:heading size="lg">Hapus Peran?</flux:heading>
                <flux:description>Peran hanya dapat dihapus bila tidak dipakai pengguna lain.</flux:description>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="tutupHapusRole"
                    class="rounded-siskedo-md border border-ink-200 px-3 py-2 text-xs font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">Batal</button>
                <button type="button" wire:click="hapusRole"
                    class="rounded-siskedo-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">Ya, Hapus</button>
            </div>
        </div>
    </flux:modal>
</div>
