# Tambahan modul Pemilik Lapangan

## Cara memasang
1. Salin semua isi folder ini ke folder project CourtSide (timpa file yang sama).
   Alternatif: `git apply tambahan.patch` dari folder project.
2. Jalankan `php artisan migrate` (membuat tabel `equipment`, data lama tidak terhapus).
3. `php artisan serve`, lalu masuk di `/masuk/pemilik` (owner@courtside.test / password).

## CRUD (total 3)
| CRUD | URL | Controller |
|---|---|---|
| Lapangan (sudah ada) | /pemilik/lapangan | Owner/VenueController |
| Blokir Jadwal | /pemilik/blokir | Owner/ScheduleBlockController |
| Perlengkapan Sewa | /pemilik/perlengkapan | Owner/EquipmentController |

## Endpoint API (coba di Postman)
Login dulu: `POST /api/login` (email, password), salin `token`.
Di setiap request pakai header `Accept: application/json` dan `Authorization: Bearer <token>`.

| Method | URL | Isi |
|---|---|---|
| GET | /api/owner/venues/{id}/availability?date=YYYY-MM-DD | tanggal hari ini sampai 30 hari ke depan |
| PATCH | /api/owner/bookings/{kode}/status | body JSON: {"status":"confirmed"} atau {"status":"cancelled","reason":"..."} |
| GET | /api/owner/reports/revenue?from=YYYY-MM-DD&to=YYYY-MM-DD | default bulan ini |

Status hanya bisa diubah untuk booking "Menunggu Konfirmasi".

## Kalau login error "no such table: cache"
Ubah `CACHE_STORE=database` menjadi `CACHE_STORE=file` di file `.env`.
