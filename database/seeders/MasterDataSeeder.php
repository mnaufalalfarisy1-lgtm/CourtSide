<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** [BERSAMA] Olahraga & fasilitas */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach (['Futsal', 'Basket', 'Badminton', 'Mini Soccer', 'Voli', 'Tenis'] as $name) {
            DB::table('sports')->updateOrInsert(
                ['name' => $name],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }

        foreach ([
            'Parkir' => 'car', 'Toilet' => 'toilet', 'Kantin' => 'utensils',
            'Musholla' => 'moon', 'Ruang Ganti' => 'shirt', 'Wi-Fi' => 'wifi', 'Tribun' => 'users',
        ] as $name => $icon) {
            DB::table('facilities')->updateOrInsert(
                ['name' => $name],
                ['icon' => $icon, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }
}
