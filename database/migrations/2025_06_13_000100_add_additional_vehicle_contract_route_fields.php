<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('fuel_type', 100)->nullable()->after('mileage');
            $table->decimal('tank_capacity', 8, 2)->nullable()->after('fuel_type');
        });

        Schema::table('contracts', function (Blueprint $table) {
            $table->json('route_additional_fields')->nullable()->after('contracted_id');
        });

        Schema::table('vehicle_routes', function (Blueprint $table) {
            $table->json('opening_additional_data')->nullable()->after('mileage_start');
            $table->json('closing_additional_data')->nullable()->after('opening_additional_data');
        });

        Schema::table('refuels', function (Blueprint $table) {
            $table->string('receipt_photo_path')->nullable()->after('total_amount');
            $table->string('odometer_photo_path')->nullable()->after('receipt_photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('refuels', function (Blueprint $table) {
            $table->dropColumn(['receipt_photo_path', 'odometer_photo_path']);
        });

        Schema::table('vehicle_routes', function (Blueprint $table) {
            $table->dropColumn(['opening_additional_data', 'closing_additional_data']);
        });

        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn('route_additional_fields');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['fuel_type', 'tank_capacity']);
        });
    }
};
