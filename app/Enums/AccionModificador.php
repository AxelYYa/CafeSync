<?php

namespace App\Enums;

/**
 * Qué hizo el cajero con un modificador de un renglón vendido.
 */
enum AccionModificador: string
{
    /** Eligió una opción de un grupo (tamaño de hielo, temperatura, leche entera). */
    case Seleccionar = 'seleccionar';

    /** Agregó algo que se cobra y consume (shot, topping, proteína). */
    case Agregar = 'agregar';

    /** Retiró un ingrediente de la receta: no se consume y no baja el precio. */
    case Quitar = 'quitar';

    /** Cambió un ingrediente de la receta por otro (leche de avena, queso manchego). */
    case Sustituir = 'sustituir';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Seleccionar => 'Elegido',
            self::Agregar => 'Extra',
            self::Quitar => 'Sin',
            self::Sustituir => 'Cambio',
        };
    }
}
