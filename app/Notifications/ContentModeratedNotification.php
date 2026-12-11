<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ContentModeratedNotification extends Notification
{
    public function __construct(
        public string $contentType,
        public int $contentId,
        public string $title,
        public string $status,
        public ?string $note = null,
        public ?string $url = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'content_moderated',
            'content_type' => $this->contentType,
            'content_id' => $this->contentId,
            'title' => $this->title,
            'status' => $this->status,
            'note' => $this->note,
            'url' => $this->url,
            'message' => $this->status === 'approved'
                ? "“{$this->title}” yayına alındı."
                : "“{$this->title}” reddedildi.",
        ];
    }
}
