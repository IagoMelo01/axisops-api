<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Entity;
use App\Models\Expense;
use App\Models\Refuel;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleRoute;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class VehicleHistorySeeder extends Seeder
{
    public function run(): void
    {
        $routeDefinitions = [
            Entity::SLUG_AXISOPS_DEMO => [
                ['origin' => 'Paracatu/MG', 'destination' => 'Brasília/DF', 'distance' => 420, 'days_ago_start' => 10, 'duration_hours' => 9],
                ['origin' => 'Brasília/DF', 'destination' => 'Belo Horizonte/MG', 'distance' => 740, 'days_ago_start' => 4, 'duration_hours' => 14],
            ],
            Entity::SLUG_LOGISTICA_NORTE => [
                ['origin' => 'Manaus/AM', 'destination' => 'Itacoatiara/AM', 'distance' => 270, 'days_ago_start' => 8, 'duration_hours' => 12],
                ['origin' => 'Belém/PA', 'destination' => 'Marabá/PA', 'distance' => 500, 'days_ago_start' => 3, 'duration_hours' => 11],
            ],
            Entity::SLUG_LOGISTICA_SUL => [
                ['origin' => 'Curitiba/PR', 'destination' => 'Porto Alegre/RS', 'distance' => 710, 'days_ago_start' => 12, 'duration_hours' => 13],
                ['origin' => 'Porto Alegre/RS', 'destination' => 'Montevidéu/Uruguai', 'distance' => 900, 'days_ago_start' => 5, 'duration_hours' => 18],
            ],
        ];

        Entity::where('slug', '!=', Entity::SLUG_SUPER_ADMIN)
            ->get()
            ->each(function (Entity $entity) use ($routeDefinitions): void {
                $drivers = User::where('entity_id', $entity->id)
                    ->where('role', UserRole::DRIVER->value)
                    ->get();
                $mechanic = User::where('entity_id', $entity->id)
                    ->where('role', UserRole::MECHANIC->value)
                    ->first();
                $fallbackUser = User::where('entity_id', $entity->id)
                    ->where('role', UserRole::ADMIN->value)
                    ->first();

                if (! $fallbackUser) {
                    $this->command?->warn("Sem usuários cadastrados para registrar histórico em {$entity->slug}.");
                    return;
                }

                $routesForEntity = $routeDefinitions[$entity->slug] ?? [];

                Vehicle::where('entity_id', $entity->id)
                    ->get()
                    ->each(function (Vehicle $vehicle) use ($drivers, $mechanic, $fallbackUser, $routesForEntity): void {
                        if (empty($routesForEntity)) {
                            return;
                        }

                        foreach ($routesForEntity as $index => $routeData) {
                            $start = Carbon::today()
                                ->subDays($routeData['days_ago_start'])
                                ->setTime(8, 0)
                                ->subHours($index);
                            $end = (clone $start)->addHours($routeData['duration_hours']);

                            $driverIndex = $drivers->count() > 0 ? $index % $drivers->count() : null;
                            $driver = $driverIndex === null ? $fallbackUser : $drivers->get($driverIndex);

                            $mileageEnd = $vehicle->mileage - ($index * 50);
                            $mileageStart = max(0, $mileageEnd - $routeData['distance']);

                            VehicleRoute::updateOrCreate(
                                [
                                    'vehicle_id' => $vehicle->id,
                                    'start_date' => $start,
                                    'entity_id'  => $vehicle->entity_id,
                                ],
                                [
                                    'contract_id' => $vehicle->contract_id,
                                    'user_id' => $driver?->id,
                                    'end_date' => $end,
                                    'origin' => $routeData['origin'],
                                    'destination' => $routeData['destination'],
                                    'mileage_start' => (int) $mileageStart,
                                    'mileage_end' => (int) $mileageEnd,
                                    'opening_additional_data' => [
                                        'recebedor' => 'Base de origem',
                                        'numero_passageiras' => 0,
                                    ],
                                    'closing_additional_data' => [
                                        'recebedor' => 'Responsável destino',
                                        'numero_passageiras' => 0,
                                    ],
                                ]
                            );
                        }

                        $maintenanceUser = $mechanic ?? $fallbackUser;

                        Expense::updateOrCreate(
                            [
                                'vehicle_id' => $vehicle->id,
                                'type' => 'MANUTENCAO PREVENTIVA',
                                'expense_date' => Carbon::today()->subDays(6)->toDateString(),
                                'entity_id' => $vehicle->entity_id,
                            ],
                            [
                                'user_id' => $maintenanceUser->id,
                                'amount' => 850.00,
                                'description' => 'Troca de óleo, filtros e revisão geral.',
                            ]
                        );

                        Expense::updateOrCreate(
                            [
                                'vehicle_id' => $vehicle->id,
                                'type' => 'PEÇAS',
                                'expense_date' => Carbon::today()->subDays(14)->toDateString(),
                                'entity_id' => $vehicle->entity_id,
                            ],
                            [
                                'user_id' => $maintenanceUser->id,
                                'amount' => 420.50,
                                'description' => 'Substituição de lâmpadas e alinhamento.',
                            ]
                        );

                        $refuelUser = $drivers->first() ?? $fallbackUser;

                        Refuel::updateOrCreate(
                            [
                                'vehicle_id' => $vehicle->id,
                                'entity_id' => $vehicle->entity_id,
                                'refueled_at' => Carbon::today()->subDays(3)->toDateString(),
                            ],
                            [
                                'user_id' => $refuelUser->id,
                                'litres' => 75.5,
                                'station' => 'Posto Central',
                                'fuel_type' => $vehicle->fuel_type,
                                'recorded_km' => (int) $vehicle->mileage,
                                'total_amount' => 468.12,
                            ]
                        );
                    });
            });
    }
}
