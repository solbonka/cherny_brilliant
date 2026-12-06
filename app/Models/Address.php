<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'label',
        'recipient_name',
        'phone',
        'city',
        'street',
        'house',
        'apartment',
        'postal_code',
        'comment',
        'is_default',
    ];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFullAddressAttribute(): string
    {
        return implode(', ', array_filter([
            $this->postal_code,
            $this->city,
            $this->street,
            'д. '.$this->house,
            $this->apartment ? 'кв. '.$this->apartment : null,
        ]));
    }
}
