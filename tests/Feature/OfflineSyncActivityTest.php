<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\Company;
use App\Models\Entity;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OfflineSyncActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_push_activities_requires_authentication(): void
    {
        $this->postJson('/api/sync/push/activities', [])
            ->assertUnauthorized();
    }

    public function test_sync_push_activities_accepts_uuid_alias_and_is_idempotent(): void
    {
        [$driver, $vehicle, $type] = $this->createScenario();

        Sanctum::actingAs($driver);

        $activityUuid = (string) Str::uuid();
        $payload = [
            'uuid' => $activityUuid,
            'activity_type_id' => $type->id,
            'title' => 'Visita offline',
            'vehicle_id' => $vehicle->id,
            'custom_data' => [
                'cliente' => 'ACME',
            ],
        ];

        $this->postJson('/api/sync/push/activities', $payload)
            ->assertOk()
            ->assertJsonPath('results.activities.0.client_uuid', $activityUuid)
            ->assertJsonPath('results.activities.0.status', 'created')
            ->assertJsonPath('errors', []);

        $this->postJson('/api/sync/push/activities', $payload)
            ->assertOk()
            ->assertJsonPath('results.activities.0.client_uuid', $activityUuid)
            ->assertJsonPath('results.activities.0.status', 'updated')
            ->assertJsonPath('errors', []);

        $this->assertSame(1, Activity::query()->where('client_uuid', $activityUuid)->count());
    }

    public function test_sync_push_activities_rejects_activity_type_from_another_entity(): void
    {
        [$driver, $vehicle] = $this->createScenario();
        $otherType = ActivityType::factory()->for(Entity::factory()->create())->create();

        Sanctum::actingAs($driver);

        $this->postJson('/api/sync/push/activities', [
            'uuid' => (string) Str::uuid(),
            'activity_type_id' => $otherType->id,
            'title' => 'Atividade invalida',
            'vehicle_id' => $vehicle->id,
        ])
            ->assertOk()
            ->assertJsonPath('results.activities', [])
            ->assertJsonPath('errors.0.resource', 'activities')
            ->assertJsonPath('errors.0.fields.activity_type_id.0', 'The selected activity_type_id is invalid.');

        $this->assertSame(0, Activity::query()->count());
    }

    private function createScenario(): array
    {
        $entity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $driver = User::factory()->for($entity)->for($company)->create([
            'role' => UserRole::DRIVER,
        ]);
        $vehicle = Vehicle::factory()->for($entity)->for($company)->create();
        $type = ActivityType::factory()->for($entity)->create();

        return [$driver, $vehicle, $type];
    }
}
