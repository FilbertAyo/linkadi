<?php

namespace App\Models;

use App\Enums\ScanResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScanLog extends Model
{
    protected $fillable = [
        'event_id',
        'guest_id',
        'scanner_user_id',
        'result',
        'ip_address',
        'user_agent',
        'device_fingerprint',
        'metadata',
        'scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'result' => ScanResult::class,
            'metadata' => 'array',
            'scanned_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanner_user_id');
    }
}
