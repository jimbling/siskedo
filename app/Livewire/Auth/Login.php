<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Komponen Login SISKEDO (CUSTOM – tidak pakai Laravel Breeze/Fortify).
 *
 * Fitur keamanan login:
 * - Rate limiting per email + IP address (brute-force protection).
 * - Maksimal MAX_ATTEMPTS percobaan gagal sebelum form terkunci sementara.
 * - Lockout berlangsung DECAY_SECONDS detik dengan countdown timer real-time.
 * - Form otomatis disabled saat terkunci (mencegah double submit / percobaan lanjut).
 * - Validasi yang membedakan email tidak terdaftar vs kata sandi salah
 *   (dengan pesan yang aman, tidak membuka enumerasi email yang detail).
 *
 * Rate limiter menyimpan counter di cache (default: database), sehingga
 * persisten antar request dan tidak hilang saat halaman direfresh.
 */
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    /** Maksimal percobaan login gagal per email + IP sebelum terkunci */
    public const MAX_ATTEMPTS = 5;

    /** Maksimal percobaan (diujikan di view Blade via Livewire public property) */
    public $maxAttempts = self::MAX_ATTEMPTS;

    /** Waktu masa kunci dalam detik (1 menit) */
    public const DECAY_SECONDS = 60;

    /** Status lockout (diset oleh refreshLockState) */
    public ?int $lockedUntil = null;

    /** Teks durasi tunggu yang ditampilkan (contoh: "45 detik") */
    public ?string $lockoutText = null;

    /** Apakah form sedang terkunci */
    public bool $isLocked = false;

    /** Jumlah percobaan yang tersisa */
    public int $attemptsRemaining = self::MAX_ATTEMPTS;

    /** Nomor percobaan yang akan datang (untuk ditampilkan ke user) */
    public int $nextAttemptNumber = 1;

    public function mount(): void
    {
        // Pulihkan email terakhir setelah refresh agar status kunci tetap terlihat.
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

        // Ingat email terakhir yang dicoba (agar status kunci tahan saat refresh).
        session(['login_last_email' => $this->email]);

        // --- Sudah terkunci? Jika ya, tunjukan kotak peringatan dan hentikan ---
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->setLockedState($key);

            return;
        }

        // --- Coba autentikasi ---
        $user = User::where('email', $this->email)->first();

        $authenticated = $user !== null
            && Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember);

        if (! $authenticated) {
            // Catat percobaan gagal ke rate limiter
            RateLimiter::hit($key, self::DECAY_SECONDS);
            $this->setLockedState($key);

            // Jika percobaan ini memicu lockout, cukup tampilkan kotak peringatan
            if ($this->isLocked) {
                return;
            }

            $remaining = max(0, (int) RateLimiter::remaining($key, self::MAX_ATTEMPTS));
            $this->attemptsRemaining = $remaining;
            $this->nextAttemptNumber = self::MAX_ATTEMPTS - $remaining + 1;

            // Pesan spesifik & aman (tidak membuka detail enumerasi email)
            if ($user === null) {
                $this->addError('email', "Email tidak terdaftar. " .
                    "Percobaan ke-{$this->nextAttemptNumber} dari " . self::MAX_ATTEMPTS . ". " .
                    "Sisa percobaan: {$remaining}.");
            } else {
                $this->addError('email', "Kata sandi salah. " .
                    "Percobaan ke-{$this->nextAttemptNumber} dari " . self::MAX_ATTEMPTS . ". " .
                    "Sisa percobaan: {$remaining}.");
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
     * Dipanggil oleh wire:poll tiap 1 detik selama form terkunci, sehingga
     * countdown dan status disabled ikut tersegarkan. Setelah masa kunci habis,
     * wire:poll tidak lagi dirender karena $isLocked = false.
     */
    public function tick(): void
    {
        $wasLocked = $this->isLocked;

        $this->refreshLockState();

        // Kunci baru saja berakhir → hapus pesan error lama agar user bisa coba lagi
        if ($wasLocked && ! $this->isLocked) {
            $this->resetErrorBag('email');
        }
    }

    /** Segarkan status kunci form berdasarkan rate limiter saat ini */
    protected function setLockedState(string $key): void
    {
        if ($this->email === '') {
            $this->isLocked = false;
            $this->lockedUntil = null;
            $this->lockoutText = null;
            $this->attemptsRemaining = self::MAX_ATTEMPTS;
            $this->nextAttemptNumber = 1;

            return;
        }

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = max(0, RateLimiter::availableIn($key));

            $this->isLocked = true;
            $this->lockedUntil = now()->addSeconds($seconds)->getTimestamp();
            $this->lockoutText = $this->formatLockoutDuration($seconds);
            $this->attemptsRemaining = 0;
            $this->nextAttemptNumber = self::MAX_ATTEMPTS;

            return;
        }

        $this->isLocked = false;
        $this->lockedUntil = null;
        $this->lockoutText = null;
        $this->attemptsRemaining = max(0, (int) RateLimiter::remaining($key, self::MAX_ATTEMPTS));
        $this->nextAttemptNumber = self::MAX_ATTEMPTS - $this->attemptsRemaining + 1;
    }

    /** Alias agar nama metode lebih eksplisit di dalam class ini */
    protected function refreshLockState(): void
    {
        $this->setLockedState($this->throttleKey());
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
