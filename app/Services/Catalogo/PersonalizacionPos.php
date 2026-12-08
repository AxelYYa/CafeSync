<?php

namespace App\Services\Catalogo;

use App\Models\Categoria;
use App\Models\ComponenteCombo;
use App\Models\GrupoModificador;
use App\Models\OpcionModificador;
use App\Models\Presentacion;
use App\Models\Producto;
use Illuminate\Support\Collection;

/**
 * Arma lo que muestra el POS: el catálogo por categoría y, para un producto, solo las personalizaciones que le
 * corresponden (grupos compatibles sin las opciones excluidas, ingredientes removibles y componentes de combo con
 * los productos por los que se pueden cambiar).
 */
class PersonalizacionPos
{
    /**
     * Catálogo vendible por categoría raíz y sección (la subcategoría del producto). Un producto relacionado con otra
     * categoría (por ejemplo, «Especialidades CaféSync») aparece también ahí, sin duplicarse en la base.
     *
     * @return Collection<int, array{categoria: Categoria, secciones: Collection<string, Collection<int, Producto>>}>
     */
    public function catalogo(): Collection
    {
        $categorias = Categoria::query()->where('activa', true)->orderBy('orden')->get()->keyBy('id_categoria');
        $raiz = function (Categoria $categoria) use ($categorias): Categoria {
            while ($categoria->id_categoria_padre !== null && $categorias->has($categoria->id_categoria_padre)) {
                $categoria = $categorias[$categoria->id_categoria_padre];
            }

            return $categoria;
        };

        $productos = Producto::query()->vendibles()
            ->with(['categoria', 'categorias', 'presentaciones' => fn ($presentaciones) => $presentaciones->where('activa', true)->orderBy('orden')])
            ->orderBy('nombre')
            ->get();

        $ubicaciones = [];
        $sinCategoria = (new Categoria)->forceFill(['id_categoria' => 0, 'nombre' => 'Otros productos', 'slug' => 'otros', 'orden' => PHP_INT_MAX]);

        foreach ($productos as $producto) {
            if ($producto->categoria !== null && $categorias->has($producto->id_categoria)) {
                $ubicaciones[] = [$raiz($categorias[$producto->id_categoria]), $categorias[$producto->id_categoria], $producto];
            } elseif ($producto->categorias->isEmpty()) {
                $ubicaciones[] = [$sinCategoria, $sinCategoria, $producto];
            }

            foreach ($producto->categorias as $adicional) {
                $ubicaciones[] = [$raiz($adicional), $adicional, $producto];
            }
        }

        return collect($ubicaciones)
            ->groupBy(fn (array $ubicacion) => $ubicacion[0]->id_categoria)
            ->map(fn (Collection $filas) => [
                'categoria' => $filas->first()[0],
                'secciones' => $filas->sortBy(fn (array $fila) => $fila[1]->orden)
                    ->groupBy(fn (array $fila) => $fila[1]->id_categoria === $fila[0]->id_categoria ? $fila[0]->nombre : $fila[1]->nombre)
                    ->map(fn (Collection $seccion) => $seccion->pluck(2)->unique('id_producto')->values()),
            ])
            ->sortBy(fn (array $grupo) => $grupo['categoria']->orden)
            ->values();
    }

    /**
     * @return array{producto: Producto, presentaciones: Collection<int, Presentacion>, grupos: Collection<int, array{grupo: GrupoModificador, opciones: Collection<int, OpcionModificador>}>, removibles: Collection<int, array{id_ingrediente: int, nombre: string}>, componentes: Collection<int, array{componente: ComponenteCombo, sustitutos: Collection<int, Presentacion>}>}
     */
    public function paraProducto(Producto $producto): array
    {
        $producto->loadMissing([
            'gruposModificadores.opciones' => fn ($opciones) => $opciones->where('activa', true),
            'opcionesExcluidas',
            'presentaciones' => fn ($presentaciones) => $presentaciones->where('activa', true)->orderBy('orden'),
            'presentaciones.plantillaCombo.componentes.presentacionPredeterminada.producto',
        ]);

        $excluidas = $producto->opcionesExcluidas->pluck('id_opcion')->all();
        $base = $producto->presentaciones->firstWhere('es_combo', false);

        return [
            'producto' => $producto,
            'presentaciones' => $producto->presentaciones,
            'grupos' => $producto->gruposModificadores
                ->filter(fn (GrupoModificador $grupo) => $grupo->activo)
                ->map(fn (GrupoModificador $grupo) => [
                    'grupo' => $grupo,
                    'opciones' => $grupo->opciones->reject(fn (OpcionModificador $opcion) => in_array($opcion->id_opcion, $excluidas, true))->values(),
                ])
                ->filter(fn (array $grupo) => $grupo['opciones']->isNotEmpty())
                ->values(),
            'removibles' => $base?->recetaActiva()->with('detalles.ingrediente')->first()?->detalles
                ->where('removible', true)->sortBy('orden')
                ->map(fn ($detalle) => ['id_ingrediente' => $detalle->id_ingrediente, 'nombre' => $detalle->ingrediente->nombre])
                ->values() ?? collect(),
            'componentes' => $producto->presentaciones
                ->firstWhere('es_combo', true)?->plantillaCombo?->componentes
                ->map(fn ($componente) => ['componente' => $componente, 'sustitutos' => $this->sustitutos($componente->id_categoria_sustitucion)])
                ->values() ?? collect(),
        ];
    }

    /**
     * Presentaciones individuales de los productos de una categoría (y sus subcategorías o relacionados).
     *
     * @return Collection<int, Presentacion>
     */
    private function sustitutos(?int $idCategoria): Collection
    {
        if ($idCategoria === null) {
            return collect();
        }

        return Presentacion::query()
            ->where('activa', true)
            ->where('es_combo', false)
            ->whereHas('producto', fn ($productos) => $productos->vendibles()->where(fn ($consulta) => $consulta
                ->where('id_categoria', $idCategoria)
                ->orWhereHas('categoria', fn ($categorias) => $categorias->where('id_categoria_padre', $idCategoria))
                ->orWhereHas('categorias', fn ($categorias) => $categorias->where('categorias.id_categoria', $idCategoria))))
            ->with('producto:id_producto,nombre')
            ->get()
            ->sortBy(fn (Presentacion $presentacion) => [$presentacion->producto->nombre, $presentacion->orden])
            ->values();
    }
}
