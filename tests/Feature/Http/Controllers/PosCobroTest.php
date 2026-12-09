<?php

use App\Enums\EstadoOrden;
use App\Enums\EstadoPago;
use App\Enums\EstadoPreparacion;
use App\Enums\TipoMovimiento;
use App\Exceptions\ReglaNegocioException;
use App\Models\DetalleOrden;
use App\Models\Ingrediente;
use App\Models\MovimientoInventario;
use App\Models\Orden;
use App\Models\Pago;
use App\Models\Usuario;
use App\Services\Caja\CajaService;
use App\Services\Ventas\CierreVentaService;
use App\Services\Ventas\OrdenService;
use App\Services\Ventas\PreparacionService;
use Database\Seeders\CatalogoSeeder;

/*
| Cobro en el mismo panel del POS, descuento al cobrar, merma y ticket (Sprint 5A, B-55 y tickets).
*/

beforeEach(function () {
    $this->seed(CatalogoSeeder::class);
    $this->cajero = Usuario::factory()->create();
    $this->actingAs($this->cajero);
});

function ordenConLatte(int $cantidad = 1): Orden
{
    $orden = abrirOrden();
    test()->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado($cantidad))->assertOk();

    return $orden->fresh();
}

function stockDe(string $insumo): string
{
    return (string) Ingrediente::where('nombre', $insumo)->value('stock_actual');
}

it('charges in cash with change and discounts exactly what was customized, only once', function () {
    app(CajaService::class)->abrir($this->cajero, '500');
    $orden = ordenConLatte();
    $avena = stockDe('Bebida de avena');
    $leche = stockDe('Leche entera');

    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '200'])
        ->assertOk()->assertJsonPath('pagada', true)->assertSee('Cambio $75.00');
    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '200'])->assertOk();

    $pago = Pago::sole();
    expect($pago)->monto->toBe('125.00')->monto_recibido->toBe('200.00')->cambio->toBe('75.00')
        ->and($pago->id_sesion_caja)->not->toBeNull()
        ->and($orden->fresh()->pagada_en)->not->toBeNull()
        ->and(bcsub($avena, stockDe('Bebida de avena'), 3))->toBe('270.000')
        ->and(bcsub($leche, stockDe('Leche entera'), 3))->toBe('20.000')
        ->and(MovimientoInventario::where('tipo', TipoMovimiento::Consumo->value)->count())->toBe(8);
});

it('records a card payment with the terminal reference and validates the data', function () {
    app(CajaService::class)->abrir($this->cajero, '0');
    $orden = ordenConLatte();

    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'tarjeta'])->assertStatus(422)->assertJsonValidationErrors('referencia');
    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'tarjeta', 'referencia' => 'AUT-1', 'ultimos_digitos' => '12a4'])->assertStatus(422);
    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'tarjeta', 'referencia' => 'AUT-4821', 'ultimos_digitos' => '4321'])->assertOk();

    expect(Pago::sole())->referencia->toBe('AUT-4821')->ultimos_digitos->toBe('4321')->monto_recibido->toBeNull();
});

it('refuses to charge without an open cash register, with too little cash or without stock', function () {
    $orden = ordenConLatte();

    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '200'])
        ->assertStatus(422)->assertJsonPath('message', 'No hay una caja abierta. Abre la caja para cobrar o registrar efectivo.');

    app(CajaService::class)->abrir($this->cajero, '0');
    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '100'])
        ->assertStatus(422)->assertJsonPath('message', 'El efectivo recibido no alcanza para pagar $125.00.');

    Ingrediente::where('nombre', 'Bebida de avena')->update(['stock_actual' => '100.000']);
    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '200'])->assertStatus(422);

    expect(Pago::count())->toBe(0)->and(MovimientoInventario::count())->toBe(0)->and($orden->fresh()->pagada_en)->toBeNull();
});

it('discounts each combo component on its own line', function () {
    app(CajaService::class)->abrir($this->cajero, '0');
    $orden = abrirOrden();
    $this->postJson(route('pos.orden.renglones.store', $orden), ['id_presentacion' => presentacionSemilla('Croissant de Jamón, Huevo y Queso', 'Combo')->id_presentacion, 'cantidad' => 1])->assertOk();

    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '84'])->assertOk();

    $hashBrown = DetalleOrden::where('nombre_producto_snapshot', 'Papa Hash Brown')->sole();
    expect(MovimientoInventario::where('id_detalle_orden', $hashBrown->id_detalle_orden)->pluck('id_ingrediente')->all())
        ->toBe([Ingrediente::where('nombre', 'Papa hash brown')->value('id_ingrediente')]);
});

it('records as waste only what was already being prepared when an unpaid order is cancelled', function () {
    $orden = ordenConLatte();
    $this->postJson(route('pos.orden.renglones.store', $orden), ['id_presentacion' => presentacionSemilla('Café de la Casa', 'Chico')->id_presentacion, 'cantidad' => 1])->assertOk();
    $latte = DetalleOrden::where('nombre_producto_snapshot', 'Latte Helado Vainilla Cremosa')->sole();
    app(PreparacionService::class)->avanzar($latte, EstadoPreparacion::EnPreparacion);

    $this->deleteJson(route('pos.orden.cancelar', $orden))->assertOk();

    $mermas = MovimientoInventario::where('tipo', TipoMovimiento::Merma->value)->get();
    expect($orden->fresh()->estado)->toBe(EstadoOrden::Cancelada)
        ->and($mermas)->toHaveCount(8)
        ->and($mermas->pluck('id_detalle_orden')->unique()->all())->toBe([$latte->id_detalle_orden])
        ->and($mermas->first()->motivo)->toContain('cancelada sin pagar');
});

it('delivers only paid orders, closes them without discounting twice and lets the manager refund them', function () {
    app(CajaService::class)->abrir($this->cajero, '0');
    $orden = ordenConLatte();
    $renglon = DetalleOrden::sole();
    app(PreparacionService::class)->avanzar($renglon, EstadoPreparacion::EnPreparacion);
    app(PreparacionService::class)->avanzar($renglon->fresh(), EstadoPreparacion::Lista);

    expect(fn () => app(OrdenService::class)->entregar($orden))->toThrow(ReglaNegocioException::class, "Cobra la orden {$orden->folio} antes de entregarla.");

    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '125'])->assertOk();
    app(OrdenService::class)->entregar($orden);
    $consumos = MovimientoInventario::count();
    app(CierreVentaService::class)->cerrar($orden, $this->cajero);

    expect($orden->fresh()->estado)->toBe(EstadoOrden::Cerrada)->and(MovimientoInventario::count())->toBe($consumos);

    app(CierreVentaService::class)->revertir($orden, Usuario::factory()->gerente()->create(), 'Cliente inconforme');

    expect(Pago::sole()->estado)->toBe(EstadoPago::Reembolsado)
        ->and(MovimientoInventario::where('tipo', TipoMovimiento::Reversion->value)->count())->toBe($consumos)
        ->and(app(CajaService::class)->resumen(app(CajaService::class)->abierta())['ventas_efectivo'])->toBe('0.00');
});

it('lets the manager refund a paid order that is not ready yet from its detail (D-29)', function () {
    app(CajaService::class)->abrir($this->cajero, '0');
    $orden = ordenConLatte();
    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '125'])->assertOk();
    $consumos = MovimientoInventario::where('tipo', TipoMovimiento::Consumo->value)->count();

    $this->get(route('ordenes.show', $orden))->assertOk()->assertSee('Orden cobrada')->assertDontSee('Revertir venta');

    $gerente = Usuario::factory()->gerente()->create();
    $this->actingAs($gerente)->get(route('ordenes.show', $orden))->assertOk()->assertSee('Revertir venta');
    $this->actingAs($gerente)->post(route('ordenes.revertir', $orden), ['motivo' => 'El cliente se fue'])->assertSessionHas('estado');

    expect($orden->fresh()->estado)->toBe(EstadoOrden::Cancelada)
        ->and(Pago::sole()->estado)->toBe(EstadoPago::Reembolsado)
        ->and(MovimientoInventario::where('tipo', TipoMovimiento::Reversion->value)->count())->toBe($consumos)
        ->and(DetalleOrden::sole()->fresh()->orden->estado)->toBe(EstadoOrden::Cancelada);

    $this->actingAs($gerente)->get(route('ordenes.show', $orden))->assertOk()->assertDontSee('Revertir venta');
});

it('prints a ticket only for paid orders, with the customization, payment and change', function () {
    app(CajaService::class)->abrir($this->cajero, '0');
    $orden = ordenConLatte();

    $this->get(route('ordenes.ticket', $orden))->assertNotFound();

    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '150'])->assertOk();

    $this->get(route('ordenes.ticket', $orden))->assertOk()
        ->assertSee($orden->folio)
        ->assertSee('Latte Helado Vainilla Cremosa (Mediano)')
        ->assertSee('Avena')
        ->assertSee('«Servir el caramelo aparte»', false)
        ->assertSee('$125.00')
        ->assertSee('$25.00')
        ->assertSee('Imprimir o guardar PDF')
        ->assertSee('No es un comprobante fiscal');
});
