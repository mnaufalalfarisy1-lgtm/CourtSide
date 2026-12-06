<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** [NAUFAL] Akun admin awal. Ganti password setelah login pertama. */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $roleId = DB::table('roles')->where('name', 'admin')->value('id');

        DB::table('users')->updateOrInsert(
            ['email' => 'admin@courtside.test'],
            [
                'role_id'     => $roleId,
                'name'        => 'Naufal',
                'password'    => Hash::make('password'),
                'status'      => 'active',
                'verified_at' => now(),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]
        );
    }
}