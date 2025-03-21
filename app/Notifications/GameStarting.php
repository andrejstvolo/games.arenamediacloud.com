namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Game;

class GameStarting extends Notification implements ShouldQueue
{
    use Queueable;

    protected $game;

    /**
     * Create a new notification instance.
     */
    public function __construct(Game $game)
    {
        $this->game = $game;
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
        $url = route('games.show', $this->game->id);

        return (new MailMessage)
            ->subject("Game Starting Soon: {$this->game->home_team->name} vs {$this->game->away_team->name}")
            ->greeting("Hello {$notifiable->name}!")
            ->line("The game between {$this->game->home_team->name} and {$this->game->away_team->name} is starting soon!")
            ->line("League: {$this->game->league->name}")
            ->line("Start Time: {$this->game->start_time->format('F j, Y g:i A')}")
            ->line("Venue: {$this->game->venue}")
            ->action('Watch Game', $url)
            ->line('Don\'t miss the action!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'game_id' => $this->game->id,
            'type' => 'game_starting',
            'message' => "Game starting soon: {$this->game->home_team->name} vs {$this->game->away_team->name}",
            'league_id' => $this->game->league_id,
            'start_time' => $this->game->start_time,
            'home_team' => $this->game->home_team->name,
            'away_team' => $this->game->away_team->name,
            'venue' => $this->game->venue,
        ];
    }
} 