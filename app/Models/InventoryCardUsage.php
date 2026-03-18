<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryCardUsage extends Model
{
    use HasFactory;

    protected $fillable = [
        'staff_id',
        'inventory_card_id',
        'quantity',
        'profile_id',
        'order_id',
        'used_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function inventoryCard(): BelongsTo
    {
        return $this->belongsTo(InventoryCard::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}

