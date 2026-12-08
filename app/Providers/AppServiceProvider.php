<?php

namespace App\Providers;

use App\Models\Guru;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\PenilaianSiswa;
use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Policies\GuruPolicy;
use App\Policies\KegiatanPolicy;
use App\Policies\KelasPolicy;
use App\Policies\PenilaianPolicy;
use App\Policies\RaporPolicy;
use App\Policies\SiswaPolicy;
use App\Policies\TahunAjaranPolicy;
use App\View\Composers\LayoutNavigationComposer;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
        Gate::policy(Guru::class, GuruPolicy::class);
        Gate::policy(Kegiatan::class, KegiatanPolicy::class);
        Gate::policy(Kelas::class, KelasPolicy::class);
        Gate::policy(PenilaianSiswa::class, PenilaianPolicy::class);
        Gate::policy(RaporSiswa::class, RaporPolicy::class);
        Gate::policy(Siswa::class, SiswaPolicy::class);
        Gate::policy(TahunAjaran::class, TahunAjaranPolicy::class);

        Gate::define('admin-only', static function (\App\Models\User $user): bool {
            return $user->isAdmin() && $user->isAccountActive();
        });

        Livewire::addPersistentMiddleware([
            \App\Http\Middleware\RoleMiddleware::class,
            \App\Http\Middleware\EnsureActiveAccountMiddleware::class,
            \Illuminate\Auth\Middleware\Authorize::class,
        ]);

        // Aktifkan HTTPS saat request terdeteksi aman via TrustProxies atau domain tunnel pengembangan
        if (
            request()->isSecure()
            || str_contains(request()->getHost(), 'lhr.life')
            || str_contains(request()->getHost(), 'trycloudflare.com')
        ) {
            URL::forceScheme('https');
        }

        // Kustomisasi Email Reset Password Ramah & Bernuansa Islami (Guru & Wali Murid)
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = route('password.reset', [
                'token' => $token,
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
        });

        // Kustomisasi Email Verifikasi Akun Ramah & Bernuansa Islami
        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            return (new MailMessage())
                ->subject('Verifikasi Alamat Email Akun - TKIT Al-Kautsar')
                ->greeting("Assalamu'alaikum Warahmatullahi Wabarakatuh, " . ($notifiable->name ?? 'Pengguna'))
                ->line('Terima kasih telah bergabung dengan Sistem Informasi Manajemen TKIT Al-Kautsar Kabupaten Bekasi.')
                ->line('Silakan klik tombol di bawah ini untuk memverifikasi alamat email Anda dan mengaktifkan akses penuh ke sistem kami.')
                ->action('Verifikasi Alamat Email Sekarang', $url)
                ->line('Tautan verifikasi email ini bersifat aman dan akan kedaluwarsa secara otomatis dalam waktu 60 menit.')
                ->line('Jika Anda tidak merasa mendaftar atau didaftarkan pada sistem ini, Anda dapat mengabaikan email ini.')
                ->salutation("Wassalamu'alaikum Warahmatullahi Wabarakatuh,\nTim Manajemen TKIT Al-Kautsar");
        });

        View::composer([
            'layouts.app',
            'layouts::app',
            'layouts.navigation',
            'layouts.partials.navbar',
            'layouts.partials.notification-menu',
        ], LayoutNavigationComposer::class);
    }
}
