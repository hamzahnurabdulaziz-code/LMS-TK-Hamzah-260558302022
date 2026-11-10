<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChangeRequestedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $newEmail,
        public string $requestedAt
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Pemberitahuan Keamanan: Permintaan Perubahan Alamat Email - TKIT Al-Kautsar')
            ->greeting("Assalamu'alaikum Warahmatullahi Wabarakatuh, " . ($notifiable->name ?? 'Pengguna'))
            ->line('Pemberitahuan keamanan: Sistem kami mencatat adanya permintaan perubahan alamat email untuk akun Anda.')
            ->line('Alamat email baru yang diajukan: ' . $this->newEmail)
            ->line('Waktu pengajuan: ' . $this->requestedAt)
            ->line('Tautan konfirmasi telah dikirimkan ke alamat email baru tersebut. Email utama akun Anda tidak akan berubah sampai tautan tersebut dikonfirmasi.')
            ->line('PERINGATAN KEAMANAN: Jika Anda TIDAK melakukan permintaan ini, segera batalkan melalui profil akun Anda dan ubah kata sandi Anda atau hubungi Administrator TKIT Al-Kautsar.')
            ->salutation("Wassalamu'alaikum Warahmatullahi Wabarakatuh,\nTim Manajemen TKIT Al-Kautsar");
    }
}
