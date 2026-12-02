<div class="siskedo-card w-full max-w-md mx-auto p-8">
    <h2 class="siskedo-accent-bar text-2xl font-bold text-ink-800 pb-2 mb-6">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
        Selamat Datang
    </h2>

    @if (session('status'))
        <div class="bg-ink-100 text-ink-800 rounded-md p-3 mb-4 animate-fade-in" role="alert">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-ink-900 text-ink-100 rounded-md p-3 mb-4 animate-fade-in" role="alert">
            <ul class="list-disc list-inside space-y-1 text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form wire:submit="login" class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-ink-700 mb-1" for="email">Email</label>
            <input type="email" name="email" wire:model="email"
                class="w-full rounded-md border border-ink-200 rounded-md px-3 py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 transition-colors placeholder:text-ink-400"
                placeholder="nama@sekolah.id"
                required />
        </div>

        <div>
            <label class="block text-sm font-medium text-ink-700 mb-1" for="password">Kata Sandi</label>
            <input type="password" name="password" wire:model="password"
                class="w-full rounded-md border border-ink-200 rounded-md px-3 py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 transition-colors placeholder:text-ink-400"
                placeholder="••••••••" required />
        </div>

        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center">
                <input type="checkbox" name="remember" wire:model="remember"
                    class="w-4 h-4 rounded rounded-sm focus-visible:ring-2 focus-visible:ring-brand-300 border-2 cursor-pointer" />
                <span class="ml-2 text-ink-600">Ingat saya</span>
            </label>

            <a href="#" class="text-ink-500 underline underline-offset-2 hover:text-ink-600 lh-none">Lupa kata sandi?</a>
        </div>

        <button type="submit"
            class="w-full rounded-md bg-ink-800 px-4 py-2.5 text-sm font-medium text-ink-100 hover:bg-ink-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-300 transition-colors">
            Masuk
        </button>
    </form>

    <p class="mt-6 text-xs text-ink-500">
        Pendaftaran akun hanya dapat dilakukan oleh Super Admin melalui halaman installer.
    </p>
</div>