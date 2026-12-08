<?php

use App\Enums\AccionModificador;
use App\Enums\CanalOrigen;
use App\Enums\EstadoOrden;
use App\Enums\EstadoPreparacion;
use App\Models\DetalleOrden;
use App\Models\Estacion;
use App\Models\GrupoModificador;
use App\Models\Ingrediente;
use App\Models\Orden;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\Ventas\KdsService;
use App\Services\Ventas\PreparacionService;
use Database\Seeders\CatalogoSeeder;

/*
| POS con orden abierta (Sprint 5A, B-54), con el catálogo real de CatalogoSeeder.
*/

beforeEach(function () {
    $this->seed(CatalogoSeeder::class);
    $this->cajero = Usuario::factory()->create();
    $this->actingAs($this->cajero);
});

/**
 * Campos del panel de personalización para la bebida del ejemplo de la especificación ($125).
 *
 * @return array<string, mixed>
 */
function latteHeladoPersonalizado(int $cantidad = 1): array
{
    return [
        'id_presentacion' => presentacionSemilla('Latte Helado Vainilla Cremosa', 'Mediano')->id_presentacion,
        'cantidad' => $cantidad,
        'unica' => [
            GrupoModificador::where('clave', 'leche')->value('id_grupo') => opcionSemilla('leche', 'avena')->id_opcion,
            GrupoModificador::where('clave', 'hielo')->value('id_grupo') => opcionSemilla('hielo', 'poco')->id_opcion,
            GrupoModificador::where('clave', 'cold-foam')->value('id_grupo') => opcionSemilla('cold-foam', 'vainilla')->id_opcion,
        ],
        'opciones' => [
            opcionSemilla('shots-cafe', 'espresso')->id_opcion => 1,
            opcionSemilla('jarabes', 'vainilla')->id_opcion => 2,
            opcionSemilla('jarabes', 'caramelo')->id_opcion => 1,
        ],
        'comentario' => 'Servir el caramelo aparte',
    ];
}

function abrirOrden(string $canal = 'drive_thru'): Orden
{
    test()->postJson(route('pos.orden.abrir'), ['canal_origen' => $canal])->assertOk();

    return Orden::latest('id_orden')->firstOrFail();
}

it('opens an order with the first product and sends each customized line to the KDS at once', function () {
    $orden = abrirOrden();

    $respuesta = $this->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado());

    $respuesta->assertOk()
        ->assertJsonPath('total', '125.00')
        ->assertSee('Avena')
        ->assertSee('Servir el caramelo aparte');

    $renglon = DetalleOrden::with('modificadores')->sole();
    expect($renglon)
        ->nombre_presentacion_snapshot->toBe('Mediano')
        ->precio_unitario->toBe('67.00')
        ->precio_extras->toBe('58.00')
        ->subtotal->toBe('125.00')
        ->comentario->toBe('Servir el caramelo aparte')
        ->and($renglon->configuracion['opciones'])->toHaveCount(6)
        ->and($renglon->modificadores->pluck('nombre_snapshot')->all())->toContain('Avena', 'Shot de espresso', 'Cold Foam vainilla', 'Poco hielo');

    $orden->refresh();
    expect($orden->estado)->toBe(EstadoOrden::EnPreparacion)
        ->and($orden->canal_origen)->toBe(CanalOrigen::DriveThru)
        ->and($orden->pagada_en)->toBeNull();

    $barraFria = Estacion::where('nombre', 'Barra fría')->firstOrFail();
    expect(app(KdsService::class)->ordenesDeEstacion($barraFria)->pluck('id_orden')->all())->toBe([$orden->id_orden]);
});

it('keeps equal products with different customization as separate lines and recalculates the total', function () {
    $orden = abrirOrden('mostrador');
    $croissant = presentacionSemilla('Croissant de Jamón, Huevo y Queso', 'Individual')->id_presentacion;

    $this->postJson(route('pos.orden.renglones.store', $orden), ['id_presentacion' => $croissant, 'cantidad' => 1])->assertOk();
    $this->postJson(route('pos.orden.renglones.store', $orden), [
        'id_presentacion' => $croissant, 'cantidad' => 2,
        'opciones' => [opcionSemilla('proteinas', 'tocino')->id_opcion => 1],
        'quitar_ingredientes' => [Ingrediente::where('nombre', 'Jamón')->value('id_ingrediente')],
    ])->assertOk()->assertJsonPath('total', '213.00');

    $renglones = DetalleOrden::with('modificadores')->orderBy('id_detalle_orden')->get();
    expect($renglones)->toHaveCount(2)
        ->and($renglones[1]->subtotal)->toBe('154.00')
        ->and($renglones[1]->modificadores->map(fn ($m) => [$m->accion, $m->nombre_snapshot])->all())
        ->toBe([[AccionModificador::Quitar, 'Jamón'], [AccionModificador::Agregar, 'Tocino']]);
});

it('edits or removes a line only before its preparation starts', function () {
    $orden = abrirOrden();
    $this->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado())->assertOk();
    $renglon = DetalleOrden::sole();

    $this->putJson(route('pos.orden.renglones.update', [$orden, $renglon]), [...latteHeladoPersonalizado(2), 'comentario' => null])
        ->assertOk()->assertJsonPath('total', '250.00');

    $editado = DetalleOrden::sole();
    app(PreparacionService::class)->avanzar($editado, EstadoPreparacion::EnPreparacion);

    $this->putJson(route('pos.orden.renglones.update', [$orden, $editado]), latteHeladoPersonalizado())
        ->assertStatus(422)
        ->assertJsonPath('message', '«Latte Helado Vainilla Cremosa» ya se está preparando; no se puede cambiar ni quitar. Agrega un renglón nuevo si el cliente quiere otra cosa.');
    $this->deleteJson(route('pos.orden.renglones.destroy', [$orden, $editado]))->assertStatus(422);

    $this->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado())->assertOk();
    $nuevo = DetalleOrden::latest('id_detalle_orden')->first();
    $this->deleteJson(route('pos.orden.renglones.destroy', [$orden, $nuevo]))->assertOk()->assertJsonPath('total', '250.00');

    expect(DetalleOrden::count())->toBe(1);
});

it('saves a combo with one line per component in its own station and charges the drink upgrade', function () {
    $orden = abrirOrden();
    $combo = presentacionSemilla('Croissant de Jamón, Huevo y Queso', 'Combo');
    $bebida = $combo->plantillaCombo->componentes()->where('nombre', 'Bebida')->firstOrFail();
    $latte = presentacionSemilla('Latte Clásico', 'Chico');

    $respuesta = $this->postJson(route('pos.orden.renglones.store', $orden), [
        'id_presentacion' => $combo->id_presentacion,
        'cantidad' => 1,
        'componentes' => [$bebida->id_componente => ['id_presentacion' => $latte->id_presentacion, 'id_producto' => $latte->id_producto, 'comentario' => 'Muy caliente']],
    ])->assertOk()->assertJsonPath('total', '107.00');

    expect($respuesta->json('html'))->toContain('↳ Latte Clásico · Chico', '(+$23.00)', '«Muy caliente»');

    $principal = DetalleOrden::whereNull('id_detalle_padre')->with('componentes.estacion')->sole();
    expect($principal->subtotal)->toBe('107.00')
        ->and($principal->componentes->map(fn ($c) => [$c->nombre_producto_snapshot, $c->estacion->nombre, $c->comentario])->all())->toBe([
            ['Papa Hash Brown', 'Cocina', null],
            ['Latte Clásico', 'Barra caliente', 'Muy caliente'],
        ]);
});

it('explains why a customization is not allowed and saves nothing', function () {
    $orden = abrirOrden();
    $frappe = presentacionSemilla('Frappé Vainilla', 'Mediano');

    $this->postJson(route('pos.orden.renglones.store', $orden), [
        'id_presentacion' => $frappe->id_presentacion,
        'cantidad' => 1,
        'unica' => [GrupoModificador::where('clave', 'hielo')->value('id_grupo') => opcionSemilla('hielo', 'sin')->id_opcion],
    ])->assertStatus(422)->assertJsonPath('message', 'Frappé Vainilla no admite «Sin hielo».');

    expect(DetalleOrden::count())->toBe(0);
});

it('previews the price on the server without saving anything', function () {
    $this->postJson(route('pos.calcular'), latteHeladoPersonalizado(2))
        ->assertOk()
        ->assertJsonPath('precio_unitario', '125.00')
        ->assertJsonPath('subtotal', '250.00');

    expect(Orden::count())->toBe(0)->and(DetalleOrden::count())->toBe(0);
});

it('shows only the customizations that belong to the product', function () {
    $croissant = Producto::where('nombre', 'Croissant de Jamón, Huevo y Queso')->firstOrFail();
    $limonada = Producto::where('nombre', 'Limonada Mineral')->firstOrFail();

    $this->get(route('pos.personalizar', $croissant))->assertOk()
        ->assertSee('toca para quitar o restaurar')
        ->assertSee('Jamón')
        ->assertSee('Proteínas adicionales')
        ->assertSee('Incluido en el combo')
        ->assertDontSee('Tipo de leche');

    $this->get(route('pos.personalizar', $limonada))->assertOk()
        ->assertSee('Cantidad de hielo')
        ->assertDontSee('Shots de espresso')
        ->assertDontSee('Cold Foam');
});

it('cancels an open order and refuses to change an order that is no longer open', function () {
    $orden = abrirOrden();
    $this->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado())->assertOk();

    $this->deleteJson(route('pos.orden.cancelar', $orden))->assertOk()->assertJsonPath('id_orden', null);
    expect($orden->fresh()->estado)->toBe(EstadoOrden::Cancelada);

    $this->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado())
        ->assertStatus(422)->assertJsonPath('message', "La orden {$orden->folio} ya no está abierta.");

    $pagada = abrirOrden();
    $pagada->forceFill(['pagada_en' => now()])->save();
    $this->postJson(route('pos.orden.renglones.store', $pagada), latteHeladoPersonalizado())->assertStatus(422);
});

it('does not resume an order captured with the previous POS flow', function () {
    $anterior = ordenLista([[productoConReceta([[Ingrediente::factory()->create(['stock_actual' => '100.000']), '1.000']]), 1]], $this->cajero);
    $anterior->forceFill(['estado' => EstadoOrden::EnPreparacion])->save();

    $this->postJson(route('pos.orden.abrir'), ['canal_origen' => 'mostrador'])->assertOk();

    expect(Orden::latest('id_orden')->first()->id_orden)->not->toBe($anterior->id_orden);
    $this->postJson(route('pos.orden.renglones.store', $anterior), latteHeladoPersonalizado())->assertStatus(422);
});

it('keeps the open order of the cashier when the POS is reloaded', function () {
    $orden = abrirOrden();
    $this->postJson(route('pos.orden.renglones.store', $orden), latteHeladoPersonalizado())->assertOk();

    $this->postJson(route('pos.orden.abrir'), ['canal_origen' => 'mostrador'])->assertOk()->assertJsonPath('id_orden', $orden->id_orden);
    $this->get(route('pos.index'))->assertOk()->assertSee($orden->folio)->assertSee('Latte Helado Vainilla Cremosa');
});
