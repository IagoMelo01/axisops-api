<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('checklists', function (Blueprint $table) {
            // adiciona o campo template com FK para checklist_templates
            $table->foreignId('checklist_template_id')
                  ->nullable()
                  ->after('date')
                  ->constrained('checklist_templates')
                  ->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('checklists', function (Blueprint $table) {
            $table->dropForeign(['checklist_template_id']);
            $table->dropColumn('checklist_template_id');
        });
    }
};
