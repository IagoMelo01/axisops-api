<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\Entity;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VehicleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_vehicle()
    {
        $entity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $admin = User::factory()->for($entity)->for($company)->create([
            'role' => UserRole::ADMIN,
        ]);
        Sanctum::actingAs($admin);

        // Create
        $template = ChecklistTemplate::factory()->for($entity)->create([
            'created_by' => $admin->id,
        ]);
        $response = $this->postJson('/api/vehicles', [
            'plate' => 'AAA-1234',
            'checklist_template_id' => $template->id,
        ]);
        $response->assertStatus(201);
        $vehicleId = $response->json('id');
        $this->assertDatabaseHas('vehicles', ['id' => $vehicleId, 'plate' => 'AAA-1234']);

        // Update
        $response = $this->putJson("/api/vehicles/{$vehicleId}", [
            'plate' => 'BBB-9999',
        ]);
        $response->assertOk();
        $this->assertDatabaseHas('vehicles', ['id' => $vehicleId, 'plate' => 'BBB-9999']);

        // Delete
        $response = $this->deleteJson("/api/vehicles/{$vehicleId}");
        $response->assertNoContent();
        $this->assertDatabaseMissing('vehicles', ['id' => $vehicleId]);
    }

    public function test_driver_cannot_create_vehicle()
    {
        $entity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $driver = User::factory()->for($entity)->for($company)->create([
            'role' => UserRole::DRIVER,
        ]);
        Sanctum::actingAs($driver);

        $response = $this->postJson('/api/vehicles', [
            'plate' => 'CCC-0000',
        ]);
        $response->assertForbidden();
    }

    public function test_super_admin_can_create_vehicle_for_different_entity(): void
    {
        $superAdminEntity = Entity::factory()->create(['slug' => Entity::SLUG_SUPER_ADMIN]);
        $targetEntity = Entity::factory()->create();
        $targetCompany = Company::factory()->for($targetEntity)->create();
        $superAdmin = User::factory()->for($superAdminEntity)->create([
            'role' => UserRole::ADMIN,
            'company_id' => null,
        ]);
        $templateCreator = User::factory()->for($targetEntity)->for($targetCompany)->create([
            'role' => UserRole::ADMIN,
        ]);
        $template = ChecklistTemplate::factory()
            ->for($targetEntity)
            ->create([
                'created_by' => $templateCreator->id,
            ]);
        Sanctum::actingAs($superAdmin);

        $response = $this->postJson('/api/vehicles', [
            'plate' => 'DDD-1234',
            'entity_id' => $targetEntity->id,
            'company_id' => $targetCompany->id,
            'checklist_template_id' => $template->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('vehicles', [
            'id' => $response->json('id'),
            'entity_id' => $targetEntity->id,
            'company_id' => $targetCompany->id,
        ]);
    }

    public function test_admin_cannot_override_entity_when_creating_vehicle(): void
    {
        $entity = Entity::factory()->create();
        $otherEntity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $otherCompany = Company::factory()->for($otherEntity)->create();
        $admin = User::factory()->for($entity)->for($company)->create([
            'role' => UserRole::ADMIN,
        ]);
        $template = ChecklistTemplate::factory()
            ->for($entity)
            ->create([
                'created_by' => $admin->id,
            ]);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/vehicles', [
            'plate' => 'EEE-5678',
            'entity_id' => $otherEntity->id,
            'company_id' => $otherCompany->id,
            'checklist_template_id' => $template->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('vehicles', [
            'id' => $response->json('id'),
            'entity_id' => $entity->id,
            'company_id' => $company->id,
        ]);
    }
}
