<?php

use App\Enums\AccionModificador;
use App\Enums\TamanoBebida;
use App\Enums\TipoGrupoModificador;
use App\Enums\TipoProducto;
use App\Exceptions\ReglaNegocioException;
use App\Models\Alergeno;
use App\Models\Categoria;
use App\Models\ComponenteCombo;
use App\Models\DetalleReceta;
use App\Models\GrupoModificador;
use App\Models\Ingrediente;
use App\Models\OpcionIngrediente;
use App\Models\OpcionModificador;
use App\Models\PlantillaCombo;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Receta;
use App\Services\Catalogo\CalculadoraRenglon;
use App\Services\Catalogo\ResultadoRenglon;

/*
| Catálogo mínimo construido para cada prueba: insumos, grupos de modificadores y los dos productos
| de los ejemplos de la especificación del responsable (§14.7 y §18).
*/

function insumo(string $nombre, string $unidad = 'g', array $alergenos = []): Ingrediente
{
    $ingrediente = Ingrediente::factory()->create(['nombre' => $nombre, 'unidad_medida' => $unidad, 'stock_actual' => '100000.000']);

    foreach ($alergenos as $nombreAlergeno) {
        $ingrediente->alergenos()->attach(Alergeno::firstOrCreate(['nombre' => $nombreAlergeno])->id_alergeno);
    }

    return $ingrediente;
}

function grupo(string $clave, string $nombre, TipoGrupoModificador $tipo, int $maxPorOpcion = 1): GrupoModificador
{
    return GrupoModificador::factory()->create(['clave' => $clave, 'nombre' => $nombre, 'tipo' => $tipo, 'max_por_opcion' => $maxPorOpcion]);
}

/**
 * @param  array<int, array{0: Ingrediente, 1: string}>  $consumos
 */
function opcion(GrupoModificador $grupo, string $nombre, string $precio = '0.00', array $consumos = [], array $atributos = []): OpcionModificador
{
    $opcion = OpcionModificador::factory()->create(['id_grupo' => $grupo->id_grupo, 'clave' => str($nombre)->slug(), 'nombre' => $nombre, 'precio' => $precio, ...$atributos]);

    foreach ($consumos as [$ingrediente, $cantidad]) {
        OpcionIngrediente::create(['id_opcion' => $opcion->id_opcion, 'id_ingrediente' => $ingrediente->id_ingrediente, 'cantidad' => $cantidad]);
    }

    return $opcion;
}

/**
 * @param  array<int, array{0: Ingrediente, 1: string, 2?: bool, 3?: ?GrupoModificador}>  $lineas  [insumo, cantidad, removible, grupo de sustitución]
 */
function receta(Presentacion $presentacion, array $lineas): Receta
{
    $receta = Receta::factory()->create(['id_producto' => $presentacion->id_producto, 'id_presentacion' => $presentacion->id_presentacion]);

    foreach ($lineas as $orden => $linea) {
        DetalleReceta::factory()->create([
            'id_receta' => $receta->id_receta,
            'id_ingrediente' => $linea[0]->id_ingrediente,
            'cantidad' => $linea[1],
            'removible' => $linea[2] ?? false,
            'id_grupo_sustitucion' => ($linea[3] ?? null)?->id_grupo,
            'orden' => $orden,
        ]);
    }

    return $receta;
}

function admite(Producto $producto, GrupoModificador $grupo, ?OpcionModificador $predeterminada = null, int $orden = 0): void
{
    $producto->gruposModificadores()->attach($grupo->id_grupo, ['id_opcion_predeterminada' => $predeterminada?->id_opcion, 'orden' => $orden]);
}

function consumoPorNombre(ResultadoRenglon $resultado): array
{
    $nombres = Ingrediente::whereIn('id_ingrediente', array_keys($resultado->consumos))->pluck('nombre', 'id_ingrediente');
    $consumos = [];

    foreach ($resultado->consumos as $id => $cantidad) {
        $consumos[$nombres[$id]] = $cantidad;
    }

    ksort($consumos);

    return $consumos;
}

describe('ejemplo del desayuno (§14.7)', function () {
    beforeEach(function () {
        $this->croissant = insumo('Croissant de mantequilla', 'unidad', ['Gluten', 'Lácteos']);
        $this->jamon = insumo('Jamón');
        $this->huevo = insumo('Huevo', 'unidad', ['Huevo']);
        $this->cheddar = insumo('Queso cheddar', 'g', ['Lácteos']);
        $this->mantequilla = insumo('Mantequilla', 'g', ['Lácteos']);
        $tocino = insumo('Tocino');
        $aguacate = insumo('Aguacate');

        $this->proteinas = grupo('proteinas', 'Proteínas adicionales', TipoGrupoModificador::Multiple);
        $this->tocino = opcion($this->proteinas, 'Tocino', '18.00', [[$tocino, '30.000']]);
        $vegetales = grupo('vegetales', 'Vegetales', TipoGrupoModificador::Multiple);
        $this->aguacate = opcion($vegetales, 'Aguacate', '15.00', [[$aguacate, '40.000']]);
        $tostado = grupo('tostado', 'Tostado del pan', TipoGrupoModificador::Unica);
        $regular = opcion($tostado, 'Pan tostado regular');
        $this->bienTostado = opcion($tostado, 'Pan bien tostado');

        $this->producto = Producto::factory()->create(['nombre' => 'Croissant de Jamón, Huevo y Queso', 'tipo' => TipoProducto::Preparado]);
        $this->individual = Presentacion::factory()->create(['id_producto' => $this->producto->id_producto, 'nombre' => 'Individual', 'precio' => '59.00']);
        $receta = receta($this->individual, [
            [$this->croissant, '1.000'],
            [$this->jamon, '40.000', true],
            [$this->huevo, '1.000', true],
            [$this->cheddar, '20.000', true],
            [$this->mantequilla, '5.000', true],
        ]);
        $this->lineas = $receta->detalles()->pluck('id_detalle_receta', 'id_ingrediente');

        admite($this->producto, $this->proteinas, orden: 1);
        admite($this->producto, $vegetales, orden: 2);
        admite($this->producto, $tostado, $regular, 3);
    });

    it('charges $92 and consumes exactly what was configured', function () {
        $resultado = app(CalculadoraRenglon::class)->calcular($this->individual, [
            'quitar' => [$this->lineas[$this->jamon->id_ingrediente]],
            'opciones' => [$this->tocino->id_opcion => 1, $this->aguacate->id_opcion => 1, $this->bienTostado->id_opcion => 1],
            'comentario' => '  Cortar a la mitad ',
        ]);

        expect($resultado->precioBase)->toBe('59.00')
            ->and($resultado->precioExtras)->toBe('33.00')
            ->and($resultado->precioUnitario())->toBe('92.00')
            ->and($resultado->comentario)->toBe('Cortar a la mitad');
        expect(consumoPorNombre($resultado))->toBe([
            'Aguacate' => '40.000',
            'Croissant de mantequilla' => '1.000',
            'Huevo' => '1.000',
            'Mantequilla' => '5.000',
            'Queso cheddar' => '20.000',
            'Tocino' => '30.000',
        ]);
        expect(array_map(fn (array $m) => [$m['accion'], $m['nombre'], $m['subtotal']], $resultado->modificadores))->toBe([
            [AccionModificador::Quitar, 'Jamón', '0.00'],
            [AccionModificador::Agregar, 'Tocino', '18.00'],
            [AccionModificador::Agregar, 'Aguacate', '15.00'],
            [AccionModificador::Seleccionar, 'Pan bien tostado', '0.00'],
        ]);
    });

    it('keeps the price when an ingredient is removed', function () {
        $resultado = app(CalculadoraRenglon::class)->calcular($this->individual, ['quitar' => [$this->lineas[$this->huevo->id_ingrediente]]]);

        expect($resultado->precioUnitario())->toBe('59.00');
        expect($resultado->consumos)->not->toHaveKey($this->huevo->id_ingrediente);
        expect($resultado->alergenos)->toBe(['Gluten', 'Lácteos']);
    });

    it('refuses to remove an ingredient that is part of the bread', function () {
        expect(fn () => app(CalculadoraRenglon::class)->calcular($this->individual, ['quitar' => [$this->lineas[$this->croissant->id_ingrediente]]]))
            ->toThrow(ReglaNegocioException::class, 'No se puede quitar Croissant de mantequilla de Croissant de Jamón, Huevo y Queso.');
    });

    it('rejects adding the same extra twice', function () {
        expect(fn () => app(CalculadoraRenglon::class)->calcular($this->individual, ['opciones' => [$this->tocino->id_opcion => 2]]))
            ->toThrow(ReglaNegocioException::class, '«Tocino» solo puede agregarse una vez.');
    });

    it('rejects an option of a group the product does not accept', function () {
        $leche = grupo('leche', 'Leche', TipoGrupoModificador::Unica);
        $avena = opcion($leche, 'Avena', '10.00');

        expect(fn () => app(CalculadoraRenglon::class)->calcular($this->individual, ['opciones' => [$avena->id_opcion => 1]]))
            ->toThrow(ReglaNegocioException::class, 'Croissant de Jamón, Huevo y Queso no admite «Avena».');
    });

    it('prices the combo with the difference of a substituted drink and its own customization', function () {
        $cafes = Categoria::factory()->create(['nombre' => 'Cafés']);
        $hashBrown = Producto::factory()->create(['nombre' => 'Papa Hash Brown']);
        $papa = Presentacion::factory()->create(['id_producto' => $hashBrown->id_producto, 'nombre' => 'Pieza', 'precio' => '25.00']);
        receta($papa, [[insumo('Papa hash brown', 'unidad'), '1.000']]);
        $cafeCasa = Producto::factory()->create(['nombre' => 'Café de la Casa', 'id_categoria' => $cafes->id_categoria]);
        $cafeChico = Presentacion::factory()->tamano(TamanoBebida::Chico, '29.00')->create(['id_producto' => $cafeCasa->id_producto]);
        receta($cafeChico, [[insumo('Café en grano'), '15.000']]);
        $mocha = Producto::factory()->create(['nombre' => 'Mocha', 'id_categoria' => $cafes->id_categoria]);
        $mochaChico = Presentacion::factory()->tamano(TamanoBebida::Chico, '57.00')->create(['id_producto' => $mocha->id_producto]);
        receta($mochaChico, [[insumo('Polvo de chocolate'), '20.000']]);

        $plantilla = PlantillaCombo::factory()->create(['nombre' => 'Combo de desayuno']);
        $acompanamiento = ComponenteCombo::create(['id_plantilla_combo' => $plantilla->id_plantilla_combo, 'nombre' => 'Acompañamiento', 'id_presentacion_predeterminada' => $papa->id_presentacion, 'orden' => 1]);
        $bebida = ComponenteCombo::create(['id_plantilla_combo' => $plantilla->id_plantilla_combo, 'nombre' => 'Bebida', 'id_presentacion_predeterminada' => $cafeChico->id_presentacion, 'id_categoria_sustitucion' => $cafes->id_categoria, 'orden' => 2]);
        $combo = Presentacion::factory()->create(['id_producto' => $this->producto->id_producto, 'nombre' => 'Combo', 'precio' => '84.00', 'es_combo' => true, 'id_plantilla_combo' => $plantilla->id_plantilla_combo, 'predeterminada' => false]);

        $resultado = app(CalculadoraRenglon::class)->calcular($combo, [
            'opciones' => [$this->tocino->id_opcion => 1],
            'componentes' => [$bebida->id_componente => ['id_presentacion' => $mochaChico->id_presentacion, 'comentario' => 'Sin azúcar']],
        ]);

        expect($resultado->precioUnitario())->toBe('130.00');
        expect($resultado->componentes[$acompanamiento->id_componente]->precioUnitario())->toBe('0.00');
        expect($resultado->componentes[$bebida->id_componente])
            ->precioBase->toBe('28.00')
            ->comentario->toBe('Sin azúcar');
        expect(consumoPorNombre($resultado->componentes[$bebida->id_componente]))->toBe(['Polvo de chocolate' => '20.000']);
        expect(consumoPorNombre($resultado))->toHaveKey('Croissant de mantequilla', '1.000')->toHaveKey('Tocino', '30.000');
    });

    it('refuses to replace a combo component with a product outside its category', function () {
        $cafes = Categoria::factory()->create(['nombre' => 'Cafés']);
        $cafe = Producto::factory()->create(['id_categoria' => $cafes->id_categoria]);
        $cafeChico = Presentacion::factory()->tamano(TamanoBebida::Chico, '29.00')->create(['id_producto' => $cafe->id_producto]);
        receta($cafeChico, [[insumo('Café molido'), '15.000']]);
        $plantilla = PlantillaCombo::factory()->create();
        $bebida = ComponenteCombo::create(['id_plantilla_combo' => $plantilla->id_plantilla_combo, 'nombre' => 'Bebida', 'id_presentacion_predeterminada' => $cafeChico->id_presentacion, 'id_categoria_sustitucion' => $cafes->id_categoria]);
        $combo = Presentacion::factory()->create(['id_producto' => $this->producto->id_producto, 'nombre' => 'Combo', 'precio' => '84.00', 'es_combo' => true, 'id_plantilla_combo' => $plantilla->id_plantilla_combo, 'predeterminada' => false]);

        expect(fn () => app(CalculadoraRenglon::class)->calcular($combo, ['componentes' => [$bebida->id_componente => ['id_presentacion' => $this->individual->id_presentacion]]]))
            ->toThrow(ReglaNegocioException::class, 'No se puede cambiar «Bebida» del combo por ese producto.');
    });
});

describe('ejemplo de la bebida (§18)', function () {
    beforeEach(function () {
        $this->cafe = insumo('Café para espresso');
        $this->entera = insumo('Leche entera', 'ml', ['Lácteos']);
        $this->avena = insumo('Leche de avena', 'ml', ['Gluten']);
        $this->vainilla = insumo('Jarabe de vainilla', 'ml');
        $caramelo = insumo('Jarabe de caramelo', 'ml');
        $this->hielo = insumo('Hielo');
        $crema = insumo('Crema para batir', 'ml', ['Lácteos']);

        $leche = grupo('leche', 'Leche', TipoGrupoModificador::Unica);
        $this->opcionEntera = opcion($leche, 'Entera', '0.00', [], ['id_ingrediente_sustituto' => $this->entera->id_ingrediente]);
        $this->opcionAvena = opcion($leche, 'Avena', '10.00', [], ['id_ingrediente_sustituto' => $this->avena->id_ingrediente]);
        $shots = grupo('shots-cafe', 'Shots de café', TipoGrupoModificador::Cantidad, 3);
        $this->espresso = opcion($shots, 'Shot de espresso', '12.00', [[$this->cafe, '9.000']]);
        $jarabes = grupo('jarabes', 'Jarabes', TipoGrupoModificador::Cantidad, 5);
        $this->jarabeVainilla = opcion($jarabes, 'Vainilla', '7.00', [[$this->vainilla, '10.000']]);
        $this->jarabeCaramelo = opcion($jarabes, 'Caramelo', '7.00', [[$caramelo, '10.000']]);
        $coldFoam = grupo('cold-foam', 'Cold Foam', TipoGrupoModificador::Unica);
        $this->foamVainilla = opcion($coldFoam, 'Cold Foam Vainilla', '15.00', [[$crema, '30.000'], [$this->entera, '20.000'], [$this->vainilla, '5.000']]);
        $hielo = grupo('hielo', 'Cantidad de hielo', TipoGrupoModificador::Unica);
        $this->sinHielo = opcion($hielo, 'Sin hielo', '0.00', [], ['factor' => '0']);
        $this->pocoHielo = opcion($hielo, 'Poco hielo', '0.00', [], ['factor' => '0.5']);
        $regular = opcion($hielo, 'Hielo regular', '0.00', [], ['factor' => '1']);

        $this->producto = Producto::factory()->create(['nombre' => 'Latte Helado Vainilla Cremosa', 'tipo' => TipoProducto::Preparado]);
        $this->mediano = Presentacion::factory()->tamano(TamanoBebida::Mediano, '67.00')->create(['id_producto' => $this->producto->id_producto]);
        receta($this->mediano, [
            [$this->cafe, '18.000'],
            [$this->entera, '250.000', false, $leche],
            [$this->vainilla, '20.000'],
            [$this->hielo, '150.000', false, $hielo],
        ]);

        admite($this->producto, $leche, $this->opcionEntera, 1);
        admite($this->producto, $shots, orden: 2);
        admite($this->producto, $jarabes, orden: 3);
        admite($this->producto, $coldFoam, orden: 4);
        admite($this->producto, $hielo, $regular, 5);
    });

    it('charges $125 and consumes the substituted milk, the extra shots and half the ice', function () {
        $resultado = app(CalculadoraRenglon::class)->calcular($this->mediano, [
            'opciones' => [
                $this->opcionAvena->id_opcion => 1,
                $this->espresso->id_opcion => 1,
                $this->jarabeVainilla->id_opcion => 2,
                $this->jarabeCaramelo->id_opcion => 1,
                $this->foamVainilla->id_opcion => 1,
                $this->pocoHielo->id_opcion => 1,
            ],
            'comentario' => 'Servir el caramelo aparte',
        ]);

        expect($resultado->precioUnitario())->toBe('125.00')
            ->and($resultado->precioExtras)->toBe('58.00');
        expect(consumoPorNombre($resultado))->toBe([
            'Café para espresso' => '27.000',
            'Crema para batir' => '30.000',
            'Hielo' => '75.000',
            'Jarabe de caramelo' => '10.000',
            'Jarabe de vainilla' => '45.000',
            'Leche de avena' => '250.000',
            'Leche entera' => '20.000',
        ]);
        expect($resultado->modificadores[0])->toMatchArray(['accion' => AccionModificador::Sustituir, 'nombre' => 'Avena', 'subtotal' => '10.00']);
        expect($resultado->modificadores[2])->toMatchArray(['nombre' => 'Vainilla', 'cantidad' => 2, 'subtotal' => '14.00']);
        expect($resultado->alergenos)->toBe(['Gluten', 'Lácteos']);
    });

    it('applies the default milk and ice when nothing is chosen, without listing them', function () {
        $resultado = app(CalculadoraRenglon::class)->calcular($this->mediano);

        expect($resultado->precioUnitario())->toBe('67.00');
        expect(consumoPorNombre($resultado))->toBe([
            'Café para espresso' => '18.000',
            'Hielo' => '150.000',
            'Jarabe de vainilla' => '20.000',
            'Leche entera' => '250.000',
        ]);
        expect($resultado->modificadores)->toBe([]);
    });

    it('drops the ice from the consumption when the drink goes without ice', function () {
        $resultado = app(CalculadoraRenglon::class)->calcular($this->mediano, ['opciones' => [$this->sinHielo->id_opcion => 1]]);

        expect($resultado->consumos)->not->toHaveKey($this->hielo->id_ingrediente);
    });

    it('limits each syrup to five extra shots', function () {
        expect(fn () => app(CalculadoraRenglon::class)->calcular($this->mediano, ['opciones' => [$this->jarabeVainilla->id_opcion => 6]]))
            ->toThrow(ReglaNegocioException::class, 'Elige como máximo 5 de «Vainilla».');
    });

    it('accepts only one option of a single-choice group', function () {
        expect(fn () => app(CalculadoraRenglon::class)->calcular($this->mediano, ['opciones' => [$this->opcionAvena->id_opcion => 1, $this->opcionEntera->id_opcion => 1]]))
            ->toThrow(ReglaNegocioException::class, 'Elige solo una opción de Leche.');
    });

    it('rejects an option excluded for the product', function () {
        $this->producto->opcionesExcluidas()->attach($this->sinHielo->id_opcion);

        expect(fn () => app(CalculadoraRenglon::class)->calcular($this->mediano, ['opciones' => [$this->sinHielo->id_opcion => 1]]))
            ->toThrow(ReglaNegocioException::class, 'Latte Helado Vainilla Cremosa no admite «Sin hielo».');
    });
});

describe('cajas y productos envasados', function () {
    it('fills a box with flavors whose pieces add up to its capacity', function () {
        $bocados = Producto::factory()->create(['nombre' => 'Bocados CaféSync', 'tipo' => TipoProducto::Caja]);
        $caja = Presentacion::factory()->create(['id_producto' => $bocados->id_producto, 'nombre' => 'Caja de 10', 'precio' => '69.00', 'piezas' => 10]);
        $sabores = grupo('sabores-bocado', 'Sabores', TipoGrupoModificador::Reparto, 10);
        $sabor = function (string $nombre) use ($sabores): OpcionModificador {
            $pieza = Producto::factory()->create(['nombre' => "Bocado {$nombre}"]);
            $presentacion = Presentacion::factory()->create(['id_producto' => $pieza->id_producto, 'nombre' => 'Pieza', 'precio' => '8.00']);
            receta($presentacion, [[insumo("Bocado de {$nombre}", 'unidad'), '1.000']]);

            return opcion($sabores, $nombre, '0.00', [], ['id_producto' => $pieza->id_producto]);
        };
        $glaseado = $sabor('glaseado');
        $chocolate = $sabor('chocolate');
        admite($bocados, $sabores);

        $resultado = app(CalculadoraRenglon::class)->calcular($caja, ['opciones' => [$glaseado->id_opcion => 6, $chocolate->id_opcion => 4]]);

        expect($resultado->precioUnitario())->toBe('69.00');
        expect(consumoPorNombre($resultado))->toBe(['Bocado de chocolate' => '4.000', 'Bocado de glaseado' => '6.000']);
        expect(fn () => app(CalculadoraRenglon::class)->calcular($caja, ['opciones' => [$glaseado->id_opcion => 6, $chocolate->id_opcion => 2]]))
            ->toThrow(ReglaNegocioException::class, 'Bocados CaféSync (Caja de 10) debe llevar exactamente 10 piezas; llevas 8.');
    });

    it('does not allow customizing a bottled product', function () {
        $agua = Producto::factory()->create(['nombre' => 'Agua Natural Embotellada', 'tipo' => TipoProducto::Envasado]);
        $botella = Presentacion::factory()->create(['id_producto' => $agua->id_producto, 'nombre' => 'Botella', 'precio' => '25.00']);
        receta($botella, [[insumo('Agua embotellada 600 ml', 'unidad'), '1.000']]);
        $hielo = grupo('hielo', 'Hielo', TipoGrupoModificador::Unica);
        $extra = opcion($hielo, 'Extra hielo');

        expect(app(CalculadoraRenglon::class)->calcular($botella)->precioUnitario())->toBe('25.00');
        expect(fn () => app(CalculadoraRenglon::class)->calcular($botella, ['opciones' => [$extra->id_opcion => 1]]))
            ->toThrow(ReglaNegocioException::class, 'Agua Natural Embotellada es un producto envasado y no admite personalización.');
    });

    it('requires a recipe for a prepared product', function () {
        $producto = Producto::factory()->create(['nombre' => 'Producto sin receta']);
        $presentacion = Presentacion::factory()->create(['id_producto' => $producto->id_producto, 'precio' => '10.00']);

        expect(fn () => app(CalculadoraRenglon::class)->calcular($presentacion))
            ->toThrow(ReglaNegocioException::class, 'Producto sin receta (Individual) no tiene receta configurada.');
    });
});
