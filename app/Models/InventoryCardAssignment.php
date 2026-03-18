<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryCardAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'staff_id',
        'inventory_card_id',
        'quantity',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function inventoryCard(): BelongsTo
    {
        return $this->belongsTo(InventoryCard::class);
    }
}

