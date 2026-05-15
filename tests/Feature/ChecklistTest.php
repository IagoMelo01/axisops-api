<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Checklist;
use App\Models\ChecklistTemplate;
use App\Models\Entity;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_can_create_and_update_checklist()
    {
        $entity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $driver = User::factory()
            ->for($entity)
            ->for($company)
            ->create([
                'role' => UserRole::DRIVER,
            ]);
        $template = ChecklistTemplate::factory()
            ->for($entity)
            ->create([
                'created_by' => $driver->id,
            ]);
        $vehicle = Vehicle::factory()
            ->for($entity)
            ->for($company)
            ->create([
                'checklist_template_id' => $template->id,
            ]);
        Sanctum::actingAs($driver);

        // Create
        $response = $this->postJson('/api/checklists', [
            'uuid' => (string) Str::uuid(),
            'vehicle_id' => $vehicle->id,
            'date' => now()->toDateString(),
            'status' => 'OK',
            'vehicle_mileage' => 1000,
        ]);
        $response->assertStatus(201);
        $checklistId = $response->json('id');

        // Update
        $response = $this->putJson("/api/checklists/{$checklistId}", [
            'status' => 'NOT_OK',
        ]);
        $response->assertOk();
        $this->assertDatabaseHas('checklists', ['id' => $checklistId, 'status' => 'NOT_OK']);
    }

    public function test_only_admin_can_delete_checklist()
    {
        $entity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $admin = User::factory()->for($entity)->for($company)->create([
            'role' => UserRole::ADMIN,
        ]);
        $driver = User::factory()->for($entity)->for($company)->create([
            'role' => UserRole::DRIVER,
        ]);
        $template = ChecklistTemplate::factory()->for($entity)->create([
            'created_by' => $admin->id,
        ]);
        $vehicle = Vehicle::factory()->for($entity)->for($company)->create([
            'checklist_template_id' => $template->id,
        ]);
        $checklist = Checklist::factory()
            ->for($entity)
            ->for($vehicle)
            ->for($driver)
            ->create([
                'checklist_template_id' => $template->id,
            ]);

        Sanctum::actingAs($driver);
        $response = $this->deleteJson("/api/checklists/{$checklist->id}");
        $response->assertForbidden();

        Sanctum::actingAs($admin);
        $response = $this->deleteJson("/api/checklists/{$checklist->id}");
        $response->assertNoContent();
    }
}
