<?php

namespace App\Enums;

/**
 * Método con el que se registró el cobro. La tarjeta se cobra en una terminal física independiente:
 * CaféSync solo registra la referencia, sin pasarela ni conexión bancaria (README §6).
 */
enum MetodoPago: string
{
    case Efectivo = 'efectivo';
    case Tarjeta = 'tarjeta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::Tarjeta => 'Tarjeta',
        };
    }
}
