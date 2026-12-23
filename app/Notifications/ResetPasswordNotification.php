<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

/**
 * Notifikasi tautan atur ulang kata sandi (dikirim sinkron agar langsung terkirim di deployment).
 */
class ResetPasswordNotification extends Notification
{
    public function __construct(public readonly string $token)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isEnglish = app()->getLocale() === 'en';
        $email = method_exists($notifiable, 'getEmailForPasswordReset')
            ? $notifiable->getEmailForPasswordReset()
            : ($notifiable->email ?? '');

        $resetUrl = localized_route('password.reset', [
            'token' => $this->token,
            'email' => $email,
        ]);

        $expireMinutes = (int) config('auth.passwords.' . config('auth.defaults.passwords', 'users') . '.expire', 60);

        if ($isEnglish) {
            return (new MailMessage)
                ->subject("Reset Password - D'Java Tour & Travel")
                ->greeting('Hello!')
                ->line('We received a request to reset the password for your D\'Java Tour & Travel account.')
                ->action('Reset Password', $resetUrl)
                ->line("This password reset link will expire in {$expireMinutes} minutes and can only be used once.")
                ->line('If you did not request a password reset, please ignore this email and do not share this link with anyone.')
                ->salutation(Lang::get('Regards') . ",\nD'Java Tour & Travel");
        }

        return (new MailMessage)
            ->subject("Reset Password - D'Java Tour & Travel")
            ->greeting('Halo!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun D\'Java Tour & Travel Anda.')
            ->action('Atur Ulang Kata Sandi', $resetUrl)
            ->line("Tautan reset kata sandi ini hanya berlaku selama {$expireMinutes} menit dan hanya dapat digunakan satu kali.")
            ->line('Jika Anda tidak merasa meminta reset kata sandi, abaikan email ini dan jangan bagikan tautan ini kepada siapa pun.')
            ->salutation("Salam hangat,\nD'Java Tour & Travel");
    }
}
