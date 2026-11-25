<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordVisibilityEyeToggleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TEST 01: Password secara default tersembunyi dengan input type="password".
     */
    public function test_01_password_secara_default_tersembunyi(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Memastikan input berstatus password secara bawaan dan memiliki kontrol Alpine
        $response->assertSee('type="password"', false);
        $response->assertSee('x-data="{ show: false }"', false);
        $response->assertSee(':type="show ? \'text\' : \'password\'"', false);
    }

    /**
     * TEST 02: Ikon mata dan atribut visibilitas tersedia pada formulir login.
     */
    public function test_02_ikon_mata_dan_atribut_visibilitas_tersedia_di_login(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Memastikan tombol mata memiliki label aksesibilitas dan atribut aria-pressed
        $response->assertSee('aria-label="Lihat kata sandi"', false);
        $response->assertSee(':aria-pressed="show ? \'true\' : \'false\'"', false);
        $response->assertSee('x-show="!show"', false);
        $response->assertSee('x-show="show"', false);
    }

    /**
     * TEST 03: Tombol mata menggunakan state lokal Alpine.js tanpa network round-trip.
     */
    public function test_03_tombol_mata_menggunakan_state_lokal_alpine_tanpa_server_roundtrip(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Memastikan tombol mata tidak memicu wire:click yang mengirim request HTTP ke server
        $response->assertSee('@click="show = !show"', false);
        $response->assertDontSee('wire:click="togglePasswordVisibility"', false);
    }

    /**
     * TEST 04: Tombol mata memiliki type="button" sehingga tidak mengirim form.
     */
    public function test_04_tombol_mata_memiliki_type_button_sehingga_tidak_mengirim_form(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Memastikan tombol toggle adalah type="button", bukan type="submit"
        $response->assertSee('type="button"', false);
        $response->assertSee('title="Lihat/Sembunyikan kata sandi"', false);
    }

    /**
     * TEST 05: Input terikat ke wire:model Livewire dan nilai tidak hilang saat interaksi.
     */
    public function test_05_input_terikat_ke_wire_model_dan_nilai_tidak_hilang(): void
    {
        $component = Livewire::test(\App\Livewire\Auth\Login::class)
            ->set('email', 'admin@tkit-alkautsar.sch.id')
            ->set('password', 'RahasiaSekolah2026!');

        $this->assertSame('RahasiaSekolah2026!', $component->get('password'));
        $this->assertSame('admin@tkit-alkautsar.sch.id', $component->get('email'));
    }

    /**
     * TEST 06: Tombol mata dapat dioperasikan menggunakan keyboard (aksesibilitas).
     */
    public function test_06_tombol_mata_dapat_dioperasikan_melalui_keyboard(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Memastikan elemen tombol memiliki tabindex="0" dan focus ring untuk aksesibilitas keyboard
        $response->assertSee('tabindex="0"', false);
        $response->assertSee('focus:outline-hidden', false);
    }

    /**
     * TEST 07: Desain responsif dan padding kanan mencegah karakter kata sandi tertutup tombol.
     */
    public function test_07_desain_responsif_dan_padding_mencegah_teks_tertutup(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Memastikan kelas pe-10 / pe-11 diterapkan agar teks pengguna tidak bertabrakan dengan ikon
        $response->assertSee('pe-10', false);
        $response->assertSee('absolute inset-y-0 right-0', false);
    }

    /**
     * TEST 08: Autentikasi berhasil untuk seluruh peran (Admin, Guru, Wali Murid).
     */
    public function test_08_autentikasi_berhasil_untuk_seluruh_peran(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.test@tkit-alkautsar.sch.id',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $guru = User::factory()->create([
            'email' => 'guru.test@tkit-alkautsar.sch.id',
            'role' => 'guru',
            'password' => bcrypt('password123'),
        ]);

        $wali = User::factory()->create([
            'email' => 'wali.test@tkit-alkautsar.sch.id',
            'role' => 'wali_murid',
            'password' => bcrypt('password123'),
        ]);

        // Login Admin
        $resAdmin = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ]);
        $resAdmin->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
        Auth::logout();

        // Login Guru
        $resGuru = $this->post('/login', [
            'email' => $guru->email,
            'password' => 'password123',
        ]);
        $resGuru->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($guru);
        Auth::logout();

        // Login Wali Murid
        $resWali = $this->post('/login', [
            'email' => $wali->email,
            'password' => 'password123',
        ]);
        $resWali->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($wali);
        Auth::logout();
    }

    /**
     * TEST 09: Kredensial salah menghasilkan pesan validasi yang benar tanpa membocorkan data.
     */
    public function test_09_kredensial_salah_menghasilkan_pesan_validasi_yang_benar(): void
    {
        $user = User::factory()->create([
            'email' => 'pengguna.salah@tkit-alkautsar.sch.id',
            'password' => bcrypt('passwordAsli123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'passwordSalahKetik',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /**
     * TEST 10: Kata sandi tidak pernah tercatat di log aplikasi (zero plaintext logging).
     */
    public function test_10_kata_sandi_tidak_pernah_tercatat_di_log(): void
    {
        $sensitivePassword = 'SangatRahasia_TKIT_2026!';

        // Mengirimkan permintaan login
        $this->post('/login', [
            'email' => 'nonexistent@tkit-alkautsar.sch.id',
            'password' => $sensitivePassword,
        ]);

        // Periksa log file Laravel jika ada
        $logPath = storage_path('logs/laravel.log');
        if (file_exists($logPath)) {
            $logContent = file_get_contents($logPath);
            $this->assertStringNotContainsString(
                $sensitivePassword,
                $logContent,
                'Kata sandi sensitif tidak boleh tercatat di storage/logs/laravel.log!'
            );
        } else {
            $this->assertTrue(true);
        }
    }

    /**
     * TEST 11: Tombol mata tersedia pada halaman registrasi akun baru dan konfirmasi kata sandi.
     */
    public function test_11_tombol_mata_tersedia_pada_registrasi_dan_konfirmasi_password(): void
    {
        // 1. Registrasi
        $regResponse = $this->get('/register');
        $regResponse->assertStatus(200);
        $regResponse->assertSee('name="password"', false);
        $regResponse->assertSee('name="password_confirmation"', false);
        $regResponse->assertSee('x-data="{ show: false }"', false);

        // 2. Konfirmasi Password
        $user = User::factory()->create();
        $confResponse = $this->actingAs($user)->get('/confirm-password');
        $confResponse->assertStatus(200);
        $confResponse->assertSee('x-data="{ show: false }"', false);
        $confResponse->assertSee(':type="show ? \'text\' : \'password\'"', false);
    }

    /**
     * TEST 12: Tombol mata tersedia pada formulir ubah kata sandi profil dan reset password.
     */
    public function test_12_tombol_mata_tersedia_pada_ubah_password_dan_reset_password(): void
    {
        // 1. Ubah Password Akun
        $user = User::factory()->create();
        $changeResponse = $this->actingAs($user)->get(route('password.change'));
        $changeResponse->assertStatus(200);
        $changeResponse->assertSee('name="current_password"', false);
        $changeResponse->assertSee('name="password"', false);
        $changeResponse->assertSee('name="password_confirmation"', false);
        $changeResponse->assertSee('x-data="{ show: false }"', false);

        // 2. Reset Password (dilakukan dalam keadaan unauthenticated / guest)
        Auth::logout();
        $resetResponse = $this->get('/reset-password/dummy-token-abc?email=' . urlencode($user->email));
        $resetResponse->assertStatus(200);
        $resetResponse->assertSee('x-data="{ show: false }"', false);
    }
}
