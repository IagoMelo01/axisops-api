<?php

namespace Database\Factories;

use App\Models\ActivityType;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Factories\Factory;

class ActivityTypeFactory extends Factory
{
    protected $model = ActivityType::class;

    public function definition(): array
    {
        return [
            'entity_id' => Entity::factory(),
            'name' => $this->faker->unique()->words(2, true),
            'description' => $this->faker->optional()->sentence(),
            'requires_vehicle' => false,
            'requires_start_mileage' => false,
            'requires_end_mileage' => false,
            'requires_checklist' => false,
            'checklist_template_id' => null,
            'start_fields' => null,
            'completion_fields' => null,
            'active' => true,
        ];
    }
}
