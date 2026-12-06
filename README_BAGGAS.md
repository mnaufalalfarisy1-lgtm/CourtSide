# Courtside – Modul Booking (Baggas) digabung ke proyek Arkan

Tampilan memakai **Bootstrap 5** yang sama dengan modul Komunitas (navbar gelap, card, `btn-dark`).

## Cara menjalankan
```
composer install
cp .env.example .env && php artisan key:generate   # atur DB_* ke MySQL 8.0.16+
php artisan migrate:fresh --seed
php artisan serve
php artisan test          # 21 test, semua lolos
```
Akun contoh (password: `password`):
| Email | Role |
|---|---|
| renter@courtside.test | Penyewa (Baggas) |
| renter2@courtside.test | Penyewa |
| owner@courtside.test | Pemilik Lapangan |
| admin@courtside.test | Admin |

Pindah akun cepat lewat dropdown "Akun" di navbar (punya Arkan, sekarang juga menampilkan pemilik), atau lewat halaman `/login`.

## Halaman modul Booking
| URL | Fungsi |
|---|---|
| `/lapangan` | Cari & filter lapangan (olahraga, kota, harga, fasilitas, urutan) |
| `/lapangan/{slug}` | Detail lapangan, pilih tanggal & slot, pesan |
| `/booking` | Riwayat booking (tab Semua / Aktif / Selesai / Dibatalkan) |
| `/booking/{kode}` | Detail, bayar (simulasi), ubah jadwal, batalkan, ulasan |
| `/pemilik/pesanan` | Pesanan masuk pemilik: terima / tolak |

Alur status: Menunggu Pembayaran → Menunggu Konfirmasi → Dikonfirmasi → Selesai, atau Dibatalkan.
Aturan: booking belum dibayar batal otomatis setelah 30 menit; maksimal 4 jam per booking dan 30 hari ke depan;
booking terkonfirmasi hanya bisa dibatalkan paling lambat 6 jam sebelum main; batal / tolak setelah bayar = refund.

## File milik Baggas
`app/Services/{BookingService,SlotCalculator}.php`, `app/Http/Controllers/Renter/*`, `app/Http/Controllers/Owner/IncomingBookingController.php`,
`app/Models/{Booking,Review}.php`, `routes/baggas.php`, `resources/views/{venues,bookings,owner,partials}`,
`database/seeders/DemoDataSeeder.php`, `tests/Feature/BookingFlowTest.php`, `tests/Unit/SlotCalculatorTest.php`.

Kontrak ke Bagja: ubah status booking hanya lewat `BookingService::confirm()` dan `reject()`.
`Venue`, `VenueBlock`, `VenuePhoto`, `Facility` adalah salinan minimal; pakai versi Bagja jika sudah ada
(relasi `owner`, `sport`, `facilities`, `photos`, `blocks`, `reviews` dan `scopeActive` harus tetap ada).

## File bersama yang saya ubah (cek saat merge)
- `resources/views/layouts/app.blade.php` – navbar: tambah Cari Lapangan, Booking Saya, Pesanan Masuk, Komunitas, Masuk/Keluar, blok error validasi. Dropdown akun Arkan dipertahankan.
- `app/Models/User.php` – tambah `hasRole()` dan relasi `bookings()`.
- `routes/web.php` – tambah login sementara dan `require baggas.php`. Route `login`/`logout` diganti saat login Naufal selesai.
- `database/seeders/DatabaseSeeder.php` – tambah `DemoDataSeeder` (hapus sebelum produksi).
- Migration `000010`, `000013`, `000030`, `000031` – perintah `ALTER TABLE ... CHECK` dibungkus `if (DB::getDriverName() !== 'sqlite')` agar test (SQLite) bisa jalan. Di MySQL perilakunya sama.
- `tests/Feature/ExampleTest.php` – disesuaikan karena `/` mengalihkan ke halaman utama.
