<?php

namespace App\Enums;

/**
 * Medio por el que llega el código de la verificación en dos pasos.
 */
enum CanalMfa: string
{
    case Correo = 'correo';
    case Sms = 'sms';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Correo => 'Correo electrónico',
            self::Sms => 'Mensaje SMS',
        };
    }
}
