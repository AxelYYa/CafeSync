<?php

namespace App\Enums;

/**
 * Relación de una bebida con la leche: la necesita, la acepta como opción o no es compatible.
 */
enum CompatibilidadLeche: string
{
    case Requerida = 'requerida';
    case Opcional = 'opcional';
    case NoAplica = 'no_aplica';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Requerida => 'Leche requerida',
            self::Opcional => 'Leche opcional',
            self::NoAplica => 'Sin leche',
        };
    }

    /**
     * Si el selector de leche debe mostrar la opción «Sin leche».
     */
    public function permiteSinLeche(): bool
    {
        return $this === self::Opcional;
    }
}
