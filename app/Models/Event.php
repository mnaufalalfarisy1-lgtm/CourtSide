<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    protected $fillable = [
        'title',
        'sport_id',
        'venue_id',
        'event_date',
        'registration_fee',
        'max_participants',
        'status',
        'description',
    ];

    protected $casts = [
        'event_date'       => 'date:Y-m-d',
        'registration_fee' => 'integer',
        'max_participants' => 'integer',
    ];

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }
}
