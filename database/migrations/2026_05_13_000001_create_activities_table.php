<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->nullable();
            $table->foreignId('entity_id')
                ->constrained('entities')
                ->cascadeOnDelete();
            $table->foreignId('activity_type_id')
                ->constrained('activity_types')
                ->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 30)->default('pending');
            $table->string('priority', 20)->default('normal');
            $table->foreignId('assigned_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('vehicle_id')
                ->nullable()
                ->constrained('vehicles')
                ->nullOnDelete();
            $table->foreignId('contract_id')
                ->nullable()
                ->constrained('contracts')
                ->nullOnDelete();
            $table->foreignId('checklist_id')
                ->nullable()
                ->constrained('checklists')
                ->nullOnDelete();
            $table->dateTime('start_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('due_at')->nullable();
            $table->string('location_start')->nullable();
            $table->string('location_end')->nullable();
            $table->integer('mileage_start')->nullable();
            $table->integer('mileage_end')->nullable();
            $table->json('custom_data')->nullable();
            $table->json('completion_data')->nullable();
            $table->timestamps();

            $table->unique(['entity_id', 'client_uuid'], 'activities_entity_client_uuid_unique');
            $table->index(['entity_id', 'updated_at'], 'activities_entity_updated_at_index');
            $table->index(['entity_id', 'status'], 'activities_entity_status_index');
            $table->index(['entity_id', 'due_at'], 'activities_entity_due_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
