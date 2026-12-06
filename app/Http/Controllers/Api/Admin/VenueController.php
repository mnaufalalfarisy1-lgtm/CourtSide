<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateVenueRequest;
use App\Http\Resources\VenueResource;
use App\Models\Sport;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * [NAUFAL] Admin mengelola lapangan milik para pemilik, termasuk menindak laporan:
 * lihat, ubah, blokir (dengan alasan), aktifkan kembali, hapus, dan pulihkan.
 *
 * Hapus di sini = soft delete, karena riwayat booking masih menunjuk ke lapangan.
 * Lapangan berstatus "blocked" harus disembunyikan dari katalog penyewa
 * (query katalog Bagja/Baggas wajib memfilter status = 'active').
 */
class VenueController extends Controller
{
    /** GET /api/admin/venues?search=&status=&sport_id=&trashed=1&per_page=10 */
    public function index(Request $request): AnonymousResourceCollection
    {
        $venues = Venue::with(['owner:id,name,email', 'sport:id,name'])
            ->when($request->boolean('trashed'), fn (Builder $q) => $q->onlyTrashed())
            ->when($request->query('search'), function (Builder $q, string $term) {
                $q->where(function (Builder $w) use ($term) {
                    $w->where('name', 'like', "%{$term}%")
                      ->orWhere('address', 'like', "%{$term}%")
                      ->orWhere('city', 'like', "%{$term}%")
                      ->orWhereHas('owner', fn (Builder $o) => $o
                          ->where('name', 'like', "%{$term}%")
                          ->orWhere('email', 'like', "%{$term}%"));
                });
            })
            ->when($request->query('status'), fn (Builder $q, string $s) => $q->where('status', $s))
            ->when($request->query('sport_id'), fn (Builder $q, $id) => $q->where('sport_id', $id))
            ->latest('id')
            ->paginate(min(max((int) $request->query('per_page', 10), 1), 50));

        return VenueResource::collection($venues);
    }

    /** GET /api/admin/venues/{venue} */
    public function show(Venue $venue): VenueResource
    {
        return new VenueResource($venue->load(['owner:id,name,email', 'sport:id,name']));
    }

    /** PUT|PATCH /api/admin/venues/{venue} */
    public function update(UpdateVenueRequest $request, Venue $venue): VenueResource
    {
        $venue->update($request->validated());

        return new VenueResource($venue->load(['owner:id,name,email', 'sport:id,name']));
    }

    /**
     * PATCH /api/admin/venues/{venue}/status
     * body: {status: "blocked", note: "alasan"}  atau  {status: "active"}
     */
    public function status(Request $request, Venue $venue): VenueResource
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Venue::STATUS_ACTIVE, Venue::STATUS_BLOCKED])],
            'note'   => ['required_if:status,' . Venue::STATUS_BLOCKED, 'nullable', 'string', 'min:5', 'max:500'],
        ], [
            'note.required_if' => 'Tulis alasan pemblokiran supaya pemilik tahu apa yang harus diperbaiki.',
            'note.min'         => 'Alasan minimal 5 karakter.',
            'note.max'         => 'Alasan maksimal 500 karakter.',
        ]);

        if ($data['status'] === Venue::STATUS_BLOCKED) {
            $venue->forceFill([
                'status'          => Venue::STATUS_BLOCKED,
                'moderation_note' => $data['note'],
                'moderated_by'    => $request->user()->id,
                'moderated_at'    => now(),
            ])->save();
        } else {
            // Diaktifkan kembali: catatan blokir dibersihkan.
            $venue->forceFill([
                'status'          => Venue::STATUS_ACTIVE,
                'moderation_note' => null,
                'moderated_by'    => null,
                'moderated_at'    => null,
            ])->save();
        }

        return new VenueResource($venue->load(['owner:id,name,email', 'sport:id,name']));
    }

    /** DELETE /api/admin/venues/{venue}  (soft delete) */
    public function destroy(Venue $venue): JsonResponse
    {
        $venue->delete();

        return response()->json(['message' => "Lapangan {$venue->name} dihapus."]);
    }

    /** POST /api/admin/venues/{id}/restore */
    public function restore(int $id): VenueResource
    {
        $venue = Venue::onlyTrashed()->findOrFail($id);
        $venue->restore();

        return new VenueResource($venue->load(['owner:id,name,email', 'sport:id,name']));
    }

    /** GET /api/admin/sports  (isi dropdown filter & form) */
    public function sports(): JsonResponse
    {
        return response()->json(['data' => Sport::orderBy('name')->get(['id', 'name'])]);
    }
}
