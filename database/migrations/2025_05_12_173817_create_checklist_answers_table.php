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
        Schema::create('checklist_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')
                  ->constrained('entities')
                  ->cascadeOnDelete();
            $table->foreignId('checklist_id')
                ->nullable()
                ->constrained('checklists')
                ->nullOnDelete();
            $table->foreignId('question_id')
                ->nullable()
                ->constrained('checklist_questions')
                ->nullOnDelete();
            $table->enum('answer', ['OK', 'NOT_OK', 'DAMAGED', 'NA']);
            $table->text('comment')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklist_answers');
    }
};
