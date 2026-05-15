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
    Schema::create('vehicles', function (Blueprint $table) {
        $table->id();
        $table->foreignId('entity_id')
              ->constrained('entities')
              ->cascadeOnDelete();
        $table->foreignId('company_id')
              ->nullable()
              ->constrained()
              ->nullOnDelete();
        $table->string('plate')->unique();
        $table->string('make')->nullable();
        $table->string('model')->nullable();
        $table->year('year')->nullable();
        $table->integer('mileage')->default(0); // km atual
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
