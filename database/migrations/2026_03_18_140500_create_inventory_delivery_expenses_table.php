<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_delivery_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('profile_id')->nullable()->constrained('profiles')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();

            $table->decimal('amount', 10, 2);
            $table->string('currency', 10)->default('TZS');
            $table->string('category', 50)->default('transport');
            $table->text('description')->nullable();
            $table->timestamp('incurred_at')->nullable();
            $table->timestamps();

            $table->index(['staff_id', 'incurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_delivery_expenses');
    }
};

