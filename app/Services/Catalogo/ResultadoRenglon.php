<?php

namespace App\Services\Catalogo;

use App\Enums\AccionModificador;
use App\Models\Presentacion;

/**
 * Resultado de calcular un renglón personalizado: lo que se cobra, lo que se consume y cómo se describe.
 * Es inmutable; el POS lo usa para mostrar el precio, el cobro para descontar insumos y el KDS para la comanda.
 */
final readonly class ResultadoRenglon
{
    /**
     * @param  string  $precioBase  Precio de la presentación (en un componente de combo, solo la diferencia por sustituirlo).
     * @param  string  $precioExtras  Suma de las personalizaciones cobradas.
     * @param  array<int, string>  $consumos  Insumos por unidad vendida: id_ingrediente => cantidad en su unidad base.
     * @param  list<array{accion: AccionModificador, id_opcion: ?int, id_ingrediente: ?int, grupo: ?string, nombre: string, cantidad: int, precio_unitario: string, subtotal: string}>  $modificadores
     * @param  list<string>  $alergenos
     * @param  array<int, ResultadoRenglon>  $componentes  Componentes de un combo por id_componente.
     * @param  int|null  $idReceta  Receta aplicada (en un combo, la de la presentación base del producto).
     */
    public function __construct(
        public Presentacion $presentacion,
        public string $precioBase,
        public string $precioExtras,
        public array $consumos,
        public array $modificadores,
        public array $alergenos,
        public ?string $comentario = null,
        public array $componentes = [],
        public ?int $idReceta = null,
    ) {}

    /**
     * Precio de una unidad: presentación + personalizaciones + componentes del combo.
     */
    public function precioUnitario(): string
    {
        $total = bcadd($this->precioBase, $this->precioExtras, 2);

        foreach ($this->componentes as $componente) {
            $total = bcadd($total, $componente->precioUnitario(), 2);
        }

        return $total;
    }

    /**
     * Alérgenos del renglón completo, incluidos los componentes de un combo.
     *
     * @return list<string>
     */
    public function alergenosTotales(): array
    {
        $alergenos = $this->alergenos;

        foreach ($this->componentes as $componente) {
            $alergenos = [...$alergenos, ...$componente->alergenosTotales()];
        }

        $alergenos = array_values(array_unique($alergenos));
        sort($alergenos);

        return $alergenos;
    }
}
