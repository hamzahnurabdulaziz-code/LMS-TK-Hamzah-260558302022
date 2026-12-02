<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin', 'account_status' => 'active']);
        $siswa = \App\Models\Siswa::create([
            'nis' => 'REG-TEST-01',
            'nama_lengkap' => 'Santri Registrasi',
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'status' => 'aktif',
        ]);
        $generated = \App\Models\SiswaInvite::generateForSiswa($siswa, $admin, 'test@example.com', 'Ayah');

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'kode_undangan' => $generated['code'],
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
