<div class="space-y-6">
    <x-ui.page-header title="Akun Saya" description="Atur profil, keamanan, dan informasi akses akun Anda">
        <x-ui.badge color="brand" dot>My Account</x-ui.badge>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Ringkasan Profil --}}
        <div class="lg:col-span-1 space-y-6">
            <x-ui.card>
                <div class="p-6 text-center">
                    {{-- Avatar --}}
                    <div class="mx-auto mb-4 flex h-24 w-24 items-center justify-center overflow-hidden rounded-full border-4 border-white shadow-siskedo-soft dark:border-ink-800">
                        @if ($user->avatar_url)
                            <img src="{{ $user->avatar_url }}" alt="Foto profil {{ $user->name }}"
                                class="h-full w-full object-cover" />
                        @else
                            <span class="flex h-full w-full items-center justify-center rounded-full bg-brand-100 text-2xl font-bold text-brand-700 dark:bg-brand-900/40 dark:text-brand-300">
                                {{ strtoupper(mb_substr((string) $user->name, 0, 2)) }}
                            </span>
                        @endif
                    </div>

                    <h2 class="text-lg font-semibold text-ink-900 dark:text-white">{{ $user->name }}</h2>
                    <p class="mt-0.5 text-sm text-ink-500 dark:text-ink-400">{{ $user->email }}</p>

                    @if ($roleNames->isNotEmpty())
                        <div class="mt-3 flex flex-wrap items-center justify-center gap-1.5">
                            @foreach ($roleNames as $role)
                                <x-ui.badge color="green" dot>{{ $role }}</x-ui.badge>
                            @endforeach
                        </div>
                    @endif

                    <dl class="mt-5 space-y-2 text-left text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-500 dark:text-ink-400">Terdaftar</dt>
                            <dd class="font-medium text-ink-800 dark:text-ink-200">
                                {{ $user->created_at ? $user->created_at->translatedFormat('d M Y') : '-' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-500 dark:text-ink-400">Login Terakhir</dt>
                            <dd class="font-medium text-ink-800 dark:text-ink-200">
                                {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y, H:i') : 'Belum pernah' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="p-6">
                    <h2 class="text-base font-semibold text-ink-900 dark:text-white mb-3">Hak Akses</h2>
                    <p class="text-xs text-ink-500 dark:text-ink-400 mb-3">Anda memiliki izin berikut:</p>
                    @if ($permissions->isEmpty())
                        <x-ui.empty-state title="Tidak ada izin" description="Belum ada izin akses yang di-assign." />
                    @else
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($permissions as $permission)
                                <x-ui.badge color="blue">{{ $permission }}</x-ui.badge>
                            @endforeach
                        </div>
                    @endif
                    <p class="mt-4 text-xs text-ink-400 dark:text-ink-500">Hak akses lainnya hanya dapat dikelola oleh Super Admin melalui proses update.</p>
                </div>
            </x-ui.card>
        </div>

        {{-- Form Akun --}}
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card>
                <div class="p-6">
                    <h2 class="text-base font-semibold text-ink-900 dark:text-white mb-1">Informasi Pribadi</h2>
                    <p class="text-sm text-ink-500 dark:text-ink-400 mb-5">Perbarui nama, kontak, dan data diri Anda.</p>

                    <form wire:submit="updateProfile" class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Nama Lengkap</label>
                            <input id="name" type="text" wire:model="name" required
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        </div>
                        <div>
                            <label for="email" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Alamat Email</label>
                            <input id="email" type="email" wire:model="email" required
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        </div>
                        <div>
                            <label for="nomor_telepon" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Nomor Telepon</label>
                            <input id="nomor_telepon" type="tel" wire:model="nomor_telepon" placeholder="08xx xxxx xxxx"
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        </div>
                        <div>
                            <label for="jabatan" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Jabatan</label>
                            <input id="jabatan" type="text" wire:model="jabatan" placeholder="Contoh: Guru Matematika"
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="alamat" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Alamat</label>
                            <textarea id="alamat" wire:model="alamat" rows="3" maxlength="500"
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"></textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <button type="submit"
                                class="w-full rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-ink-900">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="p-6">
                    <h2 class="text-base font-semibold text-ink-900 dark:text-white mb-1">Keamanan Akun</h2>
                    <p class="text-sm text-ink-500 dark:text-ink-400 mb-5">Ganti kata sandi Anda secara berkala.</p>

                    <form wire:submit="updatePassword" class="space-y-4 max-w-md">
                        <div>
                            <label for="currentPassword" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Kata Sandi Saat Ini</label>
                            <input id="currentPassword" type="password" wire:model="currentPassword" required
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"
                                placeholder="Masukkan kata sandi lama" autocomplete="current-password" />
                        </div>
                        <div>
                            <label for="newPassword" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Kata Sandi Baru</label>
                            <input id="newPassword" type="password" wire:model="newPassword" required
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"
                                placeholder="Minimal 8 karakter" autocomplete="new-password" />
                        </div>
                        <div>
                            <label for="confirmPassword" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Konfirmasi Kata Sandi</label>
                            <input id="confirmPassword" type="password" wire:model="confirmPassword" required
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"
                                placeholder="Ulangi kata sandi baru" autocomplete="new-password" />
                        </div>
                        <button type="submit"
                            class="rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-ink-900">
                            Ubah Kata Sandi
                        </button>
                    </form>
                </div>
            </x-ui.card>

            {{-- Avatar & Foto Profil --}}
            <x-ui.card>
                <div class="p-6">
                    <h2 class="text-base font-semibold text-ink-900 dark:text-white mb-1">Foto Profil</h2>
                    <p class="text-sm text-ink-500 dark:text-ink-400 mb-5">Gunakan foto perseorangan (JPG/PNG, maks. 2 MB).</p>

                    <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                        <div class="relative">
                            @if ($user->avatar_url)
                                <img src="{{ $user->avatar_url }}" alt="Foto profil"
                                    class="h-32 w-32 rounded-full object-cover border-4 border-white shadow-siskedo-soft dark:border-ink-800" />
                            @else
                                <div class="flex h-32 w-32 items-center justify-center rounded-full border-4 border-white bg-brand-100 text-3xl font-bold text-brand-700 shadow-siskedo-soft dark:border-ink-800 dark:bg-brand-900/40 dark:text-brand-300">
                                    {{ strtoupper(substr((string) $user->name, 0, 2)) }}
                                </div>
                            @endif
                        </div>

                        <div class="flex w-full flex-col gap-3 sm:w-auto">
                            <form wire:submit="updateAvatar" class="flex flex-col gap-3">
                                <div>
                                    <label for="avatar" class="sr-only">Foto Profil</label>
                                    <input id="avatar" type="file" wire:model="avatar" accept="image/jpeg,image/png,image/webp"
                                        class="block w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 file:mr-3 file:rounded-siskedo-sm file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100" />
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button type="submit"
                                        class="rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-ink-900">
                                        Upload Foto
                                    </button>
                                    @if ($user->avatar_path)
                                        <button type="button" wire:click="removeAvatar"
                                            class="rounded-siskedo-md border border-ink-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink-700 transition-colors hover:bg-ink-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800">
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </x-ui.card>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-siskedo-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700 dark:border-rose-900 dark:bg-rose-950/20">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('status'))
        <div class="rounded-siskedo-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/20">
            {{ session('status') }}
        </div>
    @endif
</div>
