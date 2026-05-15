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
    Schema::create('checklists', function (Blueprint $table) {
        $table->id();
        $table->foreignId('entity_id')
              ->constrained('entities')
              ->cascadeOnDelete();
        $table->foreignId('vehicle_id')
              ->nullable()
              ->constrained()
              ->nullOnDelete();
        $table->foreignId('user_id')
              ->nullable()
              ->constrained()
              ->nullOnDelete();
        $table->date('date');
        $table->enum('status', ['PENDING','COMPLETED'])
              ->default('PENDING');
        $table->text('observations')->nullable();
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklists');
    }
};
