<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Connection extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'connections';

    protected $fillable = [
        'user_id',
        'target_user_id',
        'status',
        'catatan',
        'catatan_pengirim',
        'catatan_penerima',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function getIdString(): string
    {
        return (string) $this->getKey();
    }

    public function getRawMongoId(): mixed
    {
        $rawId = $this->getRawOriginal('_id');

        return $rawId ?: $this->getKey();
    }

    public function getStatusNormalized(): string
    {
        $status = strtolower((string) ($this->getRawOriginal('status') ?? $this->status));

        return $status === 'accepted' ? 'accepted' : 'pending';
    }

    public function isPending(): bool
    {
        return $this->getStatusNormalized() === 'pending';
    }

    public function isAccepted(): bool
    {
        return $this->getStatusNormalized() === 'accepted';
    }

    public function isPengirim(string $userId): bool
    {
        return (string) $this->user_id === (string) $userId;
    }

    public function isPenerima(string $userId): bool
    {
        return (string) $this->target_user_id === (string) $userId;
    }

    public function getOtherUserId(string $userId): string
    {
        return $this->isPengirim($userId)
            ? (string) $this->target_user_id
            : (string) $this->user_id;
    }
}
