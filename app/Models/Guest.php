<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\VipCategory;
use App\Support\LandingCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Guest extends Model
{
    use SoftDeletes;

    public const CHECKIN_STATUS_INVITED = 'invited';

    public const CHECKIN_STATUS_PARTIAL = 'partial';

    public const CHECKIN_STATUS_ARRIVED = 'arrived';

    protected $fillable = [
        'uuid',
        'event_id',
        'guest_code',
        'full_name',
        'phone',
        'guest_category',
        'party_size',
        'vip_category',
        'payment_status',
        'event_table_id',
    ];

    protected function casts(): array
    {
        return [
            'vip_category' => VipCategory::class,
            'payment_status' => PaymentStatus::class,
            'party_size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Guest $guest) {
            if (empty($guest->uuid)) {
                $guest->uuid = (string) Str::uuid();
            }
            if (empty($guest->guest_code)) {
                $guest->guest_code = static::generateGuestCode($guest->event_id);
            }
        });

        static::saving(function (Guest $guest) {
            if ($guest->isFamilyCard()) {
                $guest->guest_category = null;
                $size = (int) ($guest->getAttributes()['party_size'] ?? 0);
                $guest->party_size = max(1, min(50, $size > 0 ? $size : 1));

                return;
            }

            $guest->party_size = static::partySizeFor($guest->guest_category);
        });

        static::saved(fn () => LandingCache::forget());
        static::deleted(fn () => LandingCache::forget());

        static::deleting(function (Guest $guest) {
            $guest->contribution()->delete();
        });
    }

    public static function partySizeFor(?string $category): int
    {
        $normalized = strtolower(trim((string) $category));

        return $normalized === 'double' ? 2 : 1;
    }

    /**
     * Count invited people. Double guest categories count as two, even if party_size is stale.
     */
    public static function invitedHeadcount(?Builder $query = null): int
    {
        $query ??= static::query();

        return (int) $query
            ->toBase()
            ->selectRaw('guest_category, vip_category, party_size, COUNT(*) as total')
            ->groupBy('guest_category', 'vip_category', 'party_size')
            ->get()
            ->sum(function ($row) {
                if (($row->vip_category ?? null) === VipCategory::Family->value) {
                    return (int) $row->total * max(1, (int) $row->party_size);
                }

                return (int) $row->total * static::partySizeFor($row->guest_category);
            });
    }

    public function isFamilyCard(): bool
    {
        return $this->vip_category === VipCategory::Family;
    }

    /**
     * Digits used to compare phones on one event. 0712…, 712…, and +255712… match.
     */
    public static function phoneMatchKey(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $national = substr($digits, 1);

            return strlen($national) === 9 ? '255'.$national : $digits;
        }

        if (strlen($digits) === 9 && in_array($digits[0], ['6', '7'], true)) {
            return '255'.$digits;
        }

        return $digits;
    }

    public static function findPhoneDuplicate(int $eventId, string $phone, ?int $ignoreId = null): ?self
    {
        $key = static::phoneMatchKey($phone);

        if ($key === null) {
            return null;
        }

        return static::query()
            ->where('event_id', $eventId)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->get(['id', 'full_name', 'phone'])
            ->first(fn (self $guest) => static::phoneMatchKey($guest->phone) === $key);
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public static function generateGuestCode(int $eventId): string
    {
        $count = static::withTrashed()->where('event_id', $eventId)->count() + 1;

        return 'G-'.str_pad((string) $count, 5, '0', STR_PAD_LEFT);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function contribution(): HasOne
    {
        return $this->hasOne(Contribution::class);
    }

    public function qrCode(): HasOne
    {
        return $this->hasOne(GuestQrCode::class)->where('is_active', true)->latest('id');
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(GuestQrCode::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function testCardRequest(): HasOne
    {
        return $this->hasOne(TestCardRequest::class);
    }

    public function latestWhatsAppInvitation(): HasOne
    {
        return $this->hasOne(Invitation::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('channel', 'whatsapp')
        );
    }

    public function latestSmsInvitation(): HasOne
    {
        return $this->hasOne(Invitation::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('channel', 'sms')
        );
    }

    public function latestInvitation(): HasOne
    {
        return $this->hasOne(Invitation::class)->latestOfMany();
    }

    public function smsLogs(): MorphMany
    {
        return $this->morphMany(SmsLog::class, 'context');
    }

    public function whatsappMessages(): MorphMany
    {
        return $this->morphMany(WhatsAppMessage::class, 'context');
    }

    public function latestOutboundWhatsapp(): MorphOne
    {
        return $this->morphOne(WhatsAppMessage::class, 'context')->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('direction', WhatsAppMessage::DIRECTION_OUTBOUND),
        );
    }

    public function latestSmsLog(): MorphOne
    {
        return $this->morphOne(SmsLog::class, 'context')->latestOfMany();
    }

    public function checkIn(): HasOne
    {
        return $this->hasOne(CheckIn::class);
    }

    public function rsvp(): HasOne
    {
        return $this->hasOne(Rsvp::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(EventTable::class, 'event_table_id');
    }

    public function hasAssignedTable(): bool
    {
        return $this->event_table_id !== null && $this->table !== null;
    }

    public function seat(): HasOne
    {
        return $this->hasOne(Seat::class);
    }

    public function updatePaymentStatus(): void
    {
        $amount = $this->contribution?->amount ?? 0;

        if ($amount <= 0) {
            $this->payment_status = PaymentStatus::Unpaid;
        } elseif ($amount > 0) {
            $this->payment_status = PaymentStatus::Paid;
        }

        $this->saveQuietly();
    }

    public function getPartySizeAttribute($value): int
    {
        $stored = (int) ($value ?? 0);
        if ($stored > 0) {
            return $stored;
        }

        return static::partySizeFor($this->attributes['guest_category'] ?? null);
    }

    public function getArrivedCountAttribute(): int
    {
        return (int) ($this->checkIn?->arrived_count ?? 0);
    }

    public function getRemainingCountAttribute(): int
    {
        return max(0, $this->party_size - $this->arrived_count);
    }

    public function getCheckinStatusAttribute(): string
    {
        if ($this->arrived_count <= 0) {
            return self::CHECKIN_STATUS_INVITED;
        }

        return $this->arrived_count >= $this->party_size
            ? self::CHECKIN_STATUS_ARRIVED
            : self::CHECKIN_STATUS_PARTIAL;
    }

    public function isCheckedIn(): bool
    {
        return $this->checkin_status === self::CHECKIN_STATUS_ARRIVED;
    }

    public function isPartiallyCheckedIn(): bool
    {
        return $this->checkin_status === self::CHECKIN_STATUS_PARTIAL;
    }
}
