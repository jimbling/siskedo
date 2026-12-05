<div class="siskedo-card mx-auto w-full max-w-md p-8">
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
            <x-ui.alert type="success">{{ session('status') }}</div>
        </div>
    @endif

    @if ($errors->any())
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

    {{-- Menampilkan status lockout secara eksplisit jika terkunci --}}
    @if ($lockedUntil && $lockedUntil > now()->timestamp)
        <div class="mt-6 p-4 rounded-siskedo-lg bg-brand-100 text-ink-800 dark:bg-brand-900/80 dark:text-brand-300 mb-4">
            <div class="flex items-start gap-2">
                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-50" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path>
                </svg>
                <div>
                    <p class="font-medium text-ink-800 dark:text-ink-100">Akun terkunci sementara</p>
                    <p class="text-xs text-ink-500 dark:text-ink-400">Mohon tunggu sebelum mencoba login lagi.</p>
                    <p class="text-xs text-brand-600 dark:text-brand-400" id="lockout-countdown">
                        <span id="lockout-remaining">{$this->formatLockoutDuration($lockedUntil - now()->timestamp)}</span> lagi
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- Menampilkan ringkasan percobaan saat belum terkunci --}}
    @if (! $lockedUntil || $lockedUntil <= now()->timestamp)
        @if ($attemptsRemaining < self::MAX_ATTEMPTS)
            <div class="mt-2 text-xs text-ink-500 dark:text-ink-400">
                Sisa percobaan: {{$attemptsRemaining}} dari {{$max = self::MAX_ATTEMPTS}}
            </div>
        @endif
    @endif

    <form wire:submit="login" class="mt-6 space-y-4"
          x-data="{ lockedUntil: {{$lockedUntil ?? 'null'}}"
                  @this.init="
                      // Set up countdown timer
                      const updateCountdown = () => {
                          const lockedEl = document.getElementById('lockout-remaining');
                          if (lockedEl && this.lockedUntil) {
                              const now = Date.now() / 1000;
                              const remaining = Math.max(0, this.lockedUntil - now);
                              lockedEl.textContent = this.$el.__siskedo?.formatLockoutDuration?.call?.($lockedUntil - now) || this.formatLockoutDuration($lockedUntil - now);
                          }
                      };
                      setInterval(updateCountdown, 1000);
                      // Update immediately
                      updateCountdown();
                  "
    >

        <div>
            <label class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200" for="email">Email</label>
            <input id="email" type="email" name="email" wire:model="email" autocomplete="email" required
                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 disabled:cursor-not-allowed disabled:opacity-70 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"
                placeholder="nama@sekolah.id" wire:loading.attr="disabled" wire:target="login" />
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-ink-700 dark:text-ink-200" for="password">Kata Sandi</label>
            <input id="password" type="password" name="password" wire:model="password" autocomplete="current-password" required
                class="w-full rounded-siskedo-md border border-ink-200 bg-white px-3 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 disabled:cursor-not-allowed disabled:opacity-70 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100"
                placeholder="••••••••" wire:loading.attr="disabled" wire:target="login" />
        </div>

        <label class="flex cursor-pointer items-center gap-2 text-sm text-ink-600 dark:text-ink-300">
            <input type="checkbox" name="remember" wire:model="remember"
                class="h-4 w-4 cursor-pointer rounded-siskedo-sm border-2 border-ink-300 accent-brand-600 focus-visible:ring-2 focus-visible:ring-brand-300 disabled:cursor-not-allowed"
                wire:loading.attr="disabled" wire:target="login" />
            Ingat saya
        </label>

        {{-- Tombol submit dengan indikator loading & disabled saat terkunci --}}
        <button type="submit"
                wire:loading.attr="disabled" wire:target="login"
                :disabled="lockedUntil > now().timestamp"
                class="inline-flex w-full items-center justify-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-80 dark:focus-visible:ring-offset-ink-900">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading.flex wire:target="login" class="items-center gap-2">
                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path>
                </svg>
                <span>Memproses masuk...</span>
            </span>
        </button>

        {{-- Pesan status below form hanya saat sedang loading/proses --}}
        <p wire:loading wire:target="login" class="text-center text-xs text-ink-500 dark:text-ink-400" role="status" aria-live="polite">
            Sedang memverifikasi akun Anda, mohon tunggu.
        </p>
    </form>

    {{-- Dispensasi informasi akun hanya dibuat Super Admin via installer --}}
    <p class="mt-6 text-xs text-ink-500 dark:text-ink-400">
        Akun hanya dapat dibuat oleh Super Admin melalui halaman installer.
    </p>
</div>
