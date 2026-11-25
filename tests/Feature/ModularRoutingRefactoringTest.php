<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ModularRoutingRefactoringTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $guruUser;
    private User $waliUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::where('email', 'admin@tkit-alkautsar.sch.id')->firstOrFail();
        $this->guruUser = User::where('email', 'fatimah@tkit-alkautsar.sch.id')->firstOrFail();
        $this->waliUser = User::where('email', 'wali@tkit-alkautsar.sch.id')->firstOrFail();
    }

    /**
     * Test 01: Verifikasi seluruh file routing modular tersedia di direktori routes/
     */
    public function test01SemuaFileRoutingModularTersedia(): void
    {
        $base = base_path('routes');

        $this->assertFileExists($base . '/web.php');
        $this->assertFileExists($base . '/auth.php');
        $this->assertFileExists($base . '/admin.php');
        $this->assertFileExists($base . '/user.php');
        $this->assertFileExists($base . '/guru.php');
        $this->assertFileExists($base . '/wali.php');
        $this->assertFileExists($base . '/console.php');
    }

    /**
     * Test 02: Route Root / mengarahkan Guest ke Login dan User Login ke Dashboard
     */
    public function test02RootRedirectKeLoginUntukGuestDanKeDashboardUntukAuth(): void
    {
        // Guest
        $guestResponse = $this->get('/');
        $guestResponse->assertRedirect(route('login'));

        // Authenticated
        $authResponse = $this->actingAs($this->guruUser)->get('/');
        $authResponse->assertRedirect(route('dashboard'));
    }

    /**
     * Test 03: Auth Routes (routes/auth.php): Login, Registrasi, Forgot Password, Change Password
     */
    public function test03AuthRoutesBerfungsiDenganBenar(): void
    {
        // Guest routes
        $this->get(route('login'))->assertStatus(200);
        $this->get(route('register'))->assertStatus(200);
        $this->get(route('password.request'))->assertStatus(200);

        // Authenticated routes
        $this->actingAs($this->guruUser)
            ->get(route('password.change'))
            ->assertStatus(200);

        // Signed email verification URL
        $signedUrl = URL::signedRoute('profile.email.verify', ['user' => $this->guruUser->id]);
        $this->assertNotEmpty($signedUrl);
    }

    /**
     * Test 04: User Routes (routes/user.php): Dashboard, Profile, Pengumuman Publik
     */
    public function test04UserRoutesDapatDiaksesSemuaRoleTerautentikasi(): void
    {
        foreach ([$this->adminUser, $this->guruUser, $this->waliUser] as $user) {
            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertStatus(200);

            $this->actingAs($user)
                ->get(route('profile.edit'))
                ->assertStatus(200);

            $this->actingAs($user)
                ->get(route('pengumuman.index'))
                ->assertStatus(200);
        }
    }

    /**
     * Test 05: Admin Routes (routes/admin.php): Master Guru, Kelas, Tahun Ajaran
     */
    public function test05AdminRoutesDapatDiaksesAdminDanDitolakUntukWali(): void
    {
        // Admin dapat mengakses
        $this->actingAs($this->adminUser)
            ->get(route('gurus.index'))
            ->assertStatus(200);

        $this->actingAs($this->adminUser)
            ->get(route('kelas.index'))
            ->assertStatus(200);

        $this->actingAs($this->adminUser)
            ->get(route('tahun-ajaran.index'))
            ->assertStatus(200);

        // Wali murid ditolak (redirect dengan error atau 403)
        $waliResponse = $this->actingAs($this->waliUser)->get(route('gurus.index'));
        $this->assertTrue(in_array($waliResponse->status(), [302, 403]));
    }

    /**
     * Test 06: Guru Routes (routes/guru.php): Siswa, Kegiatan, Penilaian, Rapor, Absensi, AI Asisten
     */
    public function test06GuruRoutesDapatDiaksesGuruDanDitolakUntukWali(): void
    {
        // Guru dapat mengakses
        $this->actingAs($this->guruUser)
            ->get(route('siswa.index'))
            ->assertStatus(200);

        $this->actingAs($this->guruUser)
            ->get(route('kegiatan.index'))
            ->assertStatus(200);

        $this->actingAs($this->guruUser)
            ->get(route('penilaian.index'))
            ->assertStatus(200);

        $this->actingAs($this->guruUser)
            ->get(route('rapor.index'))
            ->assertStatus(200);

        $this->actingAs($this->guruUser)
            ->get(route('absensi.index'))
            ->assertStatus(200);

        $this->actingAs($this->guruUser)
            ->get(route('ai-asisten.index'))
            ->assertStatus(200);

        // Wali murid ditolak
        $waliResponse = $this->actingAs($this->waliUser)->get(route('siswa.index'));
        $this->assertTrue(in_array($waliResponse->status(), [302, 403]));
    }

    /**
     * Test 07: Wali Murid Routes (routes/wali.php): Portal Wali Murid
     */
    public function test07WaliRoutesDapatDiaksesWaliDanDitolakUntukGuest(): void
    {
        // Guest ditolak ke halaman wali
        $this->get(route('wali.anak'))->assertRedirect(route('login'));

        // Wali murid dapat mengakses
        $this->actingAs($this->waliUser)
            ->get(route('wali.anak'))
            ->assertStatus(200);

        $this->actingAs($this->waliUser)
            ->get(route('wali.absensi'))
            ->assertStatus(200);

        $this->actingAs($this->waliUser)
            ->get(route('wali.jadwal'))
            ->assertStatus(200);

        $this->actingAs($this->waliUser)
            ->get(route('wali.pengumuman'))
            ->assertStatus(200);

        $this->actingAs($this->waliUser)
            ->get(route('wali.notifikasi'))
            ->assertStatus(200);
    }

    /**
     * Test 08: Demo Login Route terproteksi hanya pada local & testing
     */
    public function test08DemoLoginRouteBerfungsiPadaLingkunganTesting(): void
    {
        $response = $this->get('/demo-login/admin');
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->adminUser);

        $responseGuru = $this->get('/demo-login/guru');
        $responseGuru->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->guruUser);

        $responseWali = $this->get('/demo-login/wali');
        $responseWali->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->waliUser);
    }

    /**
     * Test 09: Internal Health Check Route dapat diakses
     */
    public function test09InternalHealthCheckRouteBerfungsi(): void
    {
        $response = $this->get(route('internal.health'));
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'timestamp',
            'checks',
        ]);
    }

    /**
     * Test 10: Seluruh Named Routes Kritis Dapat Diresolusi Tanpa Error
     */
    public function test10SeluruhNamedRoutesKritisDapatDiresolusi(): void
    {
        $criticalNamedRoutes = [
            'dashboard',
            'login',
            'register',
            'password.request',
            'password.change',
            'profile.edit',
            'gurus.index',
            'kelas.index',
            'tahun-ajaran.index',
            'siswa.index',
            'kegiatan.index',
            'penilaian.index',
            'penilaian.rekap',
            'rapor.index',
            'perkembangan.index',
            'absensi.index',
            'pengumuman.index',
            'laporan.index',
            'ai-asisten.index',
            'wali.anak',
            'wali.absensi',
            'wali.perkembangan',
            'wali.rapor',
            'wali.jadwal',
            'wali.pengumuman',
            'wali.notifikasi',
            'internal.health',
        ];

        foreach ($criticalNamedRoutes as $routeName) {
            $this->assertTrue(
                Route::has($routeName),
                "Named route '{$routeName}' harus terdefinisi dan dapat diresolusi."
            );
        }
    }
}
