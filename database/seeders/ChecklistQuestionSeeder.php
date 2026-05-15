<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistTemplate;
use App\Models\Entity;

class ChecklistQuestionSeeder extends Seeder
{
    public function run()
    {
        $questionSets = [
            'Inspeção Diária de Veículo' => [
                ['text' => 'Nível de óleo do motor',       'order' => 1, 'require_photo_ok' => false, 'require_photo_not_ok' => true],
                ['text' => 'Pressão dos pneus',            'order' => 2, 'require_photo_ok' => false, 'require_photo_not_ok' => true],
                ['text' => 'Funcionamento dos faróis',     'order' => 3, 'require_photo_ok' => false, 'require_photo_not_ok' => true],
                ['text' => 'Nível de água do radiador',    'order' => 4, 'require_photo_ok' => false, 'require_photo_not_ok' => true],
                ['text' => 'Condição dos retrovisores',    'order' => 5, 'require_photo_ok' => false, 'require_photo_not_ok' => false],
            ],
            'Manutenção Preventiva Mensal' => [
                ['text' => 'Verificação de pastilhas de freio',       'order' => 1, 'require_photo_ok' => false, 'require_photo_not_ok' => true],
                ['text' => 'Alinhamento e balanceamento',             'order' => 2, 'require_photo_ok' => true,  'require_photo_not_ok' => true],
                ['text' => 'Nível de fluido de freio',                'order' => 3, 'require_photo_ok' => false, 'require_photo_not_ok' => true],
                ['text' => 'Inspeção de cabos e mangueiras',          'order' => 4, 'require_photo_ok' => false, 'require_photo_not_ok' => false],
                ['text' => 'Verificação de filtro de ar',             'order' => 5, 'require_photo_ok' => false, 'require_photo_not_ok' => true],
            ],
        ];

        Entity::where('slug', '!=', Entity::SLUG_SUPER_ADMIN)
            ->get()
            ->each(function (Entity $entity) use ($questionSets): void {
                foreach ($questionSets as $templateName => $questions) {
                    $template = ChecklistTemplate::where('name', $templateName)
                        ->where('entity_id', $entity->id)
                        ->first();

                    if (! $template) {
                        $this->command?->warn("Template {$templateName} não encontrado para a entidade {$entity->slug}.");
                        continue;
                    }

                    foreach ($questions as $question) {
                        ChecklistQuestion::updateOrCreate(
                            [
                                'checklist_template_id' => $template->id,
                                'text'                  => $question['text'],
                                'entity_id'             => $entity->id,
                            ],
                            array_merge($question, [
                                'checklist_template_id' => $template->id,
                                'entity_id'             => $entity->id,
                            ])
                        );
                    }
                }
            });
    }
}
