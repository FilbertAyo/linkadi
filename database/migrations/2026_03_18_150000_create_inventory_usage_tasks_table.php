<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_usage_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('inventory_card_id')->constrained('inventory_cards')->cascadeOnDelete();
            $table->unsignedInteger('quantity');

            $table->foreignId('profile_id')->nullable()->constrained('profiles')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();

            $table->decimal('transport_amount', 10, 2)->nullable();
            $table->text('transport_description')->nullable();
            $table->text('notes')->nullable();

            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['staff_id', 'inventory_card_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_usage_tasks');
    }
};

