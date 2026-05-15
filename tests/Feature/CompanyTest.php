<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_company()
    {
        $entity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $admin = User::factory()
            ->for($entity)
            ->for($company)
            ->create([
                'role' => UserRole::ADMIN,
            ]);
        Sanctum::actingAs($admin);

        // Create
        $response = $this->postJson('/api/companies', [
            'name' => 'Test Co',
            'tax_id' => '12.345.678/0001-99',
        ]);
        $response->assertStatus(201);
        $companyId = $response->json('id');
        $this->assertDatabaseHas('companies', ['id' => $companyId, 'name' => 'Test Co']);

        // Update
        $response = $this->putJson("/api/companies/{$companyId}", [
            'name' => 'New Name',
        ]);
        $response->assertOk();
        $this->assertDatabaseHas('companies', ['id' => $companyId, 'name' => 'New Name']);

        // Delete
        $response = $this->deleteJson("/api/companies/{$companyId}");
        $response->assertNoContent();
        $this->assertDatabaseMissing('companies', ['id' => $companyId]);
    }

    public function test_driver_cannot_create_company()
    {
        $entity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $driver = User::factory()
            ->for($entity)
            ->for($company)
            ->create([
                'role' => UserRole::DRIVER,
            ]);
        Sanctum::actingAs($driver);

        $response = $this->postJson('/api/companies', [
            'name' => 'Should Fail',
            'tax_id' => '98.765.432/0001-11',
        ]);
        $response->assertForbidden();
    }

    public function test_super_admin_can_create_company_for_different_entity(): void
    {
        $superAdminEntity = Entity::factory()->create(['slug' => Entity::SLUG_SUPER_ADMIN]);
        $targetEntity = Entity::factory()->create();
        $superAdmin = User::factory()
            ->for($superAdminEntity)
            ->create([
                'role' => UserRole::ADMIN,
            ]);
        Sanctum::actingAs($superAdmin);

        $response = $this->postJson('/api/companies', [
            'name' => 'Target Co',
            'tax_id' => '11.222.333/0001-44',
            'entity_id' => $targetEntity->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('companies', [
            'id' => $response->json('id'),
            'entity_id' => $targetEntity->id,
        ]);
    }

    public function test_admin_cannot_override_entity_when_creating_company(): void
    {
        $entity = Entity::factory()->create();
        $otherEntity = Entity::factory()->create();
        $admin = User::factory()
            ->for($entity)
            ->create([
                'role' => UserRole::ADMIN,
            ]);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/companies', [
            'name' => 'Admin Co',
            'tax_id' => '55.666.777/0001-88',
            'entity_id' => $otherEntity->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('companies', [
            'id' => $response->json('id'),
            'entity_id' => $entity->id,
        ]);
    }
}
