<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;

/** [BAGJA] Hanya pemilik lapangan itu sendiri yang boleh mengelola lapangannya. */
class VenuePolicy
{
    public function manage(User $user, Venue $venue): bool
    {
        return $user->hasRole('owner') && (int) $venue->owner_id === (int) $user->id;
    }
}
