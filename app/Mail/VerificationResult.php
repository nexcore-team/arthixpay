<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VerificationResult extends Mailable
{
    public function __construct(public string $business, public bool $approved, public ?string $note)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->approved ? 'Your business is verified' : 'Your business details need a change');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.verification-result');
    }
}
