<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Component;

class ForgotPassword extends Component
{
    public string $email = '';
    public bool $showError = false;
    public string $errorMessage = '';

    protected $rules = [
        'email' => ['required', 'email', 'exists:users,email'],
    ];

    public function sendResetLink(): void
    {
        $this->validate();

        // Rate limiting
        $key = 'password.reset:'.Str::lower($this->email).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $this->showError = true;
            $this->errorMessage = "Terlalu banyak permintaan. Coba lagi dalam {$seconds} detik.";
            $this->emitTo('body', 'disableScroll');
            return;
        }

        // Send reset link
        $response = Password::broker()->sendResetLink(
            ['email' => $this->email],
            function ($mailer) {
                $mailer->subject('Reset Kata Sandi SISKEDO');
            }
        );

        if ($response === Password::RESET_LINK_SENT) {
            Flux::toast(
                text: 'Link reset kata sandi telah dikirim ke email Anda.',
                variant: 'success',
                duration: 5000,
                position: 'bottom-end'
            );
            $this->emitTo('body', 'enableScroll');
        } else {
            $this->showError = true;
            $this->errorMessage = 'Terjadi kesalahan. Coba lagi nanti.';
            $this->emitTo('body', 'enableScroll');
        }

        RateLimiter::hit($key);
    }

    public function render()
    {
        return view('livewire.auth.forgot-password')->layout('layouts.app', ['title' => 'Lupa Kata Sandi']);
    }
}