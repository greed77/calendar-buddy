<?php

namespace App\Mail;

use App\Models\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a voter that someone else answered. Voters never see each other's
 * names, so this only knows its recipient, not who responded.
 */
class PollActivity extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Participant $recipient)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "New response: {$this->recipient->poll->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.poll-activity',
            with: [
                'poll' => $this->recipient->poll,
                'url' => $this->recipient->personalUrl(),
                'stopUrl' => $this->recipient->stopNotificationsUrl(),
            ],
        );
    }
}
