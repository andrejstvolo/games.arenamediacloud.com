namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Advertisement;

class AdvertisementPerformance extends Notification implements ShouldQueue
{
    use Queueable;

    protected $advertisement;
    protected $metrics;

    /**
     * Create a new notification instance.
     */
    public function __construct(Advertisement $advertisement, array $metrics)
    {
        $this->advertisement = $advertisement;
        $this->metrics = $metrics;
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
        $url = route('advertisements.show', $this->advertisement->id);
        $ctr = number_format(($this->metrics['clicks'] / $this->metrics['impressions']) * 100, 2);

        return (new MailMessage)
            ->subject("Advertisement Performance Update: {$this->advertisement->name}")
            ->greeting("Hello {$notifiable->name}!")
            ->line("Here's the latest performance update for your advertisement:")
            ->line("Campaign: {$this->advertisement->name}")
            ->line("Impressions: {$this->metrics['impressions']}")
            ->line("Clicks: {$this->metrics['clicks']}")
            ->line("Click-through Rate: {$ctr}%")
            ->line("Performance Change: {$this->metrics['performance_change']}% from last period")
            ->action('View Full Report', $url)
            ->line('Keep track of your advertisement performance in real-time!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'ad_id' => $this->advertisement->id,
            'type' => 'ad_performance',
            'name' => $this->advertisement->name,
            'impressions' => $this->metrics['impressions'],
            'clicks' => $this->metrics['clicks'],
            'ctr' => ($this->metrics['clicks'] / $this->metrics['impressions']) * 100,
            'performance_change' => $this->metrics['performance_change'],
            'period' => $this->metrics['period'] ?? 'daily',
        ];
    }
} 