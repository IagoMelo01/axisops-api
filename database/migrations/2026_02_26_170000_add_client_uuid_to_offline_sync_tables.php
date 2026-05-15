<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checklists', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable()->after('id');
            $table->unique(['entity_id', 'client_uuid'], 'checklists_entity_client_uuid_unique');
            $table->index(['entity_id', 'updated_at'], 'checklists_entity_updated_at_index');
        });

        Schema::table('checklist_answers', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable()->after('id');
            $table->unique(['entity_id', 'client_uuid'], 'checklist_answers_entity_client_uuid_unique');
            $table->index(['entity_id', 'updated_at'], 'checklist_answers_entity_updated_at_index');
        });

        Schema::table('vehicle_routes', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable()->after('id');
            $table->unique(['entity_id', 'client_uuid'], 'vehicle_routes_entity_client_uuid_unique');
            $table->index(['entity_id', 'updated_at'], 'vehicle_routes_entity_updated_at_index');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable()->after('id');
            $table->unique(['entity_id', 'client_uuid'], 'expenses_entity_client_uuid_unique');
            $table->index(['entity_id', 'updated_at'], 'expenses_entity_updated_at_index');
        });

        Schema::table('refuels', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable()->after('id');
            $table->unique(['entity_id', 'client_uuid'], 'refuels_entity_client_uuid_unique');
            $table->index(['entity_id', 'updated_at'], 'refuels_entity_updated_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('refuels', function (Blueprint $table) {
            $table->dropIndex('refuels_entity_updated_at_index');
            $table->dropUnique('refuels_entity_client_uuid_unique');
            $table->dropColumn('client_uuid');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('expenses_entity_updated_at_index');
            $table->dropUnique('expenses_entity_client_uuid_unique');
            $table->dropColumn('client_uuid');
        });

        Schema::table('vehicle_routes', function (Blueprint $table) {
            $table->dropIndex('vehicle_routes_entity_updated_at_index');
            $table->dropUnique('vehicle_routes_entity_client_uuid_unique');
            $table->dropColumn('client_uuid');
        });

        Schema::table('checklist_answers', function (Blueprint $table) {
            $table->dropIndex('checklist_answers_entity_updated_at_index');
            $table->dropUnique('checklist_answers_entity_client_uuid_unique');
            $table->dropColumn('client_uuid');
        });

        Schema::table('checklists', function (Blueprint $table) {
            $table->dropIndex('checklists_entity_updated_at_index');
            $table->dropUnique('checklists_entity_client_uuid_unique');
            $table->dropColumn('client_uuid');
        });
    }
};
