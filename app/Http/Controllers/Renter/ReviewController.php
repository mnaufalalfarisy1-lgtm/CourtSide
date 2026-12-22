<?php

namespace App\Http\Controllers\Renter;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use App\Services\BookingService;
use Illuminate\Http\Request;

/** [BAGGAS] Ulasan lapangan setelah booking selesai */
class ReviewController extends Controller
{
    public function store(Request $request, Booking $booking, BookingService $service)
    {
        abort_unless((int) $booking->user_id === (int) $request->user()->id, 404);

        $service->sync();
        $booking->refresh();

        if ($booking->status !== 'completed') {
            return back()->with('error', 'Ulasan hanya bisa diberikan setelah booking selesai.');
        }

        if (Review::where('booking_id', $booking->id)->exists()) {
            return back()->with('error', 'Anda sudah memberi ulasan untuk booking ini.');
        }

        $data = $request->validate([
            'rating'  => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Pilih rating bintang 1 sampai 5.',
            'rating.between'  => 'Rating harus 1 sampai 5.',
        ]);

        Review::create([
            'booking_id' => $booking->id,
            'user_id'    => $request->user()->id,
            'venue_id'   => $booking->venue_id,
            'rating'     => $data['rating'],
            'comment'    => isset($data['comment']) && trim($data['comment']) !== '' ? trim($data['comment']) : null,
        ]);

        return redirect()->route('bookings.show', $booking->code)->with('success', 'Terima kasih, ulasan Anda tersimpan.');
    }

    /** Ubah ulasan sendiri */
    public function update(Request $request, Booking $booking)
    {
        abort_unless((int) $booking->user_id === (int) $request->user()->id, 404);

        $review = Review::where('booking_id', $booking->id)->firstOrFail();

        $data = $request->validate([
            'rating'  => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Pilih rating bintang 1 sampai 5.',
            'rating.between'  => 'Rating harus 1 sampai 5.',
        ]);

        $review->update([
            'rating'  => $data['rating'],
            'comment' => isset($data['comment']) && trim($data['comment']) !== '' ? trim($data['comment']) : null,
        ]);

        return redirect()->route('bookings.show', $booking->code)->with('success', 'Ulasan berhasil diperbarui.');
    }

    /** Hapus ulasan sendiri */
    public function destroy(Request $request, Booking $booking)
    {
        abort_unless((int) $booking->user_id === (int) $request->user()->id, 404);

        Review::where('booking_id', $booking->id)->firstOrFail()->delete();

        return redirect()->route('bookings.show', $booking->code)->with('success', 'Ulasan berhasil dihapus.');
    }
}
