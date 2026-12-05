<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    /** Maksimal percobaan login per IP + email sebelum terkunci sementara */
    public const MAX_ATTEMPTS = 5;

    /** Waktu dekay rate limiter dalam detik */
    public const DECAY_SECONDS = 60;

    /** Unixtimestamp saat form masih terkunci (null = tidak terkunci) */
    public ?int $lockedUntil = null;

    /** Teks durasi tunggu (mis. "45 detik") yang ditampilkan ke pengguna */
    public ?string $lockoutText = null;

    /** Apakah form sedang terkunci karena terlalu banyak percobaan */
    public bool $isLocked = false;

    /** Jumlah percobaan yang tersisa saat belum terkunci */
    public int $attemptsRemaining = self::MAX_ATTEMPTS;

    /** Ditampilkan di UI agar user tahu batas percobaan */
    public int $maxAttempts = self::MAX_ATTEMPTS;

    public function mount(): void
    {
        // Pemulihan email terakhir setelah refresh agar status kunci tetap terlihat.
        if ($this->email === '' && $last = session('login_last_email')) {
            $this->email = $last;
        }

        $this->refreshLockState();
    }

    public function updatedEmail(): void
    {
        $this->refreshLockState();
    }

    public function login(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], attributes: [
            'email' => 'email',
            'password' => 'kata sandi',
        ]);

        $key = $this->throttleKey();

        // Ingat email terakhir yang dicoba (untuk restore status kunci saat refresh)
        session(['login_last_email' => $this->email]);

        // --- Masih terkunci karena terlalu banyak percobaan? ---
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->refreshLockState();

            return;
        }

        // --- 1. Cek apakah email terdaftar ---
        $user = User::where('email', $this->email)->first();

        // --- 2. Coba autentikasi dengan password ---
        $authenticated = $user !== null
            && Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember);

        if (! $authenticated) {
            // Catat percobaan gagal
            RateLimiter::hit($key, self::DECAY_SECONDS);
            $this->refreshLockState();

            // Jika percobaan ini memicu/masih dalam masa kunci, cukup tampilkan
            // kotak peringatan lockout (pesan dibuat oleh refreshLockState).
            if ($this->isLocked) {
                return;
            }

            $remaining = max(0, (int) RateLimiter::remaining($key, self::MAX_ATTEMPTS));

            // Pesan spesifik: bedakan email tidak terdaftar vs password salah.
            if ($user === null) {
                $this->addError('email', "Email tidak terdaftar. Periksa kembali alamat email Anda. Sisa percobaan: {$remaining} dari ".self::MAX_ATTEMPTS.'.');
            } else {
                $this->addError('email', "Kata sandi salah. Sisa percobaan: {$remaining} dari ".self::MAX_ATTEMPTS.'.');
            }

            return;
        }

        // --- Berhasil masuk ---
        RateLimiter::clear($key);
        session()->forget('login_last_email');
        session()->regenerate();

        // Catat waktu login terakhir
        $user = Auth::user();
        if ($user && method_exists($user, 'forceFill')) {
            $user->forceFill(['last_login_at' => now()])->save();
        }

        $this->redirectIntended(route('dashboard'), navigate: true);
    }

    /**
     * Dipanggil oleh wire:poll selama form terkunci agar hitung mundur dan
     * status disabled ikut tersegarkan. Setelah masa kunci habis, polling
     * berhenti sendiri karena wire:poll tidak lagi dirender.
     */
    public function tick(): void
    {
        $wasLocked = $this->isLocked;

        $this->refreshLockState();

        // Kunci baru saja berakhir → bersihkan pesan error lockout lama.
        if ($wasLocked && ! $this->isLocked) {
            $this->resetErrorBag('email');
        }
    }

    /** Segarkan status kunci form berdasarkan rate limiter saat ini */
    protected function refreshLockState(): void
    {
        if ($this->email === '') {
            $this->isLocked = false;
            $this->lockedUntil = null;
            $this->lockoutText = null;
            $this->attemptsRemaining = self::MAX_ATTEMPTS;

            return;
        }

        $key = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = max(0, RateLimiter::availableIn($key));

            $this->isLocked = true;
            $this->lockedUntil = now()->addSeconds($seconds)->getTimestamp();
            $this->lockoutText = $this->formatLockoutDuration($seconds);
            $this->attemptsRemaining = 0;

            return;
        }

        $this->isLocked = false;
        $this->lockedUntil = null;
        $this->lockoutText = null;
        $this->attemptsRemaining = max(0, (int) RateLimiter::remaining($key, self::MAX_ATTEMPTS));
    }

    protected function throttleKey(): string
    {
        return 'login:'.Str::lower($this->email).'|'.request()->ip();
    }

    /** Format durasi lockout ke "X menit Y detik" atau "Z detik" */
    protected function formatLockoutDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $minutes = intdiv($seconds, 60);
        $remainingSeconds = $seconds % 60;

        if ($minutes > 0 && $remainingSeconds > 0) {
            return "{$minutes} menit {$remainingSeconds} detik";
        }

        if ($minutes > 0) {
            return "{$minutes} menit";
        }

        return "{$remainingSeconds} detik";
    }

    public function render()
    {
        return view('livewire.auth.login')
            ->layout('layouts.app', ['title' => 'Masuk']);
    }
}
