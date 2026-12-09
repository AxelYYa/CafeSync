<?php

use App\Enums\TipoMovimiento;
use App\Models\Ingrediente;
use App\Models\MovimientoInventario;
use App\Models\Usuario;

/*
| Sprint 5B (B-38): insumos, movimientos manuales de inventario y alertas de reabasto.
*/

beforeEach(function () {
    $this->gerente = Usuario::factory()->gerente()->create();
    $this->leche = Ingrediente::factory()->create(['nombre' => 'Leche entera', 'unidad_medida' => 'ml', 'stock_actual' => '5000.000', 'stock_minimo' => '1000.000']);
});

it('lists ingredients and flags the ones below their minimum', function () {
    Ingrediente::factory()->create(['nombre' => 'Café en grano', 'stock_actual' => '200.000', 'stock_minimo' => '500.000']);

    $this->actingAs($this->gerente)->get(route('admin.ingredientes.index'))
        ->assertOk()
        ->assertSeeInOrder(['Café en grano', 'Reabastecer', 'Leche entera', 'Suficiente']);

    $this->actingAs($this->gerente)->get(route('admin.ingredientes.index', ['alerta' => 1]))
        ->assertOk()->assertSee('Café en grano')->assertDontSee('Leche entera');
});

it('creates an ingredient and records its initial stock as an entry movement', function () {
    $this->actingAs($this->gerente)->post(route('admin.ingredientes.store'), [
        'nombre' => ' Jarabe de vainilla ', 'unidad_medida' => 'ml', 'stock_minimo' => '250', 'existencia_inicial' => '750',
    ])->assertRedirect(route('admin.ingredientes.index'))->assertSessionHas('estado', 'Insumo Jarabe de vainilla creado.');

    $jarabe = Ingrediente::where('nombre', 'Jarabe de vainilla')->sole();
    expect((string) $jarabe->stock_actual)->toBe('750.000')
        ->and($jarabe->movimientos()->sole())
        ->tipo->toBe(TipoMovimiento::Entrada)
        ->motivo->toBe('Existencia inicial')
        ->id_usuario->toBe($this->gerente->id_usuario);
});

it('rejects a duplicated name or a non-base unit', function () {
    $this->actingAs($this->gerente)->post(route('admin.ingredientes.store'), ['nombre' => 'Leche entera', 'unidad_medida' => 'l', 'stock_minimo' => '1'])
        ->assertSessionHasErrors(['nombre', 'unidad_medida']);
});

it('edits the name, minimum and status without touching the stock', function () {
    $this->actingAs($this->gerente)->put(route('admin.ingredientes.update', $this->leche), ['nombre' => 'Leche entera 3.5 %', 'stock_minimo' => '2000', 'activo' => '0'])
        ->assertRedirect(route('admin.ingredientes.index'));

    expect($this->leche->fresh())
        ->nombre->toBe('Leche entera 3.5 %')
        ->activo->toBeFalse()
        ->and((string) $this->leche->fresh()->stock_actual)->toBe('5000.000');
});

it('registers entries, exits and adjustments converting the captured unit', function () {
    $this->actingAs($this->gerente)->post(route('admin.inventario.store'), ['id_ingrediente' => $this->leche->id_ingrediente, 'tipo' => 'entrada', 'cantidad' => '2', 'unidad' => 'l'])
        ->assertRedirect(route('admin.inventario.index'));
    $this->actingAs($this->gerente)->post(route('admin.inventario.store'), ['id_ingrediente' => $this->leche->id_ingrediente, 'tipo' => 'salida', 'cantidad' => '500', 'unidad' => 'ml']);
    $this->actingAs($this->gerente)->post(route('admin.inventario.store'), ['id_ingrediente' => $this->leche->id_ingrediente, 'tipo' => 'ajuste', 'cantidad' => '100', 'unidad' => 'ml', 'sentido' => 'resta', 'motivo' => 'Conteo físico']);

    expect((string) $this->leche->fresh()->stock_actual)->toBe('6400.000')
        ->and(MovimientoInventario::where('id_ingrediente', $this->leche->id_ingrediente)->count())->toBe(3);

    $this->actingAs($this->gerente)->get(route('admin.inventario.index', ['id_ingrediente' => $this->leche->id_ingrediente]))
        ->assertOk()->assertSeeInOrder(['Ajuste', 'Conteo físico', 'Salida', 'Entrada']);
});

it('rejects an adjustment without reason, an incompatible unit and a negative balance', function () {
    $this->actingAs($this->gerente)->post(route('admin.inventario.store'), ['id_ingrediente' => $this->leche->id_ingrediente, 'tipo' => 'ajuste', 'cantidad' => '1', 'unidad' => 'ml'])
        ->assertSessionHasErrors(['sentido', 'motivo'], null, 'movimiento');
    $this->actingAs($this->gerente)->post(route('admin.inventario.store'), ['id_ingrediente' => $this->leche->id_ingrediente, 'tipo' => 'entrada', 'cantidad' => '1', 'unidad' => 'kg'])
        ->assertSessionHasErrors(['inventario'], null, 'movimiento');
    $this->actingAs($this->gerente)->post(route('admin.inventario.store'), ['id_ingrediente' => $this->leche->id_ingrediente, 'tipo' => 'salida', 'cantidad' => '9000', 'unidad' => 'ml'])
        ->assertSessionHasErrors(['inventario'], null, 'movimiento');

    expect((string) $this->leche->fresh()->stock_actual)->toBe('5000.000');
});

it('shows the restock alert on the inventory screen', function () {
    Ingrediente::factory()->create(['nombre' => 'Canela molida', 'stock_actual' => '10.000', 'stock_minimo' => '50.000']);

    $this->actingAs($this->gerente)->get(route('admin.inventario.index'))
        ->assertOk()->assertSee('Reabastecer (1)')->assertSee('Canela molida: 10 / 50 g');
});

it('keeps inventory screens for the manager only', function () {
    $empleado = Usuario::factory()->empleado()->create();

    $this->actingAs($empleado)->get(route('admin.ingredientes.index'))->assertForbidden();
    $this->actingAs($empleado)->get(route('admin.inventario.index'))->assertForbidden();
    $this->actingAs($empleado)->post(route('admin.inventario.store'), ['id_ingrediente' => $this->leche->id_ingrediente, 'tipo' => 'entrada', 'cantidad' => '1', 'unidad' => 'ml'])->assertForbidden();

    expect((string) $this->leche->fresh()->stock_actual)->toBe('5000.000');
});
