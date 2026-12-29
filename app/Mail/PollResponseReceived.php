<?php

namespace App\Mail;

use App\Models\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/** Tells the poll's creator who just answered. */
class PollResponseReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Participant $participant)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->name()} responded: {$this->participant->poll->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.poll-response-received',
            with: [
                'poll' => $this->participant->poll,
                'name' => $this->name(),
                'url' => route('polls.show', $this->participant->poll),
            ],
        );
    }

    /** Anyone can type a name on the public page, so keep it to a single line. */
    private function name(): string
    {
        return Str::squish($this->participant->name);
    }
}
