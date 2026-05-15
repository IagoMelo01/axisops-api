<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\City;
use App\Models\Entity;

class CitySeeder extends Seeder
{
    public function run()
    {
        $citySets = [
            Entity::SLUG_AXISOPS_DEMO => [
                ['name' => 'Paracatu',       'state' => 'MG', 'country' => 'Brazil'],
                ['name' => 'Belo Horizonte', 'state' => 'MG', 'country' => 'Brazil'],
                ['name' => 'São Paulo',      'state' => 'SP', 'country' => 'Brazil'],
                ['name' => 'Rio de Janeiro', 'state' => 'RJ', 'country' => 'Brazil'],
                ['name' => 'Brasília',       'state' => 'DF', 'country' => 'Brazil'],
            ],
            Entity::SLUG_LOGISTICA_NORTE => [
                ['name' => 'Manaus',         'state' => 'AM', 'country' => 'Brazil'],
                ['name' => 'Belém',          'state' => 'PA', 'country' => 'Brazil'],
                ['name' => 'Boa Vista',      'state' => 'RR', 'country' => 'Brazil'],
            ],
            Entity::SLUG_LOGISTICA_SUL => [
                ['name' => 'Curitiba',       'state' => 'PR', 'country' => 'Brazil'],
                ['name' => 'Porto Alegre',   'state' => 'RS', 'country' => 'Brazil'],
                ['name' => 'Florianópolis',  'state' => 'SC', 'country' => 'Brazil'],
            ],
        ];

        foreach ($citySets as $slug => $cities) {
            $entity = Entity::where('slug', $slug)->first();

            if (! $entity) {
                $this->command?->warn("Entidade {$slug} não encontrada. Pule as cidades correspondentes.");
                continue;
            }

            foreach ($cities as $data) {
                City::updateOrCreate(
                    [
                        'name'      => $data['name'],
                        'state'     => $data['state'],
                        'entity_id' => $entity->id,
                    ],
                    array_merge($data, ['entity_id' => $entity->id])
                );
            }
        }
    }
}
