<?php

namespace App\Enums;

enum EstadoPago: string
{
    case Aprobado = 'aprobado';
    case Reembolsado = 'reembolsado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Aprobado => 'Pagado',
            self::Reembolsado => 'Reembolsado',
        };
    }
}
