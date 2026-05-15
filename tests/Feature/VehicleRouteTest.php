<?php

namespace Tests\Feature;

use App\Enums\UserRole;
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

class VehicleRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_store_accepts_iso_datetime_and_is_idempotent_by_uuid(): void
    {
        [$driver, $vehicle] = $this->createRouteScenario();

        Sanctum::actingAs($driver);

        $routeUuid = (string) Str::uuid();

        $payload = [
            'uuid' => $routeUuid,
            'vehicle_id' => $vehicle->id,
            'start_date' => '2026-05-04T09:30:00-03:00',
            'origin' => 'Garagem',
            'destination' => 'Cliente A',
            'mileage_start' => 1000,
            'opening_additional_data' => [
                'recebedor' => 'Maria',
            ],
        ];

        $this->postJson('/api/routes', $payload)
            ->assertCreated()
            ->assertJsonPath('client_uuid', $routeUuid);

        $this->postJson('/api/routes', $payload)
            ->assertOk()
            ->assertJsonPath('client_uuid', $routeUuid);

        $this->assertSame(1, VehicleRoute::query()->where('client_uuid', $routeUuid)->count());
    }

    public function test_route_store_rejects_unknown_legacy_additional_fields(): void
    {
        [$driver, $vehicle] = $this->createRouteScenario();

        Sanctum::actingAs($driver);

        $this->postJson('/api/routes', [
            'uuid' => (string) Str::uuid(),
            'vehicle_id' => $vehicle->id,
            'start_date' => '2026-05-04T09:30:00-03:00',
            'origin' => 'Garagem',
            'destination' => 'Cliente A',
            'mileage_start' => 1000,
            'opening_additional_data' => [
                'campo_nao_previsto' => 'valor',
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['opening_additional_data']);
    }

    private function createRouteScenario(): array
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
