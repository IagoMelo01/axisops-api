<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('checklist_questions', function (Blueprint $table) {
            // Se admin quiser foto quando item estiver OK
            $table->boolean('require_photo_ok')
                  ->default(false)
                  ->after('order');
            // Se admin quiser foto quando item estiver NÃO OK
            $table->boolean('require_photo_not_ok')
                  ->default(false)
                  ->after('require_photo_ok');
        });
    }

    public function down()
    {
        Schema::table('checklist_questions', function (Blueprint $table) {
            $table->dropColumn(['require_photo_ok', 'require_photo_not_ok']);
        });
    }
};
