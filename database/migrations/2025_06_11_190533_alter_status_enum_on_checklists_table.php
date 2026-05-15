<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        // If running on SQLite (tests), simply drop and re-add the column
        if (DB::getDriverName() !== 'mysql') {
            Schema::table('checklists', function (Blueprint $table) {
                $table->dropColumn('status');
            });
            Schema::table('checklists', function (Blueprint $table) {
                $table->string('status')->default('OK');
            });
            return;
        }

        // 0) Remap everything to a valid value
        DB::table('checklists')
            ->whereNotIn('status', ['OK', 'NOT_OK', 'DAMAGED'])
            ->update(['status' => 'OK']);

        // 1) Change the ENUM
        DB::statement(<<<SQL
            ALTER TABLE `checklists`
            MODIFY `status`
            ENUM('OK','NOT_OK','DAMAGED') NOT NULL DEFAULT 'OK'
        SQL);
    }

    public function down()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Revert to the original enum
        DB::statement(
            "ALTER TABLE `checklists` MODIFY `status` ENUM('PENDING','COMPLETED') NOT NULL DEFAULT 'PENDING'"
        );
    }
};
