<?php

use App\Services\TestCardService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('test_card_requests', function (Blueprint $table) {
            $table->foreignId('guest_id')
                ->nullable()
                ->after('sample_invitation_id')
                ->constrained()
                ->nullOnDelete();
            $table->timestamp('whatsapp_sent_at')
                ->nullable()
                ->after('sent_at');
        });

        app(TestCardService::class)->backfillSampleGuests();
    }

    public function down(): void
    {
        Schema::table('test_card_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guest_id');
            $table->dropColumn('whatsapp_sent_at');
        });
    }
};
