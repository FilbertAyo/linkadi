<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('galleries');
        Storage::disk('public')->deleteDirectory('event-galleries');
    }

    public function down(): void
    {
        // Gallery feature was removed; table is not restored.
    }
};
