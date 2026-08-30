<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class EventStory extends Model
{
    protected $fillable = [
        'event_id',
        'couple_story',
        'timeline',
        'program_schedule',
        'program_image_path',
    ];

    protected function casts(): array
    {
        return [
            'timeline' => 'array',
            'program_schedule' => 'array',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @param  array<int, mixed>|null  $items
     * @return array<int, array{time: string, activity: string}>
     */
    public static function filterProgramSchedule(?array $items): array
    {
        return collect($items ?? [])
            ->filter(fn ($item) => is_array($item) && (filled($item['time'] ?? null) || filled($item['activity'] ?? null)))
            ->map(fn (array $item) => [
                'time' => trim((string) ($item['time'] ?? '')),
                'activity' => trim((string) ($item['activity'] ?? '')),
            ])
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, array{time: string, activity: string}>
     */
    public function programItems(): Collection
    {
        return collect(static::filterProgramSchedule($this->program_schedule));
    }

    public function hasProgramImage(): bool
    {
        return filled($this->program_image_path);
    }

    public function getProgramImageUrlAttribute(): ?string
    {
        return $this->program_image_path
            ? asset('storage/'.$this->program_image_path)
            : null;
    }
}
