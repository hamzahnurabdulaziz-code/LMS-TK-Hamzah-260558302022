<?php

namespace App\View\Composers;

use App\Models\Guru;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\PerkembanganSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\PengumumanService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LayoutNavigationComposer
{
    /**
     * Request-scoped memoization keyed per Request instance + User ID (GC-safe via WeakMap).
     *
     * @var \WeakMap<object, array<string, array<string, mixed>>>|null
     */
    private static ?\WeakMap $requestMemo = null;

    public function compose(View $view): void
    {
        $user = auth()->user();
        $req = function_exists('request') ? request() : null;
        $memoKey = (string) ($user?->id ?? 'guest');

        if ($req instanceof \Illuminate\Http\Request) {
            if (self::$requestMemo === null) {
                self::$requestMemo = new \WeakMap();
            }
            $reqCache = self::$requestMemo[$req] ?? [];
            if (isset($reqCache[$memoKey])) {
                $view->with($reqCache[$memoKey]);
                return;
            }
        }

        if ($user) {
            if ($user->isWaliMurid()) {
                $user->loadMissing('wali');
            } elseif ($user->isGuru() || $user->isAdmin()) {
                $user->loadMissing('guru');
            }
        }

        $sidebarCounts = ($user && !$user->isWaliMurid())
            ? Cache::remember('sidebar_counts_v1', 120, static function (): array {
                return [
                    'guru' => Guru::count(),
                    'siswa' => Siswa::count(),
                    'perkembangan' => PerkembanganSiswa::count(),
                    'pengumuman' => Pengumuman::count(),
                    'kelas' => Kelas::count(),
                    'tahun_ajaran' => TahunAjaran::count(),
                    'kegiatan' => Kegiatan::count(),
                ];
            })
            : [];

        $pengumumanVer = (string) Cache::get('header_pengumuman_ver', '1');
        $headerCacheKey = 'header_pengumuman_u_' . ($user?->id ?? 'guest') . '_' . ($user?->role ?? 'guest') . '_' . $pengumumanVer;

        try {
            $cachedHeaderRows = Cache::get($headerCacheKey);
            if (is_array($cachedHeaderRows)) {
                $headerPengumumans = Pengumuman::hydrate($cachedHeaderRows);
            } else {
                $pengumumanQuery = Pengumuman::query();
                $service = app(PengumumanService::class);
                $service->filterForUser($pengumumanQuery, $user);

                $headerPengumumans = $pengumumanQuery
                    ->where('status', 'published')
                    ->where('is_active', true)
                    ->latest('tanggal_publish')
                    ->take(4)
                    ->get();

                Cache::put(
                    $headerCacheKey,
                    $headerPengumumans->map(static fn ($item) => $item->getAttributes())->all(),
                    60
                );
            }
        } catch (\Throwable) {
            $headerPengumumans = collect();
        }

        $unreadNotifCount = 0;
        $headerNotifikasis = collect();

        if ($user) {
            try {
                $notifKey = Notifikasi::headerCacheKeyForUser((int) $user->id);
                $cachedNotif = Cache::get($notifKey);

                if (is_array($cachedNotif) && isset($cachedNotif['unread'], $cachedNotif['rows'])) {
                    $unreadNotifCount = (int) $cachedNotif['unread'];
                    $headerNotifikasis = Notifikasi::hydrate($cachedNotif['rows']);
                } else {
                    $notifQuery = Notifikasi::ownedBy($user);
                    $unreadNotifCount = (clone $notifQuery)->whereNull('dibaca_pada')->count();
                    $headerNotifikasis = $notifQuery->latest()->take(6)->get();

                    Cache::put(
                        $notifKey,
                        [
                            'unread' => $unreadNotifCount,
                            'rows' => $headerNotifikasis->map(static fn ($item) => $item->getAttributes())->all(),
                        ],
                        60
                    );
                }
            } catch (\Throwable) {
                $notifQuery = Notifikasi::ownedBy($user);
                $unreadNotifCount = (clone $notifQuery)->whereNull('dibaca_pada')->count();
                $headerNotifikasis = $notifQuery->latest()->take(6)->get();
            }
        }

        $payload = [
            'sidebarCounts' => $sidebarCounts,
            'headerPengumumans' => $headerPengumumans,
            'unreadNotifCount' => $unreadNotifCount,
            'headerNotifikasis' => $headerNotifikasis,
        ];

        if ($req instanceof \Illuminate\Http\Request) {
            $reqCache = self::$requestMemo[$req] ?? [];
            $reqCache[$memoKey] = $payload;
            self::$requestMemo[$req] = $reqCache;
        }
        $view->with($payload);
    }
}
