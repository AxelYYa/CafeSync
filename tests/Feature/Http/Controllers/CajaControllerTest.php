<?php

use App\Models\SesionCaja;
use App\Models\Usuario;
use App\Services\Caja\CajaService;
use Database\Seeders\CatalogoSeeder;

/*
| Apertura y cierre de caja como registro de lo que entra y sale (no se conecta con el cajón).
*/

beforeEach(function () {
    $this->cajero = Usuario::factory()->create();
    $this->actingAs($this->cajero);
});

it('opens one cash register at a time', function () {
    $this->get(route('caja.index'))->assertOk()->assertSee('Abrir caja');

    $this->post(route('caja.abrir'), ['monto_inicial' => '500'])->assertRedirect(route('caja.index'))->assertSessionHas('estado', 'Caja abierta. Ya se puede cobrar.');
    $this->post(route('caja.abrir'), ['monto_inicial' => '100'])->assertSessionHasErrorsIn('apertura', ['caja' => 'Ya hay una caja abierta. Ciérrala antes de abrir otra.']);

    expect(SesionCaja::count())->toBe(1);
    $this->get(route('caja.index'))->assertSee('Caja abierta')->assertSee('$500.00');
});

it('registers cash in and out, and refuses to take out more than there should be', function () {
    $this->post(route('caja.abrir'), ['monto_inicial' => '300']);

    $this->post(route('caja.movimiento'), ['tipo' => 'entrada', 'monto' => '200', 'motivo' => 'Cambio en monedas'])->assertSessionHas('estado', 'Movimiento registrado.');
    $this->post(route('caja.movimiento'), ['tipo' => 'salida', 'monto' => '150', 'motivo' => 'Pago al proveedor de leche']);
    $this->post(route('caja.movimiento'), ['tipo' => 'salida', 'monto' => '1000', 'motivo' => 'Retiro'])
        ->assertSessionHasErrorsIn('movimiento', ['caja' => 'La salida es mayor que el efectivo que debería haber en la caja.']);
    $this->post(route('caja.movimiento'), ['tipo' => 'salida', 'monto' => '10', 'motivo' => ''])->assertSessionHasErrorsIn('movimiento', 'motivo');

    $resumen = app(CajaService::class)->resumen(SesionCaja::sole());
    expect($resumen)->entradas->toBe('200.00')->salidas->toBe('150.00')->esperado->toBe('350.00');
});

it('closes with the counted cash, the difference against cash sales, and a printable cut', function () {
    $this->seed(CatalogoSeeder::class);
    $this->post(route('caja.abrir'), ['monto_inicial' => '500']);
    $orden = abrirOrden();
    $this->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado())->assertOk();
    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '200'])->assertOk();
    $this->post(route('caja.movimiento'), ['tipo' => 'salida', 'monto' => '50', 'motivo' => 'Compra de hielo']);

    $sesion = SesionCaja::sole();
    $this->post(route('caja.cerrar'), ['efectivo_contado' => '570', 'nota_cierre' => 'Faltaron 5 pesos'])->assertRedirect(route('caja.corte', $sesion));

    expect($sesion->fresh())
        ->efectivo_esperado->toBe('575.00')
        ->efectivo_contado->toBe('570.00')
        ->diferencia->toBe('-5.00')
        ->total_tarjeta->toBe('0.00')
        ->cerrada_en->not->toBeNull();

    $this->get(route('caja.corte', $sesion))->assertOk()
        ->assertSee('Corte de caja')->assertSee('$575.00')->assertSee('$570.00')->assertSee('-$5.00')->assertSee('Compra de hielo')->assertSee('Imprimir o guardar PDF');
    $this->get(route('caja.index'))->assertSee('Abrir caja')->assertSee('Cortes anteriores');
});

it('asks to open the cash register before charging in the POS', function () {
    $this->seed(CatalogoSeeder::class);
    $orden = abrirOrden();

    $this->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado())->assertOk()->assertSee('Para cobrar hay que abrir la caja.');

    $this->post(route('caja.abrir'), ['monto_inicial' => '0']);
    expect($this->get(route('pos.index'))->assertOk()->content())->toContain('data-form-cobro')->toContain('Cobrar $125.00');
});
