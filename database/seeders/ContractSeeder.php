<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Company;
use App\Models\Contract;
use App\Models\City;
use App\Models\Entity;

class ContractSeeder extends Seeder
{
    public function run()
    {
        $definitions = [
            Entity::SLUG_AXISOPS_DEMO => [
                [
                    'name' => 'Transporte Frota Matriz',
                    'address' => 'Prestação de serviço de transporte entre depósitos da matriz.',
                    'city' => ['name' => 'Paracatu', 'state' => 'MG', 'country' => 'Brazil'],
                    'contractor_tax_id' => '00.000.000/0001-00',
                    'contracted_tax_id' => '00.000.000/0002-00',
                ],
                [
                    'name' => 'Distribuição Sudeste',
                    'address' => 'Rotas urbanas de distribuição na região sudeste.',
                    'city' => ['name' => 'Belo Horizonte', 'state' => 'MG', 'country' => 'Brazil'],
                    'contractor_tax_id' => '00.000.000/0002-00',
                    'contracted_tax_id' => '00.000.000/0001-00',
                ],
            ],
            Entity::SLUG_LOGISTICA_NORTE => [
                [
                    'name' => 'Corredor Amazônico',
                    'address' => 'Rotas hidroviárias e terrestres na região Norte.',
                    'city' => ['name' => 'Manaus', 'state' => 'AM', 'country' => 'Brazil'],
                    'contractor_tax_id' => '22.222.222/0001-22',
                    'contracted_tax_id' => '22.222.222/0002-22',
                ],
            ],
            Entity::SLUG_LOGISTICA_SUL => [
                [
                    'name' => 'Operação Mercosul',
                    'address' => 'Transporte rodoviário para o sul do país e países vizinhos.',
                    'city' => ['name' => 'Curitiba', 'state' => 'PR', 'country' => 'Brazil'],
                    'contractor_tax_id' => '33.333.333/0001-33',
                    'contracted_tax_id' => '33.333.333/0002-33',
                ],
                [
                    'name' => 'Distribuição Gaúcha',
                    'address' => 'Serviço de abastecimento dos centros logísticos gaúchos.',
                    'city' => ['name' => 'Porto Alegre', 'state' => 'RS', 'country' => 'Brazil'],
                    'contractor_tax_id' => '33.333.333/0002-33',
                    'contracted_tax_id' => '33.333.333/0001-33',
                ],
            ],
        ];

        foreach ($definitions as $slug => $contracts) {
            $entity = Entity::where('slug', $slug)->first();

            if (! $entity) {
                $this->command?->warn("Entidade {$slug} não encontrada. Pule contratos.");
                continue;
            }

            foreach ($contracts as $contractData) {
                $contractor = Company::where('tax_id', $contractData['contractor_tax_id'])->first();
                $contracted = Company::where('tax_id', $contractData['contracted_tax_id'])->first();

                if (! $contractor || ! $contracted) {
                    $this->command?->warn(sprintf(
                        'Empresas %s ou %s não encontradas para o contrato %s.',
                        $contractData['contractor_tax_id'],
                        $contractData['contracted_tax_id'],
                        $contractData['name']
                    ));
                    continue;
                }

                $city = City::updateOrCreate(
                    [
                        'name' => $contractData['city']['name'],
                        'state' => $contractData['city']['state'],
                        'entity_id' => $entity->id,
                    ],
                    array_merge($contractData['city'], ['entity_id' => $entity->id])
                );

                Contract::updateOrCreate(
                    ['name' => $contractData['name'], 'entity_id' => $entity->id],
                    [
                        'address' => $contractData['address'],
                        'city_id' => $city->id,
                        'contractor_id' => $contractor->id,
                        'contracted_id' => $contracted->id,
                        'entity_id' => $entity->id,
                        'route_additional_fields' => [
                            [
                                'key' => 'recebedor',
                                'label' => 'Recebedor',
                                'type' => 'text',
                                'stage' => 'closing',
                                'is_required' => true,
                            ],
                            [
                                'key' => 'numero_passageiras',
                                'label' => 'Número de passageiras',
                                'type' => 'number',
                                'stage' => 'closing',
                                'is_required' => false,
                            ],
                        ],
                    ]
                );
            }
        }
    }
}
