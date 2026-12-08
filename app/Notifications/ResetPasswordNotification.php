<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token, public string $email) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $resetUrl = url(route('password.reset', [
            'token' => $this->token,
            'email' => $this->email,
        ], false));

        return (new MailMessage)
            ->subject('SISKEDO: Reset Kata Sandi')
            ->greeting('Halo, ' . ($notifiable->name ?? 'Pengguna') . '.')
            ->line('Kami menerima permintaan reset kata sandi untuk akun SISKEDO Anda.')
            ->action('Reset Kata Sandi', $resetUrl)
            ->line('Tautan ini berlaku selama ' . config('auth.passwords.users.expire', 60) . ' menit.')
            ->line('Jika Anda tidak meminta reset kata sandi, abaikan email ini.');
    }
}