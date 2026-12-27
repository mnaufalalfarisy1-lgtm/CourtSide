<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Perlengkapan sewa milik sebuah lapangan. */
class Equipment extends Model
{
    protected $table = 'equipment';

    protected $fillable = ['venue_id', 'name', 'price', 'stock', 'is_available', 'description'];

    protected $casts = [
        'price'        => 'integer',
        'stock'        => 'integer',
        'is_available' => 'boolean',
    ];

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }
}
