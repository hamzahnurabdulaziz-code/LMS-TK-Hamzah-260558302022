<?php

namespace Database\Seeders;

use App\Models\SchoolSetting;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        SchoolSetting::firstOrCreate(
            ['key' => 'system_roles'],
            [
                'value' => json_encode(['admin', 'guru', 'wali_murid']),
                'group' => 'security',
            ]
        );
    }
}
