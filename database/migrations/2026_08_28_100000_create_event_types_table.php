<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('default_icon_asset');
            $table->string('invite_icon_path')->nullable();
            $table->boolean('requires_couple')->default(false);
            $table->boolean('requires_person')->default(true);
            $table->string('person_label')->default('Honoree Name');
            $table->string('person_hint')->nullable();
            $table->string('honoree_label')->default('Honoree');
            $table->string('committee_label')->nullable();
            $table->boolean('uses_gold_accent')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_types');
    }
};
