<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * [BAGGAS] Modul Booking
 *
 * Alur status: waiting_payment -> waiting_confirmation -> confirmed -> completed
 *              (atau cancelled dari status mana pun sebelum selesai)
 */
class Booking extends Model
{
    public const STATUS_LABELS = [
        'waiting_payment'      => 'Menunggu Pembayaran',
        'waiting_confirmation' => 'Menunggu Konfirmasi',
        'confirmed'            => 'Dikonfirmasi',
        'completed'            => 'Selesai',
        'cancelled'            => 'Dibatalkan',
    ];

    public const STATUS_BADGES = [
        'waiting_payment'      => 'text-bg-warning',
        'waiting_confirmation' => 'text-bg-info',
        'confirmed'            => 'text-bg-success',
        'completed'            => 'text-bg-secondary',
        'cancelled'            => 'text-bg-danger',
    ];

    public const PAYMENT_LABELS = [
        'unpaid'   => 'Belum dibayar',
        'paid'     => 'Lunas',
        'refunded' => 'Dikembalikan',
    ];

    public const METHOD_LABELS = [
        'transfer' => 'Transfer Bank',
        'ewallet'  => 'E-Wallet',
        'cash'     => 'Bayar di Tempat',
    ];

    protected $fillable = [
        'code', 'user_id', 'venue_id', 'community_id',
        'booking_date', 'start_time', 'end_time',
        'price_per_hour', 'total_price',
        'payment_status', 'payment_method', 'paid_at',
        'status', 'confirmed_at', 'cancelled_at', 'cancel_reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'booking_date'   => 'date:Y-m-d',
            'price_per_hour' => 'decimal:2',
            'total_price'    => 'decimal:2',
            'paid_at'        => 'datetime',
            'confirmed_at'   => 'datetime',
            'cancelled_at'   => 'datetime',
        ];
    }

    /** URL memakai kode booking (CS-20261120-0001), bukan id. */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    // ---------- Relasi ----------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class)->withTrashed();
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    // ---------- Scope ----------

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['waiting_payment', 'waiting_confirmation', 'confirmed']);
    }

    // ---------- Aksesor tampilan ----------

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'text-bg-light';
    }

    public function getPaymentLabelAttribute(): string
    {
        return self::PAYMENT_LABELS[$this->payment_status] ?? $this->payment_status;
    }

    public function getMethodLabelAttribute(): string
    {
        return $this->payment_method
            ? (self::METHOD_LABELS[$this->payment_method] ?? $this->payment_method)
            : '-';
    }

    public function getDurationHoursAttribute(): float
    {
        return (strtotime('1970-01-01 ' . $this->end_time) - strtotime('1970-01-01 ' . $this->start_time)) / 3600;
    }

    // ---------- Waktu ----------

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->booking_date->format('Y-m-d') . ' ' . $this->start_time);
    }

    public function endsAt(): Carbon
    {
        return Carbon::parse($this->booking_date->format('Y-m-d') . ' ' . $this->end_time);
    }

    /** Batas waktu bayar (booking ditahan 30 menit). */
    public function paymentDeadline(): Carbon
    {
        return $this->created_at->copy()->addMinutes(\App\Services\BookingService::HOLD_MINUTES);
    }

    // ---------- Aturan aksi ----------

    public function canPay(): bool
    {
        return $this->status === 'waiting_payment' && $this->payment_status === 'unpaid';
    }

    /** Ganti metode / batalkan pembayaran: selama belum dikonfirmasi pemilik */
    public function canChangeMethod(): bool
    {
        return $this->status === 'waiting_confirmation'
            && $this->payment_method !== null
            && $this->startsAt()->isFuture();
    }

    public function canReschedule(): bool
    {
        return in_array($this->status, ['waiting_payment', 'waiting_confirmation'], true)
            && $this->startsAt()->gte(now()->addHours(\App\Services\BookingService::RESCHEDULE_MIN_HOURS));
    }

    public function canCancel(): bool
    {
        if ($this->status === 'waiting_payment' || $this->status === 'waiting_confirmation') {
            return $this->startsAt()->isFuture();
        }

        if ($this->status === 'confirmed') {
            return $this->startsAt()->gte(now()->addHours(\App\Services\BookingService::CANCEL_CONFIRMED_MIN_HOURS));
        }

        return false;
    }

    public function canReview(): bool
    {
        if ($this->status !== 'completed') {
            return false;
        }

        return $this->review === null;
    }
}
