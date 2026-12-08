<?php

namespace App\Livewire\Auth;

use Flux\Flux;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class ForgotPassword extends Component
{
    public string $email = '';

    public bool $showError = false;

    public string $errorMessage = '';

    protected $rules = [
        'email' => ['required', 'email'],
    ];

    public function sendResetLink(): void
    {
        $this->validate();

        // Rate limiting per email + IP.
        $key = 'password.reset:' . Str::lower($this->email) . '|' . request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $this->showError = true;
            $this->errorMessage = "Terlalu banyak permintaan. Coba lagi dalam {$seconds} detik.";

            return;
        }

        // Broker mencari akun pengguna berdasarkan email yang tersimpan di database.
        $response = Password::broker()->sendResetLink([
            'email' => $this->email,
        ]);

        RateLimiter::hit($key, 60);

        // Tampilkan pesan yang sama baik email terdaftar maupun tidak, agar
        // keberadaan sebuah akun tidak bisa ditebak (anti-enumerasi).
        if (in_array($response, [Password::RESET_LINK_SENT, Password::INVALID_USER], true)) {
            $this->showError = false;
            $this->errorMessage = '';

            Flux::toast(
                text: 'Jika email terdaftar, link reset kata sandi telah dikirim. Periksa kotak masuk atau folder spam Anda.',
                variant: 'success',
                duration: 6000,
                position: 'bottom-end',
            );

            return;
        }

        $this->showError = true;
        $this->errorMessage = 'Terjadi kesalahan saat mengirim email. Coba lagi beberapa saat.';
    }

    public function render()
    {
        return view('livewire.auth.forgot-password')->layout('layouts.app', ['title' => 'Lupa Kata Sandi']);
    }
}