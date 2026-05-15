<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ActivityType;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ActivityTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_activity_type_with_configured_fields(): void
    {
        [$admin, $template] = $this->createScenario();

        Sanctum::actingAs($admin);

        $this->postJson('/api/activity-types', [
            'name' => 'Visita tecnica',
            'description' => 'Atendimento em campo',
            'requires_vehicle' => true,
            'requires_start_mileage' => true,
            'requires_end_mileage' => true,
            'requires_checklist' => true,
            'checklist_template_id' => $template->id,
            'start_fields' => [
                ['key' => 'cliente', 'label' => 'Cliente', 'type' => 'text'],
            ],
            'completion_fields' => [
                ['key' => 'resultado', 'label' => 'Resultado', 'type' => 'select'],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('name', 'Visita tecnica')
            ->assertJsonPath('requires_vehicle', true)
            ->assertJsonPath('active', true);

        $this->assertDatabaseHas('activity_types', [
            'entity_id' => $admin->entity_id,
            'name' => 'Visita tecnica',
        ]);
    }

    public function test_activity_type_rejects_checklist_template_from_another_entity(): void
    {
        [$admin] = $this->createScenario();
        $otherTemplate = ChecklistTemplate::factory()->for(Entity::factory()->create())->create();

        Sanctum::actingAs($admin);

        $this->postJson('/api/activity-types', [
            'name' => 'Inspecao',
            'requires_checklist' => true,
            'checklist_template_id' => $otherTemplate->id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['checklist_template_id']);
    }

    private function createScenario(): array
    {
        $entity = Entity::factory()->create();
        $company = Company::factory()->for($entity)->create();
        $admin = User::factory()->for($entity)->for($company)->create([
            'role' => UserRole::ADMIN,
        ]);
        $template = ChecklistTemplate::factory()->for($entity)->create([
            'created_by' => $admin->id,
        ]);

        return [$admin, $template];
    }
}
