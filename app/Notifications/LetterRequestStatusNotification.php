<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LetterRequestStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, string>  $channels
     */
    public function __construct(
        public LetterRequestNotificationData $data,
        private readonly array $channels,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->data->title)
            ->greeting('Halo '.$notifiable->name.',')
            ->line($this->data->message)
            ->when(
                $this->data->adminNote !== null,
                fn (MailMessage $mail): MailMessage => $mail->line('Catatan pengurus: '.$this->data->adminNote),
            )
            ->action('Lihat Detail Pengajuan', $this->data->url)
            ->line('Notifikasi ini dikirim oleh Surat RT/RW.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->data->title,
            'message' => $this->data->message,
            'url' => $this->data->url,
            'status' => $this->data->status,
            'letter_type' => $this->data->letterType,
            'admin_note' => $this->data->adminNote,
        ];
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->toArray($notifiable);
    }
}
