<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Monitoreo\EstadoSistema;
use Illuminate\View\View;

/**
 * Monitoreo para el gerente: salud de la aplicación, bitácora de seguridad y métricas del día.
 * Complementa la ruta pública `/up`, que un servicio externo puede consultar para saber si la aplicación responde.
 */
class MonitoreoController extends Controller
{
    public function __invoke(EstadoSistema $estado): View
    {
        return view('admin.monitoreo', [
            'baseDeDatos' => $estado->baseDeDatos(),
            'respaldo' => $estado->ultimoRespaldo(),
            'errores' => $estado->erroresDeHoy(),
            'seguridad' => $estado->seguridad(),
            'operacion' => $estado->operacionDeHoy(),
        ]);
    }
}
