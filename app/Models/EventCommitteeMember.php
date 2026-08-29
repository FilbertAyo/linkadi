<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventCommitteeMember extends Model
{
    protected $fillable = [
        'event_id',
        'name',
        'phone',
        'is_head',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_head' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
