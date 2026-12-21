<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SignInCode extends Mailable
{
    public function __construct(public string $code)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->code.' is your ARTHIXPAY code');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.sign-in-code');
    }
}
