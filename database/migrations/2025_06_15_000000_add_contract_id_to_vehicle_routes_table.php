<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_routes', function (Blueprint $table) {
            $table->foreignId('contract_id')
                ->nullable()
                ->after('vehicle_id')
                ->constrained()
                ->nullOnDelete();
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::table('vehicle_routes')->get(['id', 'vehicle_id'])->each(function ($route) {
                $contractId = DB::table('vehicles')
                    ->where('id', $route->vehicle_id)
                    ->value('contract_id');

                if ($contractId !== null) {
                    DB::table('vehicle_routes')
                        ->where('id', $route->id)
                        ->update(['contract_id' => $contractId]);
                }
            });
        } else {
            DB::statement('UPDATE vehicle_routes vr JOIN vehicles v ON v.id = vr.vehicle_id SET vr.contract_id = v.contract_id');
        }
    }

    public function down(): void
    {
        Schema::table('vehicle_routes', function (Blueprint $table) {
            $table->dropForeign(['contract_id']);
            $table->dropColumn('contract_id');
        });
    }
};
