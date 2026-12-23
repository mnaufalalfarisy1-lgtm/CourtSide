<?php

namespace App\Http\Controllers\Renter;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Http\Request;

/**
 * [BAGGAS] CRUD Booking sisi penyewa.
 * Create = store, Read = index/show, Update = edit/update/pay, Delete = destroy (batalkan).
 */
class BookingController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    /** Riwayat booking milik penyewa */
    public function index(Request $request)
    {
        $this->bookings->sync();

        $tab = $request->query('tab', 'all');

        $query = Booking::where('user_id', $request->user()->id)
            ->with(['venue.sport', 'review']);

        if (! in_array($tab, ['all', 'active', 'completed', 'cancelled'], true)) {
            $tab = 'all';
        }

        if ($tab === 'active') {
            $query->active();
        } elseif ($tab === 'completed') {
            $query->where('status', 'completed');
        } elseif ($tab === 'cancelled') {
            $query->where('status', 'cancelled');
        }

        return view('bookings.index', [
            'bookings' => $query->orderByDesc('booking_date')->orderByDesc('start_time')->orderByDesc('id')->paginate(10)->withQueryString(),
            'tab'      => $tab,
        ]);
    }

    /** Pesan slot */
    public function store(Request $request, Venue $venue)
    {
        $data = $request->validate([
            'date'    => ['required', 'date_format:Y-m-d'],
            'slots'   => ['required', 'array', 'min:1', 'max:' . BookingService::MAX_HOURS],
            'slots.*' => ['required', 'date_format:H:i', 'distinct'],
            'notes'   => ['nullable', 'string', 'max:200'],
        ], [
            'slots.required' => 'Pilih minimal satu slot waktu.',
            'slots.min'      => 'Pilih minimal satu slot waktu.',
            'slots.max'      => 'Maksimal ' . BookingService::MAX_HOURS . ' slot (jam) per booking.',
        ]);

        try {
            $booking = $this->bookings->create($request->user(), $venue, $data['date'], $data['slots'], $data['notes'] ?? null);
        } catch (BookingException $e) {
            return redirect()
                ->route('venues.show', ['venue' => $venue->slug, 'date' => $data['date']])
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('bookings.show', $booking->code)
            ->with('success', 'Slot berhasil dipesan. Selesaikan pembayaran dalam ' . BookingService::HOLD_MINUTES . ' menit.');
    }

    public function show(Request $request, Booking $booking)
    {
        $this->own($request, $booking);
        $this->bookings->sync();
        $booking->refresh()->load(['venue.sport', 'venue.owner', 'review']);

        return view('bookings.show', ['booking' => $booking]);
    }

    /** Form ubah jadwal */
    public function edit(Request $request, Booking $booking)
    {
        $this->own($request, $booking);
        $this->bookings->sync();
        $booking->refresh()->load('venue.sport');

        if (! $booking->canReschedule()) {
            return redirect()->route('bookings.show', $booking->code)
                ->with('error', 'Booking ini tidak dapat diubah jadwalnya.');
        }

        $date = $this->bookings->normalizeDate($request->query('date', $booking->booking_date->format('Y-m-d')));
        $selected = [];
        if ($date === $booking->booking_date->format('Y-m-d')) {
            $selected = $this->startsBetween($booking->start_time, $booking->end_time);
        }

        return view('bookings.edit', [
            'booking'  => $booking,
            'date'     => $date,
            'slots'    => $this->bookings->slotsFor($booking->venue, $date, (int) $booking->id),
            'selected' => $selected,
            'minDate'  => now()->toDateString(),
            'maxDate'  => now()->addDays(BookingService::MAX_DAYS_AHEAD)->toDateString(),
        ]);
    }

    /** Simpan jadwal baru */
    public function update(Request $request, Booking $booking)
    {
        $this->own($request, $booking);

        $data = $request->validate([
            'date'    => ['required', 'date_format:Y-m-d'],
            'slots'   => ['required', 'array', 'min:1', 'max:' . BookingService::MAX_HOURS],
            'slots.*' => ['required', 'date_format:H:i', 'distinct'],
        ], [
            'slots.required' => 'Pilih minimal satu slot waktu.',
            'slots.min'      => 'Pilih minimal satu slot waktu.',
        ]);

        try {
            $this->bookings->reschedule($booking, $data['date'], $data['slots']);
        } catch (BookingException $e) {
            return redirect()
                ->route('bookings.edit', ['booking' => $booking->code, 'date' => $data['date']])
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->route('bookings.show', $booking->code)->with('success', 'Jadwal booking berhasil diubah.');
    }

    /** Bayar (disimulasikan) */
    public function pay(Request $request, Booking $booking)
    {
        $this->own($request, $booking);

        $data = $request->validate([
            'method' => ['required', 'in:' . implode(',', array_keys(Booking::METHOD_LABELS))],
        ], [
            'method.required' => 'Pilih metode pembayaran.',
            'method.in'       => 'Metode pembayaran tidak valid.',
        ]);

        try {
            $this->bookings->pay($booking, $data['method']);
        } catch (BookingException $e) {
            return redirect()->route('bookings.show', $booking->code)->with('error', $e->getMessage());
        }

        return redirect()->route('bookings.show', $booking->code)
            ->with('success', $data['method'] === 'cash'
                ? 'Booking dikirim ke pemilik lapangan. Bayar langsung di lapangan saat datang.'
                : 'Pembayaran berhasil. Menunggu konfirmasi pemilik lapangan.');
    }

    /** Ganti metode pembayaran */
    public function changeMethod(Request $request, Booking $booking)
    {
        $this->own($request, $booking);

        $data = $request->validate([
            'method' => ['required', 'in:' . implode(',', array_keys(Booking::METHOD_LABELS))],
        ], [
            'method.required' => 'Pilih metode pembayaran.',
            'method.in'       => 'Metode pembayaran tidak valid.',
        ]);

        try {
            $this->bookings->changeMethod($booking, $data['method']);
        } catch (BookingException $e) {
            return redirect()->route('bookings.show', $booking->code)->with('error', $e->getMessage());
        }

        return redirect()->route('bookings.show', $booking->code)->with('success', 'Metode pembayaran berhasil diganti.');
    }

    /** Batalkan pembayaran */
    public function cancelPayment(Request $request, Booking $booking)
    {
        $this->own($request, $booking);

        $wasPaid = $booking->payment_status === 'paid';

        try {
            $this->bookings->cancelPayment($booking);
        } catch (BookingException $e) {
            return redirect()->route('bookings.show', $booking->code)->with('error', $e->getMessage());
        }

        return redirect()->route('bookings.show', $booking->code)
            ->with('success', $wasPaid
                ? 'Pembayaran dibatalkan, dana dikembalikan. Silakan bayar lagi sebelum batas waktu.'
                : 'Pilihan Bayar di Tempat dibatalkan. Silakan pilih metode pembayaran lagi.');
    }

    /** Batalkan booking */
    public function destroy(Request $request, Booking $booking)
    {
        $this->own($request, $booking);

        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200']]);

        try {
            $this->bookings->cancel($booking, $data['reason'] ?? null);
        } catch (BookingException $e) {
            return redirect()->route('bookings.show', $booking->code)->with('error', $e->getMessage());
        }

        return redirect()->route('bookings.show', $booking->code)->with('success', 'Booking berhasil dibatalkan.');
    }

    private function own(Request $request, Booking $booking): void
    {
        abort_unless((int) $booking->user_id === (int) $request->user()->id, 404);
    }

    /** "19:00:00","21:00:00" -> ["19:00","20:00"] */
    private function startsBetween(string $start, string $end): array
    {
        $result = [];
        $from = \App\Services\SlotCalculator::toMinutes($start);
        $to = \App\Services\SlotCalculator::toMinutes($end);

        for ($m = $from; $m < $to; $m += \App\Services\SlotCalculator::STEP) {
            $result[] = \App\Services\SlotCalculator::fromMinutes($m);
        }

        return $result;
    }
}
