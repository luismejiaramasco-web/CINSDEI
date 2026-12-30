<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class IntranetAlertNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $body,
        public string $tab = 'avisos',
        public string $tag = 'cinsdei-intranet',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, mixed $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->icon('/logo.png')
            ->badge('/logo.png')
            ->body($this->body)
            ->tag($this->tag)
            ->vibrate([200, 100, 200])
            ->options(['TTL' => 43200])
            ->data([
                'url' => url('/intranet?tab=' . $this->tab),
                'renotify' => true,
                'chime' => true,
            ]);
    }
}
