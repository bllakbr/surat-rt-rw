<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Notifications\LetterRequestNotificationData;
use App\Notifications\LetterRequestStatusNotification;

class DatabaseLetterRequestNotificationChannel implements LetterRequestNotificationChannel
{
    public function channel(): string
    {
        return 'database';
    }

    public function isEnabled(User $user): bool
    {
        return $user->notification_in_app_enabled;
    }

    public function send(User $recipient, LetterRequestNotificationData $data): void
    {
        $recipient->notify(
            (new LetterRequestStatusNotification($data, [$this->channel()]))->afterCommit(),
        );
    }
}
