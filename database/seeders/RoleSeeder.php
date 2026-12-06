<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** [NAUFAL] */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        foreach ([
            ['admin',  'Admin'],
            ['owner',  'Pemilik Lapangan'],
            ['renter', 'Penyewa'],
        ] as [$name, $label]) {
            DB::table('roles')->updateOrInsert(
                ['name' => $name],
                ['label' => $label, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }
}
