<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_qr_codes', function (Blueprint $table) {
            $table->string('invite_code', 12)->nullable()->unique()->after('guest_id');
        });
    }

    public function down(): void
    {
        Schema::table('guest_qr_codes', function (Blueprint $table) {
            $table->dropColumn('invite_code');
        });
    }
};
