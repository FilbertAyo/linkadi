<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    protected $fillable = [
        'guest_id',
        'event_id',
        'checked_in_at',
        'arrived_count',
        'checked_in_by',
        'scanner_device',
        'is_manual_override',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'is_manual_override' => 'boolean',
            'arrived_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (CheckIn $checkIn) {
            $checkIn->event?->clearStatsCache();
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

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }
}
