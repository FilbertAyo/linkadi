<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contribution extends Model
{
    protected $fillable = [
        'guest_id',
        'event_id',
        'amount',
        'pledged_amount',
        'pledged_at',
        'pledge_label',
        'currency',
        'payment_date',
        'category',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'pledged_amount' => 'decimal:2',
            'pledged_at' => 'datetime',
            'payment_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Contribution $contribution) {
            $contribution->guest?->updatePaymentStatus();
        });
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
