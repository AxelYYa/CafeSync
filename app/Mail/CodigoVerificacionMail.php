<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Código de la verificación en dos pasos enviado por correo.
 */
class CodigoVerificacionMail extends Mailable
{
    public function __construct(public Usuario $usuario, public string $codigo, public int $minutosVigencia) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu código de verificación de CaféSync');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.codigo-verificacion');
    }
}
