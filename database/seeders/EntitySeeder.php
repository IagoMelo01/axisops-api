<?php

namespace Database\Seeders;

use App\Models\Entity;
use Illuminate\Database\Seeder;

class EntitySeeder extends Seeder
{
    public function run(): void
    {
        collect([
            [
                'slug' => Entity::SLUG_SUPER_ADMIN,
                'name' => 'AxisOps Super Admin',
            ],
            [
                'slug' => Entity::SLUG_AXISOPS_DEMO,
                'name' => 'AxisOps Demo',
            ],
            [
                'slug' => Entity::SLUG_LOGISTICA_NORTE,
                'name' => 'Logística Norte Brasil',
            ],
            [
                'slug' => Entity::SLUG_LOGISTICA_SUL,
                'name' => 'SulCargo Distribuição',
            ],
        ])->each(function (array $data): void {
            Entity::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, ['is_active' => true])
            );
        });
    }
}
