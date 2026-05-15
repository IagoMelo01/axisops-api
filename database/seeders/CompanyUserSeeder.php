<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Company;
use App\Models\Entity;
use App\Models\User;

class CompanyUserSeeder extends Seeder
{
    public function run()
    {
        $definitions = [
            Entity::SLUG_AXISOPS_DEMO => [
                'companies' => [
                    [
                        'tax_id'  => '00.000.000/0001-00',
                        'name'    => 'AxisOps Matriz',
                        'address' => 'Av. Central, 1000 – Paracatu/MG',
                    ],
                    [
                        'tax_id'  => '00.000.000/0002-00',
                        'name'    => 'AxisOps Serviços Integrados',
                        'address' => 'Rua das Operações, 45 – Belo Horizonte/MG',
                    ],
                ],
                'users' => [
                    [
                        'email'           => 'gestor@axisops.local',
                        'name'            => 'Gestor AxisOps Demo',
                        'role'            => UserRole::ADMIN,
                        'company_tax_id'  => '00.000.000/0001-00',
                    ],
                    [
                        'email'           => 'motorista@axisops.local',
                        'name'            => 'Motorista AxisOps Demo',
                        'role'            => UserRole::DRIVER,
                        'company_tax_id'  => '00.000.000/0001-00',
                    ],
                    [
                        'email'           => 'oficina@axisops.local',
                        'name'            => 'Mecânico AxisOps Demo',
                        'role'            => UserRole::MECHANIC,
                        'company_tax_id'  => '00.000.000/0002-00',
                    ],
                ],
            ],
            Entity::SLUG_LOGISTICA_NORTE => [
                'companies' => [
                    [
                        'tax_id'  => '22.222.222/0001-22',
                        'name'    => 'NorteLog Transportes',
                        'address' => 'Av. Amazônia, 200 – Manaus/AM',
                    ],
                    [
                        'tax_id'  => '22.222.222/0002-22',
                        'name'    => 'Amazon Multi Serviços',
                        'address' => 'Rua Tapajós, 500 – Belém/PA',
                    ],
                ],
                'users' => [
                    [
                        'email'           => 'coordenador@nortelog.com',
                        'name'            => 'Coordenador Norte',
                        'role'            => UserRole::ADMIN,
                        'company_tax_id'  => '22.222.222/0001-22',
                    ],
                    [
                        'email'           => 'motorista1@nortelog.com',
                        'name'            => 'Motorista Norte 1',
                        'role'            => UserRole::DRIVER,
                        'company_tax_id'  => '22.222.222/0001-22',
                    ],
                    [
                        'email'           => 'mecanico@nortelog.com',
                        'name'            => 'Mecânico Norte',
                        'role'            => UserRole::MECHANIC,
                        'company_tax_id'  => '22.222.222/0002-22',
                    ],
                ],
            ],
            Entity::SLUG_LOGISTICA_SUL => [
                'companies' => [
                    [
                        'tax_id'  => '33.333.333/0001-33',
                        'name'    => 'SulCargo Logística',
                        'address' => 'Av. das Indústrias, 900 – Curitiba/PR',
                    ],
                    [
                        'tax_id'  => '33.333.333/0002-33',
                        'name'    => 'Gaúcha Transportes',
                        'address' => 'Rod. BR-290, km 12 – Porto Alegre/RS',
                    ],
                ],
                'users' => [
                    [
                        'email'           => 'operacoes@sulcargo.com',
                        'name'            => 'Operações Sul',
                        'role'            => UserRole::ADMIN,
                        'company_tax_id'  => '33.333.333/0001-33',
                    ],
                    [
                        'email'           => 'motorista1@sulcargo.com',
                        'name'            => 'Motorista Sul 1',
                        'role'            => UserRole::DRIVER,
                        'company_tax_id'  => '33.333.333/0001-33',
                    ],
                    [
                        'email'           => 'manutencao@gaucha.com',
                        'name'            => 'Mecânico Sul',
                        'role'            => UserRole::MECHANIC,
                        'company_tax_id'  => '33.333.333/0002-33',
                    ],
                ],
            ],
        ];

        foreach ($definitions as $slug => $definition) {
            $entity = Entity::where('slug', $slug)->first();

            if (! $entity) {
                $this->command?->warn("Entidade {$slug} não encontrada. Pule empresas e usuários.");
                continue;
            }

            $companies = collect($definition['companies'] ?? [])->mapWithKeys(function (array $data) use ($entity) {
                $company = Company::updateOrCreate(
                    ['tax_id' => $data['tax_id']],
                    array_merge($data, ['entity_id' => $entity->id])
                );

                return [$data['tax_id'] => $company];
            });

            foreach ($definition['users'] ?? [] as $userData) {
                $company = $companies->get($userData['company_tax_id'] ?? null);

                if (! $company) {
                    $this->command?->warn(sprintf(
                        'Empresa com CNPJ %s não encontrada para criar usuário %s.',
                        $userData['company_tax_id'] ?? 'n/a',
                        $userData['email']
                    ));
                    continue;
                }

                User::updateOrCreate(
                    ['email' => $userData['email']],
                    [
                        'name'              => $userData['name'],
                        'password'          => Hash::make('Secret123'),
                        'company_id'        => $company->id,
                        'entity_id'         => $entity->id,
                        'role'              => $userData['role']->value,
                        'email_verified_at' => now(),
                    ]
                );
            }
        }
    }
}
