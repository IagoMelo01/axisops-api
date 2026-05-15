<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Checklist;
use App\Models\ChecklistAnswer;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Entity;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_push_is_idempotent_for_checklists_and_answers(): void
    {
        [$driver, $vehicle, $question] = $this->createChecklistSyncScenario();

        Sanctum::actingAs($driver);

        $checklistUuid = (string) Str::uuid();
        $answerUuid = (string) Str::uuid();

        $payload = [
            'checklists' => [[
                'client_uuid' => $checklistUuid,
                'vehicle_id' => $vehicle->id,
                'date' => now()->toDateString(),
                'status' => 'OK',
                'vehicle_mileage' => 12345,
                'observations' => 'Sincronizado offline',
            ]],
            'checklist_answers' => [[
                'client_uuid' => $answerUuid,
                'checklist_client_uuid' => $checklistUuid,
                'question_id' => $question->id,
                'answer' => 'OK',
                'comment' => 'Resposta enviada no lote',
            ]],
        ];

        $this->postJson('/api/sync/push', $payload)
            ->assertOk()
            ->assertJsonPath('errors', []);

        $this->postJson('/api/sync/push', $payload)
            ->assertOk()
            ->assertJsonPath('errors', []);

        $this->assertSame(1, Checklist::query()->where('client_uuid', $checklistUuid)->count());
        $this->assertSame(1, ChecklistAnswer::query()->where('client_uuid', $answerUuid)->count());
    }

    public function test_single_queue_checklist_endpoint_is_idempotent(): void
    {
        [$driver, $vehicle] = $this->createChecklistSyncScenario();

        Sanctum::actingAs($driver);

        $checklistUuid = (string) Str::uuid();

        $payload = [
            'client_uuid' => $checklistUuid,
            'vehicle_id' => $vehicle->id,
            'date' => now()->toDateString(),
            'status' => 'OK',
            'vehicle_mileage' => 15000,
            'observations' => 'Checklist unitario em fila',
        ];

        $first = $this->postJson('/api/sync/push/checklists', $payload)
            ->assertOk()
            ->assertJsonPath('errors', []);

        $firstChecklistId = $first->json('results.checklists.0.id');

        $this->postJson('/api/sync/push/checklists', $payload)
            ->assertOk()
            ->assertJsonPath('errors', []);

        $this->assertSame(1, Checklist::query()->where('client_uuid', $checklistUuid)->count());
        $this->assertNotNull($firstChecklistId);
    }

    public function test_single_queue_checklist_answer_endpoint_accepts_checklist_id_from_previous_call(): void
    {
        [$driver, $vehicle, $question] = $this->createChecklistSyncScenario();

        Sanctum::actingAs($driver);

        $checklistUuid = (string) Str::uuid();
        $answerUuid = (string) Str::uuid();

        $checklistResponse = $this->postJson('/api/sync/push/checklists', [
            'client_uuid' => $checklistUuid,
            'vehicle_id' => $vehicle->id,
            'date' => now()->toDateString(),
            'status' => 'OK',
            'vehicle_mileage' => 20000,
        ])
            ->assertOk()
            ->assertJsonPath('errors', []);

        $checklistId = $checklistResponse->json('results.checklists.0.id');
        $this->assertNotNull($checklistId);

        $this->postJson('/api/sync/push/checklist-answers', [
            'client_uuid' => $answerUuid,
            'checklist_id' => $checklistId,
            'question_id' => $question->id,
            'answer' => 'NOT_OK',
            'comment' => 'Resposta em fila 1 a 1',
        ])
            ->assertOk()
            ->assertJsonPath('errors', []);

        $this->assertDatabaseHas('checklist_answers', [
            'client_uuid' => $answerUuid,
            'checklist_id' => $checklistId,
            'question_id' => $question->id,
            'answer' => 'NOT_OK',
        ]);

        $this->assertDatabaseHas('checklists', [
            'id' => $checklistId,
            'status' => 'NOT_OK',
        ]);
    }

    public function test_single_queue_route_endpoint_is_idempotent_by_client_uuid(): void
    {
        [$driver, $vehicle] = $this->createChecklistSyncScenario();

        Sanctum::actingAs($driver);

        $routeUuid = (string) Str::uuid();

        $this->postJson('/api/sync/push/routes', [
            'client_uuid' => $routeUuid,
            'vehicle_id' => $vehicle->id,
            'start_date' => now()->toIso8601String(),
            'origin' => 'Garagem',
            'destination' => 'Cliente A',
            'mileage_start' => 1000,
        ])
            ->assertOk()
            ->assertJsonPath('errors', []);

        $this->postJson('/api/sync/push/routes', [
            'client_uuid' => $routeUuid,
            'vehicle_id' => $vehicle->id,
            'destination' => 'Cliente B',
        ])
            ->assertOk()
            ->assertJsonPath('errors', []);

        $this->assertSame(1, VehicleRoute::query()->where('client_uuid', $routeUuid)->count());
        $this->assertDatabaseHas('vehicle_routes', [
            'client_uuid' => $routeUuid,
            'destination' => 'Cliente B',
        ]);
    }

    public function test_single_queue_route_endpoint_validates_required_legacy_opening_fields(): void
    {
        [$driver, $vehicle] = $this->createRouteSyncScenarioWithContract();

        Sanctum::actingAs($driver);

        $this->postJson('/api/sync/push/routes', [
            'client_uuid' => (string) Str::uuid(),
            'vehicle_id' => $vehicle->id,
            'start_date' => now()->toIso8601String(),
            'origin' => 'Garagem',
            'destination' => 'Cliente A',
            'mileage_start' => 1000,
        ])
            ->assertOk()
            ->assertJsonPath('results.routes', [])
            ->assertJsonPath('errors.0.resource', 'routes')
            ->assertJsonStructure([
                'errors' => [
                    [
                        'fields' => [
                            'recebedor',
                        ],
                    ],
                ],
            ]);

        $this->assertSame(0, VehicleRoute::query()->count());
    }

    public function test_single_queue_route_endpoint_accepts_uuid_alias_and_legacy_payload(): void
    {
        [$driver, $vehicle] = $this->createRouteSyncScenarioWithContract();

        Sanctum::actingAs($driver);

        $routeUuid = (string) Str::uuid();

        $this->postJson('/api/sync/push/routes', [
            'uuid' => $routeUuid,
            'vehicle_id' => $vehicle->id,
            'start_date' => '2026-05-04T09:30:00-03:00',
            'origin' => 'Garagem',
            'destination' => 'Cliente A',
            'mileage_start' => 1000,
            'opening_additional_data' => [
                'recebedor' => 'Maria',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('errors', [])
            ->assertJsonPath('results.routes.0.client_uuid', $routeUuid);

        $this->assertDatabaseHas('vehicle_routes', [
            'client_uuid' => $routeUuid,
            'origin' => 'Garagem',
            'destination' => 'Cliente A',
        ]);
    }

    public function test_push_rejects_non_image_base64_photo_payloads(): void
    {
        [$driver, $vehicle] = $this->createChecklistSyncScenario();

        Sanctum::actingAs($driver);

        $this->postJson('/api/sync/push', [
            'checklists' => [[
                'client_uuid' => (string) Str::uuid(),
                'vehicle_id' => $vehicle->id,
                'date' => now()->toDateString(),
                'status' => 'OK',
                'vehicle_mileage' => 12345,
                'photo_odometer' => 'data:image/png;base64,' . base64_encode('<script>alert(1)</script>'),
            ]],
        ])
            ->assertOk()
            ->assertJsonPath('results.checklists', [])
            ->assertJsonPath('errors.0.resource', 'checklists')
            ->assertJsonPath('errors.0.fields.photo_odometer.0', 'Imagem em base64 invalida.');

        $this->assertSame(0, Checklist::query()->count());
    }

    public function test_pull_returns_only_changes_after_since(): void
    {
        [$driver, $vehicle] = $this->createChecklistSyncScenario();

        Sanctum::actingAs($driver);

        $oldUuid = (string) Str::uuid();
        $newUuid = (string) Str::uuid();

        $oldChecklist = Checklist::create([
            'client_uuid' => $oldUuid,
            'entity_id' => $driver->entity_id,
            'vehicle_id' => $vehicle->id,
            'user_id' => $driver->id,
            'date' => now()->subDays(3)->toDateString(),
            'status' => 'OK',
            'observations' => 'Registro antigo',
            'vehicle_mileage' => 10000,
            'checklist_template_id' => $vehicle->checklist_template_id,
        ]);

        $oldChecklist->timestamps = false;
        $oldChecklist->updated_at = now()->subDays(2);
        $oldChecklist->save();

        Checklist::create([
            'client_uuid' => $newUuid,
            'entity_id' => $driver->entity_id,
            'vehicle_id' => $vehicle->id,
            'user_id' => $driver->id,
            'date' => now()->toDateString(),
            'status' => 'OK',
            'observations' => 'Registro novo',
            'vehicle_mileage' => 12000,
            'checklist_template_id' => $vehicle->checklist_template_id,
        ]);

        $since = now()->subDay()->toIso8601String();

        $this->getJson('/api/sync/pull?since=' . urlencode($since))
            ->assertOk()
            ->assertJsonFragment(['client_uuid' => $newUuid])
            ->assertJsonMissing(['client_uuid' => $oldUuid]);
    }

    public function test_push_can_update_existing_record_by_id_without_client_uuid(): void
    {
        [$driver, $vehicle] = $this->createChecklistSyncScenario();

        Sanctum::actingAs($driver);

        $checklist = Checklist::create([
            'client_uuid' => null,
            'entity_id' => $driver->entity_id,
            'vehicle_id' => $vehicle->id,
            'user_id' => $driver->id,
            'date' => now()->toDateString(),
            'status' => 'OK',
            'observations' => 'Antes do sync',
            'vehicle_mileage' => 5000,
            'checklist_template_id' => $vehicle->checklist_template_id,
        ]);

        $this->postJson('/api/sync/push', [
            'checklists' => [[
                'id' => $checklist->id,
                'status' => 'NOT_OK',
                'observations' => 'Atualizado offline',
            ]],
        ])
            ->assertOk()
            ->assertJsonPath('errors', []);

        $this->assertDatabaseHas('checklists', [
            'id' => $checklist->id,
            'status' => 'NOT_OK',
            'observations' => 'Atualizado offline',
        ]);
        $this->assertSame(1, Checklist::query()->count());
    }

    private function createChecklistSyncScenario(): array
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

        $question = ChecklistQuestion::create([
            'entity_id' => $entity->id,
            'checklist_template_id' => $template->id,
            'text' => 'Item de sincronizacao',
            'order' => 1,
            'require_photo_ok' => false,
            'require_photo_not_ok' => false,
        ]);

        return [$driver, $vehicle, $question];
    }

    private function createRouteSyncScenarioWithContract(): array
    {
        $entity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();

        $driver = User::factory()->for($entity)->for($company)->create([
            'role' => UserRole::DRIVER,
        ]);

        $template = ChecklistTemplate::factory()->for($entity)->create([
            'created_by' => $driver->id,
        ]);

        $contract = Contract::create([
            'entity_id' => $entity->id,
            'name' => 'Contrato legado',
            'address' => 'Base operacional',
            'contractor_id' => $company->id,
            'contracted_id' => $company->id,
            'route_additional_fields' => [[
                'key' => 'recebedor',
                'label' => 'Recebedor',
                'type' => 'text',
                'stage' => 'opening',
                'is_required' => true,
            ]],
        ]);

        $vehicle = Vehicle::factory()->for($entity)->for($company)->create([
            'checklist_template_id' => $template->id,
            'contract_id' => $contract->id,
        ]);

        return [$driver, $vehicle, $contract];
    }
}
