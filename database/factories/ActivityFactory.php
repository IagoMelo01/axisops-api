<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ActivityFactory extends Factory
{
    protected $model = Activity::class;

    public function definition(): array
    {
        return [
            'client_uuid' => (string) Str::uuid(),
            'entity_id' => Entity::factory(),
            'activity_type_id' => ActivityType::factory(),
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->optional()->sentence(),
            'status' => Activity::STATUS_PENDING,
            'priority' => Activity::PRIORITY_NORMAL,
            'assigned_user_id' => null,
            'vehicle_id' => null,
            'contract_id' => null,
            'checklist_id' => null,
            'start_at' => null,
            'completed_at' => null,
            'due_at' => null,
            'location_start' => null,
            'location_end' => null,
            'mileage_start' => null,
            'mileage_end' => null,
            'custom_data' => null,
            'completion_data' => null,
        ];
    }
}
