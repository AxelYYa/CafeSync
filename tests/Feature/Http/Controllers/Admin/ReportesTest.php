<?php

use App\Enums\CanalOrigen;
use App\Enums\EstadoOrden;
use App\Enums\TipoMovimiento;
use App\Models\Ingrediente;
use App\Models\Usuario;
use App\Services\Inventario\InventarioService;
use App\Services\Ventas\CierreVentaService;
use App\Services\Ventas\OrdenService;

/*
| Reportes: operación (Sprint 5B, B-63: inventario y tiempos de preparación) y ventas con exportación (Sprint 6, CP-15).
*/

beforeEach(function () {
    $this->travelTo(now()->setTime(10, 0));
    $this->gerente = Usuario::factory()->gerente()->create(['nombre' => 'Gabriela Gerente']);
    $this->cafe = Ingrediente::factory()->create(['nombre' => 'Café en grano', 'unidad_medida' => 'g', 'stock_actual' => '1000.000', 'stock_minimo' => '980.000']);
    $this->americano = productoConReceta([[$this->cafe, '18.000']], '45.00');
});

/**
 * Crea una orden por el canal indicado, la deja «lista» después de los minutos dados y cierra la venta.
 */
function ventaCerrada(object $prueba, CanalOrigen $canal, int $minutosHastaLista, int $cantidad = 1): void
{
    $orden = app(OrdenService::class)->crear($prueba->gerente, $canal, [['id_producto' => $prueba->americano->id_producto, 'cantidad' => $cantidad]]);
    $prueba->travel($minutosHastaLista)->minutes();
    $orden->forceFill(['estado' => EstadoOrden::Lista])->save();
    app(CierreVentaService::class)->cerrar($orden, $prueba->gerente, 'efectivo');
}

it('reports preparation times by channel and inventory movements by ingredient', function () {
    ventaCerrada($this, CanalOrigen::Mostrador, 4);
    ventaCerrada($this, CanalOrigen::Mostrador, 6);
    ventaCerrada($this, CanalOrigen::DriveThru, 11, 2);
    app(InventarioService::class)->registrarManual($this->gerente, $this->cafe, TipoMovimiento::Entrada, '1', 'kg', null, 'Compra');

    $this->actingAs($this->gerente)->get(route('admin.reportes.operacion'))
        ->assertOk()
        ->assertSeeInOrder(['Órdenes listas', '3', 'Promedio', '7 min', 'Mediana', '6 min', 'Máximo', '11 min'])
        ->assertSeeInOrder(['Drive-Thru', '1', '11 min', 'Mostrador', '2', '5 min'])
        ->assertSeeInOrder(['Café en grano', '1000', '72', '0', '0', '+0', '0', '1928']);
});

it('shows empty states when the period has no activity', function () {
    $this->actingAs($this->gerente)->get(route('admin.reportes.operacion', ['desde' => '2026-01-01', 'hasta' => '2026-01-02']))
        ->assertOk()->assertSee('Sin movimientos');
    $this->actingAs($this->gerente)->get(route('admin.reportes.ventas', ['desde' => '2026-01-01', 'hasta' => '2026-01-02']))
        ->assertOk()->assertSee('Sin ventas cerradas');
});

it('summarizes closed sales by channel and product', function () {
    ventaCerrada($this, CanalOrigen::Mostrador, 3);
    ventaCerrada($this, CanalOrigen::Delivery, 5, 2);

    $this->actingAs($this->gerente)->get(route('admin.reportes.ventas'))
        ->assertOk()
        ->assertSeeInOrder(['Ventas cerradas', '$135.00', 'Órdenes', '2', 'Ticket promedio', '$67.50'])
        ->assertSee('Delivery')
        ->assertSeeInOrder([$this->americano->nombre, '3', '$135.00']);
});

it('exports the closed sales of the period as CSV', function () {
    ventaCerrada($this, CanalOrigen::Mostrador, 3);

    $respuesta = $this->actingAs($this->gerente)->get(route('admin.reportes.ventas.exportar', ['desde' => now()->toDateString(), 'hasta' => now()->toDateString()]));

    $respuesta->assertOk()->assertDownload('ventas-'.now()->format('Ymd').'-'.now()->format('Ymd').'.csv');
    $lineas = array_values(array_filter(explode("\n", str_replace("\xEF\xBB\xBF", '', $respuesta->streamedContent()))));
    expect($lineas[0])->toBe('Folio,Cerrada,Canal,Cajero,Total')
        ->and($lineas[1])->toContain(',Mostrador,"Gabriela Gerente",45.00');
});

it('keeps reports for the manager only and validates the period', function () {
    $empleado = Usuario::factory()->empleado()->create();

    $this->actingAs($empleado)->get(route('admin.reportes.ventas'))->assertForbidden();
    $this->actingAs($empleado)->get(route('admin.reportes.ventas.exportar'))->assertForbidden();
    $this->actingAs($empleado)->get(route('admin.reportes.operacion'))->assertForbidden();
    $this->actingAs($this->gerente)->get(route('admin.reportes.ventas', ['desde' => '2026-02-10', 'hasta' => '2026-02-01']))->assertSessionHasErrors('hasta');
});
