<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email reset password untuk web: berisi tombol ke halaman
 * route('password.reset'). Versi mobile (token ditempel manual) ada di
 * ResetPasswordToken.
 */
class ResetPasswordLink extends Notification implements ShouldQueue
{
    use Queueable;

    public $tries = 5;
    public $backoff = 30;

    public function __construct(public string $token)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $expire = config('auth.passwords.users.expire', 60);
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Reset Password Akun Flovig')
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Kami menerima permintaan reset password untuk akun ' . $notifiable->email . '.')
            ->line('Klik tombol di bawah ini untuk membuat password baru:')
            ->action('Reset Password', $url)
            ->line("Link ini berlaku {$expire} menit dan hanya bisa dipakai sekali.")
            ->line('Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak berubah.');
    }
}
