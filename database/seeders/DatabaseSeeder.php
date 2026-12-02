<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Memilih seeder sesuai lingkungan database secara aman:
     * - Production / database operasional -> ProductionSeeder (tanpa data dummy)
     * - Demo / Testing / Local terisolasi -> RoleSeeder + ReferenceDataSeeder + DemoSeeder
     */
    public function run(): void
    {
        $connectionName = DB::getDefaultConnection();
        $databaseName = (string) DB::connection()->getDatabaseName();

        if (
            app()->environment('production')
            || $connectionName === 'mysql_production'
            || in_array($databaseName, ['sistem_informasi_tkit_production', 'sistem_informasi_tkit'], true)
        ) {
            $this->call(ProductionSeeder::class);
            return;
        }

        $this->call([
            RoleSeeder::class,
            ReferenceDataSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
