<?php

namespace App\Enums;

/**
 * Forma en que se vende un producto: preparado en la cafetería, preenvasado o caja armada con piezas.
 */
enum TipoProducto: string
{
    case Preparado = 'preparado';
    case Envasado = 'envasado';
    case Caja = 'caja';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Preparado => 'Preparado',
            self::Envasado => 'Envasado',
            self::Caja => 'Caja',
        };
    }

    /**
     * Los productos cerrados o embotellados no admiten personalización.
     */
    public function personalizable(): bool
    {
        return $this !== self::Envasado;
    }
}
