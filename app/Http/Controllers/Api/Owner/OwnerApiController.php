<?php

namespace App\Http\Controllers\Api\Owner;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Tiga endpoint API untuk Pemilik Lapangan. */
class OwnerApiController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    /** GET /api/owner/venues/{venue}/availability?date=YYYY-MM-DD */
    public function availability(Request $request, Venue $venue): JsonResponse
    {
        Gate::authorize('manage', $venue);

        $request->validate(['date' => [
            'nullable', 'date_format:Y-m-d', 'after_or_equal:today',
            'before_or_equal:' . now()->addDays(BookingService::MAX_DAYS_AHEAD)->toDateString(),
        ]]);

        $this->bookings->sync();
        $date = $this->bookings->normalizeDate($request->query('date'));

        return response()->json([
            'venue' => ['id' => $venue->id, 'name' => $venue->name, 'status' => $venue->status],
            'date'  => $date,
            'slots' => array_map(
                fn ($s) => ['start' => $s['start'], 'end' => $s['end'], 'status' => $s['status']],
                $this->bookings->slotsFor($venue, $date)
            ),
        ]);
    }

    /** PATCH /api/owner/bookings/{kode}/status  body: status=confirmed|cancelled, reason */
    public function updateStatus(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->venue && (int) $booking->venue->owner_id === (int) $request->user()->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'cancelled'])],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $booking = $data['status'] === 'confirmed'
                ? $this->bookings->confirm($booking)
                : $this->bookings->reject($booking, $data['reason'] ?? null);
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Status booking diperbarui.',
            'data'    => $booking->only(['code', 'status', 'payment_status', 'cancel_reason']),
        ]);
    }

    /**
     * GET /api/owner/reports/revenue?from=YYYY-MM-DD&to=YYYY-MM-DD
     * Dihitung dari booking dikonfirmasi & selesai, berdasarkan tanggal main.
     */
    public function revenue(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->endOfMonth()->toDateString();

        $this->bookings->sync();

        $rows = Booking::with('venue')
            ->whereHas('venue', fn ($q) => $q->where('owner_id', $request->user()->id))
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('booking_date', [$from, $to])
            ->get();

        return response()->json([
            'from'           => $from,
            'to'             => $to,
            'total_bookings' => $rows->count(),
            'total_revenue'  => (float) $rows->sum('total_price'),
            'paid_online'    => (float) $rows->where('payment_method', '!=', 'cash')->sum('total_price'),
            'pay_on_site'    => (float) $rows->where('payment_method', 'cash')->sum('total_price'),
            'per_venue'      => $rows->groupBy('venue_id')->map(fn ($group) => [
                'venue'    => $group->first()->venue->name,
                'bookings' => $group->count(),
                'revenue'  => (float) $group->sum('total_price'),
            ])->values(),
        ]);
    }
}
