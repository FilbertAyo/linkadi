<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestQrCode extends Model
{
    protected $fillable = [
        'guest_id',
        'invite_code',
        'token_hash',
        'token_encrypted',
        'qr_image_path',
        'generated_at',
        'revoked_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
            'revoked_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}
