<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RevistaWindowMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientName,
        public string $fieldUserName,
        public string $loginUrl,
        public string $loginEmail,
        public ?string $password,
        public string $startsOn,
        public string $endsOn,
        public bool $extension,
        public bool $forFieldUser,
        public string $appName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->extension
                ? __('Se amplió el acceso de revista de armas (:start al :end)', ['start' => $this->startsOn, 'end' => $this->endsOn])
                : __('Acceso de revista de armas habilitado (:start al :end)', ['start' => $this->startsOn, 'end' => $this->endsOn]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.revista-window');
    }
}
