<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,        // [NAUFAL]
            AdminSeeder::class,       // [NAUFAL]
            MasterDataSeeder::class,  // [BERSAMA]
            DemoDataSeeder::class,    // [BAGGAS] data contoh, hapus sebelum produksi
            DemoAdminDataSeeder::class, // [NAUFAL] data contoh untuk halaman admin, hapus sebelum produksi
        ]);
    }
}
