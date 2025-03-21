<?php

namespace Database\Factories;

use App\Models\League;
use Illuminate\Database\Eloquent\Factories\Factory;

class LeagueFactory extends Factory
{
    protected $model = League::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'description' => $this->faker->paragraph(),
            'logo_url' => $this->faker->imageUrl(),
            'website_url' => $this->faker->url(),
            'is_active' => $this->faker->boolean(80),
            'season' => $this->faker->year(),
            'start_date' => $this->faker->dateTimeBetween('-1 month', '+6 months'),
            'end_date' => $this->faker->dateTimeBetween('+6 months', '+12 months'),
            'metadata' => [
                'key' => 'value',
                'test' => true
            ]
        ];
    }
} 