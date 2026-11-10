<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');
    }

    public function test_change_password_screen_can_be_rendered(): void
    {
        $user = User::factory()->create(['role' => 'guru']);

        $response = $this
            ->actingAs($user)
            ->get('/change-password');

        $response->assertOk();
        $response->assertSee('Ubah Kata Sandi');
    }

    public function test_user_can_change_password_from_change_password_page(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/change-password')
            ->put('/change-password', [
                'current_password' => 'password123',
                'password' => 'newSecret99!',
                'password_confirmation' => 'newSecret99!',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/change-password');

        $this->assertTrue(Hash::check('newSecret99!', $user->refresh()->password));
    }

    public function test_change_password_fails_with_invalid_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/change-password')
            ->put('/change-password', [
                'current_password' => 'wrongpassword',
                'password' => 'newSecret99!',
                'password_confirmation' => 'newSecret99!',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/change-password');

        $this->assertFalse(Hash::check('newSecret99!', $user->refresh()->password));
    }
}

