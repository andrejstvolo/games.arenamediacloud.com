<?php

namespace Tests\Unit;

use Tests\TestCase;
use Tests\Traits\TestDatabaseSetup;
use App\Models\Game;
use App\Models\League;
use App\Models\Team;

class GameTest extends TestCase
{
    use TestDatabaseSetup;

    public function test_can_create_game(): void
    {
        $league = League::factory()->create();
        $homeTeam = Team::factory()->create();
        $awayTeam = Team::factory()->create();

        $game = Game::create([
            'league_id' => $league->id,
            'home_team_id' => $homeTeam->id,
            'away_team_id' => $awayTeam->id,
            'start_time' => now(),
            'status' => 'scheduled',
            'title' => 'Test Game',
            'description' => 'Test Description',
            'stream_url' => 'https://test-stream.com',
            'thumbnail_url' => 'https://test-thumbnail.com',
            'is_featured' => true,
            'is_live' => false,
            'viewer_count' => 0,
            'duration' => 120,
            'venue' => 'Test Venue',
            'broadcast_type' => 'live',
            'language' => 'en',
            'quality' => 'HD',
            'tags' => ['test', 'game'],
            'metadata' => ['key' => 'value']
        ]);

        $this->assertDatabaseHas('test_games', [
            'id' => $game->id,
            'league_id' => $league->id,
            'home_team_id' => $homeTeam->id,
            'away_team_id' => $awayTeam->id,
            'title' => 'Test Game',
            'status' => 'scheduled'
        ]);
    }

    public function test_game_has_required_relationships(): void
    {
        $game = Game::factory()->create();

        $this->assertInstanceOf(League::class, $game->league);
        $this->assertInstanceOf(Team::class, $game->homeTeam);
        $this->assertInstanceOf(Team::class, $game->awayTeam);
    }

    public function test_game_can_be_featured(): void
    {
        $game = Game::factory()->create(['is_featured' => true]);

        $this->assertTrue($game->is_featured);
        $this->assertDatabaseHas('test_games', [
            'id' => $game->id,
            'is_featured' => true
        ]);
    }

    public function test_game_can_be_live(): void
    {
        $game = Game::factory()->create(['is_live' => true]);

        $this->assertTrue($game->is_live);
        $this->assertDatabaseHas('test_games', [
            'id' => $game->id,
            'is_live' => true
        ]);
    }
} 