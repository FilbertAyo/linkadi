<?php

namespace App\Models;

use App\Support\LandingCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SampleInvitation extends Model
{
    public const SLUG_WEDDING = 'wedding';

    public const DEFAULT_SMS_TEMPLATE = 'Habari {guest_name}, hii ni mfano wa invitation ya Linkadi. {link}';

    protected $fillable = [
        'slug',
        'event_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => LandingCache::forget());
        static::deleted(fn () => LandingCache::forget());
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(TestCardRequest::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function sampleGuest(): ?Guest
    {
        $event = $this->event;

        if (! $event) {
            return null;
        }

        if ($event->relationLoaded('guests')) {
            $guest = $event->guests->sortBy('id')->first();
            $guest?->loadMissing('qrCode');

            return $guest;
        }

        return $event->guests()->with('qrCode')->orderBy('id')->first();
    }

    public function inviteCode(): ?string
    {
        return $this->sampleGuest()?->qrCode?->invite_code;
    }
}
