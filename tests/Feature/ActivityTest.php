<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\Checklist;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\Entity;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_store_is_idempotent_by_uuid(): void
    {
        [$driver, $vehicle, $type] = $this->createScenario();

        Sanctum::actingAs($driver);

        $activityUuid = (string) Str::uuid();
        $payload = [
            'uuid' => $activityUuid,
            'activity_type_id' => $type->id,
            'title' => 'Visita ao cliente',
            'description' => 'Coleta de assinatura',
            'vehicle_id' => $vehicle->id,
            'assigned_user_id' => $driver->id,
            'location_start' => 'Base',
            'custom_data' => [
                'cliente' => 'ACME',
            ],
        ];

        $this->postJson('/api/activities', $payload)
            ->assertCreated()
            ->assertJsonPath('client_uuid', $activityUuid)
            ->assertJsonPath('status', Activity::STATUS_PENDING);

        $this->postJson('/api/activities', $payload)
            ->assertOk()
            ->assertJsonPath('client_uuid', $activityUuid);

        $this->assertSame(1, Activity::query()->where('client_uuid', $activityUuid)->count());
    }

    public function test_activity_store_rejects_related_records_from_another_entity(): void
    {
        [$driver, $vehicle, $type] = $this->createScenario();
        $otherVehicle = Vehicle::factory()
            ->for(Entity::factory()->create())
            ->for(Company::factory()->create())
            ->create();

        Sanctum::actingAs($driver);

        $this->postJson('/api/activities', [
            'uuid' => (string) Str::uuid(),
            'activity_type_id' => $type->id,
            'title' => 'Atividade externa',
            'vehicle_id' => $otherVehicle->id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['vehicle_id']);

        $this->assertSame(0, Activity::query()->count());
        $this->assertNotNull($vehicle);
    }

    public function test_activity_start_and_complete_enforce_type_requirements(): void
    {
        [$driver, $vehicle, $type, $template] = $this->createScenario([
            'requires_vehicle' => true,
            'requires_start_mileage' => true,
            'requires_end_mileage' => true,
            'requires_checklist' => true,
        ]);

        Sanctum::actingAs($driver);

        $activity = Activity::create([
            'client_uuid' => (string) Str::uuid(),
            'entity_id' => $driver->entity_id,
            'activity_type_id' => $type->id,
            'title' => 'Inspecao operacional',
            'status' => Activity::STATUS_PENDING,
            'priority' => Activity::PRIORITY_NORMAL,
            'vehicle_id' => $vehicle->id,
        ]);

        $this->postJson("/api/activities/{$activity->id}/start", [
            'location_start' => 'Base',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['mileage_start']);

        $this->postJson("/api/activities/{$activity->id}/start", [
            'location_start' => 'Base',
            'mileage_start' => 12000,
        ])
            ->assertOk()
            ->assertJsonPath('status', Activity::STATUS_IN_PROGRESS);

        $this->postJson("/api/activities/{$activity->id}/complete", [
            'location_end' => 'Base',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['mileage_end', 'checklist_id']);

        $checklist = Checklist::factory()
            ->for($driver->entity)
            ->for($vehicle)
            ->for($driver, 'user')
            ->create([
                'checklist_template_id' => $template->id,
                'status' => 'OK',
            ]);

        $this->postJson("/api/activities/{$activity->id}/complete", [
            'mileage_end' => 12150,
            'location_end' => 'Base',
            'checklist_id' => $checklist->id,
            'completion_data' => [
                'resultado' => 'concluido',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('status', Activity::STATUS_COMPLETED)
            ->assertJsonPath('mileage_end', 12150);
    }

    public function test_activity_index_is_scoped_by_entity(): void
    {
        [$driver, , $type] = $this->createScenario();
        $otherEntity = Entity::factory()->create();
        $otherType = ActivityType::factory()->for($otherEntity)->create();

        Activity::factory()->for($driver->entity)->for($type, 'type')->create([
            'title' => 'Atividade visivel',
        ]);
        Activity::factory()->for($otherEntity)->for($otherType, 'type')->create([
            'title' => 'Atividade de outra entidade',
        ]);

        Sanctum::actingAs($driver);

        $this->getJson('/api/activities')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Atividade visivel');
    }

    private function createScenario(array $typeOverrides = []): array
    {
        $entity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $driver = User::factory()->for($entity)->for($company)->create([
            'role' => UserRole::DRIVER,
        ]);
        $template = ChecklistTemplate::factory()->for($entity)->create([
            'created_by' => $driver->id,
        ]);
        $vehicle = Vehicle::factory()->for($entity)->for($company)->create([
            'checklist_template_id' => $template->id,
        ]);
        $type = ActivityType::factory()->for($entity)->create(array_merge([
            'checklist_template_id' => $template->id,
        ], $typeOverrides));

        return [$driver, $vehicle, $type, $template];
    }
}
