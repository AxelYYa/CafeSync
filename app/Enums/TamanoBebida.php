<?php

namespace App\Enums;

/**
 * Los tres tamaños comerciales de bebida. Cada presentación con tamaño tiene su propio precio y receta.
 */
enum TamanoBebida: string
{
    case Chico = 'chico';
    case Mediano = 'mediano';
    case Grande = 'grande';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Chico => 'Chico',
            self::Mediano => 'Mediano',
            self::Grande => 'Grande',
        };
    }

    public function capacidadMl(): int
    {
        return match ($this) {
            self::Chico => 340,
            self::Mediano => 454,
            self::Grande => 568,
        };
    }
}
