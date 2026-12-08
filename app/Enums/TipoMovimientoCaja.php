<?php

namespace App\Enums;

enum TipoMovimientoCaja: string
{
    case Entrada = 'entrada';
    case Salida = 'salida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Entrada => 'Entrada de efectivo',
            self::Salida => 'Salida de efectivo',
        };
    }
}
