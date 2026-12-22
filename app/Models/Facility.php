<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** [BERSAMA] Data master fasilitas */
class Facility extends Model
{
    protected $fillable = ['name', 'icon'];

    public function venues(): BelongsToMany
    {
        return $this->belongsToMany(Venue::class, 'venue_facility');
    }
}
