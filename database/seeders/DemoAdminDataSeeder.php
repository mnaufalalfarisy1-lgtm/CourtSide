<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Sport;
use App\Models\Venue;
use App\Models\Voucher;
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

        // 4 voucher contoh untuk halaman admin voucher
        $vouchers = [
            [
                'code'           => 'HEMAT20',
                'title'          => 'Diskon 20% Booking Pertama',
                'discount_type'  => 'percent',
                'discount_value' => 20,
                'quota'          => 100,
                'starts_at'      => '2026-12-01',
                'ends_at'        => '2027-01-31',
                'is_active'      => true,
            ],
            [
                'code'           => 'POTONGAN25K',
                'title'          => 'Potongan Rp 25.000 Akhir Pekan',
                'discount_type'  => 'fixed',
                'discount_value' => 25000,
                'quota'          => 50,
                'starts_at'      => '2026-12-01',
                'ends_at'        => '2027-02-28',
                'is_active'      => true,
            ],
            [
                'code'           => 'MABAR10',
                'title'          => 'Promo Mabar Komunitas 10%',
                'discount_type'  => 'percent',
                'discount_value' => 10,
                'quota'          => 200,
                'starts_at'      => '2026-12-15',
                'ends_at'        => '2027-03-31',
                'is_active'      => true,
            ],
            [
                'code'           => 'PROMO15K',
                'title'          => 'Promo Bulan Lalu (Nonaktif)',
                'discount_type'  => 'fixed',
                'discount_value' => 15000,
                'quota'          => 30,
                'starts_at'      => '2026-10-01',
                'ends_at'        => '2026-11-30',
                'is_active'      => false,
            ],
        ];

        foreach ($vouchers as $item) {
            Voucher::firstOrCreate(
                ['code' => $item['code']],
                $item
            );
        }

        // 3 event contoh untuk halaman admin event
        $firstSport = Sport::orderBy('id')->first();
        if ($firstSport) {
            $futsalId = Sport::where('name', 'Futsal')->value('id') ?? $firstSport->id;
            $basketId = Sport::where('name', 'Basket')->value('id') ?? $firstSport->id;
            $badmintonId = Sport::where('name', 'Badminton')->value('id') ?? $firstSport->id;

            $futsalVenueId = Venue::where('status', 'active')->where('sport_id', $futsalId)->value('id');
            $badmintonVenueId = Venue::where('status', 'active')->where('sport_id', $badmintonId)->value('id');

            $events = [
                [
                    'title'            => 'Turnamen Futsal Courtside Cup',
                    'sport_id'         => $futsalId,
                    'venue_id'         => $futsalVenueId,
                    'event_date'       => '2027-01-17',
                    'registration_fee' => 150000,
                    'max_participants' => 16,
                    'status'           => 'open',
                    'description'      => 'Turnamen futsal antar tim amatir dengan sistem gugur.',
                ],
                [
                    'title'            => 'Coaching Clinic Basket Dasar',
                    'sport_id'         => $basketId,
                    'venue_id'         => null,
                    'event_date'       => '2027-01-24',
                    'registration_fee' => 0,
                    'max_participants' => 40,
                    'status'           => 'draft',
                    'description'      => 'Sesi latihan dasar dribble dan shooting bersama pelatih komunitas.',
                ],
                [
                    'title'            => 'Mini Liga Badminton Akhir Tahun',
                    'sport_id'         => $badmintonId,
                    'venue_id'         => $badmintonVenueId,
                    'event_date'       => '2026-12-12',
                    'registration_fee' => 50000,
                    'max_participants' => 32,
                    'status'           => 'closed',
                    'description'      => 'Pertandingan ganda putra dan campuran tingkat hobi.',
                ],
            ];

            foreach ($events as $item) {
                Event::firstOrCreate(
                    ['title' => $item['title']],
                    $item
                );
            }
        }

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
