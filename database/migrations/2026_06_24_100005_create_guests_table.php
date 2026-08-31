<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('guest_code');
            $table->string('full_name');
            $table->string('phone')->nullable();
            $table->string('guest_category')->nullable();
            $table->unsignedTinyInteger('party_size')->default(1);
            $table->string('vip_category')->nullable();
            $table->text('notes')->nullable();
            $table->string('payment_status')->default('unpaid');
            $table->foreignId('event_table_id')->nullable()->constrained('event_tables')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['event_id', 'guest_code']);
            $table->index(['event_id', 'phone']);
            $table->index(['event_id', 'uuid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guests');
    }
};
