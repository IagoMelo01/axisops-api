<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EntityManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_entity(): void
    {
        $superEntity = Entity::factory()->create(['slug' => Entity::SLUG_SUPER_ADMIN]);
        $superAdmin = User::factory()->for($superEntity)->create([
            'role' => UserRole::ADMIN,
            'company_id' => null,
        ]);

        Sanctum::actingAs($superAdmin);

        $response = $this->postJson('/api/entities', [
            'name' => 'Regional Centro-Oeste',
            'slug' => 'regional-centro-oeste',
            'is_active' => true,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('entities', [
            'slug' => 'regional-centro-oeste',
            'is_active' => true,
        ]);
    }

    public function test_non_super_admin_cannot_manage_entities(): void
    {
        $entity = Entity::factory()->create();
        $admin = User::factory()->for($entity)->create([
            'role' => UserRole::ADMIN,
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/entities', [
            'name' => 'Outra',
            'slug' => 'outra',
        ])->assertForbidden();

        $this->getJson('/api/entities')->assertForbidden();
    }
}
