<?php

namespace App\Http\Controllers;

use App\Models\Orden;
use Illuminate\View\View;

/**
 * Ticket de la orden cobrada, con formato de 80 mm, para imprimir o guardar como PDF desde el navegador.
 */
class TicketController extends Controller
{
    public function show(Orden $orden): View
    {
        abort_if($orden->pagada_en === null, 404);

        return view('tickets.orden', [
            'orden' => $orden->load(['usuario', 'pago', 'detalles.modificadores', 'detalles.componentes.modificadores']),
        ]);
    }
}
