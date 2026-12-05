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

    /** Jumlah percobaan yang tersisa saat belum terkunci */
    public int $attemptsRemaining = self::MAX_ATTEMPTS;

    public function mount(): void
    {
        // Pemulihan status kunci setelah refresh halaman untuk email terakhir yang dicoba.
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

        // Simpan email terakhir yang dicoba (untuk restore status kunci saat refresh)
        session(['login_last_email' => $this->email]);

        // --- Cek apakah masih terkunci karena terlalu banyak percobaan ---
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->attemptsRemaining = 0;
            $this->lockedUntil = now()->addSeconds(RateLimiter::availableIn($key))->getTimestamp();

            $this->addError('email', "Terlalu banyak percobaan gagal. Coba lagi dalam " .
                $this->formatLockoutDuration(RateLimiter::availableIn($key)) . ".");

            return;
        }

        // --- 1. Cek apakah email terdaftar ---
        $user = User::where('email', $this->email)->first();

        if (! $user) {
            $this->recordAttempt($key);
            $this->refreshLockState();

            // Keamanan: jangan terlalu spesifik untuk mencegah enumerasi email
            $this->addError('email', 'Email atau kata sandi tidak cocok.');

            return;
        }

        // --- 2. Coba autentikasi password ---
        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            $this->recordAttempt($key);
            $this->refreshLockState();

            $remaining = RateLimiter::remaining($key, self::MAX_ATTEMPTS);

            if ($remaining <= 0) {
                $this->lockedUntil = now()->addSeconds(RateLimiter::availableIn($key))->getTimestamp();
                $this->addError('email', "Kata sandi salah. " .
                    "Anda telah mencapai batas percobaan. Coba lagi dalam " .
                    $this->formatLockoutDuration(RateLimiter::availableIn($key)) . ".");
            } else {
                $this->addError('email', "Kata sandi salah. Sisa percobaan: {$remaining} dari " .
                    self::MAX_ATTEMPTS . ".");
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

    /** Simpan percobaan gagal ke rate limiter dan hitung sisa percobaan */
    protected function recordAttempt(string $key): void
    {
        RateLimiter::hit($key, self::DECAY_SECONDS);

        $remaining = RateLimiter::remaining($key, self::MAX_ATTEMPTS);
        $this->attemptsRemaining = max(0, (int) $remaining);
    }

    /** Segarkan status kunci form berdasarkan key saat ini */
    protected function refreshLockState(): void
    {
        if ($this->email === '') {
            $this->lockedUntil = null;
            $this->attemptsRemaining = self::MAX_ATTEMPTS;

            return;
        }

        $key = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->lockedUntil = now()->addSeconds(RateLimiter::availableIn($key))->getTimestamp();
            $this->attemptsRemaining = 0;
        } else {
            $this->lockedUntil = null;
            $this->attemptsRemaining = RateLimiter::remaining($key, self::MAX_ATTEMPTS);
        }
    }

    protected function throttleKey(): string
    {
        return 'login:'.Str::lower($this->email).'|'.request()->ip();
    }

    /** Format durasi lockout ke "X menit Y detik" atau "Z detik" */
    protected function formatLockoutDuration(int $seconds): string
    {
        $minutes = (int) floor($seconds / 60);
        $remainingSeconds = (int) $seconds % 60;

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
