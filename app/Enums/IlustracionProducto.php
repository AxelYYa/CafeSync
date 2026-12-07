<?php

namespace App\Enums;

/**
 * Ilustraciones propias de CaféSync que se usan como imagen de un producto mientras el gerente no suba una foto.
 * Los archivos SVG están en `public/images/ilustraciones/`.
 */
enum IlustracionProducto: string
{
    case CafeCaliente = 'cafe-caliente';
    case CafeFrio = 'cafe-frio';
    case Frappe = 'frappe';
    case Te = 'te';
    case Refrescante = 'refrescante';
    case Embotellada = 'embotellada';
    case Desayuno = 'desayuno';
    case Sandwich = 'sandwich';
    case Acompanamiento = 'acompanamiento';
    case Dona = 'dona';
    case Panaderia = 'panaderia';
    case CajaPanaderia = 'caja-panaderia';
    case CafeParaLlevar = 'cafe-para-llevar';

    public function etiqueta(): string
    {
        return match ($this) {
            self::CafeCaliente => 'Café caliente',
            self::CafeFrio => 'Café frío',
            self::Frappe => 'Frappé o granizado',
            self::Te => 'Té o infusión',
            self::Refrescante => 'Bebida refrescante',
            self::Embotellada => 'Bebida embotellada',
            self::Desayuno => 'Desayuno',
            self::Sandwich => 'Sándwich',
            self::Acompanamiento => 'Acompañamiento',
            self::Dona => 'Dona',
            self::Panaderia => 'Panadería',
            self::CajaPanaderia => 'Caja de panadería',
            self::CafeParaLlevar => 'Café para llevar',
        };
    }

    /**
     * Ruta pública del archivo, relativa a `public/`.
     */
    public function ruta(): string
    {
        return "images/ilustraciones/{$this->value}.svg";
    }
}
