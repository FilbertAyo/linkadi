<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64)->unique();
            $table->string('label');
            $table->string('content_sid', 64)->unique();
            $table->string('language', 16)->default('sw');
            $table->string('category', 32)->default('marketing');
            $table->text('body');
            $table->string('media_url', 500)->nullable();
            $table->string('button_text', 64)->nullable();
            $table->json('variable_map')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('whatsapp_template_id')
                ->nullable()
                ->after('whatsapp_template')
                ->constrained('whatsapp_templates')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('whatsapp_template_id');
        });

        Schema::dropIfExists('whatsapp_templates');
    }
};
