<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Checklist;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\Entity;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChecklistAnswerTest extends TestCase
{
    use RefreshDatabase;

    private function createChecklistScenario(array $questionAttributes = []): array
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

        $question = ChecklistQuestion::create(array_merge([
            'checklist_template_id' => $template->id,
            'text' => 'Pneu',
            'order' => 1,
            'require_photo_ok' => false,
            'require_photo_not_ok' => false,
            'entity_id' => $entity->id,
        ], $questionAttributes));

        $checklist = Checklist::factory()
            ->for($entity)
            ->for($vehicle)
            ->for($driver)
            ->create([
                'checklist_template_id' => $template->id,
            ]);

        Sanctum::actingAs($driver);

        return [$driver, $checklist, $question];
    }

    public function test_can_store_photo_when_required_for_ok()
    {
        Storage::fake('public');
        [, $checklist, $question] = $this->createChecklistScenario([
            'require_photo_ok' => true,
        ]);

        $response = $this->post('/api/answers', [
            'uuid' => (string) Str::uuid(),
            'checklist_id' => $checklist->id,
            'question_id' => $question->id,
            'answer' => 'OK',
            'photo' => UploadedFile::fake()->image('ok.jpg'),
        ]);

        $response->assertCreated();
        $this->assertNotNull($response->json('photo_path'));
    }

    public function test_can_store_photo_when_required_for_not_ok()
    {
        Storage::fake('public');
        [, $checklist, $question] = $this->createChecklistScenario([
            'require_photo_not_ok' => true,
        ]);

        $response = $this->post('/api/answers', [
            'uuid' => (string) Str::uuid(),
            'checklist_id' => $checklist->id,
            'question_id' => $question->id,
            'answer' => 'NOT_OK',
            'photo' => UploadedFile::fake()->image('not-ok.jpg'),
        ]);

        $response->assertCreated();
        $this->assertNotNull($response->json('photo_path'));
    }

    public function test_validation_error_when_photo_missing_for_required_status()
    {
        Storage::fake('public');
        [, $checklist, $question] = $this->createChecklistScenario([
            'require_photo_ok' => true,
        ]);

        $response = $this->post('/api/answers', [
            'uuid' => (string) Str::uuid(),
            'checklist_id' => $checklist->id,
            'question_id' => $question->id,
            'answer' => 'OK',
        ]);

        $response->assertStatus(422);
        $response->assertJson(['message' => 'Foto obrigatória quando OK para esta pergunta']);
    }

    public function test_can_store_photo_when_both_statuses_require_photo()
    {
        Storage::fake('public');
        [, $checklist, $question] = $this->createChecklistScenario([
            'require_photo_ok' => true,
            'require_photo_not_ok' => true,
        ]);

        $responseOk = $this->post('/api/answers', [
            'uuid' => (string) Str::uuid(),
            'checklist_id' => $checklist->id,
            'question_id' => $question->id,
            'answer' => 'OK',
            'photo' => UploadedFile::fake()->image('ok.jpg'),
        ]);

        $responseOk->assertCreated();

        $responseNotOk = $this->post('/api/answers', [
            'uuid' => (string) Str::uuid(),
            'checklist_id' => $checklist->id,
            'question_id' => $question->id,
            'answer' => 'NOT_OK',
            'photo' => UploadedFile::fake()->image('not-ok.jpg'),
        ]);

        $responseNotOk->assertCreated();
    }

    public function test_can_store_base64_photo_when_required()
    {
        Storage::fake('public');
        [, $checklist, $question] = $this->createChecklistScenario([
            'require_photo_ok' => true,
        ]);

        $base64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMB/Ut5lJ8AAAAASUVORK5CYII=';

        $response = $this->post('/api/answers', [
            'uuid' => (string) Str::uuid(),
            'checklist_id' => $checklist->id,
            'question_id' => $question->id,
            'answer' => 'OK',
            'photo' => $base64,
        ]);

        $response->assertCreated();
        $this->assertNotNull($response->json('photo_path'));
    }

    public function test_can_send_base64_photo_in_bulk_submission()
    {
        Storage::fake('public');
        [, $checklist, $question] = $this->createChecklistScenario([
            'require_photo_ok' => true,
        ]);

        $base64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMB/Ut5lJ8AAAAASUVORK5CYII=';

        $response = $this->post("/api/checklists/{$checklist->id}/answers/bulk", [
            'answers' => [[
                'question_id' => $question->id,
                'answer' => 'OK',
                'photo' => $base64,
            ]],
        ]);

        $response->assertCreated();
        $this->assertNotNull($response->json('0.photo_path'));
    }

    public function test_accepts_heic_photos()
    {
        Storage::fake('public');
        [, $checklist, $question] = $this->createChecklistScenario([
            'require_photo_ok' => true,
        ]);

        $response = $this->post('/api/answers', [
            'uuid' => (string) Str::uuid(),
            'checklist_id' => $checklist->id,
            'question_id' => $question->id,
            'answer' => 'OK',
            'photo' => UploadedFile::fake()->create('photo.heic', 100, 'image/heic'),
        ]);

        $response->assertCreated();
    }

    public function test_rejects_answer_for_question_from_another_entity(): void
    {
        [, $checklist] = $this->createChecklistScenario();

        $otherEntity = Entity::factory()->create();
        $otherCompany = Company::factory()->for($otherEntity)->create();
        $otherDriver = User::factory()->for($otherEntity)->for($otherCompany)->create([
            'role' => UserRole::DRIVER,
        ]);
        $otherTemplate = ChecklistTemplate::factory()->for($otherEntity)->create([
            'created_by' => $otherDriver->id,
        ]);
        $otherQuestion = ChecklistQuestion::create([
            'checklist_template_id' => $otherTemplate->id,
            'text' => 'Pergunta de outra entidade',
            'order' => 1,
            'require_photo_ok' => false,
            'require_photo_not_ok' => false,
            'entity_id' => $otherEntity->id,
        ]);

        $this->postJson('/api/answers', [
            'uuid' => (string) Str::uuid(),
            'checklist_id' => $checklist->id,
            'question_id' => $otherQuestion->id,
            'answer' => 'OK',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['question_id']);

        $this->assertDatabaseMissing('checklist_answers', [
            'checklist_id' => $checklist->id,
            'question_id' => $otherQuestion->id,
        ]);
    }

    public function test_bulk_rejects_question_outside_checklist_template(): void
    {
        [$driver, $checklist] = $this->createChecklistScenario();

        $otherTemplate = ChecklistTemplate::factory()->for($driver->entity)->create([
            'created_by' => $driver->id,
        ]);

        $otherTemplateQuestion = ChecklistQuestion::create([
            'checklist_template_id' => $otherTemplate->id,
            'text' => 'Pergunta de outro template',
            'order' => 1,
            'require_photo_ok' => false,
            'require_photo_not_ok' => false,
            'entity_id' => $driver->entity_id,
        ]);

        $this->postJson("/api/checklists/{$checklist->id}/answers/bulk", [
            'answers' => [[
                'question_id' => $otherTemplateQuestion->id,
                'answer' => 'OK',
            ]],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['question_id']);

        $this->assertDatabaseMissing('checklist_answers', [
            'checklist_id' => $checklist->id,
            'question_id' => $otherTemplateQuestion->id,
        ]);
    }
}
