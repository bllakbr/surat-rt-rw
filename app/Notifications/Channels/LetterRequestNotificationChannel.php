<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Notifications\LetterRequestNotificationData;

interface LetterRequestNotificationChannel
{
    public function channel(): string;

    public function isEnabled(User $user): bool;

    public function send(User $recipient, LetterRequestNotificationData $data): void;
}
