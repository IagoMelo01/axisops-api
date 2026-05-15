<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'entity_id' => Entity::factory(),
            'name' => $this->faker->company(),
            'tax_id' => $this->faker->unique()->numerify('##.###.###/####-##'),
            'address' => $this->faker->address(),
        ];
    }
}
