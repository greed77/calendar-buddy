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
 * Asks a walk-up voter to confirm their address before we send notifications.
 * The address is unproven, so this must not include their personal link.
 */
class ConfirmPollNotifications extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Built now, not when the worker sends it, so it matches the address this email goes to. */
    public string $url;

    public function __construct(public Participant $participant)
    {
        $this->url = $participant->confirmNotificationsUrl();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Confirm notifications: {$this->participant->poll->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.confirm-poll-notifications',
            with: [
                'poll' => $this->participant->poll,
            ],
        );
    }
}
