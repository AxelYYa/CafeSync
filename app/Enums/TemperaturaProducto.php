<?php

namespace App\Enums;

enum TemperaturaProducto: string
{
    case Caliente = 'caliente';
    case Fria = 'fria';
    case Ambiente = 'ambiente';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Caliente => 'Caliente',
            self::Fria => 'Fría',
            self::Ambiente => 'Temperatura ambiente',
        };
    }
}
