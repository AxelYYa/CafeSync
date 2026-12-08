<?php

namespace App\Services\Caja;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Enums\TipoMovimientoCaja;
use App\Exceptions\ReglaNegocioException;
use App\Models\MovimientoCaja;
use App\Models\SesionCaja;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

/**
 * Apertura y cierre de caja (Sprint 5A). Es un **registro** de lo que entra y sale: CaféSync no se conecta con un
 * cajón ni con la terminal bancaria. Hay una sola caja abierta a la vez; sin caja abierta no se puede cobrar.
 * El efectivo esperado = fondo inicial + ventas en efectivo + entradas − salidas; al cerrar se compara con lo contado.
 */
class CajaService
{
    public function abierta(): ?SesionCaja
    {
        return SesionCaja::query()->whereNull('cerrada_en')->latest('id_sesion_caja')->first();
    }

    /**
     * @throws ReglaNegocioException
     */
    public function abrir(Usuario $usuario, string $montoInicial): SesionCaja
    {
        return DB::transaction(function () use ($usuario, $montoInicial): SesionCaja {
            if (SesionCaja::query()->whereNull('cerrada_en')->lockForUpdate()->exists()) {
                throw new ReglaNegocioException('Ya hay una caja abierta. Ciérrala antes de abrir otra.');
            }

            return SesionCaja::create([
                'id_usuario_apertura' => $usuario->id_usuario,
                'abierta_en' => now(),
                'monto_inicial' => $this->monto($montoInicial, permitirCero: true),
            ]);
        });
    }

    /**
     * @throws ReglaNegocioException
     */
    public function registrarMovimiento(Usuario $usuario, TipoMovimientoCaja $tipo, string $monto, string $motivo): MovimientoCaja
    {
        return DB::transaction(function () use ($usuario, $tipo, $monto, $motivo): MovimientoCaja {
            $sesion = $this->bloquearAbierta();
            $monto = $this->monto($monto);

            if ($tipo === TipoMovimientoCaja::Salida && bccomp($monto, $this->resumen($sesion)['esperado'], 2) > 0) {
                throw new ReglaNegocioException('La salida es mayor que el efectivo que debería haber en la caja.');
            }

            return MovimientoCaja::create([
                'id_sesion_caja' => $sesion->id_sesion_caja,
                'id_usuario' => $usuario->id_usuario,
                'tipo' => $tipo,
                'monto' => $monto,
                'motivo' => trim($motivo),
            ]);
        });
    }

    /**
     * @throws ReglaNegocioException
     */
    public function cerrar(Usuario $usuario, string $efectivoContado, ?string $nota): SesionCaja
    {
        return DB::transaction(function () use ($usuario, $efectivoContado, $nota): SesionCaja {
            $sesion = $this->bloquearAbierta();
            $resumen = $this->resumen($sesion);
            $contado = $this->monto($efectivoContado, permitirCero: true);

            $sesion->update([
                'id_usuario_cierre' => $usuario->id_usuario,
                'cerrada_en' => now(),
                'efectivo_esperado' => $resumen['esperado'],
                'efectivo_contado' => $contado,
                'diferencia' => bcsub($contado, $resumen['esperado'], 2),
                'total_tarjeta' => $resumen['ventas_tarjeta'],
                'nota_cierre' => filled($nota) ? trim($nota) : null,
            ]);

            return $sesion;
        });
    }

    /**
     * Cifras de la sesión. Los pagos reembolsados no cuentan como ingreso.
     *
     * @return array{inicial: string, ventas_efectivo: string, ventas_tarjeta: string, entradas: string, salidas: string, esperado: string, ventas: int}
     */
    public function resumen(SesionCaja $sesion): array
    {
        $pagos = $sesion->pagos()->where('estado', EstadoPago::Aprobado->value)->get();
        $movimientos = $sesion->movimientos()->get();
        $suma = fn ($coleccion) => $coleccion->reduce(fn (string $total, $fila) => bcadd($total, (string) $fila->monto, 2), '0.00');

        $ventasEfectivo = $suma($pagos->where('metodo', MetodoPago::Efectivo));
        $entradas = $suma($movimientos->where('tipo', TipoMovimientoCaja::Entrada));
        $salidas = $suma($movimientos->where('tipo', TipoMovimientoCaja::Salida));

        return [
            'inicial' => (string) $sesion->monto_inicial,
            'ventas_efectivo' => $ventasEfectivo,
            'ventas_tarjeta' => $suma($pagos->where('metodo', MetodoPago::Tarjeta)),
            'entradas' => $entradas,
            'salidas' => $salidas,
            'esperado' => bcsub(bcadd(bcadd((string) $sesion->monto_inicial, $ventasEfectivo, 2), $entradas, 2), $salidas, 2),
            'ventas' => $pagos->count(),
        ];
    }

    /**
     * @throws ReglaNegocioException
     */
    public function bloquearAbierta(): SesionCaja
    {
        return SesionCaja::query()->whereNull('cerrada_en')->lockForUpdate()->latest('id_sesion_caja')->first()
            ?? throw new ReglaNegocioException('No hay una caja abierta. Abre la caja para cobrar o registrar efectivo.');
    }

    /**
     * @throws ReglaNegocioException
     */
    private function monto(string $monto, bool $permitirCero = false): string
    {
        if (! is_numeric($monto) || bccomp($monto, '0', 2) < 0 || (! $permitirCero && bccomp($monto, '0', 2) === 0)) {
            throw new ReglaNegocioException('Escribe un monto válido.');
        }

        return bcadd($monto, '0', 2);
    }
}
