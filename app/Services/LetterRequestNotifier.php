<?php

namespace App\Services;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\RtRwSetting;
use App\Models\User;
use App\Notifications\Channels\LetterRequestNotificationChannel;
use App\Notifications\LetterRequestNotificationData;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use LogicException;

class LetterRequestNotifier
{
    public function __construct(
        private readonly Container $container,
    ) {}

    public function notifySubmitted(LetterRequest $letterRequest): void
    {
        $letterRequest->loadMissing(['user', 'letterType']);

        $this->sendToRecipient(
            $letterRequest->user,
            new LetterRequestNotificationData(
                title: 'Pengajuan surat diterima',
                message: 'Pengajuan '.$letterRequest->letterType->name.' telah diterima dan akan ditinjau oleh pengurus.',
                url: route('warga.letter-requests.show', $letterRequest),
                status: LetterRequestStatus::Diajukan->value,
                letterType: $letterRequest->letterType->name,
            ),
        );

        $settings = RtRwSetting::current();

        foreach ($this->adminRecipients($settings) as $admin) {
            $this->sendToRecipient(
                $admin,
                new LetterRequestNotificationData(
                    title: 'Pengajuan surat baru',
                    message: $letterRequest->user->name.' mengajukan '.$letterRequest->letterType->name.'.',
                    url: route('admin.letter-requests.show', $letterRequest),
                    status: LetterRequestStatus::Diajukan->value,
                    letterType: $letterRequest->letterType->name,
                ),
            );
        }
    }

    public function notifyStatusChanged(
        LetterRequest $letterRequest,
        LetterRequestStatus $status,
        ?string $adminNote = null,
    ): void {
        $letterRequest->loadMissing(['user', 'letterType']);

        $message = match ($status) {
            LetterRequestStatus::PerluPerbaikan => 'Pengajuan '.$letterRequest->letterType->name.' perlu diperbaiki sebelum dapat diproses.',
            LetterRequestStatus::Disetujui => 'Pengajuan '.$letterRequest->letterType->name.' telah disetujui.',
            LetterRequestStatus::Ditolak => 'Pengajuan '.$letterRequest->letterType->name.' ditolak.',
            default => throw new InvalidArgumentException('Status tersebut tidak memiliki notifikasi warga.'),
        };

        $this->sendToRecipient(
            $letterRequest->user,
            new LetterRequestNotificationData(
                title: 'Status pengajuan diperbarui',
                message: $message,
                url: route('warga.letter-requests.show', $letterRequest),
                status: $status->value,
                letterType: $letterRequest->letterType->name,
                adminNote: $adminNote,
            ),
        );
    }

    private function sendToRecipient(User $recipient, LetterRequestNotificationData $data): void
    {
        foreach ($this->container->tagged('letter-request-notification-channels') as $channel) {
            if (! $channel instanceof LetterRequestNotificationChannel) {
                throw new LogicException('Channel notifikasi pengajuan harus mengimplementasikan LetterRequestNotificationChannel.');
            }

            if ($channel->isEnabled($recipient)) {
                $channel->send($recipient, $data);
            }
        }
    }

    /**
     * @return Collection<int, User>
     */
    private function adminRecipients(RtRwSetting $settings)
    {
        return User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->where('rt', User::normalizeRtRw($settings->rt_name))
            ->where('rw', User::normalizeRtRw($settings->rw_name))
            ->get();
    }
}
