<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $changedAt
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Pemberitahuan: Kata Sandi Akun Anda Berhasil Diperbarui - TKIT Al-Kautsar')
            ->greeting("Assalamu'alaikum Warahmatullahi Wabarakatuh, " . ($notifiable->name ?? 'Pengguna'))
            ->line('Pemberitahuan keamanan: Kata sandi untuk akun Anda di Sistem Informasi TKIT Al-Kautsar telah berhasil diperbarui pada ' . $this->changedAt . '.')
            ->line('Jika Anda sendiri yang melakukan perubahan ini, tidak ada tindakan lebih lanjut yang diperlukan.')
            ->line('PERINGATAN KEAMANAN: Apabila Anda merasa TIDAK melakukan perubahan kata sandi ini, segera hubungi pihak Tata Usaha atau Administrator TKIT Al-Kautsar untuk mengamankan akun Anda.')
            ->salutation("Wassalamu'alaikum Warahmatullahi Wabarakatuh,\nTim Manajemen TKIT Al-Kautsar");
    }
}
