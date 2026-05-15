<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::create('checklist_questions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('entity_id')
              ->constrained('entities')
              ->cascadeOnDelete();
        $table->foreignId('checklist_template_id')
              ->nullable()
              ->constrained('checklist_templates')
              ->nullOnDelete();
        $table->text('text');
        $table->integer('order')->default(0);
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklist_questions');
    }
};
