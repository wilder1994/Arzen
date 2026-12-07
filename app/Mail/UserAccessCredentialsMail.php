<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserAccessCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientName,
        public string $loginUrl,
        public string $loginEmail,
        public string $temporaryPassword,
        public string $appName,
        public bool $welcome = false,
        public bool $mustChangePassword = true,
        public ?string $accessWindow = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->welcome
                ? __('Bienvenida a :app', ['app' => $this->appName])
                : __('Acceso a :app', ['app' => $this->appName]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.user-access-credentials',
        );
    }
}
