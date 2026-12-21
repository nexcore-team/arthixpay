<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TeamInvite extends Mailable
{
    public function __construct(public string $business, public string $email, public string $role)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'You are invited to '.$this->business.' on ARTHIXPAY');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.team-invite');
    }
}
