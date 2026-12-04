<div class="siskedo-card mx-auto w-full max-w-md p-8">
    <div class="siskedo-accent-bar -mx-8 -mt-8 mb-8 h-1 rounded-t-[var(--radius-siskedo-lg)]" aria-hidden="true"></div>

    <div class="flex items-center gap-3">
        <div class="flex h-10 w-10 items-center justify-center rounded-siskedo-lg bg-brand-50 text-brand-700 dark:bg-brand-900/30 dark:text-brand-300">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
            </svg>
        </div>
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-ink-900 dark:text-white">Lupa Kata Sandi</h2>
            <p class="text-sm text-ink-500 dark:text-ink-400">Masukkan email untuk mendapatkan link reset kata sandi.</p>
        </div>
    </div>

    @if ($showError)
        <div class="mt-6">
            <x-ui.alert type="error">
                {{ $errorMessage }}
            </x-ui.alert>
        </div>
    @endif

    <form wire:submit="sendResetLink" class="mt-6 space-y-4">
        <div>
            <label class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200">Email</label>
            <input type="email" name="email" wire:model="email"
                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-8 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"
                placeholder="nama@sekolah.id"
                required />
        </div>

        <div>
            <button type="submit"
                class="w-full rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-ink-900">
                Kirim Link Reset
            </button>
        </div>

        <p class="mt-6 text-xs text-ink-500 dark:text-ink-400">
            Akun Anda hanya dapat dibuat oleh Super Admin melalui halaman installer.<br>
            Jika Anda tidak menerima email, cek folder spam atau hubungi administrator.
        </p>
    </form>
</div>