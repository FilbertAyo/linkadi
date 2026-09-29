<?php

namespace App\Models;

use App\Support\LandingCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestCardRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'sample_invitation_id',
        'guest_id',
        'name',
        'phone',
        'status',
        'sms_log_id',
        'ip_address',
        'sent_at',
        'whatsapp_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'whatsapp_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => LandingCache::forget());
        static::deleted(fn () => LandingCache::forget());
    }

    public function sampleInvitation(): BelongsTo
    {
        return $this->belongsTo(SampleInvitation::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function smsLog(): BelongsTo
    {
        return $this->belongsTo(SmsLog::class);
    }

    public function isSent(): bool
    {
        return $this->status === self::STATUS_SENT;
    }

    /**
     * @return list<string>
     */
    public function sentViaLabels(): array
    {
        $labels = [];

        if ($this->isSent()) {
            $labels[] = 'SMS';
        }

        if ($this->whatsapp_sent_at) {
            $labels[] = 'WhatsApp';
        }

        return $labels;
    }
}
