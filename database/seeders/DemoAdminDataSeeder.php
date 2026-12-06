<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * [NAUFAL] Data contoh supaya halaman admin ada isinya: satu pemilik yang menunggu verifikasi,
 * satu penyewa yang diblokir, dan satu lapangan yang diblokir admin (lengkap dengan alasan).
 * Dijalankan setelah DemoDataSeeder (butuh owner@courtside.test). Aman dijalankan ulang.
 */
class DemoAdminDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $role = fn (string $name) => DB::table('roles')->where('name', $name)->value('id');

        $user = fn (string $name, string $email, string $roleName, string $status) => DB::table('users')->updateOrInsert(
            ['email' => $email],
            [
                'role_id'    => $role($roleName),
                'name'       => $name,
                'password'   => Hash::make('password'),
                'status'     => $status,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $user('Pemilik Baru', 'owner.baru@courtside.test', 'owner', 'pending');
        $user('Penyewa Diblokir', 'renter.blokir@courtside.test', 'renter', 'suspended');

        $ownerId = DB::table('users')->where('email', 'owner@courtside.test')->value('id');
        $adminId = DB::table('users')->where('email', 'admin@courtside.test')->value('id');
        $sportId = DB::table('sports')->where('name', 'Basket')->value('id');

        if (! $ownerId || ! $sportId) {
            return;
        }

        DB::table('venues')->updateOrInsert(['slug' => 'lapangan-basket-sudirman'], [
            'owner_id'        => $ownerId,
            'sport_id'        => $sportId,
            'name'            => 'Lapangan Basket Sudirman',
            'description'     => 'Lapangan basket outdoor, buka setiap hari.',
            'address'         => 'Jl. Sudirman No. 8',
            'city'            => 'Bandung',
            'price_per_hour'  => 120000,
            'open_time'       => '08:00:00',
            'close_time'      => '22:00:00',
            'status'          => 'blocked',
            'moderation_note' => 'Foto lapangan tidak sesuai kondisi asli menurut laporan penyewa. Perbarui foto lalu hubungi admin.',
            'moderated_by'    => $adminId,
            'moderated_at'    => $now,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
    }
}
