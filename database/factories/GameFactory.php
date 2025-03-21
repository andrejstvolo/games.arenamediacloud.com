<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\League;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

class GameFactory extends Factory
{
    protected $model = Game::class;

    public function definition(): array
    {
        return [
            'league_id' => League::factory(),
            'home_team_id' => Team::factory(),
            'away_team_id' => Team::factory(),
            'start_time' => $this->faker->dateTimeBetween('now', '+1 week'),
            'status' => $this->faker->randomElement(['scheduled', 'live', 'completed', 'cancelled']),
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph(),
            'stream_url' => $this->faker->url(),
            'thumbnail_url' => $this->faker->imageUrl(),
            'is_featured' => $this->faker->boolean(20),
            'is_live' => $this->faker->boolean(10),
            'viewer_count' => $this->faker->numberBetween(0, 10000),
            'duration' => $this->faker->numberBetween(60, 180),
            'venue' => $this->faker->company(),
            'broadcast_type' => $this->faker->randomElement(['live', 'recorded', 'highlight']),
            'language' => $this->faker->randomElement(['en', 'es', 'fr', 'de']),
            'quality' => $this->faker->randomElement(['SD', 'HD', '4K']),
            'tags' => $this->faker->randomElements(['sports', 'basketball', 'football', 'tennis', 'volleyball'], 2),
            'metadata' => [
                'key' => 'value',
                'test' => true
            ]
        ];
    }
} 