# Courtside (Laravel 12) — gabungan modul Naufal (admin), Bagja, Baggas, Arkan

Tampilan memakai tema **Courtside** (navy + oranye lapangan, logo huruf C dari garis three-point) di atas Bootstrap 5.
Seluruh warna ada di `public/css/courtside.css` (blok `:root`).

## Cara menjalankan

Kebutuhan: **PHP 8.2+**, **Composer**, dan database **SQLite** (bawaan `.env.example`) atau **MySQL 8 / MariaDB 10.4+**.
Folder `vendor/` **tidak disertakan** (modul admin menambah paket `laravel/sanctum`), jadi `composer install` wajib dijalankan.

1. Buka terminal di folder project, lalu:
   ```
   composer install
   copy .env.example .env          (Linux/Mac: cp .env.example .env)
   php artisan key:generate
   ```
2. Database:
   - **SQLite** (default): buat file kosong `database/database.sqlite`.
   - **MySQL**: buat database kosong `courtside`, lalu di `.env` ubah `DB_CONNECTION=mysql`, `DB_DATABASE=courtside`, `DB_USERNAME`, `DB_PASSWORD`.
3. Jalankan:
   ```
   php artisan migrate:fresh --seed
   php artisan storage:link
   php artisan serve
   ```
4. Buka **http://127.0.0.1:8000**.

Halaman admin memanggil `/api/*` memakai cookie sesi (Sanctum stateful). Kalau diakses lewat host/port selain
`localhost`, `127.0.0.1`, `127.0.0.1:8000`, tambahkan di `.env`: `SANCTUM_STATEFUL_DOMAINS=host:port`.
Menjalankan test (SQLite di memori): `php artisan test`.

## Akun contoh (password semua: `password`)
| Role | Email | Halaman masuk |
|---|---|---|
| Admin (Naufal) | admin@courtside.test | `/masuk/admin` |
| Pemilik Lapangan (Bagja) | owner@courtside.test | `/masuk/pemilik` |
| Pemilik menunggu verifikasi | owner.baru@courtside.test | belum bisa masuk sampai admin memverifikasi |
| Penyewa (Baggas) | renter@courtside.test | `/masuk/penyewa` |
| Penyewa (Arkan) | renter2@courtside.test | `/masuk/penyewa` |
| Penyewa diblokir | renter.blokir@courtside.test | ditolak saat masuk |

## Login terpisah Pemilik dan Penyewa
| URL | Fungsi |
|---|---|
| `/masuk` | pilih peran |
| `/masuk/penyewa`, `/daftar/penyewa` | masuk dan daftar penyewa, setelah login ke katalog |
| `/masuk/pemilik`, `/daftar/pemilik` | masuk dan daftar pemilik. Pemilik baru berstatus **pending**: baru bisa masuk setelah admin memverifikasi |
| `/masuk/admin` | masuk admin (tanpa pendaftaran), setelah login ke dashboard admin |

Setiap akun hanya bisa masuk lewat halaman sesuai rolenya (penyewa, pemilik, admin). Area `/admin/*` hanya untuk role admin; `/pemilik/*` hanya untuk role owner;
`/booking` dan `/communities` hanya untuk role renter (middleware `EnsureRole`). Ada pembatasan percobaan login (5 kali per menit).

## Modul Lapangan (Bagja) — 1 CRUD lengkap: Controller, Model, View
| Operasi | Controller `app/Http/Controllers/Owner/VenueController.php` | Model | View `resources/views/owner/venues/` |
|---|---|---|---|
| Create | `create()`, `store()` | `Venue` | `form.blade.php` |
| Read | `index()` (cari + filter), `show()` (detail + slot) | `Venue`, `VenuePhoto`, `VenueBlock` | `index.blade.php`, `show.blade.php` |
| Update | `edit()`, `update()`, `toggle()` | `Venue` | `form.blade.php` |
| Delete | `destroy()` (soft delete, riwayat booking tetap) | `Venue` | tombol Hapus di `index.blade.php` |

Pendukung: validasi `Http/Requests/Owner/VenueRequest.php`, hak akses `Policies/VenuePolicy.php`,
blokir jadwal `VenueBlockController`, foto (unggah, sampul, hapus) `VenuePhotoController`, routes `routes/owner.php`.
Foto disimpan di `public/uploads/venues/` (disk `uploads`).

Aturan: pemilik hanya bisa mengelola lapangannya sendiri; lapangan dengan booking aktif tidak bisa dihapus;
jam operasional tidak boleh membuat booking aktif jadi di luar jam buka; blokir jadwal tidak boleh bentrok dengan booking aktif.
Slot tersedia = jam operasional dikurangi booking aktif dan jadwal diblokir (`BookingService::slotsFor`).

## Modul Admin (Naufal)

| Halaman | Fungsi |
|---|---|
| `/admin/dashboard` | ringkasan pengguna, pemilik yang menunggu verifikasi, jumlah lapangan/booking/komunitas |
| `/admin/users` | cari, tambah, ubah, verifikasi pemilik, blokir/aktifkan, hapus pengguna |
| `/admin/venues` | cari, ubah, blokir (alasan wajib), aktifkan kembali, hapus, dan pulihkan lapangan |

Halaman hanyalah kerangka Blade (`resources/views/admin/`, layout `layouts/admin.blade.php`, gaya `public/css/admin.css`, helper `public/js/admin.js`);
datanya lewat API di `routes/api.php` (`/api/admin/*`, controller `Http/Controllers/Api/Admin`). API juga bisa dipakai dengan token Sanctum
(`POST /api/login`, `GET /api/me`, `POST /api/logout`, `POST /api/register`).

Aturan: pemilik yang daftar sendiri `pending` sampai diverifikasi; akun `suspended`/`inactive`/`pending` ditolak saat login dan langsung ditendang
dari semua modul (middleware `active`); admin tidak bisa mengunci akunnya sendiri; pengguna yang masih punya lapangan, booking, atau komunitas
tidak bisa dihapus (blokir saja, penghapusan memakai soft delete); lapangan `blocked` hilang dari katalog dan tidak bisa diaktifkan sendiri oleh pemilik,
yang melihat alasan blokirnya di halaman detail lapangan. Auth web dan API memakai `Services/AuthService.php`.

## Perubahan pada file bersama
- `resources/views/layouts/app.blade.php`: tema Courtside, menu per role, dropdown pindah-akun dev dihapus.
- `routes/web.php`: `/` diarahkan per role, route Komunitas khusus penyewa, memuat `auth.php`, `baggas.php`, `owner.php`.
- `bootstrap/app.php`: tamu diarahkan ke halaman masuk sesuai area.
- `CommunityController`: auto-login akun dev dihapus (kini wajib login sebagai penyewa).
- `DemoAuthController` dan `DevAuthController` diganti `Auth/LoginController` dan `Auth/RegisterController`.
- `Venue`, `VenuePhoto`, `VenueBlock`: versi lengkap Bagja; `config/filesystems.php`: disk `uploads`.
- `tests/Feature/BookingFlowTest.php`: route login disesuaikan. Test baru: `OwnerVenueTest`, `AuthSeparationTest`.

Untuk Naufal: verifikasi akun pemilik oleh admin bisa dipasang di `RegisterController::store()` (ubah status awal pemilik menjadi `pending`).

## Perubahan saat menggabungkan modul admin ke project ini
- `bootstrap/app.php`: ditambah routing API, `statefulApi()`, alias middleware `role` dan `active`, tamu ke `/admin/*` diarahkan ke `/masuk/admin`.
- `routes/web.php`: `/` juga mengarahkan admin; memuat `routes/admin.php`. Route `routes/baggas.php`, `routes/owner.php`, dan Komunitas kini juga memakai middleware `active`.
- `routes/api.php`: grup admin diberi nama `api.admin.`. Tanpa itu, `apiResource('venues')` menimpa nama route `venues.index` dan `venues.show` milik katalog Baggas.
- `Auth/LoginController` dan `RegisterController`: dukung login admin; cek akun lewat `AuthService`; pemilik baru `pending` (test `AuthSeparationTest` disesuaikan).
- `User`: `HasApiTokens`, konstanta status, `isAdmin()/isOwner()/isRenter()`, scope `search`/`ofRole`, relasi `venues()`. `Role`: konstanta role. `Venue`: konstanta status dan kolom moderasi.
- `Middleware/EnsureRole`: versi yang juga membalas JSON 403 untuk request API.
- `layouts/app.blade.php`: menu admin dan link masuk admin. `owner/venues/show`: tampil alasan blokir.
- Migration baru: `personal_access_tokens` dan kolom moderasi di `venues`. Seeder baru: `DemoAdminDataSeeder`.
- `tests/Feature/OwnerVenueTest`: satu test diberi `flushSession()` karena pesan flash "…dihapus" memuat nama lapangan. Test baru: `AdminTest`.
