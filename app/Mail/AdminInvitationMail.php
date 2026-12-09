<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $invitationUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Undangan Pengurus RT/RW',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.admin-invitation',
        );
    }
}
