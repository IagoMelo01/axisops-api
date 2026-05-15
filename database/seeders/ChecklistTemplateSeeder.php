<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Enums\UserRole;
use App\Models\ChecklistTemplate;
use App\Models\Entity;
use App\Models\User;

class ChecklistTemplateSeeder extends Seeder
{
    public function run()
    {
        $templates = [
            [
                'name' => 'Inspeção Diária de Veículo',
                'description' => 'Checklist padrão para inspeção diária de veículos antes da saída.',
            ],
            [
                'name' => 'Manutenção Preventiva Mensal',
                'description' => 'Checklist de itens a verificar em manutenção mensal.',
            ],
        ];

        Entity::where('slug', '!=', Entity::SLUG_SUPER_ADMIN)
            ->get()
            ->each(function (Entity $entity) use ($templates): void {
                $admin = User::where('role', UserRole::ADMIN->value)
                    ->where('entity_id', $entity->id)
                    ->first();

                if (! $admin) {
                    $this->command?->warn("Nenhum usuário ADMIN encontrado para criar templates na entidade {$entity->slug}.");
                    return;
                }

                foreach ($templates as $template) {
                    ChecklistTemplate::updateOrCreate(
                        ['name' => $template['name'], 'entity_id' => $entity->id],
                        [
                            'description' => $template['description'],
                            'created_by'  => $admin->id,
                            'entity_id'   => $entity->id,
                        ]
                    );
                }
            });
    }
}
