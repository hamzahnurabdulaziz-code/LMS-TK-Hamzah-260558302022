<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Gate;
use App\Models\Kegiatan;
use App\Models\PenilaianSiswa;
use App\Models\RaporSiswa;
use App\Models\TahunAjaran;
use App\Policies\KegiatanPolicy;
use App\Policies\PenilaianPolicy;
use App\Policies\RaporPolicy;
use App\Policies\TahunAjaranPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Kegiatan::class, KegiatanPolicy::class);
        Gate::policy(PenilaianSiswa::class, PenilaianPolicy::class);
        Gate::policy(RaporSiswa::class, RaporPolicy::class);
        Gate::policy(TahunAjaran::class, TahunAjaranPolicy::class);

        // Otomatis aktifkan HTTPS jika request berasal dari domain tunnel SSL (seperti *.lhr.life)
        if (
            request()->header('x-forwarded-proto') === 'https' ||
            request()->server('HTTP_X_FORWARDED_PROTO') === 'https' ||
            request()->isSecure() ||
            str_contains(request()->url(), 'https://') ||
            str_contains(request()->getHost(), 'lhr.life') ||
            str_contains(request()->getHost(), 'trycloudflare.com')
        ) {
            URL::forceScheme('https');
        }

        // Kustomisasi Email Reset Password Ramah & Bernuansa Islami (Guru & Wali Murid)
        \Illuminate\Auth\Notifications\ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);

            return (new \Illuminate\Notifications\Messages\MailMessage())
                ->subject('Permintaan Reset Kata Sandi Akun - TKIT Al-Kautsar')
                ->greeting("Assalamu'alaikum Warahmatullahi Wabarakatuh, " . ($notifiable->name ?? 'Pengguna'))
                ->line('Kami menerima permintaan pengaturan ulang kata sandi untuk akun login Anda di Sistem Informasi Manajemen TKIT Al-Kautsar.')
                ->action('Atur Ulang Kata Sandi Sekarang', $url)
                ->line('Tautan pengaturan ulang kata sandi ini bersifat rahasia dan akan kedaluwarsa secara otomatis dalam waktu 60 menit.')
                ->line('Apabila Anda tidak merasa melakukan permintaan ini, mohon abaikan email ini dan kata sandi Anda akan tetap aman.')
                ->salutation("Wassalamu'alaikum Warahmatullahi Wabarakatuh,\nTim Manajemen TKIT Al-Kautsar");
        });

        // Kustomisasi Email Verifikasi Akun Ramah & Bernuansa Islami
        \Illuminate\Auth\Notifications\VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            return (new \Illuminate\Notifications\Messages\MailMessage())
                ->subject('Verifikasi Alamat Email Akun - TKIT Al-Kautsar')
                ->greeting("Assalamu'alaikum Warahmatullahi Wabarakatuh, " . ($notifiable->name ?? 'Pengguna'))
                ->line('Terima kasih telah bergabung dengan Sistem Informasi Manajemen TKIT Al-Kautsar Kabupaten Bekasi.')
                ->line('Silakan klik tombol di bawah ini untuk memverifikasi alamat email Anda dan mengaktifkan akses penuh ke sistem kami.')
                ->action('Verifikasi Alamat Email Sekarang', $url)
                ->line('Tautan verifikasi email ini bersifat aman dan akan kedaluwarsa secara otomatis dalam waktu 60 menit.')
                ->line('Jika Anda tidak merasa mendaftar atau didaftarkan pada sistem ini, Anda dapat mengabaikan email ini.')
                ->salutation("Wassalamu'alaikum Warahmatullahi Wabarakatuh,\nTim Manajemen TKIT Al-Kautsar");
        });

        view()->composer('layouts.app', function ($view) {
            $user = auth()->user();
            $unreadNotifCount = 0;
            $headerNotifikasis = collect();

            $pengumumanQuery = \App\Models\Pengumuman::query();
            $service = app(\App\Services\PengumumanService::class);
            $service->filterForUser($pengumumanQuery, $user);
            $headerPengumumans = $pengumumanQuery->where('is_active', true)->latest('tanggal_publish')->take(4)->get();

            if ($user) {
                if ($user->isWaliMurid() && $user->wali) {
                    $unreadNotifCount = $user->wali->notifikasis()->whereNull('dibaca_pada')->count();
                    $headerNotifikasis = $user->wali->notifikasis()->latest()->take(6)->get();
                } else {
                    // Guru & Admin: tampilkan notifikasi izin/sakit santri & notifikasi kedinasan
                    $guruId = $user->guru?->id;
                    $query = \App\Models\Notifikasi::query();
                    $query->where(function ($q) use ($user, $guruId) {
                        $q->where('user_id', $user->id);
                        if ($guruId) {
                            $q->orWhere('guru_id', $guruId);
                        }
                    });
                    $unreadNotifCount = (clone $query)->whereNull('dibaca_pada')->count();
                    $headerNotifikasis = $query->latest()->take(6)->get();
                }
            }

            $view->with([
                'headerPengumumans' => $headerPengumumans,
                'unreadNotifCount' => $unreadNotifCount,
                'headerNotifikasis' => $headerNotifikasis,
            ]);
        });
    }
}
