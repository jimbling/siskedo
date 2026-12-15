<div
    class="siskedo-card mx-auto w-full max-w-md p-8"
    @if ($isLocked) wire:poll.1s="tick" @endif
>
    <div class="siskedo-accent-bar -mx-8 -mt-8 mb-8 h-1 rounded-t-[var(--radius-siskedo-lg)]" aria-hidden="true"></div>

    <div class="flex items-center gap-3">
        <div class="flex h-10 w-10 items-center justify-center rounded-siskedo-lg bg-brand-50 text-brand-700 dark:bg-brand-900/30 dark:text-brand-300">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
        </div>
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-ink-900 dark:text-white">Selamat Datang</h2>
            <p class="text-sm text-ink-500 dark:text-ink-400">Masuk untuk mengelola SISKEDO.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="mt-6">
            <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
        </div>
    @endif

    {{-- Peringatan lockout: satu-satunya sumber info saat terkunci --}}
    @if ($isLocked)
        <div class="mt-6 rounded-siskedo-lg border border-rose-200 bg-rose-50 p-4 text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300"
             role="alert" aria-live="assertive">
            <div class="flex items-start gap-2.5">
                <svg class="mt-0.5 h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <div class="space-y-1">
                    <p class="text-sm font-semibold">Akun terkunci sementara</p>
                    <p class="text-xs">
                        Terlalu banyak percobaan login gagal (maksimal {{ $maxAttempts }} kali).
                        Coba lagi dalam <span class="font-medium tabular-nums">{{ $lockoutText ?? 'sebentar' }}</span>.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- Error login (email/password) - hanya saat tidak terkunci --}}
    @if ($errors->any() && ! $isLocked)
        <div class="mt-6">
            <x-ui.alert type="error">
                <div class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            </x-ui.alert>
        </div>
    @endif

    @if ($showTwoFactor)
        <div class="mt-6 space-y-4">
            <div class="rounded-siskedo-lg border border-brand-200 bg-brand-50 p-4 text-brand-800 dark:border-brand-900/50 dark:bg-brand-950/40 dark:text-brand-200">
                <div class="flex items-start gap-2.5">
                    <svg class="mt-0.5 h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4" />
                    </svg>
                    <div>
                        <p class="text-sm font-semibold">Verifikasi Dua Faktor</p>
                        <p class="text-xs">Masukkan 6 digit kode dari Google Authenticator, atau salah satu <span class="font-semibold">recovery code</span> jika Anda kehilangan akses authenticator.</p>
                    </div>
                </div>
            </div>

            <form wire:submit="verifyTwoFactor" class="space-y-4">
                <div>
                    <label for="twoFactorCode" class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Kode Autentikasi / Recovery Code</label>
                    <input id="twoFactorCode" type="text" inputmode="text" maxlength="20"
                           wire:model="twoFactorCode" autocomplete="one-time-code" required autofocus
                           class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-3 text-center text-xl font-semibold tracking-[0.25em] text-ink-800 placeholder:text-ink-300 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 dark:placeholder:text-ink-600"
                           placeholder="000000 / KODE-RECOVERY" />
                    @error('twoFactorCode')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        wire:loading.attr="disabled" wire:target="verifyTwoFactor"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-80 dark:focus-visible:ring-offset-ink-900">
                    <span wire:loading.remove wire:target="verifyTwoFactor">Verifikasi &amp; Masuk</span>
                    <span wire:loading.flex wire:target="verifyTwoFactor" class="items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path>
                        </svg>
                        <span>Memverifikasi...</span>
                    </span>
                </button>

                <button type="button" wire:click="cancelTwoFactor"
                        class="w-full rounded-siskedo-md border border-ink-200 px-4 py-2.5 text-sm font-medium text-ink-600 hover:bg-ink-50 dark:border-ink-700 dark:text-ink-300 dark:hover:bg-ink-800">
                    Kembali ke halaman login
                </button>
            </form>
        </div>
    @else
    <form wire:submit="login" class="mt-6 space-y-4">
        <div>
            <label class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200" for="email">Email</label>
            <input id="email" type="email" name="email" wire:model="email" autocomplete="email" required
                @if ($isLocked) disabled @endif
                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 disabled:cursor-not-allowed disabled:bg-ink-50 disabled:opacity-70 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 dark:disabled:bg-ink-800"
                placeholder="nama@sekolah.id" wire:loading.attr="disabled" wire:target="login" />
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200" for="password">Kata Sandi</label>
            <input id="password" type="password" name="password" wire:model="password" autocomplete="current-password" required
                @if ($isLocked) disabled @endif
                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 disabled:cursor-not-allowed disabled:bg-ink-50 disabled:opacity-70 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100 dark:disabled:bg-ink-800"
                placeholder="••••••••" wire:loading.attr="disabled" wire:target="login" />
        </div>

        <div class="flex items-center justify-between gap-3">
            <label class="flex cursor-pointer items-center gap-2 text-sm text-ink-600 dark:text-ink-300">
                <input type="checkbox" name="remember" wire:model="remember"
                    @if ($isLocked) disabled @endif
                    class="h-4 w-4 cursor-pointer rounded-siskedo-sm border-2 border-ink-300 accent-brand-600 focus-visible:ring-2 focus-visible:ring-brand-300 disabled:cursor-not-allowed"
                    wire:loading.attr="disabled" wire:target="login" />
                Ingat saya
            </label>

            <a href="{{ route('settings.forgot-password') }}" wire:navigate
               class="text-sm font-medium text-brand-600 transition-colors hover:text-brand-700 hover:underline dark:text-brand-400 dark:hover:text-brand-300">
                Lupa kata sandi?
            </a>
        </div>

        <button type="submit"
                wire:loading.attr="disabled" wire:target="login"
                @if ($isLocked) disabled @endif
                class="inline-flex w-full items-center justify-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-80 dark:focus-visible:ring-offset-ink-900">
            <span wire:loading.remove wire:target="login">
                @if ($isLocked) Terkunci @else Masuk @endif
            </span>
            <span wire:loading.flex wire:target="login" class="items-center gap-2">
                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path>
                </svg>
                <span>Memproses masuk...</span>
            </span>
        </button>

        {{-- Status proses verifikasi (satu baris, hanya saat loading) --}}
        <p wire:loading wire:target="login" class="text-center text-xs text-ink-500 dark:text-ink-400" role="status" aria-live="polite">
            Sedang memverifikasi akun Anda, mohon tunggu.
        </p>
    </form>
    @endif

    <p class="mt-6 text-xs text-ink-500 dark:text-ink-400">
        Akun hanya dapat dibuat oleh Super Admin melalui halaman installer.
    </p>
</div>
