<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Venue;
use App\Models\VenueBlock;
use App\Services\SlotCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** [BAGJA] Blokir jadwal lapangan (perawatan, acara pribadi, libur). */
class VenueBlockController extends Controller
{
    public function store(Request $request, Venue $venue)
    {
        Gate::authorize('manage', $venue);

        $data = $request->validate([
            'block_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
            'reason'     => ['nullable', 'string', 'max:150'],
        ], [
            'block_date.required'        => 'Tanggal blokir wajib diisi.',
            'block_date.date_format'     => 'Format tanggal tidak valid.',
            'block_date.after_or_equal'  => 'Tanggal blokir tidak boleh sudah lewat.',
            'start_time.required'        => 'Jam mulai wajib diisi.',
            'end_time.required'          => 'Jam selesai wajib diisi.',
            'end_time.after'             => 'Jam selesai harus setelah jam mulai.',
        ]);

        $start = SlotCalculator::toMinutes($data['start_time']);
        $end = SlotCalculator::toMinutes($data['end_time']);

        // Jangan blokir jam yang sudah dipesan penyewa.
        $bookings = Booking::where('venue_id', $venue->id)
            ->where('booking_date', $data['block_date'])
            ->whereIn('status', ['waiting_payment', 'waiting_confirmation', 'confirmed'])
            ->get(['start_time', 'end_time']);

        foreach ($bookings as $b) {
            if (SlotCalculator::overlaps($start, $end, SlotCalculator::toMinutes($b->start_time), SlotCalculator::toMinutes($b->end_time))) {
                return back()->withInput()->withErrors([
                    'start_time' => 'Rentang ini bentrok dengan booking aktif (' . substr($b->start_time, 0, 5) . '–' . substr($b->end_time, 0, 5) . '). Tolak atau batalkan bookingnya dulu.',
                ]);
            }
        }

        // Jangan menumpuk blokir yang sama.
        foreach (VenueBlock::where('venue_id', $venue->id)->where('block_date', $data['block_date'])->get() as $b) {
            if (SlotCalculator::overlaps($start, $end, SlotCalculator::toMinutes($b->start_time), SlotCalculator::toMinutes($b->end_time))) {
                return back()->withInput()->withErrors([
                    'start_time' => 'Rentang ini sudah termasuk jadwal yang diblokir.',
                ]);
            }
        }

        VenueBlock::create([
            'venue_id'   => $venue->id,
            'block_date' => $data['block_date'],
            'start_time' => $data['start_time'] . ':00',
            'end_time'   => $data['end_time'] . ':00',
            'reason'     => $data['reason'] ?? null,
        ]);

        return redirect()->route('owner.venues.show', ['venue' => $venue->id, 'date' => $data['block_date']])
            ->with('success', 'Jadwal berhasil diblokir.');
    }

    public function destroy(Venue $venue, VenueBlock $block)
    {
        Gate::authorize('manage', $venue);
        abort_unless((int) $block->venue_id === (int) $venue->id, 404);

        $block->delete();

        return back()->with('success', 'Blokir jadwal dibuka kembali.');
    }
}
