<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Community extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'leader_id',
        'sport_id',
        'name',
        'slug',
        'description',
        'area',
        'type',
        'logo',
        'status',
        'jam_mulai',
        'jam_selesai',
    ];

    public function getDurasiMainAttribute(): ?string
    {
        if (!$this->jam_mulai || !$this->jam_selesai) {
            return null;
        }

        [$startHour, $startMinute] = array_map('intval', explode(':', $this->jam_mulai));
        [$endHour, $endMinute] = array_map('intval', explode(':', $this->jam_selesai));

        $start = ($startHour * 60) + $startMinute;
        $end = ($endHour * 60) + $endMinute;
        $duration = $end - $start;

        if ($duration < 0) {
            $duration += 24 * 60;
        }

        $hours = intdiv($duration, 60);
        $minutes = $duration % 60;

        if ($minutes === 0) {
            return $hours . ' jam';
        }

        return $hours . ' jam ' . $minutes . ' menit';
    }

    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    public function sport()
    {
        return $this->belongsTo(Sport::class);
    }

    public function members()
    {
        return $this->hasMany(CommunityMember::class);
    }

    public function activeMembers()
    {
        return $this->hasMany(CommunityMember::class)->where('status', 'active');
    }

    public function isManager(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $this->members()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereIn('role', ['leader', 'admin'])
            ->exists();
    }

    public function isLeader(?User $user): bool
    {
        return $user && $this->leader_id === $user->id;
    }
}