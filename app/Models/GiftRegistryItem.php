<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftRegistryItem extends Model
{
    protected $fillable = [
        'event_id',
        'name',
        'description',
        'price',
        'url',
        'is_purchased',
        'purchased_by_guest_id',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_purchased' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function purchasedByGuest(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'purchased_by_guest_id');
    }
}
