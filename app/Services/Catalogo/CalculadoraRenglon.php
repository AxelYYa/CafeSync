<?php

namespace App\Services\Catalogo;

use App\Enums\AccionModificador;
use App\Enums\TipoGrupoModificador;
use App\Enums\TipoProducto;
use App\Exceptions\ReglaNegocioException;
use App\Models\ComponenteCombo;
use App\Models\GrupoModificador;
use App\Models\Ingrediente;
use App\Models\OpcionModificador;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Receta;
use Illuminate\Database\Eloquent\Collection;

/**
 * Servicio de dominio que valida la personalización de un renglón y calcula su precio, el consumo de insumos
 * y los alérgenos. Es la única implementación de las reglas de personalización (README §11.5, SEGUIMIENTO §12.3):
 *
 * - quitar un ingrediente removible: no se consume y el precio no baja;
 * - una opción ligada a un ingrediente de la receta lo sustituye (leche, queso, pan) o lo escala (hielo);
 * - una opción con consumos los agrega por cada unidad elegida (shots, toppings, proteínas, cold foam);
 * - solo se cobra el precio de las opciones; lo incluido en la receta no se cobra de nuevo;
 * - en un combo, cada componente se calcula por separado y su cambio cobra la diferencia de precio;
 * - en una caja, la suma de piezas debe igualar la capacidad de la presentación.
 */
class CalculadoraRenglon
{
    /**
     * @param  array{opciones?: array<int, int>, quitar?: list<int>, quitar_ingredientes?: list<int>, comentario?: ?string, componentes?: array<int, array{id_presentacion?: int, opciones?: array<int, int>, quitar?: list<int>, quitar_ingredientes?: list<int>, comentario?: ?string}>}  $configuracion
     *                                                                                                                                                                                                                                                                                                      `opciones`: id_opcion => cantidad; `quitar`: ids de `detalle_recetas`; `quitar_ingredientes`: ids de insumos de la receta.
     *
     * @throws ReglaNegocioException
     */
    public function calcular(Presentacion $presentacion, array $configuracion = []): ResultadoRenglon
    {
        return $this->calcularPresentacion($presentacion, $configuracion, (string) $presentacion->precio);
    }

    /**
     * @param  array{opciones?: array<int, int>, quitar?: list<int>, comentario?: ?string, componentes?: array<int, array<string, mixed>>}  $configuracion
     *
     * @throws ReglaNegocioException
     */
    private function calcularPresentacion(Presentacion $presentacion, array $configuracion, string $precioBase): ResultadoRenglon
    {
        $presentacion->loadMissing(['producto.gruposModificadores', 'producto.opcionesExcluidas']);
        $producto = $presentacion->producto;

        if (! $producto->activo || ! $presentacion->activa) {
            throw new ReglaNegocioException("{$producto->nombre} ({$presentacion->nombre}) no está disponible.");
        }

        $elegidas = $this->normalizarOpciones($configuracion['opciones'] ?? []);
        $quitar = array_map('intval', $configuracion['quitar'] ?? []);
        $quitarIngredientes = array_map('intval', $configuracion['quitar_ingredientes'] ?? []);

        if (! $producto->tipo->personalizable() && ($elegidas !== [] || $quitar !== [] || $quitarIngredientes !== [])) {
            throw new ReglaNegocioException("{$producto->nombre} es un producto envasado y no admite personalización.");
        }

        $grupos = $producto->gruposModificadores->keyBy('id_grupo');
        $opciones = $this->cargarOpciones(array_keys($elegidas));
        $this->validarOpciones($producto, $presentacion, $grupos, $opciones, $elegidas);

        $receta = $this->recetaDe($presentacion);
        $lineas = $this->lineasDeReceta($presentacion, $receta);
        $modificadores = [];

        // El POS indica qué quitar por insumo para no depender del tamaño elegido: se traduce a la línea de esta receta.
        foreach ($quitarIngredientes as $idIngrediente) {
            $quitar[] = collect($lineas)->search(fn (array $linea) => $linea['ingrediente']->id_ingrediente === $idIngrediente)
                ?: throw new ReglaNegocioException('Uno de los ingredientes a quitar no forma parte de la receta.');
        }

        $quitar = array_values(array_unique($quitar));

        foreach ($quitar as $idDetalle) {
            $linea = $lineas[$idDetalle] ?? throw new ReglaNegocioException('Uno de los ingredientes a quitar no forma parte de la receta.');

            if (! $linea['removible']) {
                throw new ReglaNegocioException("No se puede quitar {$linea['ingrediente']->nombre} de {$producto->nombre}.");
            }

            $lineas[$idDetalle]['quitada'] = true;
            $modificadores[] = $this->modificador(AccionModificador::Quitar, null, $linea['ingrediente']->id_ingrediente, null, $linea['ingrediente']->nombre, 1, '0.00');
        }

        $extras = '0.00';
        $consumosExtra = [];
        $insumos = [];

        foreach ($this->opcionesAplicadas($grupos, $opciones, $elegidas) as [$opcion, $cantidad, $explicita]) {
            $sustituye = false;

            foreach ($lineas as $id => $linea) {
                if ($linea['quitada'] || $linea['grupo'] !== $opcion->id_grupo) {
                    continue;
                }

                if ($opcion->ingredienteSustituto !== null && $opcion->id_ingrediente_sustituto !== $linea['ingrediente']->id_ingrediente) {
                    $lineas[$id]['ingrediente'] = $opcion->ingredienteSustituto;
                    $sustituye = true;
                }

                if ($opcion->factor !== null) {
                    $lineas[$id]['cantidad'] = bcmul($linea['cantidad'], (string) $opcion->factor, 3);
                }
            }

            foreach ($opcion->consumos as $consumo) {
                $this->sumar($consumosExtra, $insumos, $consumo->ingrediente, bcmul((string) $consumo->cantidad, (string) $cantidad, 3));
            }

            if ($opcion->producto !== null) {
                foreach ($this->lineasDeReceta($this->presentacionBase($opcion->producto)) as $linea) {
                    $this->sumar($consumosExtra, $insumos, $linea['ingrediente'], bcmul($linea['cantidad'], (string) $cantidad, 3));
                }
            }

            $subtotal = bcmul((string) $opcion->precio, (string) $cantidad, 2);
            $extras = bcadd($extras, $subtotal, 2);

            if ($explicita) {
                $agrega = bccomp($subtotal, '0', 2) > 0 || $opcion->consumos->isNotEmpty() || $opcion->producto !== null;
                $accion = $sustituye ? AccionModificador::Sustituir : ($agrega ? AccionModificador::Agregar : AccionModificador::Seleccionar);
                $modificadores[] = $this->modificador($accion, $opcion->id_opcion, $opcion->id_ingrediente_sustituto, $opcion->grupo->nombre, $opcion->nombre, $cantidad, (string) $opcion->precio);
            }
        }

        $consumos = [];

        foreach ($lineas as $linea) {
            if (! $linea['quitada'] && bccomp($linea['cantidad'], '0', 3) > 0) {
                $this->sumar($consumos, $insumos, $linea['ingrediente'], $linea['cantidad']);
            }
        }

        foreach ($consumosExtra as $idIngrediente => $cantidad) {
            $this->sumar($consumos, $insumos, $insumos[$idIngrediente], $cantidad);
        }

        return new ResultadoRenglon(
            presentacion: $presentacion,
            precioBase: $precioBase,
            precioExtras: $extras,
            consumos: $consumos,
            modificadores: $modificadores,
            alergenos: $this->alergenos(array_intersect_key($insumos, $consumos)),
            comentario: filled($configuracion['comentario'] ?? null) ? trim($configuracion['comentario']) : null,
            componentes: $this->calcularComponentes($presentacion, $configuracion['componentes'] ?? []),
            idReceta: $receta?->id_receta,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $configuraciones
     * @return array<int, ResultadoRenglon>
     *
     * @throws ReglaNegocioException
     */
    private function calcularComponentes(Presentacion $presentacion, array $configuraciones): array
    {
        if (! $presentacion->es_combo) {
            if ($configuraciones !== []) {
                throw new ReglaNegocioException("{$presentacion->producto->nombre} ({$presentacion->nombre}) no es un combo.");
            }

            return [];
        }

        $presentacion->loadMissing('plantillaCombo.componentes.presentacionPredeterminada');
        $resultados = [];

        foreach ($presentacion->plantillaCombo?->componentes ?? [] as $componente) {
            $configuracion = $configuraciones[$componente->id_componente] ?? [];
            $predeterminada = $componente->presentacionPredeterminada;
            $elegida = isset($configuracion['id_presentacion']) && (int) $configuracion['id_presentacion'] !== $predeterminada->id_presentacion
                ? $this->sustitutoDe($componente, (int) $configuracion['id_presentacion'])
                : $predeterminada;

            $diferencia = bccomp((string) $elegida->precio, (string) $predeterminada->precio, 2) > 0
                ? bcsub((string) $elegida->precio, (string) $predeterminada->precio, 2)
                : '0.00';

            unset($configuracion['id_presentacion'], $configuracion['componentes']);
            $resultados[$componente->id_componente] = $this->calcularPresentacion($elegida, $configuracion, $diferencia);
        }

        return $resultados;
    }

    /**
     * @throws ReglaNegocioException
     */
    private function sustitutoDe(ComponenteCombo $componente, int $idPresentacion): Presentacion
    {
        $elegida = Presentacion::query()->with('producto.categorias', 'producto.categoria')->find($idPresentacion);
        $categoria = $componente->id_categoria_sustitucion;

        $permitida = $elegida !== null && $categoria !== null && ! $elegida->es_combo && (
            $elegida->producto->id_categoria === $categoria
            || $elegida->producto->categoria?->id_categoria_padre === $categoria
            || $elegida->producto->categorias->contains('id_categoria', $categoria)
        );

        if (! $permitida) {
            throw new ReglaNegocioException("No se puede cambiar «{$componente->nombre}» del combo por ese producto.");
        }

        return $elegida;
    }

    /**
     * @param  array<int|string, int|string>  $opciones
     * @return array<int, int>
     */
    private function normalizarOpciones(array $opciones): array
    {
        $normalizadas = [];

        foreach ($opciones as $idOpcion => $cantidad) {
            if ((int) $cantidad > 0) {
                $normalizadas[(int) $idOpcion] = (int) $cantidad;
            }
        }

        return $normalizadas;
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, OpcionModificador>
     */
    private function cargarOpciones(array $ids): Collection
    {
        return OpcionModificador::query()
            ->with(['grupo', 'consumos.ingrediente.alergenos', 'ingredienteSustituto.alergenos', 'producto'])
            ->whereIn('id_opcion', $ids)
            ->where('activa', true)
            ->get()
            ->keyBy('id_opcion');
    }

    /**
     * @param  Collection<int, GrupoModificador>  $grupos
     * @param  Collection<int, OpcionModificador>  $opciones
     * @param  array<int, int>  $elegidas
     *
     * @throws ReglaNegocioException
     */
    private function validarOpciones(Producto $producto, Presentacion $presentacion, Collection $grupos, Collection $opciones, array $elegidas): void
    {
        foreach (array_keys($elegidas) as $idOpcion) {
            $opcion = $opciones->get($idOpcion) ?? throw new ReglaNegocioException('Una de las opciones elegidas ya no está disponible.');

            if (! $grupos->has($opcion->id_grupo) || $producto->opcionesExcluidas->contains('id_opcion', $idOpcion)) {
                throw new ReglaNegocioException("{$producto->nombre} no admite «{$opcion->nombre}».");
            }
        }

        foreach ($grupos as $grupo) {
            $seleccion = $opciones->where('id_grupo', $grupo->id_grupo)->mapWithKeys(fn (OpcionModificador $opcion) => [$opcion->id_opcion => $elegidas[$opcion->id_opcion]]);
            $maximoPorOpcion = $grupo->pivot->max_por_opcion ?? $grupo->max_por_opcion;
            $tienePredeterminada = $grupo->pivot->id_opcion_predeterminada !== null;

            match ($grupo->tipo) {
                TipoGrupoModificador::Unica => $seleccion->count() > 1 || $seleccion->contains(fn (int $cantidad) => $cantidad !== 1)
                    ? throw new ReglaNegocioException("Elige solo una opción de {$grupo->nombre}.")
                    : null,
                TipoGrupoModificador::Multiple => $this->validarMultiple($grupo, $seleccion->all(), $opciones),
                TipoGrupoModificador::Cantidad => $this->validarCantidad($seleccion->all(), $opciones, $maximoPorOpcion),
                TipoGrupoModificador::Reparto => $this->validarReparto($presentacion, $seleccion->sum()),
            };

            if ($seleccion->isEmpty() && ! $tienePredeterminada && ($grupo->pivot->obligatorio || $grupo->min_seleccion > 0)) {
                throw new ReglaNegocioException("Elige {$grupo->nombre} para {$producto->nombre}.");
            }
        }
    }

    /**
     * @param  array<int, int>  $seleccion
     * @param  Collection<int, OpcionModificador>  $opciones
     *
     * @throws ReglaNegocioException
     */
    private function validarMultiple(GrupoModificador $grupo, array $seleccion, Collection $opciones): void
    {
        foreach ($seleccion as $idOpcion => $cantidad) {
            if ($cantidad !== 1) {
                throw new ReglaNegocioException("«{$opciones[$idOpcion]->nombre}» solo puede agregarse una vez.");
            }
        }

        if ($grupo->max_seleccion !== null && count($seleccion) > $grupo->max_seleccion) {
            throw new ReglaNegocioException("Elige como máximo {$grupo->max_seleccion} opciones de {$grupo->nombre}.");
        }
    }

    /**
     * @param  array<int, int>  $seleccion
     * @param  Collection<int, OpcionModificador>  $opciones
     *
     * @throws ReglaNegocioException
     */
    private function validarCantidad(array $seleccion, Collection $opciones, int $maximo): void
    {
        foreach ($seleccion as $idOpcion => $cantidad) {
            if ($cantidad > $maximo) {
                throw new ReglaNegocioException("Elige como máximo {$maximo} de «{$opciones[$idOpcion]->nombre}».");
            }
        }
    }

    /**
     * @throws ReglaNegocioException
     */
    private function validarReparto(Presentacion $presentacion, int $piezas): void
    {
        if ($presentacion->piezas === null) {
            throw new ReglaNegocioException("{$presentacion->producto->nombre} ({$presentacion->nombre}) no indica cuántas piezas lleva.");
        }

        if ($piezas !== $presentacion->piezas) {
            throw new ReglaNegocioException("{$presentacion->producto->nombre} ({$presentacion->nombre}) debe llevar exactamente {$presentacion->piezas} piezas; llevas {$piezas}.");
        }
    }

    /**
     * Opciones que se aplican: las elegidas y, en grupos de opción única sin elección, la predeterminada del producto.
     *
     * @param  Collection<int, GrupoModificador>  $grupos
     * @param  Collection<int, OpcionModificador>  $opciones
     * @param  array<int, int>  $elegidas
     * @return list<array{0: OpcionModificador, 1: int, 2: bool}>
     */
    private function opcionesAplicadas(Collection $grupos, Collection $opciones, array $elegidas): array
    {
        $aplicadas = [];

        foreach ($elegidas as $idOpcion => $cantidad) {
            $aplicadas[] = [$opciones[$idOpcion], $cantidad, true];
        }

        $predeterminadas = $grupos
            ->filter(fn (GrupoModificador $grupo) => $grupo->tipo === TipoGrupoModificador::Unica
                && $grupo->pivot->id_opcion_predeterminada !== null
                && ! $opciones->contains('id_grupo', $grupo->id_grupo))
            ->map(fn (GrupoModificador $grupo) => $grupo->pivot->id_opcion_predeterminada);

        foreach ($this->cargarOpciones($predeterminadas->values()->all()) as $opcion) {
            $aplicadas[] = [$opcion, 1, false];
        }

        return $aplicadas;
    }

    /**
     * Ingredientes de la receta que aplica a la presentación, por id de `detalle_recetas`.
     *
     * @return array<int, array{ingrediente: Ingrediente, cantidad: string, grupo: ?int, removible: bool, quitada: bool}>
     *
     * @throws ReglaNegocioException
     */
    private function lineasDeReceta(Presentacion $presentacion, ?Receta $receta = null): array
    {
        $receta ??= $this->recetaDe($presentacion);

        if ($receta === null) {
            if ($presentacion->producto->tipo === TipoProducto::Caja) {
                return [];
            }

            throw new ReglaNegocioException("{$presentacion->producto->nombre} ({$presentacion->nombre}) no tiene receta configurada.");
        }

        $lineas = [];

        foreach ($receta->detalles as $detalle) {
            $lineas[$detalle->id_detalle_receta] = [
                'ingrediente' => $detalle->ingrediente,
                'cantidad' => (string) $detalle->cantidad,
                'grupo' => $detalle->id_grupo_sustitucion,
                'removible' => $detalle->removible,
                'quitada' => false,
            ];
        }

        return $lineas;
    }

    /**
     * Receta activa de la presentación; en un combo, la del producto en su presentación base; si no hay, la general del producto.
     */
    private function recetaDe(Presentacion $presentacion): ?Receta
    {
        $candidatas = [$presentacion->id_presentacion];

        if ($presentacion->es_combo) {
            $candidatas[] = $this->presentacionBase($presentacion->producto)->id_presentacion;
        }

        $recetas = Receta::query()
            ->with(['detalles' => fn ($detalles) => $detalles->orderBy('orden'), 'detalles.ingrediente.alergenos'])
            ->where('id_producto', $presentacion->id_producto)
            ->where('activa', true)
            ->where(fn ($consulta) => $consulta->whereIn('id_presentacion', $candidatas)->orWhereNull('id_presentacion'))
            ->get();

        foreach ([...$candidatas, null] as $idPresentacion) {
            if ($receta = $recetas->firstWhere('id_presentacion', $idPresentacion)) {
                return $receta;
            }
        }

        return null;
    }

    /**
     * Presentación que define la receta normal de un producto: la predeterminada que no es combo.
     *
     * @throws ReglaNegocioException
     */
    private function presentacionBase(Producto $producto): Presentacion
    {
        return $producto->presentaciones()->where('es_combo', false)->orderByDesc('predeterminada')->orderBy('orden')->first()
            ?? throw new ReglaNegocioException("{$producto->nombre} no tiene una presentación individual.");
    }

    /**
     * @param  array<int, string>  $consumos
     * @param  array<int, Ingrediente>  $insumos
     */
    private function sumar(array &$consumos, array &$insumos, Ingrediente $ingrediente, string $cantidad): void
    {
        $consumos[$ingrediente->id_ingrediente] = bcadd($consumos[$ingrediente->id_ingrediente] ?? '0', $cantidad, 3);
        $insumos[$ingrediente->id_ingrediente] = $ingrediente;
    }

    /**
     * @param  array<int, Ingrediente>  $insumos
     * @return list<string>
     */
    private function alergenos(array $insumos): array
    {
        $nombres = [];

        foreach ($insumos as $ingrediente) {
            foreach ($ingrediente->alergenos as $alergeno) {
                $nombres[$alergeno->nombre] = true;
            }
        }

        $nombres = array_keys($nombres);
        sort($nombres);

        return $nombres;
    }

    /**
     * @return array{accion: AccionModificador, id_opcion: ?int, id_ingrediente: ?int, grupo: ?string, nombre: string, cantidad: int, precio_unitario: string, subtotal: string}
     */
    private function modificador(AccionModificador $accion, ?int $idOpcion, ?int $idIngrediente, ?string $grupo, string $nombre, int $cantidad, string $precio): array
    {
        return [
            'accion' => $accion,
            'id_opcion' => $idOpcion,
            'id_ingrediente' => $idIngrediente,
            'grupo' => $grupo,
            'nombre' => $nombre,
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'subtotal' => bcmul($precio, (string) $cantidad, 2),
        ];
    }
}
