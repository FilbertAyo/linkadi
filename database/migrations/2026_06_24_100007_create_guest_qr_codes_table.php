<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_qr_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->string('invite_code', 12)->nullable()->unique();
            $table->string('token_hash');
            $table->text('token_encrypted')->nullable();
            $table->string('qr_image_path')->nullable();
            $table->timestamp('generated_at');
            $table->timestamp('revoked_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('token_hash');
            $table->index(['guest_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_qr_codes');
    }
};
