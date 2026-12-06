<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * [BAGJA + NAUFAL] Lapangan (Venue). Kolom moderasi (moderation_note, moderated_by, moderated_at) dipakai admin. Relasi owner, sport, facilities, photos, blocks, bookings,
 * reviews dan scopeActive dipakai juga oleh modul Booking (Baggas): jangan diubah namanya.
 */
class Venue extends Model
{
    use SoftDeletes;

    public const STATUS_ACTIVE   = 'active';    // tampil di katalog
    public const STATUS_INACTIVE = 'inactive';  // disembunyikan pemilik
    public const STATUS_BLOCKED  = 'blocked';   // diblokir admin, pemilik tidak bisa mengaktifkan sendiri

    protected $fillable = [
        'owner_id', 'sport_id', 'name', 'slug', 'description', 'address', 'city',
        'latitude', 'longitude', 'price_per_hour', 'open_time', 'close_time', 'status',
        'moderation_note', 'moderated_by', 'moderated_at',   // diisi admin saat memblokir
    ];

    protected function casts(): array
    {
        return [
            'price_per_hour' => 'decimal:2',
            'moderated_at'   => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'venue_facility');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VenuePhoto::class)->orderByDesc('is_cover')->orderBy('sort_order');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(VenueBlock::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public const STATUS_LABELS = [
        'active'   => 'Aktif',
        'inactive' => 'Nonaktif',
        'blocked'  => 'Diblokir admin',
    ];

    public const STATUS_BADGES = [
        'active'   => 'text-bg-success',
        'inactive' => 'text-bg-secondary',
        'blocked'  => 'text-bg-danger',
    ];

    public function scopeOwnedBy($query, int $userId)
    {
        return $query->where('owner_id', $userId);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'text-bg-light';
    }

    public function getCoverUrlAttribute(): ?string
    {
        $photo = $this->photos->first();

        return $photo?->url;
    }
}
