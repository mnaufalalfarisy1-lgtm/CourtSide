<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, SoftDeletes;

    public const STATUS_PENDING   = 'pending';
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_INACTIVE  = 'inactive';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACTIVE,
        self::STATUS_SUSPENDED,
        self::STATUS_INACTIVE,
    ];

    protected $fillable = [
        'role_id', 'name', 'email', 'password', 'phone', 'avatar',
        'status', 'verified_at', 'verified_by',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verified_at'       => 'datetime',
            'password'          => 'hashed',   // otomatis di-hash, jangan Hash::make manual
        ];
    }

    // ---------- Relasi ----------

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(self::class, 'verified_by');
    }

    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class, 'owner_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function ledCommunities(): HasMany
    {
        return $this->hasMany(Community::class, 'leader_id');
    }

    public function communityMemberships(): HasMany
    {
        return $this->hasMany(CommunityMember::class);
    }

    // ---------- Helper role & status (dipakai semua modul) ----------

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role?->name, $roles, true);
    }

    public function isAdmin(): bool  { return $this->hasRole(Role::ADMIN); }
    public function isOwner(): bool  { return $this->hasRole(Role::OWNER); }
    public function isRenter(): bool { return $this->hasRole(Role::RENTER); }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    // ---------- Scope ----------

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('email', 'like', "%{$term}%")
              ->orWhere('phone', 'like', "%{$term}%");
        });
    }

    public function scopeOfRole(Builder $query, ?string $roleName): Builder
    {
        if (blank($roleName)) {
            return $query;
        }

        return $query->whereHas('role', fn (Builder $q) => $q->where('name', $roleName));
    }
}
