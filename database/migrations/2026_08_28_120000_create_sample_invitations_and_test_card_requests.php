<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('is_sample')->default(false)->after('status');
            $table->index('is_sample');
        });

        Schema::create('sample_invitations', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->foreignId('event_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('test_card_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_invitation_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('phone', 20);
            $table->string('status', 20)->default('pending');
            $table->foreignId('sms_log_id')->nullable()->constrained('sms_logs')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['sample_invitation_id', 'phone']);
            $table->index('phone');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_card_requests');
        Schema::dropIfExists('sample_invitations');

        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['is_sample']);
            $table->dropColumn('is_sample');
        });
    }
};
