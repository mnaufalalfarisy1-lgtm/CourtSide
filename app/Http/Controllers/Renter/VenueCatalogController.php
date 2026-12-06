<?php

namespace App\Http\Controllers\Renter;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Sport;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Http\Request;

/** [BAGGAS] Cari & filter lapangan, detail lapangan, pilih slot */
class VenueCatalogController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q'          => ['nullable', 'string', 'max:100'],
            'sport_id'   => ['nullable', 'integer'],
            'city'       => ['nullable', 'string', 'max:80'],
            'min_price'  => ['nullable', 'numeric', 'min:0'],
            'max_price'  => ['nullable', 'numeric', 'min:0'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer'],
            'sort'       => ['nullable', 'in:newest,price_asc,price_desc,rating'],
        ]);

        $query = Venue::query()
            ->active()
            ->with(['sport', 'photos', 'facilities'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        if (! empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $query->where(function ($w) use ($term) {
                $w->where('name', 'like', $term)
                    ->orWhere('address', 'like', $term)
                    ->orWhere('city', 'like', $term);
            });
        }

        if (! empty($filters['sport_id'])) {
            $query->where('sport_id', (int) $filters['sport_id']);
        }

        if (! empty($filters['city'])) {
            $query->where('city', $filters['city']);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $query->where('price_per_hour', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $query->where('price_per_hour', '<=', $filters['max_price']);
        }

        foreach ($filters['facilities'] ?? [] as $facilityId) {
            $query->whereHas('facilities', fn ($q) => $q->where('facilities.id', (int) $facilityId));
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc'  => $query->orderBy('price_per_hour')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price_per_hour')->orderBy('id'),
            'rating'     => $query->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count')->orderBy('id'),
            default      => $query->orderByDesc('id'),
        };

        return view('venues.index', [
            'venues'     => $query->paginate(9)->withQueryString(),
            'sports'     => Sport::orderBy('name')->get(),
            'facilities' => Facility::orderBy('name')->get(),
            'cities'     => Venue::active()->distinct()->orderBy('city')->pluck('city'),
            'filters'    => $filters,
        ]);
    }

    public function show(Request $request, Venue $venue)
    {
        abort_unless($venue->status === 'active', 404);

        $this->bookings->sync();

        $date = $this->bookings->normalizeDate($request->query('date'));

        $venue->load(['sport', 'photos', 'facilities', 'owner:id,name'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');

        return view('venues.show', [
            'venue'   => $venue,
            'date'    => $date,
            'slots'   => $this->bookings->slotsFor($venue, $date),
            'minDate' => now()->toDateString(),
            'maxDate' => now()->addDays(BookingService::MAX_DAYS_AHEAD)->toDateString(),
            'reviews' => $venue->reviews()->with('user:id,name')->latest()->limit(10)->get(),
        ]);
    }
}
