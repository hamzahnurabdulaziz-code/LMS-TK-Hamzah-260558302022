<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Gate;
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
use Illuminate\Support\Facades\Cache;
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

        Livewire::addPersistentMiddleware([
            \App\Http\Middleware\RoleMiddleware::class,
            \App\Http\Middleware\EnsureActiveAccountMiddleware::class,
        ]);

        // Aktifkan HTTPS saat request terdeteksi aman via TrustProxies atau domain tunnel pengembangan
        if (
            request()->isSecure() ||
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

        view()->composer(['layouts.app', 'layouts.navigation'], function ($view) {
            static $memoized = [];
            $user = auth()->user();
            $cacheKey = 'layout_' . ($user?->id ?? 'guest');

            if (isset($memoized[$cacheKey])) {
                $view->with($memoized[$cacheKey]);
                return;
            }

            $unreadNotifCount = 0;
            $headerNotifikasis = collect();

            $sidebarCounts = ($user && !$user->isWaliMurid())
                ? Cache::remember('sidebar_counts_v1', 120, function () {
                    return [
                        'guru' => Guru::count(),
                        'siswa' => \App\Models\Siswa::count(),
                        'perkembangan' => \App\Models\PerkembanganSiswa::count(),
                        'pengumuman' => \App\Models\Pengumuman::count(),
                        'kelas' => Kelas::count(),
                        'tahun_ajaran' => TahunAjaran::count(),
                        'kegiatan' => Kegiatan::count(),
                    ];
                })
                : [];

            $headerCacheKey = 'header_pengumuman_u_' . ($user?->id ?? 'guest') . '_' . ($user?->role ?? 'guest');
            try {
                $cachedHeaderRows = Cache::get($headerCacheKey);
                if (is_array($cachedHeaderRows)) {
                    $headerPengumumans = \App\Models\Pengumuman::hydrate($cachedHeaderRows);
                } else {
                    $pengumumanQuery = \App\Models\Pengumuman::query();
                    $service = app(\App\Services\PengumumanService::class);
                    $service->filterForUser($pengumumanQuery, $user);

                    $headerPengumumans = $pengumumanQuery
                        ->where('is_active', true)
                        ->latest('tanggal_publish')
                        ->take(4)
                        ->get();

                    Cache::put(
                        $headerCacheKey,
                        $headerPengumumans->map(fn ($item) => $item->getAttributes())->all(),
                        60
                    );
                }
            } catch (\Throwable) {
                $headerPengumumans = collect();
            }

            if ($user) {
                if ($user->isWaliMurid() && $user->wali) {
                    $unreadNotifCount = $user->wali->notifikasis()->whereNull('dibaca_pada')->count();
                    $headerNotifikasis = $user->wali->notifikasis()->latest()->take(6)->get();
                } else {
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

            $payload = [
                'sidebarCounts' => $sidebarCounts,
                'headerPengumumans' => $headerPengumumans,
                'unreadNotifCount' => $unreadNotifCount,
                'headerNotifikasis' => $headerNotifikasis,
            ];
            $memoized[$cacheKey] = $payload;
            $view->with($payload);
        });
    }
}
