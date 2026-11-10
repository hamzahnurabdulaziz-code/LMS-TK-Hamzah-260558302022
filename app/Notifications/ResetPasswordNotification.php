<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends BaseResetPassword
{
    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage())
            ->subject('Permintaan Reset Kata Sandi Akun - TKIT Al-Kautsar')
            ->greeting("Assalamu'alaikum Warahmatullahi Wabarakatuh, " . ($notifiable->name ?? 'Pengguna'))
            ->line('Kami menerima permintaan pengaturan ulang kata sandi untuk akun login Anda di Sistem Informasi Manajemen TKIT Al-Kautsar.')
            ->action('Atur Ulang Kata Sandi Sekarang', $url)
            ->line('Tautan pengaturan ulang kata sandi ini bersifat rahasia dan akan kedaluwarsa secara otomatis dalam waktu 60 menit.')
            ->line('Apabila Anda tidak merasa melakukan permintaan ini, mohon abaikan email ini dan kata sandi Anda akan tetap aman.')
            ->salutation("Wassalamu'alaikum Warahmatullahi Wabarakatuh,\nTim Manajemen TKIT Al-Kautsar");
    }
}
