<?php

namespace App\Enums;

/**
 * Canales para recuperar la contraseña. La llamada telefónica se retiró el 2026-12-08 por decisión del responsable;
 * el valor se conserva solo para leer las solicitudes anteriores y ya no se ofrece ni se acepta.
 */
enum CanalRecuperacion: string
{
    case Correo = 'correo';
    case PreguntaSecreta = 'pregunta';
    case Llamada = 'llamada';
    case Sms = 'sms';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Correo => 'Correo electrónico',
            self::PreguntaSecreta => 'Pregunta secreta',
            self::Llamada => 'Llamada telefónica (retirada)',
            self::Sms => 'Mensaje SMS',
        };
    }

    /**
     * Canales que se ofrecen al recuperar la contraseña.
     *
     * @return list<self>
     */
    public static function ofrecidos(): array
    {
        return array_values(array_filter(self::cases(), fn (self $canal) => $canal !== self::Llamada));
    }

    /**
     * Valores aceptados al solicitar una recuperación.
     *
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_column(self::ofrecidos(), 'value');
    }
}
