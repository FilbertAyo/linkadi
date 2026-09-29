<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type')->default('wedding');
            $table->string('bride_name')->nullable();
            $table->string('groom_name')->nullable();
            $table->string('person_name')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('host_note')->nullable();
            $table->string('poster_path')->nullable();
            $table->string('invite_icon_path')->nullable();
            $table->string('dress_code_poster_path')->nullable();
            $table->text('dress_code_description')->nullable();
            $table->dateTime('event_date');
            $table->string('venue');
            $table->string('location_map_url')->nullable();
            $table->date('contribution_deadline')->nullable();
            $table->string('status')->default('draft');
            $table->boolean('is_sample')->default(false);
            $table->boolean('show_on_website')->default(false);
            $table->string('organizer_name')->nullable();
            $table->json('contact_phones')->nullable();
            $table->json('settings')->nullable();
            $table->text('whatsapp_template')->nullable();
            $table->text('sms_template')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('is_sample');
            $table->index('event_date');
            $table->index('event_type');
            $table->index('show_on_website');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
