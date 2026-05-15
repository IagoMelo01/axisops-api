<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_user_for_different_entity(): void
    {
        $superAdminEntity = Entity::factory()->create(['slug' => Entity::SLUG_SUPER_ADMIN]);
        $targetEntity = Entity::factory()->create();
        $superAdmin = User::factory()
            ->for($superAdminEntity)
            ->create([
                'role' => UserRole::ADMIN,
                'company_id' => null,
            ]);

        Sanctum::actingAs($superAdmin);

        $response = $this->postJson('/api/users', [
            'name' => 'Target User',
            'email' => 'target@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => UserRole::DRIVER->value,
            'entity_id' => $targetEntity->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('users', [
            'email' => 'target@example.com',
            'entity_id' => $targetEntity->id,
        ]);
    }

    public function test_admin_cannot_override_entity_when_creating_user(): void
    {
        $entity = Entity::factory()->create();
        $otherEntity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $admin = User::factory()
            ->for($entity)
            ->for($company)
            ->create([
                'role' => UserRole::ADMIN,
            ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/users', [
            'name' => 'Another User',
            'email' => 'another@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => UserRole::DRIVER->value,
            'entity_id' => $otherEntity->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('users', [
            'email' => 'another@example.com',
            'entity_id' => $entity->id,
        ]);
    }

    public function test_super_admin_can_filter_users_by_entity_using_header(): void
    {
        $superAdminEntity = Entity::factory()->create(['slug' => Entity::SLUG_SUPER_ADMIN]);
        $targetEntity = Entity::factory()->create();
        $otherEntity = Entity::factory()->create();

        $superAdmin = User::factory()->for($superAdminEntity)->create([
            'role' => UserRole::ADMIN,
            'company_id' => null,
        ]);

        $targetUsers = User::factory()->count(2)->for($targetEntity)->create();
        User::factory()->count(3)->for($otherEntity)->create();

        Sanctum::actingAs($superAdmin);

        $response = $this->getJson('/api/users', [
            'X-Entity-Id' => $targetEntity->id,
        ]);

        $response->assertOk();

        $responseIds = collect($response->json())->pluck('id')->all();

        $this->assertEqualsCanonicalizing($targetUsers->pluck('id')->all(), $responseIds);
    }

    public function test_super_admin_receives_validation_error_for_unknown_entity_header(): void
    {
        $superAdminEntity = Entity::factory()->create(['slug' => Entity::SLUG_SUPER_ADMIN]);
        $superAdmin = User::factory()->for($superAdminEntity)->create([
            'role' => UserRole::ADMIN,
            'company_id' => null,
        ]);

        Sanctum::actingAs($superAdmin);

        $response = $this->getJson('/api/users', [
            'X-Entity-Id' => 9999,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('entity_id');
    }

    public function test_admin_cannot_filter_users_from_other_entity_using_header(): void
    {
        $entity = Entity::factory()->create();
        $otherEntity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();

        $admin = User::factory()->for($entity)->for($company)->create([
            'role' => UserRole::ADMIN,
        ]);

        $ownUsers = User::factory()->count(2)->for($entity)->create([
            'company_id' => $company->id,
        ]);
        User::factory()->count(3)->for($otherEntity)->create();

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/users', [
            'X-Entity-Id' => $otherEntity->id,
        ]);

        $response->assertOk();

        $responseIds = collect($response->json())->pluck('id')->all();

        $expectedIds = $ownUsers->pluck('id')->push($admin->id)->all();

        $this->assertEqualsCanonicalizing($expectedIds, $responseIds);
    }
}
