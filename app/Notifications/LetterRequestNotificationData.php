<?php

namespace App\Notifications;

readonly class LetterRequestNotificationData
{
    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public string $status,
        public string $letterType,
        public ?string $adminNote = null,
    ) {}
}
