<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RevistaPendingAcceptanceMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<string>  $serials
     */
    public function __construct(
        public string $recipientName,
        public string $fieldUserName,
        public array $serials,
        public string $periodLabel,
        public string $cleanupOn,
        public string $reviewUrl,
        public string $appName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: trans_choice(
                '{1} 1 arma con fotos pendientes por aceptar (revista :period)|[2,*] :count armas con fotos pendientes por aceptar (revista :period)',
                count($this->serials),
                ['count' => count($this->serials), 'period' => $this->periodLabel]
            ),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.revista-pending-acceptance');
    }
}