<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('checklists', function (Blueprint $table) {
            // adiciona a quilometragem no momento do checklist
            $table->float('vehicle_mileage')->after('vehicle_id');

            // caminho da foto do odômetro
            $table->string('odometer_photo_path')->nullable()->after('vehicle_mileage');
        });
    }

    public function down()
    {
        Schema::table('checklists', function (Blueprint $table) {
            $table->dropColumn(['vehicle_mileage', 'odometer_photo_path']);
        });
    }
};
