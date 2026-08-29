<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventType extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'default_icon_asset',
        'invite_icon_path',
        'requires_couple',
        'requires_person',
        'person_label',
        'person_hint',
        'honoree_label',
        'committee_label',
        'uses_gold_accent',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_couple' => 'boolean',
            'requires_person' => 'boolean',
            'uses_gold_accent' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'event_type', 'slug');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function getInviteIconUrlAttribute(): string
    {
        if ($this->invite_icon_path) {
            return asset('storage/'.$this->invite_icon_path);
        }

        return asset($this->default_icon_asset ?: 'images/events/default.svg');
    }

    public function formMeta(): array
    {
        return [
            'requiresCouple' => $this->requires_couple,
            'requiresPerson' => $this->requires_person,
            'personLabel' => $this->person_label,
            'personHint' => $this->person_hint,
            'committeeLabel' => $this->committee_label ?: 'Committee',
        ];
    }
}
