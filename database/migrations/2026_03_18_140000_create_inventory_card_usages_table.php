<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_card_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('inventory_card_id')->constrained('inventory_cards')->cascadeOnDelete();
            $table->unsignedInteger('quantity');

            $table->foreignId('profile_id')->nullable()->constrained('profiles')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();

            $table->timestamp('used_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['staff_id', 'inventory_card_id']);
            $table->index(['staff_id', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_card_usages');
    }
};

