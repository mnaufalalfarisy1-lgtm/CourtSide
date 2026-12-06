<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [BAGJA] Foto lapangan. */
class VenuePhoto extends Model
{
    protected $fillable = ['venue_id', 'path', 'is_cover', 'sort_order'];

    protected function casts(): array
    {
        return ['is_cover' => 'boolean'];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function getUrlAttribute(): string
    {
        // Foto unggahan ada di public/uploads (disk "uploads"); URL penuh dipakai apa adanya.
        return str_starts_with($this->path, 'http') ? $this->path : asset('uploads/' . ltrim($this->path, '/'));
    }
}
