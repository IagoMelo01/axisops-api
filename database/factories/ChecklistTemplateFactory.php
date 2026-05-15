<?php

namespace Database\Factories;

use App\Models\ChecklistTemplate;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChecklistTemplateFactory extends Factory
{
    protected $model = ChecklistTemplate::class;

    public function definition(): array
    {
        return [
            'entity_id' => Entity::factory(),
            'name' => $this->faker->word(),
            'description' => $this->faker->sentence(),
            'created_by' => User::factory(),
        ];
    }
}
