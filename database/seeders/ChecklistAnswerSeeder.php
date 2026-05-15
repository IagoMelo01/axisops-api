<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Checklist;
use App\Models\ChecklistAnswer;
use App\Models\ChecklistQuestion;
use App\Models\Entity;

class ChecklistAnswerSeeder extends Seeder
{
    public function run()
    {
        Entity::where('slug', '!=', Entity::SLUG_SUPER_ADMIN)
            ->get()
            ->each(function (Entity $entity): void {
                Checklist::where('entity_id', $entity->id)
                    ->get()
                    ->each(function (Checklist $checklist) use ($entity): void {
                        $questions = ChecklistQuestion::where('checklist_template_id', $checklist->checklist_template_id)
                            ->where('entity_id', $entity->id)
                            ->orderBy('order')
                            ->get();

                        foreach ($questions as $index => $question) {
                            $answer = match ($checklist->status) {
                                'NOT_OK' => 'NOT_OK',
                                'DAMAGED' => 'DAMAGED',
                                default => 'OK',
                            };

                            $comment = match ($answer) {
                                'OK' => 'Item revisado e aprovado.',
                                'NOT_OK' => 'Atenção: item requer ajuste programado.',
                                'DAMAGED' => 'Registrar ordem de serviço para reparo.',
                                default => 'Checklist automático.',
                            };

                            $needsPhoto = ($answer === 'OK' && $question->require_photo_ok)
                                || ($answer !== 'OK' && $question->require_photo_not_ok);

                            $photoPath = $needsPhoto
                                ? sprintf(
                                    '/storage/photos/checklist/%s_%s_q%s.jpg',
                                    strtolower(str_replace('-', '', $checklist->vehicle->plate ?? 'vehicle')),
                                    strtolower($answer),
                                    $index + 1
                                )
                                : null;

                            ChecklistAnswer::updateOrCreate(
                                [
                                    'checklist_id' => $checklist->id,
                                    'question_id'  => $question->id,
                                    'entity_id'    => $entity->id,
                                ],
                                [
                                    'answer'     => $answer,
                                    'comment'    => $comment,
                                    'photo_path' => $photoPath,
                                    'entity_id'  => $entity->id,
                                ]
                            );
                        }
                    });
            });
    }
}
