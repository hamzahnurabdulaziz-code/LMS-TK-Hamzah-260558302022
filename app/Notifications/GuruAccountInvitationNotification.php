<?php

namespace App\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuruAccountInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $guruName,
        public string $acceptUrl,
        public CarbonInterface $expiresAt
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $expiryText = $this->expiresAt->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB';

        return (new MailMessage())
            ->subject('Undangan Aktivasi Akun Tenaga Pendidik - TKIT Al-Kautsar')
            ->greeting("Assalamu'alaikum Warahmatullahi Wabarakatuh, " . $this->guruName)
            ->line('Administrator TKIT Al-Kautsar telah mendaftarkan data Anda sebagai Tenaga Pendidik pada Sistem Informasi Sekolah.')
            ->line('Silakan klik tombol di bawah ini untuk membuat kata sandi pribadi Anda sekaligus memverifikasi alamat email dan mengaktifkan akun.')
            ->action('Buat Kata Sandi & Aktifkan Akun', $this->acceptUrl)
            ->line('Tautan undangan ini hanya dapat digunakan satu kali dan berlaku hingga: ' . $expiryText . '.')
            ->line('Demi keamanan akun sekolah, jangan bagikan tautan ini kepada pihak lain.')
            ->salutation("Wassalamu'alaikum Warahmatullahi Wabarakatuh,\nTim Manajemen TKIT Al-Kautsar");
    }
}
