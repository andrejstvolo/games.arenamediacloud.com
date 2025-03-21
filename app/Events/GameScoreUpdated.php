<?php

namespace App\Events;

use App\Models\Game;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GameScoreUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $game;
    public $homeScore;
    public $awayScore;
    public $period;
    public $timeRemaining;

    /**
     * Create a new event instance.
     */
    public function __construct(Game $game)
    {
        $this->game = $game;
        $this->homeScore = $game->home_score;
        $this->awayScore = $game->away_score;
        $this->period = $game->current_period;
        $this->timeRemaining = $game->time_remaining;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('game.' . $this->game->id),
            new Channel('league.' . $this->game->league_id),
        ];
    }

    /**
     * Get the data to broadcast.
     *
     * @return array
     */
    public function broadcastWith(): array
    {
        return [
            'game_id' => $this->game->id,
            'home_score' => $this->homeScore,
            'away_score' => $this->awayScore,
            'period' => $this->period,
            'time_remaining' => $this->timeRemaining,
            'home_team' => [
                'id' => $this->game->homeTeam->id,
                'name' => $this->game->homeTeam->name,
            ],
            'away_team' => [
                'id' => $this->game->awayTeam->id,
                'name' => $this->game->awayTeam->name,
            ],
        ];
    }
} 