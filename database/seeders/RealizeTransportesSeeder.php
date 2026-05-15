<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistTemplate;
use App\Models\City;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Entity;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RealizeTransportesSeeder extends Seeder
{
    private const ENTITY_SLUG = 'realize-transportes';

    private const ENTITY_NAME = 'Realize Transportes';

    private const REALIZE_TAX_ID = '44.444.444/0001-44';

    private const TEMPLATE_NAME = 'Checklist Realize Transportes';

    public function run(): void
    {
        $operationPath = base_path('mapa-operacao_Realize-transportes.CSV');
        $checklistPath = base_path('Check_Realize.CSV');

        if (! is_file($operationPath) || ! is_file($checklistPath)) {
            $this->command?->warn('Arquivos CSV da Realize nao encontrados na raiz do projeto.');

            return;
        }

        $rows = $this->readOperationRows($operationPath);

        if ($rows === []) {
            $this->command?->warn('Nenhum veiculo encontrado no mapa de operacao da Realize.');

            return;
        }

        $entity = Entity::updateOrCreate(
            ['slug' => self::ENTITY_SLUG],
            ['name' => self::ENTITY_NAME, 'is_active' => true]
        );

        $realizeCompany = Company::updateOrCreate(
            ['tax_id' => self::REALIZE_TAX_ID],
            [
                'name' => self::ENTITY_NAME,
                'address' => 'Base operacional Realize Transportes',
                'entity_id' => $entity->id,
            ]
        );

        $admin = $this->seedUsers($entity, $realizeCompany);
        $template = $this->seedChecklistTemplate($entity, $admin);
        $this->seedChecklistQuestions($entity, $template, $checklistPath);
        $this->seedVehicles($entity, $realizeCompany, $template, $rows);

        $this->command?->info(sprintf(
            'Seed Realize concluido: %d veiculos, %d contratos, %d cidades.',
            Vehicle::where('entity_id', $entity->id)->count(),
            Contract::where('entity_id', $entity->id)->count(),
            City::where('entity_id', $entity->id)->count()
        ));
    }

    /**
     * @return array<int, array{plate: string, make: string, model: string, city: array{name: string, state: string, country: string}, contract: string}>
     */
    private function readOperationRows(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return [];
        }

        $header = fgetcsv($handle, 0, ';');
        $rows = [];

        while (($line = fgetcsv($handle, 0, ';')) !== false) {
            if (count(array_filter($line, static fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            [$plate, $make, $model, $city, $contract] = array_pad($line, 5, '');

            $plate = Str::upper(trim($plate));

            if ($plate === '') {
                continue;
            }

            $rows[] = [
                'plate' => $plate,
                'make' => $this->normalizeName($make),
                'model' => $this->normalizeModel($model),
                'city' => $this->parseCity($city),
                'contract' => $this->normalizeContract($contract),
            ];
        }

        fclose($handle);

        return $rows;
    }

    private function seedUsers(Entity $entity, Company $company): User
    {
        $users = [
            [
                'email' => 'admin@realizetransportes.local',
                'name' => 'Administrador Realize Transportes',
                'role' => UserRole::ADMIN,
            ],
            [
                'email' => 'motorista@realizetransportes.local',
                'name' => 'Motorista Realize Transportes',
                'role' => UserRole::DRIVER,
            ],
            [
                'email' => 'mecanico@realizetransportes.local',
                'name' => 'Mecanico Realize Transportes',
                'role' => UserRole::MECHANIC,
            ],
        ];

        $admin = null;

        foreach ($users as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make('Secret123'),
                    'company_id' => $company->id,
                    'entity_id' => $entity->id,
                    'role' => $userData['role']->value,
                    'email_verified_at' => now(),
                ]
            );

            if ($userData['role'] === UserRole::ADMIN) {
                $admin = $user;
            }
        }

        return $admin ?? User::where('entity_id', $entity->id)
            ->where('role', UserRole::ADMIN->value)
            ->firstOrFail();
    }

    private function seedChecklistTemplate(Entity $entity, User $admin): ChecklistTemplate
    {
        return ChecklistTemplate::updateOrCreate(
            ['name' => self::TEMPLATE_NAME, 'entity_id' => $entity->id],
            [
                'description' => 'Checklist operacional importado do arquivo Check_Realize.CSV.',
                'created_by' => $admin->id,
                'entity_id' => $entity->id,
            ]
        );
    }

    private function seedChecklistQuestions(Entity $entity, ChecklistTemplate $template, string $path): void
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            return;
        }

        $section = null;
        $order = 1;

        foreach ($lines as $line) {
            $line = trim((string) $line);

            if ($line === '' || Str::upper($line) === 'DESCRICAO DO ITEM' || Str::upper($line) === 'DESCRIÇÃO DO ITEM') {
                continue;
            }

            if (preg_match('/^\d+\s*-\s*(.+)$/u', $line, $matches) === 1) {
                $section = $this->normalizeName($matches[1]);

                continue;
            }

            if (preg_match('/^\d+\.\d+\.?\s*(.+)$/u', $line, $matches) !== 1) {
                continue;
            }

            $text = $this->normalizeName($matches[1]);
            $questionText = $section ? "{$section} - {$text}" : $text;

            ChecklistQuestion::updateOrCreate(
                [
                    'checklist_template_id' => $template->id,
                    'text' => $questionText,
                    'entity_id' => $entity->id,
                ],
                [
                    'checklist_template_id' => $template->id,
                    'text' => $questionText,
                    'order' => $order++,
                    'require_photo_ok' => false,
                    'require_photo_not_ok' => true,
                    'entity_id' => $entity->id,
                ]
            );
        }
    }

    /**
     * @param  array<int, array{plate: string, make: string, model: string, city: array{name: string, state: string, country: string}, contract: string}>  $rows
     */
    private function seedVehicles(Entity $entity, Company $realizeCompany, ChecklistTemplate $template, array $rows): void
    {
        $contractCityCounts = collect($rows)
            ->groupBy('contract')
            ->map(fn ($contractRows) => $contractRows->pluck('city')->unique(fn ($city) => $city['name'].'-'.$city['state'])->count());

        foreach ($rows as $row) {
            $city = City::updateOrCreate(
                [
                    'name' => $row['city']['name'],
                    'state' => $row['city']['state'],
                    'entity_id' => $entity->id,
                ],
                array_merge($row['city'], ['entity_id' => $entity->id])
            );

            $clientCompany = $this->seedClientCompany($entity, $row['contract']);
            $contractName = $this->contractName($row['contract'], $row['city'], (int) $contractCityCounts->get($row['contract'], 1));
            $contract = Contract::updateOrCreate(
                [
                    'name' => $contractName,
                    'city_id' => $city->id,
                    'entity_id' => $entity->id,
                ],
                [
                    'name' => $contractName,
                    'address' => sprintf('Operacao %s em %s/%s.', $row['contract'], $city->name, $city->state),
                    'city_id' => $city->id,
                    'contractor_id' => $clientCompany->id,
                    'contracted_id' => $realizeCompany->id,
                    'route_additional_fields' => $this->routeAdditionalFields(),
                    'entity_id' => $entity->id,
                ]
            );

            $existingVehicle = Vehicle::where('plate', $row['plate'])->first();

            if ($existingVehicle && (int) $existingVehicle->entity_id !== (int) $entity->id) {
                $this->command?->warn("Veiculo {$row['plate']} ja existe em outra entidade. Registro da Realize ignorado.");

                continue;
            }

            Vehicle::updateOrCreate(
                ['plate' => $row['plate']],
                [
                    'company_id' => $realizeCompany->id,
                    'entity_id' => $entity->id,
                    'contract_id' => $contract->id,
                    'checklist_template_id' => $template->id,
                    'make' => $row['make'],
                    'model' => $row['model'],
                    'year' => null,
                    'mileage' => 0,
                    'fuel_type' => $this->inferFuelType($row['model']),
                    'tank_capacity' => null,
                ]
            );
        }
    }

    private function seedClientCompany(Entity $entity, string $contractName): Company
    {
        $suffix = sprintf('%03d', (abs(crc32($contractName)) % 899) + 100);

        return Company::updateOrCreate(
            ['tax_id' => "44.444.{$suffix}/0001-44"],
            [
                'name' => $contractName,
                'tax_id' => "44.444.{$suffix}/0001-44",
                'address' => "Cliente do contrato {$contractName}",
                'entity_id' => $entity->id,
            ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function routeAdditionalFields(): array
    {
        return [
            [
                'key' => 'responsavel_cliente',
                'label' => 'Responsavel no cliente',
                'type' => 'text',
                'stage' => 'closing',
                'is_required' => false,
            ],
            [
                'key' => 'observacoes_operacao',
                'label' => 'Observacoes da operacao',
                'type' => 'text',
                'stage' => 'closing',
                'is_required' => false,
            ],
        ];
    }

    /**
     * @return array{name: string, state: string, country: string}
     */
    private function parseCity(string $value): array
    {
        $value = preg_replace('/\s+/', ' ', trim($value)) ?? trim($value);
        $name = $value;
        $state = null;

        if (preg_match('/^(.+?)\s*-\s*([A-Z]{1,2})$/u', Str::upper($value), $matches) === 1) {
            $name = trim($matches[1]);
            $state = trim($matches[2]);
        }

        $name = str_replace([' OPE.', ' ADM.'], '', Str::upper($name));
        $state = $this->normalizeState($name, $state);

        return [
            'name' => $this->normalizeName($name),
            'state' => $state,
            'country' => 'Brazil',
        ];
    }

    private function normalizeState(string $cityName, ?string $state): string
    {
        if ($state === 'B') {
            return 'BA';
        }

        if ($state === 'S') {
            return 'SP';
        }

        if ($state) {
            return $state;
        }

        return match (Str::upper($cityName)) {
            'MARTINHO CAMPOS' => 'MG',
            default => 'MG',
        };
    }

    private function contractName(string $contract, array $city, int $cityCount): string
    {
        if ($cityCount <= 1) {
            return $contract;
        }

        return sprintf('%s - %s/%s', $contract, $city['name'], $city['state']);
    }

    private function normalizeContract(string $value): string
    {
        return Str::upper(preg_replace('/\s+/', ' ', trim($value)) ?? trim($value));
    }

    private function normalizeModel(string $value): string
    {
        return Str::upper(preg_replace('/\s+/', ' ', trim($value)) ?? trim($value));
    }

    private function normalizeName(string $value): string
    {
        $value = preg_replace('/\s+/', ' ', trim($value)) ?? trim($value);

        return Str::of($value)->lower()->title()->toString();
    }

    private function inferFuelType(string $model): string
    {
        $model = Str::upper($model);

        foreach (['DELIVERY', 'CAMINHAO', 'HR', 'SPRINTER', 'AMAROK'] as $dieselHint) {
            if (str_contains($model, $dieselHint)) {
                return 'Diesel';
            }
        }

        return 'Flex';
    }
}
