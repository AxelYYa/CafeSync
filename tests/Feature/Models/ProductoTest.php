<?php

use App\Enums\CompatibilidadLeche;
use App\Enums\TamanoBebida;
use App\Enums\TemperaturaProducto;
use App\Enums\TipoGrupoModificador;
use App\Enums\TipoProducto;
use App\Models\Categoria;
use App\Models\GrupoModificador;
use App\Models\OpcionModificador;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Receta;
use Illuminate\Database\QueryException;

beforeEach(function () {
    $this->lattes = Categoria::factory()->create(['nombre' => 'Lattes']);
    $this->especialidades = Categoria::factory()->create(['nombre' => 'Especialidades CaféSync', 'destacada' => true]);
    $this->latte = Producto::factory()->create([
        'nombre' => 'Latte Ámbar CaféSync',
        'id_categoria' => $this->lattes->id_categoria,
        'tipo' => TipoProducto::Preparado,
        'compatibilidad_leche' => CompatibilidadLeche::Requerida,
        'temperatura' => TemperaturaProducto::Caliente,
    ]);
});

it('shows a specialty in its own category and in the specialties without duplicating it', function () {
    $this->latte->categorias()->attach($this->especialidades->id_categoria, ['orden' => 1]);

    expect($this->lattes->productos->pluck('nombre')->all())->toBe(['Latte Ámbar CaféSync']);
    expect($this->especialidades->productosRelacionados->pluck('nombre')->all())->toBe(['Latte Ámbar CaféSync']);
    expect(Producto::where('nombre', 'Latte Ámbar CaféSync')->count())->toBe(1);
});

it('keeps one product with a price per size instead of one product per size', function () {
    foreach (['65.00', '75.00', '85.00'] as $indice => $precio) {
        Presentacion::factory()->tamano(TamanoBebida::cases()[$indice], $precio)->create(['id_producto' => $this->latte->id_producto]);
    }

    $presentaciones = $this->latte->presentaciones()->get();

    expect($presentaciones->map(fn (Presentacion $presentacion) => [$presentacion->nombre, $presentacion->precio, $presentacion->capacidadMl()])->all())
        ->toBe([['Chico', '65.00', 340], ['Mediano', '75.00', 454], ['Grande', '85.00', 568]]);
    expect($this->latte->fresh())
        ->compatibilidad_leche->toBe(CompatibilidadLeche::Requerida)
        ->temperatura->toBe(TemperaturaProducto::Caliente);
});

it('rejects two presentations with the same name for one product', function () {
    Presentacion::factory()->create(['id_producto' => $this->latte->id_producto, 'nombre' => 'Mediano']);

    expect(fn () => Presentacion::factory()->create(['id_producto' => $this->latte->id_producto, 'nombre' => 'Mediano']))
        ->toThrow(QueryException::class);
});

it('versions recipes per presentation', function () {
    $chico = Presentacion::factory()->tamano(TamanoBebida::Chico, '65.00')->create(['id_producto' => $this->latte->id_producto]);
    $grande = Presentacion::factory()->tamano(TamanoBebida::Grande, '85.00')->create(['id_producto' => $this->latte->id_producto]);

    Receta::factory()->create(['id_producto' => $this->latte->id_producto, 'id_presentacion' => $chico->id_presentacion, 'version' => 1]);
    Receta::factory()->create(['id_producto' => $this->latte->id_producto, 'id_presentacion' => $grande->id_presentacion, 'version' => 1]);

    expect($grande->recetaActiva->presentacion->nombre)->toBe('Grande');
    expect(fn () => Receta::factory()->create(['id_producto' => $this->latte->id_producto, 'id_presentacion' => $chico->id_presentacion, 'version' => 1]))
        ->toThrow(QueryException::class);
});

it('lists only the customization groups declared for the product, in order and with its default option', function () {
    $leche = GrupoModificador::factory()->tipo(TipoGrupoModificador::Unica)->create(['clave' => 'leche', 'nombre' => 'Leche']);
    $entera = OpcionModificador::factory()->create(['id_grupo' => $leche->id_grupo, 'clave' => 'entera', 'nombre' => 'Entera']);
    $jarabes = GrupoModificador::factory()->tipo(TipoGrupoModificador::Cantidad, 5)->create(['clave' => 'jarabes', 'nombre' => 'Jarabes']);
    GrupoModificador::factory()->create(['clave' => 'quesos', 'nombre' => 'Quesos']);

    $this->latte->gruposModificadores()->attach($jarabes->id_grupo, ['orden' => 2]);
    $this->latte->gruposModificadores()->attach($leche->id_grupo, ['orden' => 1, 'obligatorio' => true, 'id_opcion_predeterminada' => $entera->id_opcion]);

    $grupos = $this->latte->gruposModificadores()->get();

    expect($grupos->pluck('clave')->all())->toBe(['leche', 'jarabes']);
    expect($grupos->first()->pivot->id_opcion_predeterminada)->toBe($entera->id_opcion);
    expect((bool) $grupos->first()->pivot->obligatorio)->toBeTrue();
});

it('records options of a compatible group that do not apply to the product', function () {
    $hielo = GrupoModificador::factory()->tipo(TipoGrupoModificador::Unica)->create(['clave' => 'hielo']);
    $sinHielo = OpcionModificador::factory()->create(['id_grupo' => $hielo->id_grupo, 'clave' => 'sin', 'nombre' => 'Sin hielo']);

    $this->latte->opcionesExcluidas()->attach($sinHielo->id_opcion);

    expect($this->latte->opcionesExcluidas->pluck('nombre')->all())->toBe(['Sin hielo']);
});
