<?php

namespace Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

class TeamFactory extends Factory
{
    protected $model = Team::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'description' => $this->faker->paragraph(),
            'logo_url' => $this->faker->imageUrl(),
            'website_url' => $this->faker->url(),
            'is_active' => $this->faker->boolean(80),
            'founded_year' => $this->faker->year(),
            'home_venue' => $this->faker->company(),
            'city' => $this->faker->city(),
            'country' => $this->faker->country(),
            'metadata' => [
                'key' => 'value',
                'test' => true
            ]
        ];
    }
} 