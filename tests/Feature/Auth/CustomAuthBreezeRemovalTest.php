<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Login as LoginComponent;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\SiswaInvite;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class CustomAuthBreezeRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_guru_and_wali_murid_can_login_with_custom_auth(): void
    {
        $roles = [
            ['role' => 'admin', 'email' => 'admin-custom@tkit.test'],
            ['role' => 'guru', 'email' => 'guru-custom@tkit.test'],
            ['role' => 'wali_murid', 'email' => 'wali-custom@tkit.test'],
        ];

        foreach ($roles as $case) {
            $user = User::factory()->create([
                'email' => $case['email'],
                'password' => Hash::make('Rahasia123!'),
                'account_status' => 'active',
            ]);
            $user->forceFill(['role' => $case['role']])->save();

            $oldSessionId = session()->getId();

            $response = $this->post('/login', [
                'email' => $case['email'],
                'password' => 'Rahasia123!',
            ]);

            $response->assertRedirect(route('dashboard', absolute: false));
            $this->assertAuthenticatedAs($user);
            $this->assertNotSame($oldSessionId, session()->getId());

            $logoutResponse = $this->post('/logout');
            $logoutResponse->assertRedirect('/');
            $this->assertGuest();
        }
    }

    public function test_livewire_login_component_authenticates_and_blocks_wrong_password(): void
    {
        $user = User::factory()->create([
            'email' => 'livewire-login@tkit.test',
            'password' => Hash::make('ValidPass2026!'),
            'account_status' => 'active',
        ]);
        $user->forceFill(['role' => 'guru'])->save();

        Livewire::test(LoginComponent::class)
            ->set('email', 'livewire-login@tkit.test')
            ->set('password', 'SalahPassword!')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();

        Livewire::test(LoginComponent::class)
            ->set('email', 'livewire-login@tkit.test')
            ->set('password', 'ValidPass2026!')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_legacy_bcrypt_password_hashes_remain_fully_compatible(): void
    {
        // Hash Bcrypt $2y$10$ (format standar Laravel Breeze / produksi lama)
        $legacyHash = password_hash('LegacyAkun2024!', PASSWORD_BCRYPT, ['cost' => 10]);
        $this->assertStringStartsWith('$2y$10$', $legacyHash);

        $user = User::factory()->create([
            'email' => 'legacy-user@tkit.test',
            'account_status' => 'active',
        ]);
        // Tulis langsung ke DB agar tidak di-rehash oleh cast 'hashed' sebelum login
        \Illuminate\Support\Facades\DB::table('users')
            ->where('id', $user->id)
            ->update(['password' => $legacyHash, 'role' => 'guru']);

        $response = $this->post('/login', [
            'email' => 'legacy-user@tkit.test',
            'password' => 'LegacyAkun2024!',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_inactive_and_pending_invitation_accounts_are_rejected(): void
    {
        $inactive = User::factory()->create([
            'email' => 'inactive@tkit.test',
            'password' => Hash::make('Password123!'),
            'account_status' => 'inactive',
        ]);
        $inactive->forceFill(['role' => 'guru'])->save();

        $this->post('/login', [
            'email' => 'inactive@tkit.test',
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $pending = User::factory()->create([
            'email' => 'pending@tkit.test',
            'password' => Hash::make('Password123!'),
            'account_status' => 'pending_invitation',
        ]);
        $pending->forceFill(['role' => 'guru'])->save();

        $this->post('/login', [
            'email' => 'pending@tkit.test',
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_rate_limiting_blocks_after_five_failed_attempts(): void
    {
        Event::fake([Lockout::class]);

        $user = User::factory()->create([
            'email' => 'throttle-test@tkit.test',
            'password' => Hash::make('Benar123!'),
            'account_status' => 'active',
        ]);
        $user->forceFill(['role' => 'admin'])->save();

        $throttleKey = strtolower($user->email) . '|127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'SalahTerus!',
            ])->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 wajib terkena lockout & rate limit
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Benar123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        Event::assertDispatched(Lockout::class);

        RateLimiter::clear($throttleKey);
    }

    public function test_role_access_control_enforced_for_admin_guru_and_wali(): void
    {
        $admin = User::factory()->create(['account_status' => 'active']);
        $admin->forceFill(['role' => 'admin'])->save();

        $guru = User::factory()->create(['account_status' => 'active']);
        $guru->forceFill(['role' => 'guru'])->save();
        Guru::create([
            'user_id' => $guru->id,
            'nama_lengkap' => 'Ustadzah Test',
            'nip' => '199001012020012001',
            'email' => $guru->email,
            'status' => 'aktif',
            'is_active' => true,
        ]);

        $wali = User::factory()->create(['account_status' => 'active']);
        $wali->forceFill(['role' => 'wali_murid'])->save();

        // Admin dapat mengakses setup sekolah & tahun ajaran create
        $this->actingAs($admin)->get('/tahun-ajaran/create')->assertOk();

        // Guru ditolak dari rute khusus admin & portal wali (GET redirect ke dashboard, POST -> 403)
        $this->actingAs($guru)->get('/tahun-ajaran/create')->assertRedirect(route('dashboard'))->assertSessionHas('error');
        $this->actingAs($guru)->post('/tahun-ajaran', [])->assertForbidden();
        $this->actingAs($guru)->get('/wali/anak')->assertRedirect(route('dashboard'))->assertSessionHas('error');

        // Wali murid ditolak dari rute guru & admin, tetapi dapat mengakses portal wali
        $this->actingAs($wali)->get('/siswa')->assertRedirect(route('dashboard'))->assertSessionHas('error');
        $this->actingAs($wali)->post('/siswa', [])->assertForbidden();
        $this->actingAs($wali)->get('/gurus')->assertRedirect(route('dashboard'))->assertSessionHas('error');
        $this->actingAs($wali)->get('/wali/anak')->assertOk();
    }

    public function test_registration_email_verification_and_password_reset_work_without_breeze(): void
    {
        Notification::fake();
        Event::fake([Verified::class]);

        $siswa = Siswa::create([
            'nis' => 'TK-TEST-991',
            'nama_lengkap' => 'Ananda Fulan',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        $plainCode = 'TKIT-INVITE-991';
        SiswaInvite::create([
            'siswa_id' => $siswa->id,
            'token_hash' => hash('sha256', $plainCode),
            'target_email' => 'ortu-baru@tkit.test',
            'hubungan' => 'Ibu',
            'expires_at' => now()->addDays(7),
        ]);

        $regResponse = $this->post('/register', [
            'name' => 'Ibu Fulan',
            'email' => 'ortu-baru@tkit.test',
            'password' => 'SandiAman99!',
            'password_confirmation' => 'SandiAman99!',
            'kode_undangan' => $plainCode,
        ]);

        $regResponse->assertRedirect(route('dashboard', absolute: false));
        $user = User::where('email', 'ortu-baru@tkit.test')->firstOrFail();
        $this->assertSame('wali_murid', $user->role);
        $this->assertFalse($user->hasVerifiedEmail());

        // Verifikasi email melalui signed URL
        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );
        $this->actingAs($user)->get($verifyUrl)->assertRedirect(route('dashboard', absolute: false) . '?verified=1');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);

        // Logout & uji reset password
        $this->post('/logout')->assertRedirect('/');
        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $resetResponse = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'SandiBaru88!',
                'password_confirmation' => 'SandiBaru88!',
            ]);
            $resetResponse->assertSessionHasNoErrors()->assertRedirect(route('login'));
            return true;
        });

        $this->assertTrue(Hash::check('SandiBaru88!', $user->fresh()->password));
    }

    public function test_tahun_ajaran_active_safe_with_non_serializable_classes_cache_store(): void
    {
        $ta = \App\Models\TahunAjaran::create([
            'nama' => '2026/2027',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2027-06-20',
        ]);

        $previousDefault = config('cache.default');
        config(['cache.default' => 'file', 'cache.serializable_classes' => false]);

        try {
            \Illuminate\Support\Facades\Cache::forget('tahun_ajaran_active');

            $firstCall = \App\Models\TahunAjaran::active();

            \Illuminate\Support\Facades\DB::flushQueryLog();
            \Illuminate\Support\Facades\DB::enableQueryLog();
            $secondCall = \App\Models\TahunAjaran::active();
            $queries = \Illuminate\Support\Facades\DB::getQueryLog();
            \Illuminate\Support\Facades\DB::disableQueryLog();

            $this->assertCount(0, $queries);
            $this->assertInstanceOf(\App\Models\TahunAjaran::class, $firstCall);
            $this->assertInstanceOf(\App\Models\TahunAjaran::class, $secondCall);
            $this->assertSame($ta->id, $secondCall->id);
            $this->assertSame('2026/2027', $secondCall->nama);
        } finally {
            \Illuminate\Support\Facades\Cache::forget('tahun_ajaran_active');
            config(['cache.default' => $previousDefault]);
        }
    }
}
