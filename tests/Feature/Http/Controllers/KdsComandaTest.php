<?php

use App\Models\Estacion;
use App\Models\Ingrediente;
use App\Models\Usuario;
use App\Services\Caja\CajaService;
use App\Services\Ventas\KdsService;
use Database\Seeders\CatalogoSeeder;
use Laravel\Sanctum\Sanctum;

/*
| Comanda detallada en el KDS (Sprint 5A, B-56): presentación, personalización, comentario, componentes de combo
| y estado de cobro, desde que el cajero agrega el renglón.
*/

beforeEach(function () {
    $this->seed(CatalogoSeeder::class);
    $this->cajero = Usuario::factory()->create();
    $this->actingAs($this->cajero);
});

it('shows the customized line as soon as it is added and marks the order as paid after charging', function () {
    $barraFria = Estacion::where('nombre', 'Barra fría')->firstOrFail();
    $orden = abrirOrden();
    $this->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado())->assertOk();

    $abierta = $this->getJson(route('kds.datos', $barraFria))->assertOk()->json();
    expect($abierta['html'])
        ->toContain('Latte Helado Vainilla Cremosa', '· Mediano', 'Abierta · sin cobrar', 'Tipo de leche: <strong>Avena</strong>', '+ Vainilla', '×2', '(Jarabes)', 'Cold Foam vainilla', 'Poco hielo', '«Servir el caramelo aparte»')
        ->not->toContain('data-cobro="pagada"');

    app(CajaService::class)->abrir($this->cajero, '0');
    $this->postJson(route('pos.orden.cobrar', $orden), ['metodo' => 'efectivo', 'monto_recibido' => '125'])->assertOk();

    $pagada = $this->getJson(route('kds.datos', [$barraFria, 'version' => $abierta['version']]))->assertOk()->json();
    expect($pagada['cambio'])->toBeTrue()
        ->and($pagada['html'])->toContain('data-cobro="pagada"')->not->toContain('Abierta · sin cobrar');
});

it('sends each combo component to its station saying which combo it belongs to', function () {
    $orden = abrirOrden();
    $this->postJson(route('pos.orden.renglones.store', $orden), [
        'id_presentacion' => presentacionSemilla('Croissant de Jamón, Huevo y Queso', 'Combo')->id_presentacion,
        'cantidad' => 1,
        'quitar_ingredientes' => [Ingrediente::where('nombre', 'Jamón')->value('id_ingrediente')],
    ])->assertOk();

    $cocina = $this->getJson(route('kds.datos', Estacion::where('nombre', 'Cocina')->firstOrFail()))->json('html');
    $barraCaliente = $this->getJson(route('kds.datos', Estacion::where('nombre', 'Barra caliente')->firstOrFail()))->json('html');

    expect($cocina)->toContain('Croissant de Jamón, Huevo y Queso', '· Combo', 'SIN JAMÓN', 'Papa Hash Brown', 'Parte del combo: Croissant de Jamón, Huevo y Queso')
        ->and($barraCaliente)->toContain('Café de la Casa', '· Chico', 'Parte del combo: Croissant de Jamón, Huevo y Queso')
        ->not->toContain('SIN JAMÓN');
});

it('gives the screen API the same detail', function () {
    $barraFria = Estacion::where('nombre', 'Barra fría')->firstOrFail();
    $orden = abrirOrden();
    $this->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado())->assertOk();
    Sanctum::actingAs(Usuario::factory()->create(), ['kds:read']);

    $this->getJson(route('api.kds.ordenes', $barraFria))->assertOk()
        ->assertJsonPath('ordenes.0.cobro', 'abierta')
        ->assertJsonPath('ordenes.0.renglones.0.presentacion', 'Mediano')
        ->assertJsonPath('ordenes.0.renglones.0.comentario', 'Servir el caramelo aparte')
        ->assertJsonPath('ordenes.0.renglones.0.personalizacion.0.nombre', 'Shot de espresso');

    expect(app(KdsService::class)->ordenesDeEstacion($barraFria))->toHaveCount(1);
});
