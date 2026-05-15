<?php

// database/migrations/xxxx_xx_xx_create_contracts_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')
                  ->constrained('entities')
                  ->cascadeOnDelete();
            $table->string('name');
            $table->string('address');
            $table->foreignId('city_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();
            $table->foreignId('contractor_id')
                  ->nullable()
                  ->constrained('companies')
                  ->nullOnDelete();   // quem contrata
            $table->foreignId('contracted_id')
                  ->nullable()
                  ->constrained('companies')
                  ->nullOnDelete();   // quem é contratado
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('contracts');
    }
};
