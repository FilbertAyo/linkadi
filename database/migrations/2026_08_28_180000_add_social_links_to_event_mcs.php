<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('event_mcs')) {
            return;
        }

        Schema::table('event_mcs', function (Blueprint $table) {
            if (! Schema::hasColumn('event_mcs', 'instagram')) {
                $table->string('instagram')->nullable();
            }
            if (! Schema::hasColumn('event_mcs', 'facebook')) {
                $table->string('facebook')->nullable();
            }
            if (! Schema::hasColumn('event_mcs', 'whatsapp')) {
                $table->string('whatsapp', 40)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('event_mcs')) {
            return;
        }

        Schema::table('event_mcs', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('event_mcs', 'instagram') ? 'instagram' : null,
                Schema::hasColumn('event_mcs', 'facebook') ? 'facebook' : null,
                Schema::hasColumn('event_mcs', 'whatsapp') ? 'whatsapp' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
