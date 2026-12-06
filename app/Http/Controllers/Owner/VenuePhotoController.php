<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Venue;
use App\Models\VenuePhoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** [BAGJA] Kelola foto lapangan: jadikan sampul dan hapus. (Unggah dilakukan di form tambah/ubah.) */
class VenuePhotoController extends Controller
{
    public function cover(Venue $venue, VenuePhoto $photo)
    {
        Gate::authorize('manage', $venue);
        abort_unless((int) $photo->venue_id === (int) $venue->id, 404);

        DB::transaction(function () use ($venue, $photo) {
            VenuePhoto::where('venue_id', $venue->id)->update(['is_cover' => false]);
            $photo->update(['is_cover' => true]);
        });

        return back()->with('success', 'Foto sampul diperbarui.');
    }

    public function destroy(Venue $venue, VenuePhoto $photo)
    {
        Gate::authorize('manage', $venue);
        abort_unless((int) $photo->venue_id === (int) $venue->id, 404);

        $wasCover = $photo->is_cover;
        Storage::disk('uploads')->delete($photo->path);
        $photo->delete();

        if ($wasCover) {
            VenuePhoto::where('venue_id', $venue->id)->orderBy('sort_order')->first()?->update(['is_cover' => true]);
        }

        return back()->with('success', 'Foto dihapus.');
    }
}
