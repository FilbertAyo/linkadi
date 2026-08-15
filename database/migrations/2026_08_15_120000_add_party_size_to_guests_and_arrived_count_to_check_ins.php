<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->unsignedTinyInteger('party_size')->default(1)->after('guest_category');
        });

        DB::table('guests')->where('guest_category', 'Double')->update(['party_size' => 2]);

        Schema::table('check_ins', function (Blueprint $table) {
            $table->unsignedTinyInteger('arrived_count')->default(1)->after('checked_in_at');
        });

        DB::statement(
            'UPDATE check_ins SET arrived_count = COALESCE(('
            .'SELECT party_size FROM guests WHERE guests.id = check_ins.guest_id'
            .'), 1)'
        );
    }

    public function down(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropColumn('arrived_count');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn('party_size');
        });
    }
};
