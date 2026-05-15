<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Entity;
use App\Models\Vehicle;
use App\Models\ChecklistTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        return [
            'entity_id' => Entity::factory(),
            'company_id' => Company::factory(),
            'checklist_template_id' => ChecklistTemplate::factory(),
            'plate' => $this->faker->unique()->bothify('???-####'),
            'make' => $this->faker->optional()->company(),
            'model' => $this->faker->optional()->word(),
            'year' => $this->faker->optional()->year(),
            'mileage' => $this->faker->numberBetween(0, 100000),
            'fuel_type' => $this->faker->optional()->randomElement(['Gasolina', 'Diesel', 'Flex', 'Etanol']),
            'tank_capacity' => $this->faker->optional()->randomFloat(2, 35, 120),
        ];
    }
}
