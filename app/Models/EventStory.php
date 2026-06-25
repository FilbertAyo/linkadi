<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventStory extends Model
{
    protected $fillable = [
        'event_id',
        'couple_story',
        'timeline',
        'program_schedule',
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
}
