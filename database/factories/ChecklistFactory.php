<?php

namespace Database\Factories;

use App\Models\Checklist;
use App\Models\Entity;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\ChecklistTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChecklistFactory extends Factory
{
    protected $model = Checklist::class;

    public function definition(): array
    {
        return [
            'entity_id' => Entity::factory(),
            'vehicle_id' => Vehicle::factory(),
            'user_id' => User::factory(),
            'checklist_template_id' => ChecklistTemplate::factory(),
            'date' => $this->faker->date(),
            'status' => 'PENDING',
            'observations' => $this->faker->optional()->sentence(),
            'vehicle_mileage' => $this->faker->numberBetween(1000, 100000),
            'odometer_photo_path' => null,
        ];
    }
}
