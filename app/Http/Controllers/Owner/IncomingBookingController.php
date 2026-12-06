<?php

namespace App\Http\Controllers\Owner;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;

/**
 * [KONTRAK BAGGAS -> BAGJA] Halaman pesanan masuk pemilik lapangan.
 * Versi ini sudah berfungsi dan memakai BookingService::confirm/reject.
 * Bagja boleh memperindah tampilannya atau memindahkannya ke modul Lapangan,
 * selama perubahan status tetap lewat BookingService.
 */
class IncomingBookingController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function index(Request $request)
    {
        $this->bookings->sync();

        $tab = $request->query('tab', 'pending');

        $query = Booking::query()
            ->whereHas('venue', fn ($q) => $q->where('owner_id', $request->user()->id))
            ->with(['venue', 'user']);

        if (! in_array($tab, ['pending', 'confirmed', 'history', 'all'], true)) {
            $tab = 'pending';
        }

        if ($tab === 'pending') {
            $query->where('status', 'waiting_confirmation');
        } elseif ($tab === 'confirmed') {
            $query->where('status', 'confirmed');
        } elseif ($tab === 'history') {
            $query->whereIn('status', ['completed', 'cancelled']);
        }

        return view('owner.bookings.index', [
            'bookings' => $query->orderByDesc('booking_date')->orderBy('start_time')->orderByDesc('id')->paginate(10)->withQueryString(),
            'tab'      => $tab,
        ]);
    }

    public function confirm(Request $request, Booking $booking)
    {
        $this->ownVenue($request, $booking);

        try {
            $this->bookings->confirm($booking);
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Booking ' . $booking->code . ' dikonfirmasi.');
    }

    public function reject(Request $request, Booking $booking)
    {
        $this->ownVenue($request, $booking);

        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200']]);

        try {
            $this->bookings->reject($booking, $data['reason'] ?? null);
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Booking ' . $booking->code . ' ditolak dan dana dikembalikan.');
    }

    private function ownVenue(Request $request, Booking $booking): void
    {
        $booking->loadMissing('venue');
        abort_unless($booking->venue && (int) $booking->venue->owner_id === (int) $request->user()->id, 404);
    }
}
