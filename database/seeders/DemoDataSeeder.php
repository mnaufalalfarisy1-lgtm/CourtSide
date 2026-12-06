<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * [BAGGAS] Data contoh agar modul Booking bisa dicoba tanpa menunggu modul lain.
 * Hapus baris DemoDataSeeder di DatabaseSeeder sebelum produksi.
 *
 * Akun (password: "password"):
 *   owner@courtside.test   (Pemilik Lapangan)
 *   renter@courtside.test  (Penyewa)
 *   renter2@courtside.test (Penyewa)
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // aman dijalankan ulang: lewati bila data contoh sudah ada
        if (DB::table('users')->where('email', 'owner@courtside.test')->exists()) {
            return;
        }

        $now = now();
        $password = Hash::make('password');
        $role = fn (string $name) => DB::table('roles')->where('name', $name)->value('id');
        $sport = fn (string $name) => DB::table('sports')->where('name', $name)->value('id');

        $user = function (string $name, string $email, string $roleName, ?string $phone) use ($now, $password, $role) {
            return DB::table('users')->insertGetId([
                'role_id'     => $role($roleName),
                'name'        => $name,
                'email'       => $email,
                'password'    => $password,
                'phone'       => $phone,
                'status'      => 'active',
                'verified_at' => $now,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        };

        $owner1 = $user('Bagja', 'owner@courtside.test', 'owner', '081200000001');
        $renter1 = $user('Baggas', 'renter@courtside.test', 'renter', '081200000003');
        $renter2 = $user('Arkan', 'renter2@courtside.test', 'renter', '081200000004');

        $facility = fn (string $name) => DB::table('facilities')->where('name', $name)->value('id');

        $venues = [
            ['owner' => $owner1, 'sport' => 'Futsal', 'name' => 'Arena Garuda Futsal', 'slug' => 'arena-garuda-futsal',
             'city' => 'Bandung', 'address' => 'Jl. Dipatiukur No. 21', 'price' => 150000, 'open' => '08:00:00', 'close' => '23:00:00',
             'desc' => 'Lapangan futsal indoor berlantai vinyl standar turnamen dengan pencahayaan LED.',
             'fac' => ['Parkir', 'Toilet', 'Kantin', 'Musholla', 'Ruang Ganti']],
            ['owner' => $owner1, 'sport' => 'Basket', 'name' => 'Hoops Point Basketball Court', 'slug' => 'hoops-point-basketball-court',
             'city' => 'Bandung', 'address' => 'Jl. Setiabudi No. 105', 'price' => 200000, 'open' => '09:00:00', 'close' => '22:00:00',
             'desc' => 'Lapangan basket full-court outdoor beratap, ring standar FIBA, tribun 80 kursi.',
             'fac' => ['Parkir', 'Toilet', 'Tribun', 'Wi-Fi']],
            ['owner' => $owner1, 'sport' => 'Badminton', 'name' => 'Smash Hall Badminton', 'slug' => 'smash-hall-badminton',
             'city' => 'Jakarta', 'address' => 'Jl. Kebayoran Baru No. 8', 'price' => 70000, 'open' => '07:00:00', 'close' => '22:00:00',
             'desc' => 'Enam lapangan badminton karpet BWF, AC, dan ruang tunggu nyaman.',
             'fac' => ['Parkir', 'Toilet', 'Kantin', 'Ruang Ganti', 'Wi-Fi']],
            ['owner' => $owner1, 'sport' => 'Mini Soccer', 'name' => 'Green Pitch Mini Soccer', 'slug' => 'green-pitch-mini-soccer',
             'city' => 'Jakarta', 'address' => 'Jl. TB Simatupang No. 77', 'price' => 400000, 'open' => '08:00:00', 'close' => '23:00:00',
             'desc' => 'Mini soccer rumput sintetis ukuran 25x45 meter, lampu sorot, dan area parkir luas.',
             'fac' => ['Parkir', 'Toilet', 'Kantin', 'Musholla', 'Tribun']],
            ['owner' => $owner1, 'sport' => 'Voli', 'name' => 'Spike Arena Voli', 'slug' => 'spike-arena-voli',
             'city' => 'Surabaya', 'address' => 'Jl. Raya Darmo No. 140', 'price' => 120000, 'open' => '10:00:00', 'close' => '21:00:00',
             'desc' => 'Lapangan voli indoor lantai kayu, net dan bola tersedia.',
             'fac' => ['Parkir', 'Toilet', 'Musholla']],
            ['owner' => $owner1, 'sport' => 'Tenis', 'name' => 'Baseline Tennis Club', 'slug' => 'baseline-tennis-club',
             'city' => 'Surabaya', 'address' => 'Jl. Ngagel Jaya No. 3', 'price' => 180000, 'open' => '06:00:00', 'close' => '20:00:00',
             'desc' => 'Dua lapangan tenis hard court dengan penerangan malam.',
             'fac' => ['Parkir', 'Toilet', 'Kantin', 'Ruang Ganti']],
        ];

        $venueIds = [];
        foreach ($venues as $v) {
            $id = DB::table('venues')->insertGetId([
                'owner_id'       => $v['owner'],
                'sport_id'       => $sport($v['sport']),
                'name'           => $v['name'],
                'slug'           => $v['slug'],
                'description'    => $v['desc'],
                'address'        => $v['address'],
                'city'           => $v['city'],
                'price_per_hour' => $v['price'],
                'open_time'      => $v['open'],
                'close_time'     => $v['close'],
                'status'         => 'active',
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $venueIds[$v['slug']] = $id;

            foreach ($v['fac'] as $facName) {
                DB::table('venue_facility')->insert(['venue_id' => $id, 'facility_id' => $facility($facName)]);
            }
        }

        $garuda = $venueIds['arena-garuda-futsal'];
        $hoops = $venueIds['hoops-point-basketball-court'];
        $smash = $venueIds['smash-hall-badminton'];

        // Jadwal diblokir pemilik: Garuda ditutup 18:00-20:00 besok (maintenance)
        DB::table('venue_blocks')->insert([
            'venue_id'   => $garuda,
            'block_date' => $now->copy()->addDay()->toDateString(),
            'start_time' => '18:00:00',
            'end_time'   => '20:00:00',
            'reason'     => 'Perawatan lantai',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $seq = 0;
        $addBooking = function (int $userId, int $venueId, int $price, string $date, string $start, string $end, string $status, string $payment, ?string $method) use (&$seq, $now) {
            $seq++;
            $hours = (strtotime("1970-01-01 $end") - strtotime("1970-01-01 $start")) / 3600;

            return DB::table('bookings')->insertGetId([
                'code'           => 'CS-' . $now->format('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'user_id'        => $userId,
                'venue_id'       => $venueId,
                'booking_date'   => $date,
                'start_time'     => $start,
                'end_time'       => $end,
                'price_per_hour' => $price,
                'total_price'    => $price * $hours,
                'payment_status' => $payment,
                'payment_method' => $method,
                'paid_at'        => $payment === 'paid' ? $now : null,
                'status'         => $status,
                'confirmed_at'   => in_array($status, ['confirmed', 'completed'], true) ? $now : null,
                'cancelled_at'   => $status === 'cancelled' ? $now : null,
                'cancel_reason'  => $status === 'cancelled' ? 'Dibatalkan oleh penyewa' : null,
                'created_at'     => $now->copy()->subDays(5),
                'updated_at'     => $now,
            ]);
        };

        // Riwayat selesai + ulasan
        $done1 = $addBooking($renter1, $garuda, 150000, $now->copy()->subDays(4)->toDateString(), '19:00:00', '21:00:00', 'completed', 'paid', 'transfer');
        $done2 = $addBooking($renter2, $garuda, 150000, $now->copy()->subDays(3)->toDateString(), '20:00:00', '21:00:00', 'completed', 'paid', 'ewallet');
        $done3 = $addBooking($renter1, $smash, 70000, $now->copy()->subDays(2)->toDateString(), '16:00:00', '17:00:00', 'completed', 'paid', 'cash');
        $done4 = $addBooking($renter1, $hoops, 200000, $now->copy()->subDays(1)->toDateString(), '17:00:00', '19:00:00', 'completed', 'paid', 'ewallet');

        DB::table('reviews')->insert([
            ['booking_id' => $done1, 'user_id' => $renter1, 'venue_id' => $garuda, 'rating' => 5, 'comment' => 'Lantai bagus, lampu terang, pemilik ramah.', 'created_at' => $now, 'updated_at' => $now],
            ['booking_id' => $done2, 'user_id' => $renter2, 'venue_id' => $garuda, 'rating' => 4, 'comment' => 'Nyaman, parkir agak penuh saat malam.', 'created_at' => $now, 'updated_at' => $now],
            ['booking_id' => $done3, 'user_id' => $renter1, 'venue_id' => $smash, 'rating' => 5, 'comment' => 'Karpet bagus dan AC dingin.', 'created_at' => $now, 'updated_at' => $now],
        ]);
        // $done4 sengaja belum diulas supaya form ulasan bisa dicoba.

        // Booking mendatang
        $addBooking($renter1, $hoops, 200000, $now->copy()->addDays(3)->toDateString(), '19:00:00', '21:00:00', 'confirmed', 'paid', 'transfer');
        $addBooking($renter2, $smash, 70000, $now->copy()->addDays(2)->toDateString(), '18:00:00', '19:00:00', 'waiting_confirmation', 'paid', 'ewallet');
        $addBooking($renter1, $smash, 70000, $now->copy()->addDays(5)->toDateString(), '09:00:00', '10:00:00', 'waiting_confirmation', 'paid', 'transfer');
        $addBooking($renter1, $garuda, 150000, $now->copy()->addDays(6)->toDateString(), '10:00:00', '11:00:00', 'cancelled', 'unpaid', null);
    }
}