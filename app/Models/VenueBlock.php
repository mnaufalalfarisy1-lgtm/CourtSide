<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [BAGJA] Blokir jadwal oleh pemilik. */
class VenueBlock extends Model
{
    protected $fillable = ['venue_id', 'block_date', 'start_time', 'end_time', 'reason'];

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }
}
