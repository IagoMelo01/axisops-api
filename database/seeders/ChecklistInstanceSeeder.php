<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use App\Models\Checklist;
use App\Models\Entity;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;

class ChecklistInstanceSeeder extends Seeder
{
    public function run()
    {
        $history = [
            ['days_ago' => 2, 'status' => 'OK', 'odometer_offset' => 0,   'observations' => 'Checklist diário sem apontamentos.'],
            ['days_ago' => 5, 'status' => 'NOT_OK', 'odometer_offset' => 120, 'observations' => 'Farol dianteiro com lâmpada queimada.'],
            ['days_ago' => 9, 'status' => 'DAMAGED', 'odometer_offset' => 280, 'observations' => 'Registro de amassado no para-choque traseiro.'],
        ];

        Entity::where('slug', '!=', Entity::SLUG_SUPER_ADMIN)
            ->get()
            ->each(function (Entity $entity) use ($history): void {
                $admin = User::where('role', UserRole::ADMIN->value)
                    ->where('entity_id', $entity->id)
                    ->first();

                if (! $admin) {
                    $this->command?->warn("Nenhum usuário ADMIN encontrado para gerar checklists na entidade {$entity->slug}.");
                    return;
                }

                Vehicle::where('entity_id', $entity->id)
                    ->get()
                    ->each(function (Vehicle $vehicle) use ($admin, $entity, $history): void {
                        foreach ($history as $item) {
                            $date = Carbon::today()->subDays($item['days_ago'])->toDateString();

                            Checklist::updateOrCreate(
                                [
                                    'vehicle_id' => $vehicle->id,
                                    'date'       => $date,
                                    'entity_id'  => $entity->id,
                                ],
                                [
                                    'checklist_template_id' => $vehicle->checklist_template_id,
                                    'user_id'               => $admin->id,
                                    'status'                => $item['status'],
                                    'observations'          => $item['observations'],
                                    'vehicle_mileage'       => $vehicle->mileage + $item['odometer_offset'],
                                    'odometer_photo_path'   => sprintf(
                                        '/storage/photos/%s_%s.jpg',
                                        strtolower(str_replace('-', '', $vehicle->plate)),
                                        strtolower($item['status'])
                                    ),
                                    'entity_id'             => $entity->id,
                                ]
                            );
                        }
                    });
            });
    }
}
