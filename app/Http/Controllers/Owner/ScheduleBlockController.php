<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Venue;
use App\Models\VenueBlock;
use App\Services\SlotCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** CRUD Blokir Jadwal (role Pemilik). */
class ScheduleBlockController extends Controller
{
    public function index(Request $request)
    {
        $blocks = VenueBlock::with('venue')
            ->whereHas('venue', fn ($q) => $q->where('owner_id', $request->user()->id)->whereNull('deleted_at'))
            ->orderByDesc('block_date')->orderBy('start_time')
            ->paginate(10);

        return view('owner.blocks.index', compact('blocks'));
    }

    public function create(Request $request)
    {
        return $this->form($request, new VenueBlock());
    }

    public function store(Request $request)
    {
        VenueBlock::create($this->validated($request));

        return redirect()->route('owner.blocks.index')->with('success', 'Jadwal berhasil diblokir.');
    }

    public function edit(Request $request, VenueBlock $block)
    {
        $this->authorizeBlock($block);

        return $this->form($request, $block);
    }

    public function update(Request $request, VenueBlock $block)
    {
        $this->authorizeBlock($block);
        $block->update($this->validated($request, $block));

        return redirect()->route('owner.blocks.index')->with('success', 'Blokir jadwal diperbarui.');
    }

    public function destroy(VenueBlock $block)
    {
        $this->authorizeBlock($block);
        $block->delete();

        return redirect()->route('owner.blocks.index')->with('success', 'Blokir jadwal dihapus.');
    }

    private function form(Request $request, VenueBlock $block)
    {
        return view('owner.blocks.form', [
            'block'  => $block,
            'venues' => Venue::where('owner_id', $request->user()->id)->orderBy('name')->get(),
        ]);
    }

    private function authorizeBlock(VenueBlock $block): void
    {
        abort_unless($block->venue, 404);
        Gate::authorize('manage', $block->venue);
    }

    private function validated(Request $request, ?VenueBlock $block = null): array
    {
        $data = $request->validate([
            'venue_id'   => ['required', 'integer'],
            'block_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
            'reason'     => ['nullable', 'string', 'max:150'],
        ], [
            'venue_id.required'         => 'Pilih lapangan.',
            'block_date.required'       => 'Tanggal wajib diisi.',
            'block_date.after_or_equal' => 'Tanggal tidak boleh sudah lewat.',
            'start_time.required'       => 'Jam mulai wajib diisi.',
            'end_time.required'         => 'Jam selesai wajib diisi.',
            'end_time.after'            => 'Jam selesai harus setelah jam mulai.',
        ]);

        // Hanya lapangan milik sendiri.
        Venue::where('owner_id', $request->user()->id)->findOrFail($data['venue_id']);

        $start = SlotCalculator::toMinutes($data['start_time']);
        $end = SlotCalculator::toMinutes($data['end_time']);
        $overlaps = fn ($row) => SlotCalculator::overlaps(
            $start, $end, SlotCalculator::toMinutes($row->start_time), SlotCalculator::toMinutes($row->end_time)
        );

        if (Booking::active()->where('venue_id', $data['venue_id'])->where('booking_date', $data['block_date'])->get()->contains($overlaps)) {
            throw ValidationException::withMessages(['start_time' => 'Jam ini bentrok dengan booking aktif.']);
        }

        $others = VenueBlock::where('venue_id', $data['venue_id'])
            ->where('block_date', $data['block_date'])
            ->when($block, fn ($q) => $q->where('id', '!=', $block->id))
            ->get();

        if ($others->contains($overlaps)) {
            throw ValidationException::withMessages(['start_time' => 'Jam ini sudah diblokir.']);
        }

        $data['start_time'] .= ':00';
        $data['end_time'] .= ':00';

        return $data;
    }
}
