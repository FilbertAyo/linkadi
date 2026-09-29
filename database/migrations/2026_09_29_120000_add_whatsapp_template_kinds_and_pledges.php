<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('family_name')->nullable()->after('title');
        });

        Schema::table('contributions', function (Blueprint $table) {
            $table->decimal('pledged_amount', 12, 2)->nullable()->after('amount');
            $table->timestamp('pledged_at')->nullable()->after('pledged_amount');
            $table->string('pledge_label')->nullable()->after('pledged_at');
        });

        Schema::table('whatsapp_templates', function (Blueprint $table) {
            $table->string('content_sid', 64)->nullable()->change();
            $table->string('kind', 32)->default('invite_link')->after('name');
            $table->json('buttons')->nullable()->after('variable_map');
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->foreignId('whatsapp_template_id')
                ->nullable()
                ->after('event_id')
                ->constrained('whatsapp_templates')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('whatsapp_template_id');
        });

        Schema::table('whatsapp_templates', function (Blueprint $table) {
            $table->dropColumn(['kind', 'buttons']);
            $table->string('content_sid', 64)->nullable(false)->change();
        });

        Schema::table('contributions', function (Blueprint $table) {
            $table->dropColumn(['pledged_amount', 'pledged_at', 'pledge_label']);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('family_name');
        });
    }
};
