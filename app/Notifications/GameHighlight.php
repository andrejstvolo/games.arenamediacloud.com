namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\GameEvent;

class GameHighlight extends Notification implements ShouldQueue
{
    use Queueable;

    protected $event;

    /**
     * Create a new notification instance.
     */
    public function __construct(GameEvent $event)
    {
        $this->event = $event;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = route('games.events.show', [
            'game' => $this->event->game_id,
            'event' => $this->event->id
        ]);

        $game = $this->event->game;
        $score = "{$game->home_score} - {$game->away_score}";

        return (new MailMessage)
            ->subject("Game Highlight: {$game->home_team->name} vs {$game->away_team->name}")
            ->greeting("Hello {$notifiable->name}!")
            ->line("Don't miss this exciting moment!")
            ->line("Game: {$game->home_team->name} vs {$game->away_team->name}")
            ->line("Score: {$score}")
            ->line("Period: {$this->event->period}")
            ->line("Event: {$this->event->description}")
            ->action('Watch Highlight', $url)
            ->line('Stay tuned for more exciting moments!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $game = $this->event->game;
        
        return [
            'game_id' => $game->id,
            'event_id' => $this->event->id,
            'type' => 'game_highlight',
            'message' => $this->event->description,
            'period' => $this->event->period,
            'time' => $this->event->time,
            'home_team' => $game->home_team->name,
            'away_team' => $game->away_team->name,
            'score' => "{$game->home_score} - {$game->away_score}",
            'league_id' => $game->league_id,
        ];
    }
} 