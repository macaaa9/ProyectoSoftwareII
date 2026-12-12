<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordResetMail extends Mailable
{
    public function __construct(public string $name, public string $code, public int $minutes)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Recupera tu contraseña de Papiers');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-reset', text: 'emails.password-reset-text');
    }
}
