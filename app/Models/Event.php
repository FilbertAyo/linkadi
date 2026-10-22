<?php

namespace App\Models;

use App\Enums\EventStaffRole;
use App\Enums\EventStatus;
use App\Enums\EventType as EventTypeEnum;
use App\Enums\InviteTheme;
use App\Support\LandingCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Event extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'slug',
        'user_id',
        'created_by',
        'event_type',
        'bride_name',
        'groom_name',
        'person_name',
        'title',
        'family_name',
        'description',
        'host_note',
        'poster_path',
        'invite_icon_path',
        'dress_code_poster_path',
        'dress_code_description',
        'event_date',
        'venue',
        'location_map_url',
        'contribution_deadline',
        'status',
        'show_on_website',
        'is_sample',
        'organizer_name',
        'contact_phones',
        'settings',
        'whatsapp_template',
        'whatsapp_template_id',
        'sms_template',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'contribution_deadline' => 'date',
            'contact_phones' => 'array',
            'settings' => 'array',
            'published_at' => 'datetime',
            'status' => EventStatus::class,
            'show_on_website' => 'boolean',
            'is_sample' => 'boolean',
            'event_type' => EventTypeEnum::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            if (empty($event->uuid)) {
                $event->uuid = (string) Str::uuid();
            }
            if (empty($event->slug)) {
                $event->slug = static::generateUniqueSlug($event->title);
            }
        });

        static::saved(fn () => LandingCache::forget());
        static::deleted(fn () => LandingCache::forget());
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field) {
            return parent::resolveRouteBinding($value, $field);
        }

        return $this->where(function ($query) use ($value) {
            $query->where($this->getKeyName(), $value)
                ->orWhere('uuid', $value)
                ->orWhere('slug', $value);
        })->firstOrFail();
    }

    public static function generateUniqueSlug(string $base): string
    {
        $slug = Str::slug($base);
        $originalSlug = $slug;
        $counter = 1;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $originalSlug.'-'.$counter++;
        }

        return $slug;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function story(): HasOne
    {
        return $this->hasOne(EventStory::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(EventStaff::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    public function whatsappTemplate(): BelongsTo
    {
        return $this->belongsTo(WhatsAppTemplate::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    public function activeContributions(): HasMany
    {
        return $this->contributions()->whereHas('guest');
    }

    public function tables(): HasMany
    {
        return $this->hasMany(EventTable::class)->orderBy('sort_order');
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function scanLogs(): HasMany
    {
        return $this->hasMany(ScanLog::class);
    }

    public function guestImports(): HasMany
    {
        return $this->hasMany(GuestImport::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(EventExpense::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(EventCharge::class);
    }

    public function eventTypeSetting(): BelongsTo
    {
        return $this->belongsTo(EventType::class, 'event_type', 'slug');
    }

    public function committeeMembers(): HasMany
    {
        return $this->hasMany(EventCommitteeMember::class)
            ->orderByDesc('is_head')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function mcs(): HasMany
    {
        return $this->hasMany(EventMc::class)->orderBy('sort_order')->orderBy('id');
    }

    public function sampleInvitation(): HasOne
    {
        return $this->hasOne(SampleInvitation::class);
    }

    public function isSample(): bool
    {
        return (bool) $this->is_sample;
    }

    public function scopeNotSample($query)
    {
        return $query->where('is_sample', false);
    }

    public function scopeSample($query)
    {
        return $query->where('is_sample', true);
    }

    public function typeLabel(): string
    {
        return $this->eventTypeSetting?->name
            ?? $this->event_type?->label()
            ?? 'Event';
    }

    public function typePersonLabel(): string
    {
        return $this->eventTypeSetting?->person_label
            ?? $this->event_type?->personLabel()
            ?? 'Name';
    }

    public function typeHonoreeLabel(): string
    {
        return $this->eventTypeSetting?->honoree_label
            ?? $this->event_type?->honoreeLabel()
            ?? 'Honoree';
    }

    public function committeeLabel(): string
    {
        return $this->eventTypeSetting?->committee_label
            ?? $this->event_type?->committeeLabel()
            ?? 'Committee';
    }

    public function hasCommittee(): bool
    {
        if ($this->relationLoaded('committeeMembers')) {
            return $this->committeeMembers->isNotEmpty();
        }

        return $this->committeeMembers()->exists();
    }

    public function hasMcs(): bool
    {
        if ($this->relationLoaded('mcs')) {
            return $this->mcs->isNotEmpty();
        }

        return $this->mcs()->exists();
    }

    public function hasHostNote(): bool
    {
        return filled($this->host_note);
    }

    public function hasProgramSchedule(): bool
    {
        return $this->story?->programItems()->isNotEmpty() ?? false;
    }

    public function hasDressCode(): bool
    {
        return filled($this->dress_code_poster_path) || filled($this->dress_code_description);
    }

    public function getDressCodePosterUrlAttribute(): ?string
    {
        return $this->dress_code_poster_path ? asset('storage/'.$this->dress_code_poster_path) : null;
    }

    public function hasLocationMap(): bool
    {
        return filled($this->location_map_url);
    }

    public function locationMapQuery(): ?string
    {
        $url = trim((string) $this->location_map_url);
        $query = $this->venue;

        if ($url !== '') {
            $parts = parse_url($url);
            if (! empty($parts['query'])) {
                parse_str($parts['query'], $params);
                if (! empty($params['q'])) {
                    $query = $params['q'];
                }
            }
        }

        return filled($query) ? (string) $query : null;
    }

    public function locationMapEmbedUrl(): ?string
    {
        $query = $this->locationMapQuery();

        if ($query === null) {
            return null;
        }

        $url = trim((string) $this->location_map_url);

        if ($url !== '' && (str_contains($url, 'output=embed') || str_contains($url, '/maps/embed'))) {
            return $url;
        }

        return 'https://maps.google.com/maps?q='.rawurlencode($query).'&hl=en&z=15&output=embed';
    }

    public function getPosterUrlAttribute(): ?string
    {
        return $this->poster_path ? asset('storage/'.$this->poster_path) : null;
    }

    /**
     * True when the stored poster is a legacy video file. We no longer accept
     * new video uploads, but existing rows may still point to .mp4/.webm/.mov.
     */
    public function posterIsVideo(): bool
    {
        if (! $this->poster_path) {
            return false;
        }

        $extension = strtolower(pathinfo($this->poster_path, PATHINFO_EXTENSION));

        return in_array($extension, ['mp4', 'webm', 'mov'], true);
    }

    /**
     * True when the poster is a usable still image (not a legacy video).
     * Public views should render posters only through this check.
     */
    public function hasImagePoster(): bool
    {
        return filled($this->poster_path) && ! $this->posterIsVideo();
    }

    public function hasCustomInviteIcon(): bool
    {
        return filled($this->invite_icon_path);
    }

    public function getInviteIconUrlAttribute(): string
    {
        if ($this->invite_icon_path) {
            return asset('storage/'.$this->invite_icon_path);
        }

        if ($this->eventTypeSetting) {
            return $this->eventTypeSetting->invite_icon_url;
        }

        $asset = $this->event_type?->defaultInviteIconAsset() ?? 'images/events/default.svg';

        return asset($asset);
    }

    public function getDisplayNameAttribute(): string
    {
        if ($this->isCoupleEvent()) {
            return $this->coupleNames() ?: (string) $this->title;
        }

        return (string) ($this->person_name ?: $this->title);
    }

    /**
     * The people the event celebrates, without falling back to the event title.
     */
    public function getHonoreeNamesAttribute(): ?string
    {
        if ($this->isCoupleEvent()) {
            return $this->coupleNames() ?: null;
        }

        return trim((string) $this->person_name) ?: null;
    }

    /**
     * Couple names always display groom first, then bride.
     */
    public function coupleNames(): string
    {
        return implode(' & ', array_filter([
            trim((string) $this->groom_name),
            trim((string) $this->bride_name),
        ]));
    }

    public function isCoupleEvent(): bool
    {
        return $this->eventTypeSetting?->requires_couple
            ?? $this->event_type?->requiresCouple()
            ?? false;
    }

    public function requiresPerson(): bool
    {
        return $this->eventTypeSetting?->requires_person
            ?? $this->event_type?->requiresPerson()
            ?? false;
    }

    /**
     * Events start owned by the platform staff member who created them until a client owner is assigned from the Staff page.
     */
    public function hasClientOwner(): bool
    {
        return $this->owner !== null && ! $this->owner->isPlatformStaff();
    }

    /**
     * Title used in SMS and WhatsApp messages; falls back to the invitation title.
     */
    public function messageTitle(): string
    {
        return trim((string) ($this->settings['message_title'] ?? '')) ?: (string) $this->title;
    }

    public function isRsvpEnabled(): bool
    {
        return (bool) ($this->settings['rsvp_enabled'] ?? true);
    }

    public function inviteTheme(): InviteTheme
    {
        return InviteTheme::fromSettings($this->settings['invite_theme'] ?? null);
    }

    /**
     * Where to print the guest name on the share poster. Null when the owner has not turned it on.
     *
     * @return array{x: float, y: float, size: float, color: string}|null
     */
    public function posterGuestNameLayout(): ?array
    {
        $layout = $this->settings['poster_guest_name'] ?? null;

        if (! is_array($layout) || ! filter_var($layout['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $color = strtoupper((string) ($layout['color'] ?? '#5C4033'));
        if (! preg_match('/^#[0-9A-F]{6}$/', $color)) {
            $color = '#5C4033';
        }

        return [
            'x' => min(100, max(0, (float) ($layout['x'] ?? 50))),
            'y' => min(100, max(0, (float) ($layout['y'] ?? 50))),
            'size' => min(14, max(2, (float) ($layout['size'] ?? 5))),
            'color' => $color,
        ];
    }

    public function posterGuestNameToken(): string
    {
        $layout = $this->posterGuestNameLayout();

        if ($layout === null) {
            return 'off';
        }

        return substr(md5(json_encode($layout)), 0, 8);
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return $this->status->badgeColor();
    }

    public function isScannable(): bool
    {
        return $this->status->isScannable();
    }

    public function getArrivedCountAttribute(): int
    {
        return Cache::remember("event:{$this->id}:arrived", 60, function () {
            return (int) $this->checkIns()->sum('arrived_count');
        });
    }

    public function clearStatsCache(): void
    {
        Cache::forget("event:{$this->id}:arrived");
        Cache::forget("event:{$this->id}:stats");
        Cache::forget("event:{$this->id}:overview");
    }

    public function scopeForUser($query, User $user)
    {
        if ($user->isPlatformStaff()) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhereHas('staff', fn ($sq) => $sq->where('user_id', $user->id));
        });
    }

    public function scopeOwnedBy($query, User $user)
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeManagedBy($query, User $user)
    {
        return $query->where('user_id', '!=', $user->id)
            ->whereHas('staff', fn ($sq) => $sq->where('user_id', $user->id));
    }

    public function isCompleted(): bool
    {
        return $this->status === EventStatus::Completed;
    }

    public function scopeShowOnWebsite($query)
    {
        return $query->where('show_on_website', true)
            ->whereNotIn('status', [EventStatus::Draft, EventStatus::Archived]);
    }

    /**
     * Published or active events. Draft, completed, and archived events are excluded.
     */
    public function scopeCurrent($query)
    {
        return $query->whereIn('status', [EventStatus::Published, EventStatus::Active]);
    }

    public function staffRoleFor(User $user): ?EventStaffRole
    {
        if ($this->user_id === $user->id) {
            return null;
        }

        $assignment = $this->relationLoaded('staff')
            ? $this->staff->firstWhere('user_id', $user->id)
            : $this->staff()->where('user_id', $user->id)->first();

        return $assignment?->role;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }
}
