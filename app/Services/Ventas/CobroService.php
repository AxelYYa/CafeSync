<?php

namespace App\Services\Ventas;

use App\Enums\EstadoOrden;
use App\Enums\EstadoPago;
use App\Enums\EstadoPreparacion;
use App\Enums\MetodoPago;
use App\Enums\TipoMovimiento;
use App\Exceptions\ReglaNegocioException;
use App\Models\DetalleOrden;
use App\Models\Orden;
use App\Models\Pago;
use App\Models\Presentacion;
use App\Models\Usuario;
use App\Repositories\InventarioRepository;
use App\Services\Caja\CajaService;
use App\Services\Catalogo\CalculadoraRenglon;
use App\Services\Inventario\RequerimientosService;
use Illuminate\Support\Facades\DB;

/**
 * Cobro de la orden abierta (README §11.5 y §11.6, Sprint 5A B-55). En una sola transacción idempotente:
 * valida que haya caja abierta y existencias suficientes, registra el pago, descuenta el consumo exacto de cada
 * renglón según su personalización y marca la orden como pagada. Un segundo cobro devuelve el pago ya registrado.
 * También registra como merma lo que ya se preparó de una orden que se cancela sin cobrar.
 */
class CobroService
{
    public function __construct(
        private readonly CalculadoraRenglon $calculadora,
        private readonly InventarioRepository $inventario,
        private readonly RequerimientosService $requerimientos,
        private readonly CajaService $caja,
    ) {}

    /**
     * @param  array{monto_recibido?: ?string, referencia?: ?string, ultimos_digitos?: ?string}  $datos
     *
     * @throws ReglaNegocioException
     */
    public function cobrar(Orden $orden, Usuario $cajero, MetodoPago $metodo, array $datos = []): Pago
    {
        return DB::transaction(function () use ($orden, $cajero, $metodo, $datos): Pago {
            $orden = Orden::query()->with(['pago', 'detalles.componentes'])->lockForUpdate()->findOrFail($orden->id_orden);

            if ($orden->pago !== null) {
                return $orden->pago;
            }

            if ($orden->pagada_en !== null || ! in_array($orden->estado, [EstadoOrden::EnPreparacion, EstadoOrden::Lista], true)) {
                throw new ReglaNegocioException("La orden {$orden->folio} no se puede cobrar en su estado actual.");
            }

            $principales = $orden->detalles->whereNull('id_detalle_padre');

            if ($principales->isEmpty() || $orden->detalles->contains(fn (DetalleOrden $detalle) => $detalle->id_presentacion === null)) {
                throw new ReglaNegocioException('La orden no tiene productos para cobrar.');
            }

            $sesion = $this->caja->bloquearAbierta();
            $total = (string) $orden->total;
            [$recibido, $cambio, $referencia, $digitos] = $this->datosDelPago($metodo, $total, $datos);

            $consumos = $this->consumosPorRenglon($orden);
            $requeridos = [];

            foreach ($consumos as $porIngrediente) {
                foreach ($porIngrediente as $idIngrediente => $cantidad) {
                    $requeridos[$idIngrediente] = bcadd($requeridos[$idIngrediente] ?? '0', $cantidad, 3);
                }
            }

            $ingredientes = $this->inventario->bloquear(array_keys($requeridos));
            $this->requerimientos->validarExistencias($requeridos, $ingredientes);

            foreach ($consumos as $idDetalle => $porIngrediente) {
                foreach ($porIngrediente as $idIngrediente => $cantidad) {
                    if (! $this->inventario->existeMovimiento($idDetalle, $idIngrediente, TipoMovimiento::Consumo)) {
                        $this->inventario->registrarMovimiento($ingredientes[$idIngrediente], TipoMovimiento::Consumo, false, $cantidad, $cajero->id_usuario, $idDetalle, "Venta {$orden->folio}");
                    }
                }
            }

            $pago = Pago::create([
                'id_orden' => $orden->id_orden,
                'id_usuario' => $cajero->id_usuario,
                'id_sesion_caja' => $sesion->id_sesion_caja,
                'metodo' => $metodo,
                'monto' => $total,
                'monto_recibido' => $recibido,
                'cambio' => $cambio,
                'referencia' => $referencia,
                'ultimos_digitos' => $digitos,
                'estado' => EstadoPago::Aprobado,
                'pagado_en' => now(),
            ]);

            $orden->forceFill(['pagada_en' => now(), 'metodo_pago_registrado' => $metodo->value])->save();

            return $pago;
        });
    }

    /**
     * Registra como merma («orden no pagada») los insumos de los renglones que ya se estaban preparando o estaban
     * listos. Lo que no se empezó no se descuenta. Si no alcanza la existencia, se registra lo que hay.
     */
    public function registrarMerma(Orden $orden, ?Usuario $usuario): void
    {
        $orden->loadMissing('detalles.componentes');
        $iniciados = $orden->detalles->filter(fn (DetalleOrden $detalle) => $detalle->id_presentacion !== null && $detalle->estado_preparacion !== EstadoPreparacion::Pendiente);

        if ($orden->pagada_en !== null || $iniciados->isEmpty()) {
            return;
        }

        $consumos = array_intersect_key($this->consumosPorRenglon($orden), $iniciados->keyBy('id_detalle_orden')->all());
        $idsIngredientes = [];

        foreach ($consumos as $porIngrediente) {
            $idsIngredientes = [...$idsIngredientes, ...array_keys($porIngrediente)];
        }

        $ingredientes = $this->inventario->bloquear(array_values(array_unique($idsIngredientes)));

        foreach ($consumos as $idDetalle => $porIngrediente) {
            foreach ($porIngrediente as $idIngrediente => $cantidad) {
                $ingrediente = $ingredientes[$idIngrediente];
                $registrable = bccomp($cantidad, (string) $ingrediente->stock_actual, 3) > 0 ? (string) $ingrediente->stock_actual : $cantidad;

                if (bccomp($registrable, '0', 3) > 0 && ! $this->inventario->existeMovimiento($idDetalle, $idIngrediente, TipoMovimiento::Merma)) {
                    $this->inventario->registrarMovimiento($ingrediente, TipoMovimiento::Merma, false, $registrable, $usuario?->id_usuario, $idDetalle, "Merma: orden {$orden->folio} cancelada sin pagar");
                }
            }
        }
    }

    /**
     * Consumo de cada renglón (también de cada componente de combo, en su propio renglón) según la configuración
     * guardada, multiplicado por la cantidad.
     *
     * @return array<int, array<int, string>> id_detalle_orden => [id_ingrediente => cantidad]
     *
     * @throws ReglaNegocioException
     */
    private function consumosPorRenglon(Orden $orden): array
    {
        $consumos = [];

        foreach ($orden->detalles->whereNull('id_detalle_padre') as $principal) {
            $presentacion = Presentacion::query()->findOrFail($principal->id_presentacion);
            $resultado = $this->calculadora->calcular($presentacion, $principal->configuracion ?? []);
            $consumos[$principal->id_detalle_orden] = $this->multiplicar($resultado->consumos, $principal->cantidad);

            foreach ($principal->componentes as $componente) {
                $resultadoComponente = $resultado->componentes[$componente->id_componente_combo] ?? null;

                if ($resultadoComponente !== null) {
                    $consumos[$componente->id_detalle_orden] = $this->multiplicar($resultadoComponente->consumos, $componente->cantidad);
                }
            }
        }

        return $consumos;
    }

    /**
     * @param  array<int, string>  $consumos
     * @return array<int, string>
     */
    private function multiplicar(array $consumos, int $cantidad): array
    {
        return array_map(fn (string $valor) => bcmul($valor, (string) $cantidad, 3), $consumos);
    }

    /**
     * @param  array{monto_recibido?: ?string, referencia?: ?string, ultimos_digitos?: ?string}  $datos
     * @return array{0: ?string, 1: ?string, 2: ?string, 3: ?string}
     *
     * @throws ReglaNegocioException
     */
    private function datosDelPago(MetodoPago $metodo, string $total, array $datos): array
    {
        if ($metodo === MetodoPago::Efectivo) {
            $recibido = $datos['monto_recibido'] ?? null;

            if (! is_numeric($recibido) || bccomp((string) $recibido, $total, 2) < 0) {
                throw new ReglaNegocioException('El efectivo recibido no alcanza para pagar $'.number_format((float) $total, 2).'.');
            }

            $recibido = bcadd((string) $recibido, '0', 2);

            return [$recibido, bcsub($recibido, $total, 2), null, null];
        }

        $referencia = trim((string) ($datos['referencia'] ?? ''));
        $digitos = trim((string) ($datos['ultimos_digitos'] ?? ''));

        if ($referencia === '' || mb_strlen($referencia) > 40) {
            throw new ReglaNegocioException('Escribe la referencia o el número de autorización que muestra la terminal.');
        }

        if ($digitos !== '' && preg_match('/^\d{4}$/', $digitos) !== 1) {
            throw new ReglaNegocioException('Los últimos dígitos de la tarjeta deben ser 4 números.');
        }

        return [null, null, $referencia, $digitos !== '' ? $digitos : null];
    }
}
