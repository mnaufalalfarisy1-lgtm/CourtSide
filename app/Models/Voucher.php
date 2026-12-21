<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'code',
        'title',
        'discount_type',
        'discount_value',
        'quota',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'discount_value' => 'integer',
        'quota'          => 'integer',
        'starts_at'      => 'date:Y-m-d',
        'ends_at'        => 'date:Y-m-d',
        'is_active'      => 'boolean',
    ];
}
