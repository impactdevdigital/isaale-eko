<?php

namespace App\Mail;

use App\Models\OrderIssue;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells staff that Asha has passed a shopper to them. */
class AshaEscalationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly OrderIssue $issue) {}

    public function envelope(): Envelope
    {
        $urgent = $this->issue->kind === OrderIssue::KIND_SAFETY ? 'URGENT safety: ' : '';

        return new Envelope(subject: "{$urgent}Asha passed on a case {$this->issue->reference}");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.asha-escalation', with: ['url' => route('admin.issues')]);
    }
}
