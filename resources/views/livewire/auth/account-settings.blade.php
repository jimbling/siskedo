<div class="space-y-6">
    <x-ui.page-header title="Akun Saya" description="Atur profil, keamanan, dan informasi akses akun Anda" />

    {{-- Ringkasan Identitas --}}
    <x-ui.card>
        <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full border-4 border-white shadow-siskedo-soft dark:border-ink-800">
                    @if ($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="Foto profil {{ $user->name }}" class="h-full w-full object-cover" />
                    @else
                        <span class="flex h-full w-full items-center justify-center rounded-full bg-brand-100 text-2xl font-bold text-brand-700 dark:bg-brand-900/40 dark:text-brand-300">
                            {{ strtoupper(mb_substr((string) $user->name, 0, 2)) }}
                        </span>
                    @endif
                </div>

                <div class="min-w-0">
                    <h2 class="truncate text-lg font-semibold text-ink-900 dark:text-white">{{ $user->name }}</h2>
                    <p class="truncate text-sm text-ink-500 dark:text-ink-400">{{ $user->email }}</p>
                    @if ($roleNames->isNotEmpty())
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            @foreach ($roleNames as $role)
                                <x-ui.badge color="green" dot>{{ $role }}</x-ui.badge>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <dl class="grid shrink-0 grid-cols-2 gap-x-6 gap-y-1 text-sm md:text-right">
                <div>
                    <dt class="text-xs text-ink-500 dark:text-ink-400">Terdaftar</dt>
                    <dd class="font-medium text-ink-800 dark:text-ink-200">
                        {{ $user->created_at ? $user->created_at->translatedFormat('d M Y') : '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-500 dark:text-ink-400">Login Terakhir</dt>
                    <dd class="font-medium text-ink-800 dark:text-ink-200">
                        {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y, H:i') : 'Belum pernah' }}
                    </dd>
                </div>
            </dl>
        </div>
    </x-ui.card>

    <div class="grid items-start gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
        {{-- Navigasi Bagian --}}
        <aside class="lg:sticky lg:top-6">
            <x-ui.card>
                <p class="text-[11px] font-semibold tracking-wide text-ink-400 uppercase dark:text-ink-500">Navigasi</p>
                <nav aria-label="Navigasi pengaturan akun" class="mt-3 flex flex-wrap gap-1 lg:flex-col">
                    <a href="#informasi-pribadi"
                        class="rounded-siskedo-md px-3 py-2 text-sm font-medium text-ink-600 transition-colors hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-brand-300">
                        Informasi Pribadi
                    </a>
                    <a href="#keamanan"
                        class="rounded-siskedo-md px-3 py-2 text-sm font-medium text-ink-600 transition-colors hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-brand-300">
                        Keamanan Akun
                    </a>
                    <a href="#foto-profil"
                        class="rounded-siskedo-md px-3 py-2 text-sm font-medium text-ink-600 transition-colors hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-brand-300">
                        Foto Profil
                    </a>
                    <a href="#dua-faktor"
                        class="rounded-siskedo-md px-3 py-2 text-sm font-medium text-ink-600 transition-colors hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-brand-300">
                        Autentikasi 2FA
                    </a>
                    <a href="#hak-akses"
                        class="rounded-siskedo-md px-3 py-2 text-sm font-medium text-ink-600 transition-colors hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:text-ink-300 dark:hover:bg-ink-800 dark:hover:text-brand-300">
                        Hak Akses
                    </a>
                </nav>
            </x-ui.card>
        </aside>

        <div class="min-w-0 space-y-6">
            {{-- Informasi Pribadi --}}
            <section id="informasi-pribadi" class="scroll-mt-6">
                <x-ui.card>
                    <h2 class="text-base font-semibold text-ink-900 dark:text-white">Informasi Pribadi</h2>
                    <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Perbarui nama, kontak, dan data diri Anda.</p>

                    <form wire:submit="saveProfile" class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Nama Lengkap</label>
                            <input id="name" type="text" wire:model="name" required
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 @error('name') border-rose-400 dark:border-rose-500 @enderror" />
                            @error('name') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Alamat Email</label>
                            <input id="email" type="email" wire:model="email" required
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 @error('email') border-rose-400 dark:border-rose-500 @enderror" />
                            @error('email') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="nomor_telepon" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Nomor Telepon</label>
                            <input id="nomor_telepon" type="tel" wire:model="nomor_telepon" placeholder="08xx xxxx xxxx"
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 @error('nomor_telepon') border-rose-400 dark:border-rose-500 @enderror" />
                            @error('nomor_telepon') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="jabatan" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Jabatan</label>
                            <input id="jabatan" type="text" wire:model="jabatan" placeholder="Contoh: Guru Matematika"
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 @error('jabatan') border-rose-400 dark:border-rose-500 @enderror" />
                            @error('jabatan') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="alamat" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Alamat</label>
                            <textarea id="alamat" wire:model="alamat" rows="3" maxlength="500"
                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 @error('alamat') border-rose-400 dark:border-rose-500 @enderror"></textarea>
                            @error('alamat') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveProfile"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus-visible:ring-offset-ink-900 sm:w-auto">
                                <svg wire:loading wire:target="saveProfile" class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                                <span wire:loading.remove wire:target="saveProfile">Simpan Perubahan</span>
                                <span wire:loading wire:target="saveProfile">Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </x-ui.card>
            </section>

            {{-- Keamanan Akun & Foto Profil --}}
            <div class="grid items-stretch gap-6 md:grid-cols-2">
                <section id="keamanan" class="scroll-mt-6">
                    <x-ui.card class="h-full">
                        <h2 class="text-base font-semibold text-ink-900 dark:text-white">Keamanan Akun</h2>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Ganti kata sandi Anda secara berkala.</p>

                        <form wire:submit="updatePassword" class="mt-5 space-y-4">
                            <div>
                                <label for="currentPassword" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Kata Sandi Saat Ini</label>
                                <input id="currentPassword" type="password" wire:model="currentPassword" required
                                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 @error('currentPassword') border-rose-400 dark:border-rose-500 @enderror"
                                    placeholder="Masukkan kata sandi lama" autocomplete="current-password" />
                                @error('currentPassword')
                                    <p class="mt-1 flex items-start gap-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="newPassword" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Kata Sandi Baru</label>
                                <input id="newPassword" type="password" wire:model="newPassword" required
                                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 @error('newPassword') border-rose-400 dark:border-rose-500 @enderror"
                                    placeholder="Minimal 8 karakter" autocomplete="new-password" />
                                @error('newPassword')
                                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="confirmPassword" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Konfirmasi Kata Sandi</label>
                                <input id="confirmPassword" type="password" wire:model="confirmPassword" required
                                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 @error('confirmPassword') border-rose-400 dark:border-rose-500 @enderror"
                                    placeholder="Ulangi kata sandi baru" autocomplete="new-password" />
                                @error('confirmPassword')
                                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" wire:loading.attr="disabled" wire:target="updatePassword"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus-visible:ring-offset-ink-900 sm:w-auto">
                                <svg wire:loading wire:target="updatePassword" class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                                <span wire:loading.remove wire:target="updatePassword">Ubah Kata Sandi</span>
                                <span wire:loading wire:target="updatePassword">Menyimpan...</span>
                            </button>
                        </form>
                    </x-ui.card>
                </section>

                {{-- Foto Profil --}}
                <section id="foto-profil" class="scroll-mt-6">
                    <x-ui.card class="h-full">
                        <h2 class="text-base font-semibold text-ink-900 dark:text-white">Foto Profil</h2>
                        <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Gunakan foto perseorangan (JPG/PNG, maks. 2 MB).</p>

                        <div class="mt-5 flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                            <div class="shrink-0">
                                @if ($user->avatar_url)
                                    <img src="{{ $user->avatar_url }}" alt="Foto profil"
                                        class="h-28 w-28 rounded-full object-cover border-4 border-white shadow-siskedo-soft dark:border-ink-800" />
                                @else
                                    <div class="flex h-28 w-28 items-center justify-center rounded-full border-4 border-white bg-brand-100 text-3xl font-bold text-brand-700 shadow-siskedo-soft dark:border-ink-800 dark:bg-brand-900/40 dark:text-brand-300">
                                        {{ strtoupper(substr((string) $user->name, 0, 2)) }}
                                    </div>
                                @endif
                            </div>

                            <form wire:submit="updateAvatar" class="flex w-full min-w-0 flex-1 flex-col gap-3">
                                <div>
                                    <label for="avatar" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Pilih Berkas</label>
                                    <input id="avatar" type="file" wire:model="avatar" accept="image/jpeg,image/png,image/webp"
                                        class="block w-full min-w-0 rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 file:mr-3 file:rounded-siskedo-sm file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 @error('avatar') border-rose-400 dark:border-rose-500 @enderror" />
                                    @error('avatar')
                                        <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button type="submit" wire:loading.attr="disabled" wire:target="updateAvatar,avatar"
                                        class="inline-flex items-center justify-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus-visible:ring-offset-ink-900">
                                        <svg wire:loading wire:target="updateAvatar,avatar" class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                                        <span wire:loading.remove wire:target="updateAvatar,avatar">Upload Foto</span>
                                        <span wire:loading wire:target="updateAvatar,avatar">Mengunggah...</span>
                                    </button>
                                    @if ($user->avatar_path)
                                        <button type="button" wire:click="removeAvatar" wire:loading.attr="disabled" wire:target="removeAvatar"
                                            class="rounded-siskedo-md border border-ink-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink-700 transition-colors hover:bg-ink-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 disabled:cursor-not-allowed disabled:opacity-60 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-300 dark:hover:bg-ink-800">
                                            <span wire:loading.remove wire:target="removeAvatar">Hapus</span>
                                            <span wire:loading wire:target="removeAvatar">Menghapus...</span>
                                        </button>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </x-ui.card>
                </section>
            </div>

            {{-- Autentikasi Dua Faktor (2FA) --}}
            <section id="dua-faktor" class="scroll-mt-6">
                <x-ui.card>
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-semibold text-ink-900 dark:text-white">Autentikasi Dua Faktor (2FA)</h2>
                                @if ($twoFactorEnabled)
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">Aktif</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-ink-100 px-2.5 py-0.5 text-xs font-semibold text-ink-600 dark:bg-ink-800 dark:text-ink-300">Belum aktif</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">
                                Tambahkan lapisan keamanan dengan kode 6 digit dari aplikasi <span class="font-medium text-ink-700 dark:text-ink-200">Google Authenticator</span> (atau aplikasi TOTP lain) saat login.
                            </p>
                        </div>
                    </div>

                    @if (! $twoFactorFeatureAvailable)
                        <div class="mt-4 rounded-siskedo-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200">
                            Fitur 2FA sedang dinonaktifkan oleh administrator. Hubungi administrator jika Anda memerlukan fitur ini.
                        </div>
                    @endif

                    <div class="mt-5">
                        @if ($twoFactorEnabled)
                            <div class="rounded-siskedo-lg border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900/40 dark:bg-emerald-950/20">
                                <div class="flex items-start gap-3">
                                    <div class="mt-0.5 flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-200">2FA aktif untuk akun ini</p>
                                        <p class="mt-0.5 text-xs text-emerald-700 dark:text-emerald-300/90">Setiap login akan diminta kode 6 digit dari Google Authenticator. Simpan akses ke aplikasi authenticator Anda.</p>
                                    </div>
                                </div>
                            </div>

                            @if ($showRecoveryCodes && count($twoFactorRecoveryCodesPlain) > 0)
                                <div class="mt-4 rounded-siskedo-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-900/60 dark:bg-amber-950/30">
                                    <div class="flex items-start gap-3">
                                        <div class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-semibold text-amber-900 dark:text-amber-100">Simpan Recovery Code Cadangan Anda!</p>
                                            <p class="mt-1 text-xs text-amber-800 dark:text-amber-200">
                                                Jika Anda kehilangan HP atau aplikasi Google Authenticator, kode-kode ini adalah <strong>satu-satunya cara</strong> untuk masuk ke akun Anda. Setiap kode hanya bisa digunakan <strong>satu kali</strong>. Kode ini hanya ditampilkan saat ini.
                                            </p>

                                            <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4 font-mono text-xs font-semibold text-ink-900 dark:text-ink-100 select-all">
                                                @foreach ($twoFactorRecoveryCodesPlain as $code)
                                                    <div class="rounded-siskedo-md border border-amber-200 bg-white px-2.5 py-1.5 text-center dark:border-amber-900/60 dark:bg-ink-900">
                                                        {{ $code }}
                                                    </div>
                                                @endforeach
                                            </div>

                                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                                <button type="button" wire:click="downloadRecoveryCodes"
                                                    class="inline-flex items-center gap-1.5 rounded-siskedo-md border border-ink-200 bg-white px-3 py-1.5 text-xs font-semibold text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.5V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                    </svg>
                                                    Unduh Kode (.txt)
                                                </button>
                                                <button type="button" wire:click="dismissRecoveryCodes"
                                                    class="rounded-siskedo-md bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">
                                                    Saya Sudah Menyimpan Kode
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-ink-200 pt-4 dark:border-ink-800">
                                <div class="text-xs text-ink-500 dark:text-ink-400">
                                    <span>Sisa Recovery Code: <strong>{{ $remainingRecoveryCodes }}</strong> kode aktif.</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" wire:click="regenerateRecoveryCodes" wire:loading.attr="disabled" wire:target="regenerateRecoveryCodes"
                                        class="rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-xs font-semibold text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                                        <span wire:loading.remove wire:target="regenerateRecoveryCodes">Buat Ulang Recovery Code</span>
                                        <span wire:loading wire:target="regenerateRecoveryCodes">Membuat...</span>
                                    </button>

                                    <flux:modal.trigger name="disable-2fa">
                                        <button type="button"
                                            class="rounded-siskedo-md border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-300 dark:border-rose-900/60 dark:bg-ink-900 dark:text-rose-300 dark:hover:bg-rose-950/30">
                                            Nonaktifkan 2FA
                                        </button>
                                    </flux:modal.trigger>
                                </div>
                            </div>
                        @elseif ($showTwoFactorSetup)
                            <div class="space-y-5 rounded-siskedo-lg border border-brand-200 bg-brand-50/40 p-4 dark:border-brand-900/40 dark:bg-brand-950/20">
                                <div>
                                    <p class="text-sm font-semibold text-ink-900 dark:text-white">Langkah 1 - Scan QR Code</p>
                                    <p class="mt-1 text-xs text-ink-600 dark:text-ink-300">Buka aplikasi <span class="font-medium">Google Authenticator</span> di HP, lalu scan QR code di bawah ini. Jika tidak bisa scan, masukkan kode rahasia secara manual.</p>
                                </div>

                                <div class="flex flex-col items-start gap-5 sm:flex-row sm:items-center">
                                    <div class="rounded-siskedo-md border border-ink-200 bg-white p-3 dark:border-ink-700 dark:bg-white">
                                        @if ($twoFactorQrCodeSvg)
                                            <img src="{{ $twoFactorQrCodeSvg }}" alt="QR Code 2FA" class="h-44 w-44" />
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-medium text-ink-500 dark:text-ink-400">Kode rahasia (manual entry)</p>
                                        <div class="mt-1 select-all break-all rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 font-mono text-sm text-ink-800 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100">
                                            {{ $twoFactorSecret }}
                                        </div>
                                        <p class="mt-2 text-xs text-ink-500 dark:text-ink-400">Simpan kode ini di tempat aman. Jangan bagikan ke siapa pun.</p>
                                    </div>
                                </div>

                                <div class="border-t border-brand-200/70 pt-4 dark:border-brand-900/40">
                                    <p class="text-sm font-semibold text-ink-900 dark:text-white">Langkah 2 - Konfirmasi kode</p>
                                    <p class="mt-1 text-xs text-ink-600 dark:text-ink-300">Masukkan 6 digit kode yang muncul di Google Authenticator untuk mengaktifkan 2FA.</p>

                                    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                                        <div class="w-full sm:max-w-xs">
                                            <label for="twoFactorConfirmCode" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Kode 6 digit</label>
                                            <input id="twoFactorConfirmCode" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6"
                                                wire:model="twoFactorConfirmCode" autocomplete="one-time-code"
                                                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-center text-lg font-semibold tracking-[0.35em] text-ink-800 placeholder:text-ink-300 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 dark:placeholder:text-ink-600"
                                                placeholder="000000" />
                                            @error('twoFactorConfirmCode')
                                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div class="flex gap-2">
                                            <button type="button" wire:click="confirmTwoFactor" wire:loading.attr="disabled" wire:target="confirmTwoFactor"
                                                class="rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 disabled:opacity-70">
                                                <span wire:loading.remove wire:target="confirmTwoFactor">Aktifkan 2FA</span>
                                                <span wire:loading wire:target="confirmTwoFactor">Memverifikasi...</span>
                                            </button>
                                            <button type="button" wire:click="cancelTwoFactorSetup"
                                                class="rounded-siskedo-md border border-ink-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                                                Batal
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button" wire:click="beginTwoFactorSetup" wire:loading.attr="disabled" wire:target="beginTwoFactorSetup"
                                    @if(! $twoFactorFeatureAvailable) disabled @endif
                                    class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 disabled:cursor-not-allowed disabled:opacity-60">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7.5a4.5 4.5 0 1 0-9 0v3m-.75 0h10.5a1.5 1.5 0 0 1 1.5 1.5v7.5a1.5 1.5 0 0 1-1.5 1.5H6.75a1.5 1.5 0 0 1-1.5-1.5V12a1.5 1.5 0 0 1 1.5-1.5Z" />
                                    </svg>
                                    <span wire:loading.remove wire:target="beginTwoFactorSetup">Aktifkan 2FA (Google Authenticator)</span>
                                    <span wire:loading wire:target="beginTwoFactorSetup">Menyiapkan...</span>
                                </button>
                                <p class="text-xs text-ink-500 dark:text-ink-400">Opsional. Disarankan untuk akun admin/operator.</p>
                            </div>
                        @endif
                    </div>

                    @can('settings.manage')
                        <div class="mt-6 border-t border-ink-200 pt-5 dark:border-ink-800">
                            <p class="text-sm font-semibold text-ink-900 dark:text-white">Pengaturan Admin (Global)</p>
                            <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Atur ketersediaan fitur 2FA untuk seluruh pengguna. Saat dinonaktifkan, tidak ada pengguna yang diminta kode 2FA saat login (meskipun sudah pernah mengaktifkannya).</p>

                            <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <label class="inline-flex items-center gap-3 text-sm text-ink-700 dark:text-ink-200">
                                    <input type="checkbox" wire:model="globalTwoFactorEnabled"
                                        class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-300 dark:border-ink-600 dark:bg-ink-900" />
                                    <span>Izinkan fitur 2FA (opsional per pengguna)</span>
                                </label>
                                <button type="button" wire:click="saveGlobalTwoFactorSetting" wire:loading.attr="disabled" wire:target="saveGlobalTwoFactorSetting"
                                    class="inline-flex items-center rounded-siskedo-md border border-ink-200 bg-white px-3 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200 dark:hover:bg-ink-800">
                                    <span wire:loading.remove wire:target="saveGlobalTwoFactorSetting">Simpan Pengaturan 2FA</span>
                                    <span wire:loading wire:target="saveGlobalTwoFactorSetting">Menyimpan...</span>
                                </button>
                            </div>
                        </div>
                    @endcan
                </x-ui.card>
            </section>

            {{-- Hak Akses --}}
            <section id="hak-akses" class="scroll-mt-6">
                <x-ui.card>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-ink-900 dark:text-white">Hak Akses</h2>
                            <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">Kemampuan akun ini, dikelompokkan per bidang.</p>
                        </div>
                        <x-ui.badge color="blue">{{ $permissions->count() }} izin aktif</x-ui.badge>
                    </div>

                    @if ($permissions->isEmpty())
                        <p class="mt-4 rounded-siskedo-md border border-dashed border-ink-200 px-3 py-4 text-center text-xs text-ink-500 dark:border-ink-700 dark:text-ink-400">
                            Belum ada izin akses yang diberikan ke akun ini.
                        </p>
                    @else
                        <div class="mt-5 grid gap-x-8 gap-y-6 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($groupedPermissions as $group => $items)
                                <div>
                                    <h3 class="flex items-center gap-2 text-[11px] font-semibold tracking-wide text-ink-400 uppercase dark:text-ink-500">
                                        {{ $group }}
                                        <span class="rounded-full bg-ink-100 px-1.5 py-0.5 text-[10px] font-medium text-ink-500 dark:bg-ink-800 dark:text-ink-400">{{ count($items) }}</span>
                                    </h3>
                                    <ul class="mt-2 divide-y divide-ink-100 dark:divide-ink-800">
                                        @foreach ($items as $item)
                                            <li class="py-1.5 first:pt-0 last:pb-0">
                                                <div class="flex items-baseline justify-between gap-2">
                                                    <span class="text-sm font-medium text-ink-800 dark:text-ink-100">{{ $item['label'] }}</span>
                                                    <span class="shrink-0 font-mono text-[10px] text-ink-400 dark:text-ink-500" title="{{ $item['name'] }}">{{ $item['name'] }}</span>
                                                </div>
                                                <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">{{ $item['description'] }}</p>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <p class="mt-5 border-t border-ink-100 pt-3 text-xs text-ink-400 dark:border-ink-800 dark:text-ink-500">
                        Perubahan hak akses dilakukan oleh Super Admin.
                    </p>
                </x-ui.card>
            </section>
        </div>
    </div>

    <flux:modal name="disable-2fa" class="max-w-md">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">Nonaktifkan 2FA?</flux:heading>
                <flux:text class="mt-1">Akun ini tidak akan lagi diminta kode Google Authenticator saat login. Masukkan kata sandi Anda untuk konfirmasi.</flux:text>
            </div>
            <div>
                <label for="passwordForDisable2fa" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Kata sandi</label>
                <input id="passwordForDisable2fa" type="password" wire:model="passwordForDisable2fa"
                    class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"
                    placeholder="Masukkan kata sandi" autocomplete="current-password" />
                @error('passwordForDisable2fa')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <button type="button" class="rounded-siskedo-md border border-ink-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink-700 hover:bg-ink-50 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200">Batal</button>
                </flux:modal.close>
                <button type="button" wire:click="disableTwoFactor" wire:loading.attr="disabled" wire:target="disableTwoFactor"
                    class="rounded-siskedo-md bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-70">
                    <span wire:loading.remove wire:target="disableTwoFactor">Ya, Nonaktifkan</span>
                    <span wire:loading wire:target="disableTwoFactor">Memproses...</span>
                </button>
            </div>
        </div>
    </flux:modal>
</div>
