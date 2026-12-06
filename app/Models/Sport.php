<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sport extends Model
{
    protected $fillable = ['name'];

    public function communities(): HasMany
    {
        return $this->hasMany(Community::class);
    }

    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class);
    }
}
