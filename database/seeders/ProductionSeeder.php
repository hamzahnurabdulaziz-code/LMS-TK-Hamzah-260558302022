<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    /**
     * Seeder khusus instalasi bersih database Production.
     * Tidak pernah memasukkan data dummy Guru, Siswa, Kelas, Absensi, Penilaian, atau Rapor.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminSeeder::class,
            ReferenceDataSeeder::class,
        ]);
    }
}
