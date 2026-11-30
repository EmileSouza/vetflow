<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CodigoVetflowMail extends Mailable
{
    public function __construct(
        public string $codigo,
        public string $finalidade
    ) {
    }

    public function envelope(): Envelope
    {
        $assunto = $this->finalidade === 'verificacao'
            ? 'Confirme seu e-mail - VetFlow'
            : 'Recuperação de senha - VetFlow';

        return new Envelope(
            subject: $assunto
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.codigo-vetflow'
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
