<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Entity;
use App\Models\Vehicle;

class VehicleSeeder extends Seeder
{
    public function run()
    {
        $definitions = [
            Entity::SLUG_AXISOPS_DEMO => [
                [
                    'plate' => 'ABC-1A34',
                    'make' => 'Ford',
                    'model' => 'Fiesta',
                    'year' => 2018,
                    'mileage' => 45200,
                    'fuel_type' => 'Gasolina',
                    'tank_capacity' => 52,
                    'company_tax_id' => '00.000.000/0001-00',
                    'contract_name' => 'Transporte Frota Matriz',
                    'template_name' => 'Inspeção Diária de Veículo',
                ],
                [
                    'plate' => 'DEF-5B78',
                    'make' => 'Chevrolet',
                    'model' => 'Onix',
                    'year' => 2021,
                    'mileage' => 30500,
                    'fuel_type' => 'Flex',
                    'tank_capacity' => 47,
                    'company_tax_id' => '00.000.000/0001-00',
                    'contract_name' => 'Distribuição Sudeste',
                    'template_name' => 'Inspeção Diária de Veículo',
                ],
                [
                    'plate' => 'GHI-9C12',
                    'make' => 'Volkswagen',
                    'model' => 'Delivery 11.180',
                    'year' => 2019,
                    'mileage' => 61200,
                    'fuel_type' => 'Diesel',
                    'tank_capacity' => 150,
                    'company_tax_id' => '00.000.000/0002-00',
                    'contract_name' => 'Transporte Frota Matriz',
                    'template_name' => 'Manutenção Preventiva Mensal',
                ],
            ],
            Entity::SLUG_LOGISTICA_NORTE => [
                [
                    'plate' => 'JKL-4D56',
                    'make' => 'Mercedes-Benz',
                    'model' => 'Accelo 1016',
                    'year' => 2020,
                    'mileage' => 48750,
                    'fuel_type' => 'Diesel',
                    'tank_capacity' => 190,
                    'company_tax_id' => '22.222.222/0001-22',
                    'contract_name' => 'Corredor Amazônico',
                    'template_name' => 'Inspeção Diária de Veículo',
                ],
                [
                    'plate' => 'MNO-7E89',
                    'make' => 'Volvo',
                    'model' => 'VM 270',
                    'year' => 2022,
                    'mileage' => 19800,
                    'fuel_type' => 'Diesel',
                    'tank_capacity' => 210,
                    'company_tax_id' => '22.222.222/0002-22',
                    'contract_name' => 'Corredor Amazônico',
                    'template_name' => 'Manutenção Preventiva Mensal',
                ],
            ],
            Entity::SLUG_LOGISTICA_SUL => [
                [
                    'plate' => 'PQR-1F23',
                    'make' => 'Scania',
                    'model' => 'R 440',
                    'year' => 2018,
                    'mileage' => 84300,
                    'fuel_type' => 'Diesel',
                    'tank_capacity' => 320,
                    'company_tax_id' => '33.333.333/0001-33',
                    'contract_name' => 'Operação Mercosul',
                    'template_name' => 'Manutenção Preventiva Mensal',
                ],
                [
                    'plate' => 'STU-4G56',
                    'make' => 'Iveco',
                    'model' => 'Tector 170E28',
                    'year' => 2020,
                    'mileage' => 51220,
                    'fuel_type' => 'Diesel',
                    'tank_capacity' => 200,
                    'company_tax_id' => '33.333.333/0002-33',
                    'contract_name' => 'Distribuição Gaúcha',
                    'template_name' => 'Inspeção Diária de Veículo',
                ],
                [
                    'plate' => 'VWX-7H89',
                    'make' => 'Renault',
                    'model' => 'Master',
                    'year' => 2023,
                    'mileage' => 9200,
                    'fuel_type' => 'Diesel',
                    'tank_capacity' => 100,
                    'company_tax_id' => '33.333.333/0001-33',
                    'contract_name' => 'Operação Mercosul',
                    'template_name' => 'Inspeção Diária de Veículo',
                ],
            ],
        ];

        foreach ($definitions as $slug => $vehicles) {
            $entity = Entity::where('slug', $slug)->first();

            if (! $entity) {
                $this->command?->warn("Entidade {$slug} não encontrada. Pule veículos correspondentes.");
                continue;
            }

            foreach ($vehicles as $vehicleData) {
                $company = Company::where('tax_id', $vehicleData['company_tax_id'])->first();
                $contract = Contract::where('name', $vehicleData['contract_name'])
                    ->where('entity_id', $entity->id)
                    ->first();
                $template = ChecklistTemplate::where('name', $vehicleData['template_name'])
                    ->where('entity_id', $entity->id)
                    ->first();

                if (! $company || ! $contract || ! $template) {
                    $this->command?->warn(sprintf(
                        'Não foi possível criar o veículo %s: empresa (%s), contrato (%s) ou template (%s) ausentes.',
                        $vehicleData['plate'],
                        $vehicleData['company_tax_id'],
                        $vehicleData['contract_name'],
                        $vehicleData['template_name']
                    ));
                    continue;
                }

                $payload = collect($vehicleData)
                    ->except(['company_tax_id', 'contract_name', 'template_name'])
                    ->merge([
                        'company_id' => $company->id,
                        'contract_id' => $contract->id,
                        'checklist_template_id' => $template->id,
                        'entity_id' => $entity->id,
                    ])
                    ->toArray();

                Vehicle::updateOrCreate(
                    ['plate' => $vehicleData['plate']],
                    $payload
                );
            }
        }
    }
}
