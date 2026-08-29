<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('events', 'show_on_website')) {
            Schema::table('events', function (Blueprint $table) {
                $table->boolean('show_on_website')->default(false);
                $table->index('show_on_website');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('events', 'show_on_website')) {
            return;
        }

        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['show_on_website']);
            $table->dropColumn('show_on_website');
        });
    }
};
