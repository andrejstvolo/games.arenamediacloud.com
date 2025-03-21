<?php

namespace App\Events;

use App\Models\Advertisement;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AdvertisementMetricsUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $advertisement;

    /**
     * Create a new event instance.
     */
    public function __construct(Advertisement $advertisement)
    {
        $this->advertisement = $advertisement;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('advertisement.' . $this->advertisement->id),
            new PrivateChannel('league.' . $this->advertisement->league_id . '.ads'),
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
            'advertisement_id' => $this->advertisement->id,
            'metrics' => [
                'impressions' => $this->advertisement->impressions,
                'clicks' => $this->advertisement->clicks,
                'ctr' => $this->advertisement->ctr,
                'last_updated' => now()->toIso8601String(),
            ],
        ];
    }
} 