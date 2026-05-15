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
    Schema::create('vehicle_routes', function (Blueprint $table) {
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
        $table->dateTime('start_date');
        $table->dateTime('end_date')->nullable();
        $table->string('origin');
        $table->string('destination');
        $table->integer('mileage_start');
        $table->integer('mileage_end')->nullable();
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_routes');
    }
};
