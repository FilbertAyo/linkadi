<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_stories', function (Blueprint $table) {
            $table->string('program_image_path')->nullable()->after('program_schedule');
        });
    }

    public function down(): void
    {
        Schema::table('event_stories', function (Blueprint $table) {
            $table->dropColumn('program_image_path');
        });
    }
};
