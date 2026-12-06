<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\VenueRequest;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Sport;
use App\Models\Venue;
use App\Models\VenuePhoto;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * [BAGJA] CRUD Lapangan (role Pemilik).
 *
 * Create : create(), store()
 * Read   : index() (daftar milik sendiri + cari/filter), show() (detail + slot)
 * Update : edit(), update(), toggle()
 * Delete : destroy()  (soft delete; riwayat booking tetap tersimpan)
 */
class VenueController extends Controller
{
    public const MAX_PHOTOS = 8;

    /** Status booking yang masih "memegang" slot. */
    private const ACTIVE_BOOKING = ['waiting_payment', 'waiting_confirmation', 'confirmed'];

    public function __construct(private BookingService $bookings)
    {
    }

    // ------------------------------------------------------------ READ

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q'        => ['nullable', 'string', 'max:100'],
            'sport_id' => ['nullable', 'integer'],
            'status'   => ['nullable', Rule::in(['active', 'inactive', 'blocked'])],
        ]);

        $ownerId = $request->user()->id;

        $query = Venue::query()
            ->where('owner_id', $ownerId)
            ->with(['sport', 'photos'])
            ->withCount(['bookings as active_bookings_count' => fn ($q) => $q->whereIn('status', self::ACTIVE_BOOKING)]);

        if (! empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $query->where(fn ($w) => $w->where('name', 'like', $term)
                ->orWhere('address', 'like', $term)
                ->orWhere('city', 'like', $term));
        }
        if (! empty($filters['sport_id'])) {
            $query->where('sport_id', (int) $filters['sport_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return view('owner.venues.index', [
            'venues'  => $query->latest('id')->paginate(10)->withQueryString(),
            'sports'  => Sport::orderBy('name')->get(),
            'filters' => $filters,
            'stats'   => [
                'total'   => Venue::where('owner_id', $ownerId)->count(),
                'active'  => Venue::where('owner_id', $ownerId)->where('status', 'active')->count(),
                'pending' => Booking::where('status', 'waiting_confirmation')
                    ->whereHas('venue', fn ($q) => $q->where('owner_id', $ownerId))->count(),
            ],
        ]);
    }

    public function show(Request $request, Venue $venue)
    {
        Gate::authorize('manage', $venue);

        $this->bookings->sync();
        $date = $this->bookings->normalizeDate($request->query('date'));

        $venue->load(['sport', 'photos', 'facilities'])->loadAvg('reviews', 'rating')->loadCount('reviews');

        return view('owner.venues.show', [
            'venue'   => $venue,
            'date'    => $date,
            'slots'   => $this->bookings->slotsFor($venue, $date),
            'blocks'  => $venue->blocks()->where('block_date', '>=', now()->toDateString())
                ->orderBy('block_date')->orderBy('start_time')->get(),
            'minDate' => now()->toDateString(),
            'maxDate' => now()->addDays(BookingService::MAX_DAYS_AHEAD)->toDateString(),
            'upcomingBookings' => Booking::where('venue_id', $venue->id)
                ->whereIn('status', self::ACTIVE_BOOKING)
                ->where('booking_date', '>=', now()->toDateString())->count(),
        ]);
    }

    // ---------------------------------------------------------- CREATE

    public function create()
    {
        return view('owner.venues.form', [
            'venue'      => new Venue(['status' => 'active', 'open_time' => '08:00:00', 'close_time' => '22:00:00']),
            'sports'     => Sport::orderBy('name')->get(),
            'facilities' => Facility::orderBy('name')->get(),
            'selected'   => [],
        ]);
    }

    public function store(VenueRequest $request)
    {
        $data = $request->validated();
        $data['open_time'] .= ':00';   // simpan sebagai HH:MM:SS agar sama di MySQL dan SQLite
        $data['close_time'] .= ':00';

        $venue = DB::transaction(function () use ($request, $data) {
            $venue = Venue::create(Arr::only($data, [
                'sport_id', 'name', 'description', 'address', 'city',
                'price_per_hour', 'open_time', 'close_time', 'status',
            ]) + [
                'owner_id' => $request->user()->id,
                'slug'     => $this->uniqueSlug($data['name']),
            ]);

            $venue->facilities()->sync($data['facilities'] ?? []);
            $this->storePhotos($venue, $request->file('photos', []));

            return $venue;
        });

        return redirect()->route('owner.venues.show', $venue)
            ->with('success', 'Lapangan "' . $venue->name . '" berhasil ditambahkan.');
    }

    // ----------------------------------------------------------- UPDATE

    public function edit(Venue $venue)
    {
        Gate::authorize('manage', $venue);

        return view('owner.venues.form', [
            'venue'      => $venue->load('photos'),
            'sports'     => Sport::orderBy('name')->get(),
            'facilities' => Facility::orderBy('name')->get(),
            'selected'   => $venue->facilities()->pluck('facilities.id')->all(),
        ]);
    }

    public function update(VenueRequest $request, Venue $venue)
    {
        Gate::authorize('manage', $venue);
        $data = $request->validated();
        $newPhotos = $request->file('photos', []);

        if (VenuePhoto::where('venue_id', $venue->id)->count() + count($newPhotos) > self::MAX_PHOTOS) {
            return back()->withInput()->withErrors(['photos' => 'Satu lapangan maksimal ' . self::MAX_PHOTOS . ' foto. Hapus foto lama dulu.']);
        }

        // Jam operasional baru tidak boleh membuat booking aktif yang sudah ada jadi di luar jam buka.
        $conflict = Booking::where('venue_id', $venue->id)
            ->whereIn('status', self::ACTIVE_BOOKING)
            ->where('booking_date', '>=', now()->toDateString())
            ->where(fn ($q) => $q->where('start_time', '<', $data['open_time'] . ':00')
                ->orWhere('end_time', '>', $data['close_time'] . ':00'))
            ->exists();

        if ($conflict) {
            return back()->withInput()->withErrors([
                'open_time' => 'Ada booking aktif di luar jam operasional baru. Selesaikan atau batalkan booking tersebut dulu.',
            ]);
        }

        $data['open_time'] .= ':00';
        $data['close_time'] .= ':00';

        DB::transaction(function () use ($venue, $data, $newPhotos) {
            $venue->update(Arr::only($data, [
                'sport_id', 'name', 'description', 'address', 'city', 'price_per_hour', 'open_time', 'close_time',
            ]) + [
                // lapangan yang diblokir admin tidak bisa diaktifkan sendiri oleh pemilik
                'status' => $venue->status === 'blocked' ? 'blocked' : $data['status'],
            ]);

            $venue->facilities()->sync($data['facilities'] ?? []);
            $this->storePhotos($venue, $newPhotos);
        });

        return redirect()->route('owner.venues.show', $venue)->with('success', 'Perubahan lapangan disimpan.');
    }

    /** Aktif <-> nonaktif cepat dari daftar. */
    public function toggle(Venue $venue)
    {
        Gate::authorize('manage', $venue);

        if ($venue->status === 'blocked') {
            return back()->with('error', 'Lapangan ini diblokir admin. Hubungi admin Courtside untuk membukanya.');
        }

        $venue->update(['status' => $venue->status === 'active' ? 'inactive' : 'active']);

        return back()->with('success', '"' . $venue->name . '" sekarang ' . ($venue->status === 'active' ? 'aktif dan tampil di katalog.' : 'nonaktif dan disembunyikan dari katalog.'));
    }

    // ----------------------------------------------------------- DELETE

    public function destroy(Venue $venue)
    {
        Gate::authorize('manage', $venue);

        $active = Booking::where('venue_id', $venue->id)->whereIn('status', self::ACTIVE_BOOKING)->count();
        if ($active > 0) {
            return back()->with('error', '"' . $venue->name . '" masih punya ' . $active . ' booking aktif. Selesaikan atau tolak dulu, atau nonaktifkan saja.');
        }

        $venue->delete(); // soft delete: riwayat booking & ulasan tetap utuh

        return redirect()->route('owner.venues.index')
            ->with('success', 'Lapangan "' . $venue->name . '" dihapus dari katalog. Riwayat booking tetap tersimpan.');
    }

    // ---------------------------------------------------------- helper

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'lapangan';
        $slug = $base;
        $i = 2;

        while (Venue::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /** @param  array<int, \Illuminate\Http\UploadedFile>  $files */
    private function storePhotos(Venue $venue, array $files): void
    {
        $hasCover = VenuePhoto::where('venue_id', $venue->id)->where('is_cover', true)->exists();
        $order = (int) VenuePhoto::where('venue_id', $venue->id)->max('sort_order');

        foreach ($files as $file) {
            $path = $file->store('venues/' . $venue->id, 'uploads');

            VenuePhoto::create([
                'venue_id'   => $venue->id,
                'path'       => $path,
                'is_cover'   => ! $hasCover,
                'sort_order' => ++$order,
            ]);
            $hasCover = true;
        }
    }
}
