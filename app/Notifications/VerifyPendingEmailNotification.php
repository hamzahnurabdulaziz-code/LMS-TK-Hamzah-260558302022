<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyPendingEmailNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $verificationUrl,
        public string $newEmail
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Konfirmasi Perubahan Alamat Email - TKIT Al-Kautsar')
            ->greeting("Assalamu'alaikum Warahmatullahi Wabarakatuh, " . ($notifiable->name ?? 'Pengguna'))
            ->line('Kami menerima permintaan untuk mengubah alamat email akun Anda pada Sistem Informasi TKIT Al-Kautsar menjadi: ' . $this->newEmail)
            ->line('Untuk menyelesaikan proses ini dan mengaktifkan alamat email baru Anda, silakan klik tombol konfirmasi di bawah ini:')
            ->action('Konfirmasi Email Baru Sekarang', $this->verificationUrl)
            ->line('Tautan konfirmasi ini hanya berlaku selama 60 menit dan hanya dapat digunakan satu kali.')
            ->line('Jika Anda tidak merasa mengajukan perubahan alamat email ini, abaikan email ini dan akun Anda akan tetap menggunakan email lama.')
            ->salutation("Wassalamu'alaikum Warahmatullahi Wabarakatuh,\nTim Manajemen TKIT Al-Kautsar");
    }
}
