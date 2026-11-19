<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class SystemAlertNotification extends Notification
{
    use Queueable;

    private $message;
    private $metric;
    private $value;

    public function __construct(string $message, string $metric, string $value)
    {
        $this->message = $message;
        $this->metric = $metric;
        $this->value = $value;
    }

    public function via($notifiable)
    {
        return $notifiable instanceof \Illuminate\Notifications\AnonymousNotifiable ? ['mail'] : ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'message' => $this->message,
            'metric' => $this->metric,
            'value' => $this->value,
            'type' => 'system_alert'
        ];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->error()
            ->subject('CRITICAL SYSTEM ALERT - 3lemne')
            ->greeting('Hello Admin,')
            ->line('The system has detected a critical health issue that requires immediate attention.')
            ->line($this->message)
            ->line("Metric: {$this->metric}")
            ->line("Value: {$this->value}")
            ->action('View Dashboard', url('/admin'));
    }
}
