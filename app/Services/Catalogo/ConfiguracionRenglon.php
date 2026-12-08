<?php

namespace App\Services\Catalogo;

use App\Models\Producto;

/**
 * Traduce los campos del panel de personalización del POS a la configuración que entiende `CalculadoraRenglon`.
 *
 * Campos: `unica[id_grupo]` = id_opcion (opción única), `opciones[id_opcion]` = cantidad (múltiple, cantidad o
 * reparto), `quitar_ingredientes[]` = id de insumo, `comentario` y, en combos, `componentes[id_componente][...]`
 * con los mismos campos más `id_presentacion`. Las opciones iguales a la predeterminada del producto se omiten:
 * ya se aplican solas y no deben aparecer como personalización en la comanda.
 */
class ConfiguracionRenglon
{
    /**
     * @param  array<string, mixed>  $datos
     * @return array{opciones: array<int, int>, quitar_ingredientes: list<int>, comentario: ?string, componentes?: array<int, array<string, mixed>>}
     */
    public static function desdeFormulario(Producto $producto, array $datos, bool $conComponentes = true): array
    {
        $predeterminadas = $producto->gruposModificadores->pluck('pivot.id_opcion_predeterminada')->filter()->map(fn ($id) => (int) $id)->all();
        $opciones = [];

        foreach ((array) ($datos['opciones'] ?? []) as $idOpcion => $cantidad) {
            if ((int) $cantidad > 0) {
                $opciones[(int) $idOpcion] = (int) $cantidad;
            }
        }

        foreach ((array) ($datos['unica'] ?? []) as $idOpcion) {
            if ((int) $idOpcion > 0 && ! in_array((int) $idOpcion, $predeterminadas, true)) {
                $opciones[(int) $idOpcion] = 1;
            }
        }

        $configuracion = [
            'opciones' => $opciones,
            'quitar_ingredientes' => array_values(array_unique(array_map('intval', (array) ($datos['quitar_ingredientes'] ?? [])))),
            'comentario' => filled($datos['comentario'] ?? null) ? mb_substr(trim((string) $datos['comentario']), 0, 255) : null,
        ];

        if ($conComponentes && ! empty($datos['componentes'])) {
            $configuracion['componentes'] = [];

            foreach ((array) $datos['componentes'] as $idComponente => $componente) {
                $productoComponente = isset($componente['id_producto']) ? Producto::with('gruposModificadores')->find((int) $componente['id_producto']) : null;

                $configuracion['componentes'][(int) $idComponente] = [
                    ...($productoComponente ? self::desdeFormulario($productoComponente, (array) $componente, false) : []),
                    ...(isset($componente['id_presentacion']) ? ['id_presentacion' => (int) $componente['id_presentacion']] : []),
                ];
            }
        }

        return $configuracion;
    }
}
