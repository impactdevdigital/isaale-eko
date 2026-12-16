<?php

namespace App\Mail;

use App\Models\OrderIssue;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Confirms to the shopper that their request reached the team. It repeats
 * nothing they typed, so the form cannot be used to send text to others.
 */
class AshaCaseReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly OrderIssue $issue) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('We received your request :reference', ['reference' => $this->issue->reference]));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.asha-case-received');
    }
}
