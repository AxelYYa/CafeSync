<?php

use App\Enums\AccionModificador;
use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Models\Alergeno;
use App\Models\DetalleOrden;
use App\Models\DetalleOrdenModificador;
use App\Models\Ingrediente;
use App\Models\Orden;
use App\Models\Pago;
use Illuminate\Database\QueryException;

it('keeps the customizations and the comment of each line as they were sold', function () {
    $detalle = DetalleOrden::factory()->create(['comentario' => 'Cortar a la mitad', 'precio_extras' => '33.00']);
    $jamon = Ingrediente::factory()->create(['nombre' => 'Jamón']);

    DetalleOrdenModificador::create([
        'id_detalle_orden' => $detalle->id_detalle_orden, 'id_ingrediente' => $jamon->id_ingrediente,
        'accion' => AccionModificador::Quitar, 'nombre_snapshot' => 'Jamón',
    ]);
    DetalleOrdenModificador::create([
        'id_detalle_orden' => $detalle->id_detalle_orden, 'accion' => AccionModificador::Agregar,
        'grupo_snapshot' => 'Proteínas', 'nombre_snapshot' => 'Tocino', 'cantidad' => 1, 'precio_unitario' => '18.00', 'subtotal' => '18.00',
    ]);
    $jamon->update(['nombre' => 'Jamón de pierna']);

    $guardado = $detalle->fresh()->load('modificadores');

    expect($guardado->comentario)->toBe('Cortar a la mitad');
    expect($guardado->precio_extras)->toBe('33.00');
    expect($guardado->modificadores->map(fn ($modificador) => $modificador->accion->etiqueta().' '.$modificador->nombre_snapshot)->all())
        ->toBe(['Sin Jamón', 'Extra Tocino']);
});

it('groups combo components under their main line', function () {
    $principal = DetalleOrden::factory()->create();
    DetalleOrden::factory()->create(['id_orden' => $principal->id_orden, 'id_detalle_padre' => $principal->id_detalle_orden, 'nombre_producto_snapshot' => 'Papa Hash Brown']);
    DetalleOrden::factory()->create(['id_orden' => $principal->id_orden, 'id_detalle_padre' => $principal->id_detalle_orden, 'nombre_producto_snapshot' => 'Café de la Casa']);

    expect($principal->componentes()->pluck('nombre_producto_snapshot')->all())->toBe(['Papa Hash Brown', 'Café de la Casa']);
    expect($principal->componentes()->first()->padre->is($principal))->toBeTrue();
});

it('allows a single payment per order to prevent charging twice', function () {
    $orden = Orden::factory()->create();
    Pago::factory()->create(['id_orden' => $orden->id_orden, 'metodo' => MetodoPago::Tarjeta, 'referencia' => 'AUT-48213', 'ultimos_digitos' => '4242']);

    expect(fn () => Pago::factory()->create(['id_orden' => $orden->id_orden]))->toThrow(QueryException::class);
    expect($orden->pago)
        ->metodo->toBe(MetodoPago::Tarjeta)
        ->estado->toBe(EstadoPago::Aprobado)
        ->ultimos_digitos->toBe('4242');
});

it('knows whether an order has been paid', function () {
    $abierta = Orden::factory()->create(['pagada_en' => null]);
    $pagada = Orden::factory()->create(['pagada_en' => now()]);

    expect($abierta->estaPagada())->toBeFalse()->and($pagada->estaPagada())->toBeTrue();
});

it('records the known allergens of each supply', function () {
    $leche = Ingrediente::factory()->create(['nombre' => 'Leche entera']);
    $lacteos = Alergeno::create(['nombre' => 'Lácteos']);

    $leche->alergenos()->attach($lacteos->id_alergeno);

    expect($leche->alergenos->pluck('nombre')->all())->toBe(['Lácteos']);
    expect($lacteos->ingredientes->pluck('nombre')->all())->toBe(['Leche entera']);
});
