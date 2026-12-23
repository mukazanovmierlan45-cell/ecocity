<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicationApprovedMail extends Mailable
{
    public function __construct(public User $user, public string $password) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Ваша заявка в EcoCity одобрена');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.application-approved');
    }
}
