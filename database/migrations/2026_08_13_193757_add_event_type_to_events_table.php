<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('events', 'event_type')) {
            Schema::table('events', function (Blueprint $table) {
                $table->string('event_type')->default('wedding')->after('user_id');
                $table->index('event_type');
            });
        }

        if (! Schema::hasColumn('events', 'person_name')) {
            Schema::table('events', function (Blueprint $table) {
                $table->string('person_name')->nullable()->after('groom_name');
            });
        }

        Schema::table('events', function (Blueprint $table) {
            $table->string('bride_name')->nullable()->change();
            $table->string('groom_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (Schema::hasColumn('events', 'event_type')) {
                $table->dropIndex(['event_type']);
                $table->dropColumn('event_type');
            }
            if (Schema::hasColumn('events', 'person_name')) {
                $table->dropColumn('person_name');
            }
        });
    }
};
