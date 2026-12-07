<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $existingAdmin = User::where('role', 'admin')->first();
        if ($existingAdmin) {
            // Jangan pernah mereset password admin yang sudah ada
            if (($existingAdmin->account_status ?? 'active') !== 'active') {
                $existingAdmin->update(['account_status' => 'active']);
            }
            return;
        }

        $email = trim((string) config('school.admin_initial_email', 'admin@tkit-alkautsar.sch.id'));
        $name = trim((string) config('school.admin_initial_name', 'Administrator TKIT Al-Kautsar'));
        $plainPassword = (string) config('school.admin_initial_password', '');

        $generated = false;
        if ($plainPassword === '') {
            $plainPassword = Str::password(20);
            $generated = true;
        }

        $admin = new User([
            'name' => $name !== '' ? $name : 'Administrator TKIT Al-Kautsar',
            'email' => $email !== '' ? $email : 'admin@tkit-alkautsar.sch.id',
            'password' => Hash::make($plainPassword),
            'account_status' => 'active',
        ]);
        $admin->forceFill([
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();

        if ($generated && $this->command) {
            $this->command->warn('Akun Administrator awal dibuat untuk ' . $email . ' dengan sandi sementara acak: ' . $plainPassword);
            $this->command->warn('Segera masuk dan ganti kata sandi Anda pada menu Ubah Password.');
        }
    }
}
