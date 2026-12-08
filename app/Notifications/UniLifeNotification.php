<?php

namespace App\Notifications;

use App\Channels\ExpoPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class UniLifeNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $pushData
     */
    public function __construct(
        public string $title,
        public string $body = '',
        public ?string $url = null,
        public string $icon = 'bell',
        public array $pushData = [],
        public ?string $pushCategoryId = null,
        public ?string $pushChannelId = null,
        public ?string $pushThreadId = null,
        public ?string $pushCollapseId = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', ExpoPushChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'icon' => $this->icon,
        ];
    }

    /**
     * Expo-push-specific transport metadata. Kept out of the database payload
     * so interactive-notification wiring does not leak into the in-app inbox.
     *
     * @return array{categoryId: ?string, channelId: ?string, threadId: ?string, collapseId: ?string, data: array<string, mixed>}
     */
    public function toExpoPush(): array
    {
        return [
            'categoryId' => $this->pushCategoryId,
            'channelId' => $this->pushChannelId,
            'threadId' => $this->pushThreadId,
            'collapseId' => $this->pushCollapseId,
            'data' => $this->pushData,
        ];
    }
}
