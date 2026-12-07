<?php

use App\Enums\CompatibilidadLeche;
use App\Enums\TamanoBebida;
use App\Enums\TipoProducto;
use App\Exceptions\ReglaNegocioException;
use App\Models\Categoria;
use App\Models\Estacion;
use App\Models\GrupoModificador;
use App\Models\Ingrediente;
use App\Models\OpcionModificador;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Services\Catalogo\CalculadoraRenglon;
use App\Services\Catalogo\ResultadoRenglon;
use App\Services\Inventario\DisponibilidadService;
use Database\Seeders\CatalogoSeeder;

/*
| Catálogo de demostración (B-53) comprobado contra la especificación del responsable (2026-11-25).
| Sembrar el catálogo tarda unos segundos, por eso cada prueba agrupa varias comprobaciones relacionadas.
*/

beforeEach(function () {
    $this->seed(CatalogoSeeder::class);
});

function presentacionSemilla(string $producto, string $presentacion): Presentacion
{
    return Presentacion::query()
        ->whereHas('producto', fn ($productos) => $productos->where('nombre', $producto))
        ->where('nombre', $presentacion)
        ->firstOrFail();
}

function opcionSemilla(string $grupo, string $clave): OpcionModificador
{
    return OpcionModificador::query()
        ->whereHas('grupo', fn ($grupos) => $grupos->where('clave', $grupo))
        ->where('clave', $clave)
        ->firstOrFail();
}

/**
 * @return array<string, string>
 */
function consumoSemilla(ResultadoRenglon $resultado): array
{
    $nombres = Ingrediente::whereIn('id_ingrediente', array_keys($resultado->consumos))->pluck('nombre', 'id_ingrediente');
    $consumos = [];

    foreach ($resultado->consumos as $id => $cantidad) {
        $consumos[$nombres[$id]] = $cantidad;
    }

    ksort($consumos);

    return $consumos;
}

/**
 * @return list<string>
 */
function gruposDe(Producto $producto): array
{
    return $producto->gruposModificadores->pluck('clave')->all();
}

it('registers the whole catalog with sizes, a recipe per sellable presentation and the default size for the current POS', function () {
    expect(Producto::count())->toBe(109)
        ->and(Estacion::pluck('nombre')->all())->toContain('Mostrador y vitrina');

    $sinReceta = Presentacion::query()
        ->with('producto')
        ->where('es_combo', false)
        ->whereHas('producto', fn ($productos) => $productos->where('tipo', '!=', TipoProducto::Caja->value))
        ->whereDoesntHave('recetas', fn ($recetas) => $recetas->where('activa', true)->whereHas('detalles'))
        ->get();

    expect($sinReceta->map(fn (Presentacion $p) => "{$p->producto->nombre} ({$p->nombre})")->all())->toBe([]);

    $latte = Producto::where('nombre', 'Latte Clásico')->with('presentaciones.recetaActiva.detalles.ingrediente', 'recetaActiva')->firstOrFail();
    $tamanos = $latte->presentaciones->sortBy('orden')->values();
    $leche = $tamanos->map(fn (Presentacion $p) => (string) $p->recetaActiva->detalles->firstWhere('ingrediente.nombre', 'Leche entera')->cantidad);

    expect($tamanos->pluck('tamano')->all())->toBe(TamanoBebida::cases())
        ->and($tamanos->pluck('precio')->all())->toBe(['52.00', '60.00', '65.00'])
        ->and($leche->all())->toBe(['240.000', '330.000', '420.000'])
        ->and($latte->precio)->toBe('52.00')
        ->and($latte->recetaActiva->id_presentacion)->toBe($tamanos->first()->id_presentacion);

    $disponibilidad = app(DisponibilidadService::class)->porProducto()->keyBy(fn (array $fila) => $fila['producto']->nombre);

    expect($disponibilidad['Latte Clásico']['tiene_receta'])->toBeTrue()
        ->and($disponibilidad['Caja de Donas Glaseadas']['tiene_receta'])->toBeFalse();
});

it('can be run again without duplicating records or resetting stock', function () {
    Ingrediente::where('nombre', 'Leche entera')->update(['stock_actual' => '1234.000']);
    $antes = [Producto::count(), Presentacion::count(), OpcionModificador::count(), GrupoModificador::count(), Ingrediente::count()];

    $this->seed(CatalogoSeeder::class);

    expect([Producto::count(), Presentacion::count(), OpcionModificador::count(), GrupoModificador::count(), Ingrediente::count()])->toBe($antes)
        ->and((string) Ingrediente::where('nombre', 'Leche entera')->value('stock_actual'))->toBe('1234.000');
});

it('offers only the customizations that belong to each product', function () {
    $productos = Producto::with('gruposModificadores', 'opcionesExcluidas', 'categoria')->get();

    foreach ($productos as $producto) {
        $grupos = gruposDe($producto);
        [$debeTener, $noDebeTener] = match ($producto->compatibilidad_leche) {
            CompatibilidadLeche::Requerida => [['leche'], ['leche-opcional']],
            CompatibilidadLeche::Opcional => [['leche-opcional'], ['leche']],
            CompatibilidadLeche::NoAplica => [[], ['leche', 'leche-opcional']],
        };

        expect(array_diff($debeTener, $grupos))->toBe([], "{$producto->nombre} debería ofrecer ".implode(', ', $debeTener))
            ->and(array_intersect($noDebeTener, $grupos))->toBe([], "{$producto->nombre} no debería ofrecer ".implode(', ', $noDebeTener));
    }

    $porCategoria = fn (array $slugs) => $productos->filter(fn (Producto $p) => in_array($p->categoria->slug, $slugs, true));
    $sinHielo = opcionSemilla('hielo', 'sin')->id_opcion;

    expect($porCategoria(['refrescantes'])->flatMap(fn (Producto $p) => array_intersect(gruposDe($p), ['leche', 'leche-opcional', 'shots-cafe', 'cold-foam']))->all())->toBe([])
        ->and($productos->where('tipo', TipoProducto::Envasado)->flatMap(fn (Producto $p) => gruposDe($p))->all())->toBe([])
        ->and($porCategoria(['capuchinos', 'lattes', 'tes-infusiones'])->flatMap(fn (Producto $p) => array_intersect(gruposDe($p), ['hielo', 'cold-foam']))->all())->toBe([])
        ->and($porCategoria(['frappes', 'granizados']))->toHaveCount(12)
        ->and($porCategoria(['frappes', 'granizados'])->every(fn (Producto $p) => $p->opcionesExcluidas->contains('id_opcion', $sinHielo)))->toBeTrue();

    $leche = $productos->firstWhere('nombre', 'Capuchino Clásico')->gruposModificadores->firstWhere('clave', 'leche');
    $lecheOpcional = $productos->firstWhere('nombre', 'Café Americano')->gruposModificadores->firstWhere('clave', 'leche-opcional');

    expect((bool) $leche->pivot->obligatorio)->toBeTrue()
        ->and($leche->pivot->id_opcion_predeterminada)->toBe(opcionSemilla('leche', 'entera')->id_opcion)
        ->and($lecheOpcional->pivot->id_opcion_predeterminada)->toBe(opcionSemilla('leche-opcional', 'sin-leche')->id_opcion);

    expect(fn () => app(CalculadoraRenglon::class)->calcular(presentacionSemilla('Frappé Vainilla', 'Mediano'), ['opciones' => [$sinHielo => 1]]))
        ->toThrow(ReglaNegocioException::class, 'Frappé Vainilla no admite «Sin hielo».');
});

it('keeps one record per product across categories and gives each an existing illustration', function () {
    $quesoFundido = Producto::where('nombre', 'Sándwich de Queso Fundido')->with('categoria', 'categorias')->sole();
    $especialidades = Categoria::where('slug', 'especialidades')->firstOrFail()->productosRelacionados()->pluck('nombre')->sort()->values()->all();

    expect($quesoFundido->categoria->slug)->toBe('desayunos')
        ->and($quesoFundido->categorias->pluck('slug')->all())->toBe(['sandwiches'])
        ->and($especialidades)->toBe([
            'Aurora Tropical CaféSync',
            'Brownie de Chocolate CaféSync',
            'Cold Brew Nube CaféSync',
            'Frappé Brownie CaféSync',
            'Latte Helado Ámbar CaféSync',
            'Latte Ámbar CaféSync',
            'Panini Fusión CaféSync',
        ]);

    foreach (Producto::all() as $producto) {
        expect($producto->ilustracion)->not->toBeNull()
            ->and(file_exists(public_path($producto->ilustracion->ruta())))->toBeTrue("Falta la ilustración de {$producto->nombre}");
    }

    expect(Producto::where('nombre', 'Latte Clásico')->first()->urlImagen())->toEndWith('/images/ilustraciones/cafe-caliente.svg');
});

it('reproduces both customization examples of the specification: $92 and $125', function () {
    $croissant = presentacionSemilla('Croissant de Jamón, Huevo y Queso', 'Individual');
    $jamon = $croissant->recetaActiva->detalles()->whereHas('ingrediente', fn ($i) => $i->where('nombre', 'Jamón'))->value('id_detalle_receta');

    $desayuno = app(CalculadoraRenglon::class)->calcular($croissant, [
        'quitar' => [$jamon],
        'opciones' => [
            opcionSemilla('proteinas', 'tocino')->id_opcion => 1,
            opcionSemilla('vegetales', 'aguacate')->id_opcion => 1,
            opcionSemilla('tostado', 'bien-tostado')->id_opcion => 1,
        ],
        'comentario' => 'Cortar a la mitad',
    ]);

    expect($desayuno->precioUnitario())->toBe('92.00')
        ->and(consumoSemilla($desayuno))->toBe([
            'Aguacate' => '40.000',
            'Croissant de mantequilla' => '1.000',
            'Huevo' => '1.000',
            'Mantequilla' => '5.000',
            'Queso cheddar' => '20.000',
            'Tocino' => '30.000',
        ]);

    $bebida = app(CalculadoraRenglon::class)->calcular(presentacionSemilla('Latte Helado Vainilla Cremosa', 'Mediano'), [
        'opciones' => [
            opcionSemilla('leche', 'avena')->id_opcion => 1,
            opcionSemilla('shots-cafe', 'espresso')->id_opcion => 1,
            opcionSemilla('jarabes', 'vainilla')->id_opcion => 2,
            opcionSemilla('jarabes', 'caramelo')->id_opcion => 1,
            opcionSemilla('cold-foam', 'vainilla')->id_opcion => 1,
            opcionSemilla('hielo', 'poco')->id_opcion => 1,
        ],
        'comentario' => 'Servir el caramelo aparte',
    ]);

    expect($bebida->precioBase)->toBe('67.00')
        ->and($bebida->precioUnitario())->toBe('125.00')
        ->and(consumoSemilla($bebida))->toBe([
            'Bebida de avena' => '270.000',
            'Café espresso en grano' => '27.000',
            'Crema para batir' => '30.000',
            'Hielo' => '100.000',
            'Jarabe de caramelo' => '10.000',
            'Jarabe de vainilla' => '30.000',
            'Jarabe de vainilla cremosa' => '30.000',
            'Leche entera' => '20.000',
        ]);
});

it('prices combos with the upgrade difference and boxes with exactly their capacity', function () {
    $combo = presentacionSemilla('Croissant de Jamón, Huevo y Queso', 'Combo');
    $componentes = $combo->plantillaCombo->componentes()->with('presentacionPredeterminada.producto')->get();

    $mejorado = app(CalculadoraRenglon::class)->calcular($combo, [
        'componentes' => [$componentes->firstWhere('nombre', 'Bebida')->id_componente => ['id_presentacion' => presentacionSemilla('Latte Clásico', 'Chico')->id_presentacion]],
    ]);

    expect($combo->precio)->toBe('84.00')
        ->and($mejorado->precioUnitario())->toBe('107.00')
        ->and($componentes->map(fn ($componente) => $componente->presentacionPredeterminada->producto->nombre)->all())->toBe(['Papa Hash Brown', 'Café de la Casa']);

    $caja = presentacionSemilla('Caja de Donas Glaseadas', 'Caja de 6');
    $tradicional = opcionSemilla('caja-donas-glaseadas', 'dona-glaseada-tradicional')->id_opcion;
    $maple = opcionSemilla('caja-donas-glaseadas', 'dona-glaseada-de-maple')->id_opcion;
    $llena = app(CalculadoraRenglon::class)->calcular($caja, ['opciones' => [$tradicional => 4, $maple => 2]]);

    expect($llena->precioUnitario())->toBe('102.00')
        ->and(consumoSemilla($llena))->toBe(['Dona glaseada de maple' => '2.000', 'Dona glaseada tradicional' => '4.000']);

    expect(fn () => app(CalculadoraRenglon::class)->calcular($caja, ['opciones' => [$tradicional => 5]]))
        ->toThrow(ReglaNegocioException::class, 'debe llevar exactamente 6 piezas; llevas 5');
});
