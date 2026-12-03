<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WhatsAppMessage extends Model
{
    public const DIRECTION_OUTBOUND = 'outbound';

    public const DIRECTION_INBOUND = 'inbound';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENT = 'sent';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_READ = 'read';

    public const STATUS_FAILED = 'failed';

    public const STATUS_RECEIVED = 'received';

    public const PROVIDER_TWILIO = 'twilio';

    public const PROVIDER_META = 'meta';

    protected $table = 'whatsapp_messages';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'direction',
        'phone',
        'body',
        'status',
        'provider',
        'twilio_sid',
        'error_message',
        'payload',
        'context_type',
        'context_id',
        'event_id',
        'whatsapp_template_id',
        'user_id',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function whatsappTemplate(): BelongsTo
    {
        return $this->belongsTo(WhatsAppTemplate::class);
    }

    public function context(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeOutbound(Builder $query): Builder
    {
        return $query->where('direction', self::DIRECTION_OUTBOUND);
    }

    public function scopeInbound(Builder $query): Builder
    {
        return $query->where('direction', self::DIRECTION_INBOUND);
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    public function scopeAccepted(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_QUEUED,
            self::STATUS_SENT,
            self::STATUS_DELIVERED,
            self::STATUS_READ,
        ]);
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function canTransitionStatusTo(string $next): bool
    {
        $current = (string) $this->status;

        if ($current === $next) {
            return false;
        }

        $ranks = [
            self::STATUS_QUEUED => 1,
            self::STATUS_SENT => 2,
            self::STATUS_DELIVERED => 3,
            self::STATUS_READ => 4,
        ];

        if ($next === self::STATUS_FAILED) {
            return ! in_array($current, [self::STATUS_DELIVERED, self::STATUS_READ, self::STATUS_FAILED], true);
        }

        if ($current === self::STATUS_FAILED) {
            return in_array($next, [self::STATUS_DELIVERED, self::STATUS_READ], true);
        }

        if (isset($ranks[$current], $ranks[$next])) {
            return $ranks[$next] > $ranks[$current];
        }

        return true;
    }

    public function deliveryLabel(): string
    {
        return match ($this->status) {
            self::STATUS_QUEUED => 'Queued',
            self::STATUS_SENT => 'Sent',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_READ => 'Read',
            self::STATUS_FAILED => 'Failed',
            default => ucfirst((string) $this->status),
        };
    }
}
