<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueBlock;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * [BAGGAS] Seluruh aturan bisnis Booking ada di sini.
 *
 * KONTRAK UNTUK BAGJA (halaman pesanan masuk):
 *   confirm(Booking)          -> waiting_confirmation => confirmed
 *   reject(Booking, $reason)  -> waiting_confirmation => cancelled (+ refund)
 * Keduanya melempar BookingException (pesan aman ditampilkan) bila status tidak sesuai.
 */
class BookingService
{
    /** Booking yang belum dibayar ditahan selama ... menit lalu batal otomatis. */
    public const HOLD_MINUTES = 30;

    public const MAX_HOURS = 4;

    public const MAX_DAYS_AHEAD = 30;

    /** Ubah jadwal hanya boleh paling lambat ... jam sebelum main. */
    public const RESCHEDULE_MIN_HOURS = 3;

    /** Booking yang sudah dikonfirmasi hanya bisa dibatalkan paling lambat ... jam sebelum main. */
    public const CANCEL_CONFIRMED_MIN_HOURS = 6;

    /** Status yang menahan slot. */
    public const BLOCKING_STATUSES = ['waiting_payment', 'waiting_confirmation', 'confirmed', 'completed'];

    // ------------------------------------------------------------------
    // Pemeliharaan status otomatis
    // ------------------------------------------------------------------

    /**
     * Rapikan status yang bergantung waktu. Dipanggil sebelum membaca/menulis booking.
     *  1. belum dibayar > 30 menit            -> cancelled
     *  2. menunggu konfirmasi, waktu main lewat -> cancelled + refund
     *  3. dikonfirmasi, waktu main lewat        -> completed
     */
    public function sync(): void
    {
        $now = now();

        Booking::where('status', 'waiting_payment')
            ->where('created_at', '<=', $now->copy()->subMinutes(self::HOLD_MINUTES))
            ->update([
                'status'        => 'cancelled',
                'cancelled_at'  => $now,
                'cancel_reason' => 'Batas waktu pembayaran habis',
                'updated_at'    => $now,
            ]);

        $this->whereEnded(Booking::where('status', 'waiting_confirmation')->where('payment_status', 'paid'), $now)
            ->update([
                'status'         => 'cancelled',
                'payment_status' => 'refunded',
                'cancelled_at'   => $now,
                'cancel_reason'  => 'Tidak dikonfirmasi pemilik sampai waktu main',
                'updated_at'     => $now,
            ]);

        // Bayar di Tempat (belum dibayar) yang tidak dikonfirmasi: batal tanpa refund
        $this->whereEnded(Booking::where('status', 'waiting_confirmation'), $now)
            ->update([
                'status'        => 'cancelled',
                'cancelled_at'  => $now,
                'cancel_reason' => 'Tidak dikonfirmasi pemilik sampai waktu main',
                'updated_at'    => $now,
            ]);

        $this->whereEnded(Booking::where('status', 'confirmed'), $now)
            ->update([
                'status'     => 'completed',
                'updated_at' => $now,
            ]);
    }

    private function whereEnded($query, Carbon $now)
    {
        $today = $now->toDateString();
        $time = $now->format('H:i:s');

        return $query->where(function ($w) use ($today, $time) {
            $w->where('booking_date', '<', $today)
                ->orWhere(function ($x) use ($today, $time) {
                    $x->where('booking_date', $today)->where('end_time', '<=', $time);
                });
        });
    }

    // ------------------------------------------------------------------
    // Slot
    // ------------------------------------------------------------------

    /** Pastikan tanggal valid & berada dalam rentang hari ini .. 30 hari ke depan. */
    public function normalizeDate(mixed $date): string
    {
        $today = now()->toDateString();
        $max = now()->addDays(self::MAX_DAYS_AHEAD)->toDateString();

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $today;
        }

        [$y, $m, $d] = array_map('intval', explode('-', $date));
        if (! checkdate($m, $d, $y)) {
            return $today;
        }

        if ($date < $today) {
            return $today;
        }

        return $date > $max ? $max : $date;
    }

    /**
     * Daftar slot sebuah lapangan pada satu tanggal beserta ketersediaannya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function slotsFor(Venue $venue, string $date, ?int $ignoreBookingId = null): array
    {
        $today = now()->toDateString();
        $earliest = null;

        if ($date < $today) {
            $earliest = 24 * 60;
        } elseif ($date === $today) {
            $earliest = now()->hour * 60 + now()->minute;
        }

        return SlotCalculator::build(
            $venue->open_time,
            $venue->close_time,
            $this->busyRanges((int) $venue->id, $date, $ignoreBookingId),
            $earliest
        );
    }

    /**
     * Rentang yang sudah terpakai pada tanggal itu.
     *
     * @return array<int, array{0:int,1:int,2:string}>
     */
    private function busyRanges(int $venueId, string $date, ?int $ignoreBookingId = null): array
    {
        $busy = [];

        $bookings = Booking::where('venue_id', $venueId)
            ->where('booking_date', $date)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->get(['id', 'start_time', 'end_time']);

        foreach ($bookings as $b) {
            $busy[] = [SlotCalculator::toMinutes($b->start_time), SlotCalculator::toMinutes($b->end_time), 'booked'];
        }

        $blocks = VenueBlock::where('venue_id', $venueId)
            ->where('block_date', $date)
            ->get(['id', 'start_time', 'end_time']);

        foreach ($blocks as $b) {
            $busy[] = [SlotCalculator::toMinutes($b->start_time), SlotCalculator::toMinutes($b->end_time), 'blocked'];
        }

        return $busy;
    }

    // ------------------------------------------------------------------
    // CREATE: pesan slot
    // ------------------------------------------------------------------

    /**
     * @param  array<int, string>  $slots  jam mulai slot terpilih, mis. ["19:00","20:00"]
     *
     * @throws BookingException
     */
    public function create(User $user, Venue $venue, string $date, array $slots, ?string $notes = null): Booking
    {
        $this->sync();

        // Kode booking bisa bentrok bila dua pemesanan terjadi bersamaan di lapangan berbeda; ulangi saja.
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($user, $venue, $date, $slots, $notes) {
                    // Kunci baris lapangan supaya dua penyewa tidak mengambil slot yang sama.
                    $locked = Venue::whereKey($venue->getKey())->lockForUpdate()->first();

                    if (! $locked || $locked->status !== 'active') {
                        throw new BookingException('Lapangan ini sedang tidak tersedia untuk dipesan.');
                    }

                    [$start, $end] = $this->resolveRange($locked, $date, $slots);
                    $this->assertFree($locked->id, $date, $start, $end, null);

                    return Booking::create([
                        'code'           => $this->generateCode(),
                        'user_id'        => $user->id,
                        'venue_id'       => $locked->id,
                        'booking_date'   => $date,
                        'start_time'     => SlotCalculator::fromMinutes($start) . ':00',
                        'end_time'       => SlotCalculator::fromMinutes($end) . ':00',
                        'price_per_hour' => $locked->price_per_hour,
                        'total_price'    => round(((float) $locked->price_per_hour) * ($end - $start) / 60, 2),
                        'payment_status' => 'unpaid',
                        'status'         => 'waiting_payment',
                        'notes'          => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                    ]);
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
            }
        }
    }

    // ------------------------------------------------------------------
    // UPDATE: ubah jadwal, bayar, konfirmasi/tolak
    // ------------------------------------------------------------------

    /** @throws BookingException */
    public function reschedule(Booking $booking, string $date, array $slots): Booking
    {
        $this->sync();

        return DB::transaction(function () use ($booking, $date, $slots) {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! $fresh->canReschedule()) {
                throw new BookingException('Booking ini tidak dapat diubah jadwalnya.');
            }

            $venue = Venue::whereKey($fresh->venue_id)->lockForUpdate()->first();
            if (! $venue || $venue->status !== 'active') {
                throw new BookingException('Lapangan ini sedang tidak tersedia.');
            }

            [$start, $end] = $this->resolveRange($venue, $date, $slots);

            $oldMinutes = SlotCalculator::toMinutes($fresh->end_time) - SlotCalculator::toMinutes($fresh->start_time);
            if ($fresh->payment_status === 'paid' && ($end - $start) !== $oldMinutes) {
                throw new BookingException('Booking yang sudah dibayar hanya bisa dipindah dengan durasi yang sama.');
            }

            $this->assertFree($venue->id, $date, $start, $end, (int) $fresh->id);

            $fresh->update([
                'booking_date' => $date,
                'start_time'   => SlotCalculator::fromMinutes($start) . ':00',
                'end_time'     => SlotCalculator::fromMinutes($end) . ':00',
                'total_price'  => round(((float) $fresh->price_per_hour) * ($end - $start) / 60, 2),
            ]);

            return $fresh;
        });
    }

    /**
     * Pembayaran disimulasikan: Transfer Bank / E-Wallet langsung lunas.
     * Bayar di Tempat tetap "belum dibayar" (dibayar saat datang), booking tetap lanjut ke konfirmasi pemilik.
     *
     * @throws BookingException
     */
    public function pay(Booking $booking, string $method): Booking
    {
        if (! array_key_exists($method, Booking::METHOD_LABELS)) {
            throw new BookingException('Metode pembayaran tidak dikenal.');
        }

        $this->sync();

        return DB::transaction(function () use ($booking, $method) {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! $fresh->canPay()) {
                throw new BookingException('Booking ini tidak dapat dibayar (sudah dibayar, dibatalkan, atau melewati batas waktu).');
            }

            $fresh->update([
                'payment_status' => $method === 'cash' ? 'unpaid' : 'paid',
                'payment_method' => $method,
                'paid_at'        => $method === 'cash' ? null : now(),
                'status'         => 'waiting_confirmation',
            ]);

            return $fresh;
        });
    }

    /**
     * UPDATE pembayaran: ganti metode selama belum dikonfirmasi pemilik.
     *
     * @throws BookingException
     */
    public function changeMethod(Booking $booking, string $method): Booking
    {
        if (! array_key_exists($method, Booking::METHOD_LABELS)) {
            throw new BookingException('Metode pembayaran tidak dikenal.');
        }

        $this->sync();

        return DB::transaction(function () use ($booking, $method) {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! $fresh->canChangeMethod()) {
                throw new BookingException('Metode pembayaran tidak dapat diganti (booking sudah dikonfirmasi, dibatalkan, atau belum dibayar).');
            }

            if ($fresh->payment_method === $method) {
                throw new BookingException('Pilih metode yang berbeda dari metode saat ini.');
            }

            $fresh->update([
                'payment_status' => $method === 'cash' ? 'unpaid' : 'paid',
                'payment_method' => $method,
                'paid_at'        => $method === 'cash' ? null : ($fresh->paid_at ?? now()),
            ]);

            return $fresh;
        });
    }

    /**
     * DELETE pembayaran: batalkan pembayaran, booking kembali ke Menunggu Pembayaran.
     *
     * @throws BookingException
     */
    public function cancelPayment(Booking $booking): Booking
    {
        $this->sync();

        return DB::transaction(function () use ($booking) {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! $fresh->canChangeMethod()) {
                throw new BookingException('Pembayaran tidak dapat dibatalkan (booking sudah dikonfirmasi, dibatalkan, atau belum dibayar).');
            }

            $fresh->update([
                'status'         => 'waiting_payment',
                'payment_status' => 'unpaid',
                'payment_method' => null,
                'paid_at'        => null,
            ]);

            return $fresh;
        });
    }

    /** @throws BookingException */
    public function confirm(Booking $booking): Booking
    {
        $this->sync();

        return DB::transaction(function () use ($booking) {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->status !== 'waiting_confirmation') {
                throw new BookingException('Hanya booking berstatus "Menunggu Konfirmasi" yang bisa dikonfirmasi.');
            }

            $fresh->update(['status' => 'confirmed', 'confirmed_at' => now()]);

            return $fresh;
        });
    }

    /** @throws BookingException */
    public function reject(Booking $booking, ?string $reason = null): Booking
    {
        $this->sync();

        return DB::transaction(function () use ($booking, $reason) {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->status !== 'waiting_confirmation') {
                throw new BookingException('Hanya booking berstatus "Menunggu Konfirmasi" yang bisa ditolak.');
            }

            $this->markCancelled($fresh, $reason !== null && trim($reason) !== '' ? trim($reason) : 'Ditolak oleh pemilik lapangan');

            return $fresh;
        });
    }

    // ------------------------------------------------------------------
    // DELETE: batalkan
    // ------------------------------------------------------------------

    /** @throws BookingException */
    public function cancel(Booking $booking, ?string $reason = null): Booking
    {
        $this->sync();

        return DB::transaction(function () use ($booking, $reason) {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! $fresh->canCancel()) {
                throw new BookingException(
                    $fresh->status === 'confirmed'
                        ? 'Booking yang sudah dikonfirmasi hanya bisa dibatalkan paling lambat ' . self::CANCEL_CONFIRMED_MIN_HOURS . ' jam sebelum waktu main.'
                        : 'Booking ini tidak dapat dibatalkan.'
                );
            }

            $this->markCancelled($fresh, $reason !== null && trim($reason) !== '' ? trim($reason) : 'Dibatalkan oleh penyewa');

            return $fresh;
        });
    }

    // ------------------------------------------------------------------
    // Helper internal
    // ------------------------------------------------------------------

    private function markCancelled(Booking $booking, string $reason): void
    {
        $booking->update([
            'status'         => 'cancelled',
            'cancelled_at'   => now(),
            'cancel_reason'  => mb_substr($reason, 0, 255),
            'payment_status' => $booking->payment_status === 'paid' ? 'refunded' : $booking->payment_status,
        ]);
    }

    /**
     * Validasi tanggal + slot terpilih. Mengembalikan [mulai, selesai] dalam menit.
     *
     * @return array{0:int,1:int}
     *
     * @throws BookingException
     */
    private function resolveRange(Venue $venue, string $date, array $slots): array
    {
        $today = now()->toDateString();

        if ($date < $today) {
            throw new BookingException('Tanggal yang dipilih sudah lewat.');
        }

        if ($date > now()->addDays(self::MAX_DAYS_AHEAD)->toDateString()) {
            throw new BookingException('Booking hanya bisa dilakukan maksimal ' . self::MAX_DAYS_AHEAD . ' hari ke depan.');
        }

        try {
            [$start, $end] = SlotCalculator::normalizeSelection($slots, $venue->open_time, $venue->close_time);
        } catch (InvalidArgumentException $e) {
            throw new BookingException($e->getMessage());
        }

        if (($end - $start) > self::MAX_HOURS * 60) {
            throw new BookingException('Maksimal durasi satu booking adalah ' . self::MAX_HOURS . ' jam.');
        }

        if ($date === $today && $start < (now()->hour * 60 + now()->minute)) {
            throw new BookingException('Slot yang dipilih sudah lewat.');
        }

        return [$start, $end];
    }

    /** @throws BookingException */
    private function assertFree(int $venueId, string $date, int $start, int $end, ?int $ignoreBookingId): void
    {
        foreach ($this->busyRanges($venueId, $date, $ignoreBookingId) as [$busyStart, $busyEnd, $type]) {
            if (SlotCalculator::overlaps($start, $end, $busyStart, $busyEnd)) {
                throw new BookingException(
                    $type === 'blocked'
                        ? 'Jadwal tersebut ditutup oleh pemilik lapangan.'
                        : 'Maaf, slot yang dipilih baru saja dipesan orang lain. Silakan pilih slot lain.'
                );
            }
        }
    }

    /** Format: CS-20261120-0001 */
    private function generateCode(): string
    {
        $prefix = 'CS-' . now()->format('Ymd') . '-';
        $last = Booking::where('code', 'like', $prefix . '%')->max('code');
        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
