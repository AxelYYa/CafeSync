<?php

use App\Models\Categoria;
use App\Models\Estacion;
use App\Models\GrupoModificador;
use App\Models\Ingrediente;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\Usuario;
use App\Services\Catalogo\CalculadoraRenglon;
use Database\Seeders\CatalogoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Administración del catálogo por el gerente (Sprint 5A, B-57).
*/

beforeEach(function () {
    $this->seed(CatalogoSeeder::class);
    $this->gerente = Usuario::factory()->gerente()->create();
    $this->actingAs($this->gerente);
});

/**
 * Imagen PNG real de 1×1 px (no requiere la extensión GD).
 */
function pngDePrueba(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
}

/**
 * @return array<string, mixed>
 */
function datosDeProducto(array $cambios = []): array
{
    return [
        'nombre' => 'Latte de Lavanda',
        'descripcion' => 'Latte con jarabe de lavanda.',
        'id_categoria' => Categoria::where('slug', 'lattes')->value('id_categoria'),
        'id_estacion' => Estacion::where('nombre', 'Barra caliente')->value('id_estacion'),
        'tipo' => 'preparado',
        'compatibilidad_leche' => 'requerida',
        'temperatura' => 'caliente',
        'ilustracion' => 'cafe-caliente',
        'activo' => '1',
        'presentaciones' => [
            ['nombre' => 'Chico', 'tamano' => 'chico', 'precio' => '60', 'activa' => '1'],
            ['nombre' => 'Grande', 'tamano' => 'grande', 'precio' => '75', 'activa' => '1'],
            ['nombre' => '', 'precio' => ''],
        ],
        'grupos' => [
            GrupoModificador::where('clave', 'leche')->value('id_grupo') => ['incluir' => '1', 'id_opcion_predeterminada' => opcionSemilla('leche', 'entera')->id_opcion],
            GrupoModificador::where('clave', 'jarabes')->value('id_grupo') => ['incluir' => '1'],
            GrupoModificador::where('clave', 'hielo')->value('id_grupo') => ['incluir' => '0'],
        ],
        ...$cambios,
    ];
}

it('lists and filters the catalog, only for the manager', function () {
    $this->get(route('admin.productos.index', ['buscar' => 'Latte Clásico']))->assertOk()->assertSee('Latte Clásico')->assertDontSee('Dona Glaseada de Miel');
    $this->get(route('admin.modificadores.index'))->assertOk()->assertSee('Tipo de leche')->assertSee('Cold Foam vainilla');

    $this->actingAs(Usuario::factory()->create())->get(route('admin.productos.index'))->assertForbidden();
});

it('creates a product with its sizes and customization groups, sellable once it has a recipe', function () {
    $this->post(route('admin.productos.store'), datosDeProducto())->assertRedirect()->assertSessionHasNoErrors();

    $producto = Producto::where('nombre', 'Latte de Lavanda')->with('presentaciones', 'gruposModificadores')->sole();
    expect($producto->slug)->toBe('latte-de-lavanda')
        ->and($producto->precio)->toBe('60.00')
        ->and($producto->presentaciones->pluck('precio', 'nombre')->all())->toBe(['Chico' => '60.00', 'Grande' => '75.00'])
        ->and($producto->gruposModificadores->pluck('clave')->sort()->values()->all())->toBe(['jarabes', 'leche']);

    $chico = $producto->presentaciones->firstWhere('nombre', 'Chico');
    $leche = Ingrediente::where('nombre', 'Leche entera')->value('id_ingrediente');
    $this->put(route('admin.recetas.update', [$producto, $chico]), [
        'instrucciones' => "Extraer espresso\nVaporizar leche",
        'lineas' => [
            ['id_ingrediente' => Ingrediente::where('nombre', 'Café espresso en grano')->value('id_ingrediente'), 'cantidad' => '18', 'unidad' => 'g'],
            ['id_ingrediente' => $leche, 'cantidad' => '0.25', 'unidad' => 'l', 'id_grupo_sustitucion' => GrupoModificador::where('clave', 'leche')->value('id_grupo')],
            ['id_ingrediente' => '', 'cantidad' => ''],
        ],
    ])->assertSessionHasNoErrors()->assertSessionHas('estado', 'Receta de Chico guardada (versión 1).');

    $resultado = app(CalculadoraRenglon::class)->calcular($chico->fresh(), ['opciones' => [opcionSemilla('leche', 'avena')->id_opcion => 1]]);
    expect($resultado->precioUnitario())->toBe('70.00')
        ->and($resultado->consumos[Ingrediente::where('nombre', 'Bebida de avena')->value('id_ingrediente')])->toBe('250.000');
});

it('saves a new recipe version and keeps the previous one for past sales', function () {
    $producto = Producto::where('nombre', 'Croissant de Jamón, Huevo y Queso')->sole();
    $individual = presentacionSemilla('Croissant de Jamón, Huevo y Queso', 'Individual');
    $anterior = $individual->recetaActiva;

    $this->get(route('admin.recetas.edit', [$producto, 'presentacion' => $individual->id_presentacion]))->assertOk()->assertSee('versión 1')->assertSee('Croissant de mantequilla (unidad)');

    $this->put(route('admin.recetas.update', [$producto, $individual]), ['lineas' => [
        ['id_ingrediente' => Ingrediente::where('nombre', 'Croissant de mantequilla')->value('id_ingrediente'), 'cantidad' => '1', 'unidad' => 'unidad'],
        ['id_ingrediente' => Ingrediente::where('nombre', 'Jamón')->value('id_ingrediente'), 'cantidad' => '50', 'unidad' => 'g', 'removible' => '1'],
    ]])->assertSessionHas('estado', 'Receta de Individual guardada (versión 2).');

    expect($anterior->fresh()->activa)->toBeFalse()
        ->and(Receta::where('id_presentacion', $individual->id_presentacion)->count())->toBe(2)
        ->and($individual->fresh()->recetaActiva->detalles->firstWhere('removible', true)->cantidad)->toBe('50.000');
});

it('changes prices, hides inactive products from the POS and validates the photo', function () {
    Storage::fake('public');
    $producto = Producto::where('nombre', 'Latte Clásico')->with('presentaciones', 'gruposModificadores')->sole();
    $datos = datosDeProducto([
        'nombre' => 'Latte Clásico',
        'presentaciones' => $producto->presentaciones->sortBy('orden')->map(fn ($p) => ['id_presentacion' => $p->id_presentacion, 'nombre' => $p->nombre, 'tamano' => $p->tamano?->value, 'precio' => $p->nombre === 'Chico' ? '55' : $p->precio, 'activa' => '1'])->values()->all(),
    ]);

    $this->put(route('admin.productos.update', $producto), [...$datos, 'foto' => UploadedFile::fake()->create('menu.pdf', 50, 'application/pdf')])->assertSessionHasErrors('foto');
    $this->put(route('admin.productos.update', $producto), [...$datos, 'foto' => UploadedFile::fake()->createWithContent('latte.png', pngDePrueba().str_repeat('0', 3 * 1024 * 1024))])->assertSessionHasErrors(['foto' => 'La foto debe pesar 2 MB como máximo.']);
    $this->put(route('admin.productos.update', $producto), [...$datos, 'foto' => UploadedFile::fake()->createWithContent('latte.png', pngDePrueba())])->assertSessionHasNoErrors();

    $producto->refresh();
    expect(Presentacion::where('id_producto', $producto->id_producto)->where('nombre', 'Chico')->value('precio'))->toBe('55.00')
        ->and($producto->imagen_ruta)->toStartWith('productos/latte-clasico-')
        ->and($producto->urlImagen())->toContain('/storage/productos/');
    Storage::disk('public')->assertExists($producto->imagen_ruta);

    $this->put(route('admin.productos.update', $producto), [...$datos, 'activo' => '0'])->assertSessionHasNoErrors();
    $this->actingAs(Usuario::factory()->create())->get(route('pos.index'))->assertOk()->assertDontSee('data-nombre="Latte Clásico"', false);
});

it('refuses a default option with a price and a product without presentations', function () {
    $this->post(route('admin.productos.store'), datosDeProducto(['grupos' => [
        GrupoModificador::where('clave', 'leche')->value('id_grupo') => ['incluir' => '1', 'id_opcion_predeterminada' => opcionSemilla('leche', 'avena')->id_opcion],
    ]]))->assertSessionHasErrors(['producto' => 'La opción predeterminada de Tipo de leche debe costar $0: se aplica sola en cada venta.']);

    $this->post(route('admin.productos.store'), datosDeProducto(['presentaciones' => [['nombre' => '', 'precio' => '']]]))
        ->assertSessionHasErrors(['producto' => 'El producto necesita al menos una presentación con precio.']);

    expect(Producto::where('nombre', 'Latte de Lavanda')->exists())->toBeFalse();
});

it('updates option prices used by the POS, keeping default options free', function () {
    $jarabes = GrupoModificador::where('clave', 'jarabes')->with('opciones')->sole();
    $opciones = $jarabes->opciones->mapWithKeys(fn ($o) => [$o->id_opcion => ['nombre' => $o->nombre, 'precio' => $o->clave === 'vainilla' ? '9' : $o->precio, 'activa' => '1']])->all();

    $this->put(route('admin.modificadores.update', $jarabes), ['opciones' => $opciones])->assertSessionHasNoErrors();

    $resultado = app(CalculadoraRenglon::class)->calcular(presentacionSemilla('Latte Clásico', 'Chico'), ['opciones' => [opcionSemilla('jarabes', 'vainilla')->id_opcion => 2]]);
    expect($resultado->precioUnitario())->toBe('70.00');

    $leche = GrupoModificador::where('clave', 'leche')->with('opciones')->sole();
    $this->put(route('admin.modificadores.update', $leche), ['opciones' => $leche->opciones->mapWithKeys(fn ($o) => [$o->id_opcion => ['nombre' => $o->nombre, 'precio' => $o->clave === 'entera' ? '5' : $o->precio, 'activa' => '1']])->all()])
        ->assertSessionHasErrors("opciones.{$leche->opciones->firstWhere('clave', 'entera')->id_opcion}.precio");
});
