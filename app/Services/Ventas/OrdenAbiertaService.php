<?php

namespace App\Services\Ventas;

use App\Enums\CanalOrigen;
use App\Enums\EstadoOrden;
use App\Enums\EstadoPreparacion;
use App\Exceptions\ReglaNegocioException;
use App\Models\DetalleOrden;
use App\Models\DetalleOrdenModificador;
use App\Models\Orden;
use App\Models\Presentacion;
use App\Models\Usuario;
use App\Services\Catalogo\CalculadoraRenglon;
use App\Services\Catalogo\ResultadoRenglon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Orden abierta del POS (README §11.5, Sprint 5A B-54). Cada renglón se guarda en cuanto el cajero lo agrega, con su
 * presentación, personalización, comentario y componentes de combo, y aparece de inmediato en el KDS de su estación.
 * Mientras la orden no se cobra, los renglones que aún no se empiezan a preparar se pueden cambiar o quitar.
 * Precios y consumos se calculan siempre en el servidor con `CalculadoraRenglon`.
 */
class OrdenAbiertaService
{
    public function __construct(private readonly CalculadoraRenglon $calculadora) {}

    /**
     * Orden abierta más reciente del cajero, o null si no tiene una. Las órdenes capturadas con el flujo anterior
     * al Sprint 5A (renglones sin presentación) no se retoman: ya se enviaron a preparación completas.
     */
    public function actual(Usuario $cajero): ?Orden
    {
        return Orden::query()
            ->where('id_usuario', $cajero->id_usuario)
            ->whereNull('pagada_en')
            ->whereIn('estado', $this->estadosAbiertos())
            ->whereDoesntHave('detalles', fn ($detalles) => $detalles->whereNull('id_presentacion'))
            ->latest('id_orden')
            ->first();
    }

    /**
     * Abre una orden nueva, o devuelve la que el cajero ya tiene abierta.
     */
    public function abrir(Usuario $cajero, CanalOrigen $canal): Orden
    {
        if ($abierta = $this->actual($cajero)) {
            return $abierta;
        }

        return DB::transaction(function () use ($cajero, $canal): Orden {
            $orden = Orden::create([
                'folio' => 'TMP'.Str::ulid(),
                'id_usuario' => $cajero->id_usuario,
                'canal_origen' => $canal,
                'estado' => EstadoOrden::Capturada,
                'total' => '0.00',
            ]);

            $orden->forceFill(['folio' => sprintf('CS-%s-%05d', now()->format('Ymd'), $orden->id_orden)])->save();

            return $orden;
        });
    }

    /**
     * @throws ReglaNegocioException
     */
    public function actualizarDatos(Orden $orden, CanalOrigen $canal, ?string $nota): Orden
    {
        return DB::transaction(function () use ($orden, $canal, $nota): Orden {
            $orden = $this->bloquearAbierta($orden);
            $orden->update(['canal_origen' => $canal, 'nota' => filled($nota) ? trim($nota) : null]);

            return $orden;
        });
    }

    /**
     * Agrega un renglón personalizado. Los productos iguales con distinta personalización son renglones distintos.
     *
     * @param  array<string, mixed>  $configuracion  Formato de `CalculadoraRenglon::calcular()`.
     *
     * @throws ReglaNegocioException
     */
    public function agregar(Orden $orden, Presentacion $presentacion, array $configuracion, int $cantidad): DetalleOrden
    {
        return DB::transaction(function () use ($orden, $presentacion, $configuracion, $cantidad): DetalleOrden {
            $orden = $this->bloquearAbierta($orden);
            $detalle = $this->guardarRenglon($orden, $this->calculadora->calcular($presentacion, $configuracion), $configuracion, $this->validarCantidad($cantidad));

            $this->sincronizar($orden);

            return $detalle;
        });
    }

    /**
     * Cambia un renglón que todavía no se empieza a preparar (incluidos los componentes de su combo).
     *
     * @param  array<string, mixed>  $configuracion
     *
     * @throws ReglaNegocioException
     */
    public function actualizar(DetalleOrden $detalle, Presentacion $presentacion, array $configuracion, int $cantidad): DetalleOrden
    {
        return DB::transaction(function () use ($detalle, $presentacion, $configuracion, $cantidad): DetalleOrden {
            $orden = $this->bloquearAbierta($detalle->orden);
            $detalle = $this->renglonEditable($orden, $detalle);
            $resultado = $this->calculadora->calcular($presentacion, $configuracion);

            $detalle->componentes()->delete();
            $detalle->modificadores()->delete();
            $detalle->delete();

            $nuevo = $this->guardarRenglon($orden, $resultado, $configuracion, $this->validarCantidad($cantidad));
            $this->sincronizar($orden);

            return $nuevo;
        });
    }

    /**
     * Quita un renglón que todavía no se empieza a preparar.
     *
     * @throws ReglaNegocioException
     */
    public function quitar(DetalleOrden $detalle): void
    {
        DB::transaction(function () use ($detalle): void {
            $orden = $this->bloquearAbierta($detalle->orden);
            $detalle = $this->renglonEditable($orden, $detalle);

            $detalle->componentes()->delete();
            $detalle->delete();

            $this->sincronizar($orden);
        });
    }

    /**
     * Guarda el renglón, sus personalizaciones y, en un combo, un renglón hijo por componente (cada uno en su estación).
     *
     * @param  array<string, mixed>  $configuracion
     *
     * @throws ReglaNegocioException
     */
    private function guardarRenglon(Orden $orden, ResultadoRenglon $resultado, array $configuracion, int $cantidad, ?DetalleOrden $padre = null, ?int $idComponente = null): DetalleOrden
    {
        $presentacion = $resultado->presentacion->loadMissing('producto.estacion');
        $producto = $presentacion->producto;

        if (! $producto->estacion->activa) {
            throw new ReglaNegocioException("{$producto->nombre} no tiene una estación de preparación activa. Avisa al gerente.");
        }

        $precioUnitario = $resultado->precioUnitario();

        $detalle = DetalleOrden::create([
            'id_orden' => $orden->id_orden,
            'id_detalle_padre' => $padre?->id_detalle_orden,
            'id_producto' => $producto->id_producto,
            'id_presentacion' => $presentacion->id_presentacion,
            'id_componente_combo' => $idComponente,
            'id_estacion' => $producto->id_estacion,
            'id_receta_aplicada' => $resultado->idReceta,
            'nombre_producto_snapshot' => $producto->nombre,
            'nombre_presentacion_snapshot' => $presentacion->nombre,
            'cantidad' => $cantidad,
            'precio_unitario' => $resultado->precioBase,
            'precio_extras' => bcsub($precioUnitario, $resultado->precioBase, 2),
            'subtotal' => bcmul($precioUnitario, (string) $cantidad, 2),
            'comentario' => $resultado->comentario,
            'configuracion' => $configuracion,
            'estado_preparacion' => EstadoPreparacion::Pendiente,
        ]);

        foreach ($resultado->modificadores as $modificador) {
            DetalleOrdenModificador::create([
                'id_detalle_orden' => $detalle->id_detalle_orden,
                'id_opcion' => $modificador['id_opcion'],
                'id_ingrediente' => $modificador['id_ingrediente'],
                'accion' => $modificador['accion'],
                'grupo_snapshot' => $modificador['grupo'],
                'nombre_snapshot' => $modificador['nombre'],
                'cantidad' => $modificador['cantidad'],
                'precio_unitario' => $modificador['precio_unitario'],
                'subtotal' => $modificador['subtotal'],
            ]);
        }

        foreach ($resultado->componentes as $idComponenteCombo => $componente) {
            $this->guardarRenglon($orden, $componente, $configuracion['componentes'][$idComponenteCombo] ?? [], $cantidad, $detalle, $idComponenteCombo);
        }

        return $detalle;
    }

    /**
     * Recalcula el total con los renglones principales y ajusta el estado: una orden con algo pendiente está en
     * preparación; si todo está listo, lista; sin renglones vuelve a capturada.
     */
    private function sincronizar(Orden $orden): void
    {
        $renglones = DetalleOrden::query()->where('id_orden', $orden->id_orden)->get();

        $orden->total = $renglones->whereNull('id_detalle_padre')->reduce(fn (string $total, DetalleOrden $renglon) => bcadd($total, (string) $renglon->subtotal, 2), '0.00');
        $orden->estado = match (true) {
            $renglones->isEmpty() => EstadoOrden::Capturada,
            $renglones->every(fn (DetalleOrden $renglon) => $renglon->estado_preparacion === EstadoPreparacion::Lista) => EstadoOrden::Lista,
            default => EstadoOrden::EnPreparacion,
        };
        $orden->save();
    }

    /**
     * @throws ReglaNegocioException
     */
    private function bloquearAbierta(Orden $orden): Orden
    {
        $orden = Orden::query()->lockForUpdate()->findOrFail($orden->id_orden);
        $anterior = DetalleOrden::query()->where('id_orden', $orden->id_orden)->whereNull('id_presentacion')->exists();

        if ($anterior || $orden->pagada_en !== null || ! in_array($orden->estado, $this->estadosAbiertos(), true)) {
            throw new ReglaNegocioException("La orden {$orden->folio} ya no está abierta.");
        }

        return $orden;
    }

    /**
     * @throws ReglaNegocioException
     */
    private function renglonEditable(Orden $orden, DetalleOrden $detalle): DetalleOrden
    {
        $detalle = DetalleOrden::query()->with('componentes')->lockForUpdate()->findOrFail($detalle->id_detalle_orden);

        if ($detalle->id_orden !== $orden->id_orden || $detalle->id_detalle_padre !== null) {
            throw new ReglaNegocioException('Ese renglón no pertenece a la orden.');
        }

        $iniciados = collect([$detalle, ...$detalle->componentes])->contains(fn (DetalleOrden $renglon) => $renglon->estado_preparacion !== EstadoPreparacion::Pendiente);

        if ($iniciados) {
            throw new ReglaNegocioException("«{$detalle->nombre_producto_snapshot}» ya se está preparando; no se puede cambiar ni quitar. Agrega un renglón nuevo si el cliente quiere otra cosa.");
        }

        return $detalle;
    }

    /**
     * @throws ReglaNegocioException
     */
    private function validarCantidad(int $cantidad): int
    {
        if ($cantidad < 1 || $cantidad > 20) {
            throw new ReglaNegocioException('La cantidad de un renglón debe estar entre 1 y 20.');
        }

        return $cantidad;
    }

    /**
     * @return list<EstadoOrden>
     */
    private function estadosAbiertos(): array
    {
        return [EstadoOrden::Capturada, EstadoOrden::EnPreparacion, EstadoOrden::Lista];
    }
}
