<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RenterSeeder extends Seeder
{
    public function run(): void
    {
        $roleId = DB::table('roles')->where('name', 'renter')->value('id');
        $now = now();

        $renters = [
            ['name' => 'Arkan Ghaisan', 'email' => 'arkan@courtside.test', 'password' => '12345678', 'phone' => '081200000001'],
            ['name' => 'Budi Santoso', 'email' => 'budi@courtside.test', 'phone' => '081200000002'],
            ['name' => 'Citra Lestari', 'email' => 'citra@courtside.test', 'phone' => '081200000003'],
            ['name' => 'Dimas Pratama', 'email' => 'dimas@courtside.test', 'phone' => '081200000004'],
        ];

        foreach ($renters as $renter) {
            DB::table('users')->updateOrInsert(
                ['email' => $renter['email']],
                [
                    'role_id' => $roleId,
                    'name' => $renter['name'],
                    'phone' => $renter['phone'],
                    'password' => Hash::make($renter['password'] ?? 'password'),
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}