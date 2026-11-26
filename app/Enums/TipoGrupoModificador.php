<?php

namespace App\Enums;

/**
 * Cómo se eligen las opciones de un grupo de modificadores.
 */
enum TipoGrupoModificador: string
{
    /** Una sola opción (leche, hielo, temperatura, pan). */
    case Unica = 'unica';

    /** Varias opciones, una vez cada una (toppings, proteínas, quitar ingredientes). */
    case Multiple = 'multiple';

    /** Cantidad por opción de 0 al máximo (shots de jarabe o de espresso). */
    case Cantidad = 'cantidad';

    /** Cantidades por opción cuya suma debe igualar las piezas de la presentación (cajas). */
    case Reparto = 'reparto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Unica => 'Una opción',
            self::Multiple => 'Varias opciones',
            self::Cantidad => 'Cantidad por opción',
            self::Reparto => 'Reparto de piezas',
        };
    }

    public function admiteCantidad(): bool
    {
        return in_array($this, [self::Cantidad, self::Reparto], true);
    }
}
