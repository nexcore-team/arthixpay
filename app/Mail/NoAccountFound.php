<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NoAccountFound extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ARTHIXPAY sign-in request');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.no-account-found');
    }
}
