<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->text('sms_template')->nullable()->after('whatsapp_template');
        });

        Schema::table('sms_logs', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_id');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('sms_template');
        });
    }
};
