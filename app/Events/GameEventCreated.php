<?php

namespace App\Events;

use App\Models\GameEvent;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GameEventCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $gameEvent;

    /**
     * Create a new event instance.
     */
    public function __construct(GameEvent $gameEvent)
    {
        $this->gameEvent = $gameEvent;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('game.' . $this->gameEvent->game_id),
            new Channel('league.' . $this->gameEvent->game->league_id),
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
            'event' => [
                'id' => $this->gameEvent->id,
                'type' => $this->gameEvent->type,
                'description' => $this->gameEvent->description,
                'team_id' => $this->gameEvent->team_id,
                'period' => $this->gameEvent->period,
                'time' => $this->gameEvent->time,
                'is_highlight' => $this->gameEvent->is_highlight,
                'created_at' => $this->gameEvent->created_at->toIso8601String(),
                'team' => [
                    'id' => $this->gameEvent->team->id,
                    'name' => $this->gameEvent->team->name,
                ],
            ],
        ];
    }
} 