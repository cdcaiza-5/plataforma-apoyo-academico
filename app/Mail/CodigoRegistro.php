<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CodigoRegistro extends Mailable
{
    public function __construct(public string $codigo) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Código de registro de Apoyo Académico');
    }

    public function content(): Content
    {
        return new Content(text: 'auth.correo-codigo');
    }
}
