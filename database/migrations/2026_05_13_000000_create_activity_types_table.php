<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')
                ->constrained('entities')
                ->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('requires_vehicle')->default(false);
            $table->boolean('requires_start_mileage')->default(false);
            $table->boolean('requires_end_mileage')->default(false);
            $table->boolean('requires_checklist')->default(false);
            $table->foreignId('checklist_template_id')
                ->nullable()
                ->constrained('checklist_templates')
                ->nullOnDelete();
            $table->json('start_fields')->nullable();
            $table->json('completion_fields')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['entity_id', 'name'], 'activity_types_entity_name_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_types');
    }
};
