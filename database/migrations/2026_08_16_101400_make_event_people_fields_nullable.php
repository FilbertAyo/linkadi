<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        // SQLite tests already create these columns as nullable.
        if ($driver === 'sqlite') {
            return;
        }

        // Non-wedding types (including social gatherings) store no bride/groom.
        // Production may still have NOT NULL from the original wedding-only schema;
        // the earlier ->change() lived in an already-run migration so it never applied.
        if (in_array($driver, ['pgsql', 'postgres'], true)) {
            DB::statement('ALTER TABLE events ALTER COLUMN bride_name DROP NOT NULL');
            DB::statement('ALTER TABLE events ALTER COLUMN groom_name DROP NOT NULL');

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE events MODIFY bride_name VARCHAR(255) NULL');
            DB::statement('ALTER TABLE events MODIFY groom_name VARCHAR(255) NULL');

            return;
        }

        Schema::table('events', function ($table) {
            $table->string('bride_name')->nullable()->change();
            $table->string('groom_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep columns nullable — social gatherings may have no couple names.
    }
};
