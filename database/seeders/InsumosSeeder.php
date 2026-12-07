<?php

namespace Database\Seeders;

use App\Models\Alergeno;
use App\Models\Ingrediente;

/**
 * Insumos del inventario con su unidad base, existencia inicial, mínimo y alérgenos conocidos. Cada tipo de leche,
 * jarabe, pan, proteína, queso y pieza de panadería es un insumo independiente. Al volver a ejecutarse no cambia
 * la existencia de un insumo que ya existe; solo actualiza su unidad, mínimo y alérgenos.
 */
class InsumosSeeder extends SemillaCatalogo
{
    private const ALERGENOS = ['Lácteos', 'Gluten', 'Huevo', 'Soya', 'Frutos secos', 'Mostaza'];

    public function run(): void
    {
        $alergenos = collect(self::ALERGENOS)->mapWithKeys(fn (string $nombre) => [$nombre => Alergeno::firstOrCreate(['nombre' => $nombre])->id_alergeno]);

        foreach ($this->insumos() as [$nombre, $unidad, $existencia, $minimo, $alergenosDelInsumo]) {
            $ingrediente = Ingrediente::firstOrNew(['nombre' => $nombre]);

            if (! $ingrediente->exists) {
                $ingrediente->stock_actual = $existencia;
            }

            $ingrediente->fill(['unidad_medida' => $unidad, 'stock_minimo' => $minimo, 'activo' => true])->save();
            $ingrediente->alergenos()->sync($alergenos->only($alergenosDelInsumo)->values()->all());
        }
    }

    /**
     * @return list<array{0: string, 1: string, 2: int|float, 3: int|float, 4: list<string>}>
     */
    private function insumos(): array
    {
        return [
            // Café, agua y hielo
            ['Café espresso en grano', 'g', 8000, 1000, []],
            ['Café descafeinado en grano', 'g', 3000, 400, []],
            ['Café de la casa en grano', 'g', 8000, 1000, []],
            ['Café tostado intenso en grano', 'g', 4000, 500, []],
            ['Café de origen mexicano en grano', 'g', 5000, 600, []],
            ['Concentrado cold brew', 'ml', 10000, 1500, []],
            ['Agua purificada', 'ml', 100000, 10000, []],
            ['Agua mineral', 'ml', 20000, 3000, []],
            ['Hielo', 'g', 50000, 8000, []],

            // Leches y cremas
            ['Leche entera', 'ml', 30000, 4000, ['Lácteos']],
            ['Leche deslactosada', 'ml', 15000, 2000, ['Lácteos']],
            ['Bebida de soya', 'ml', 8000, 1000, ['Soya']],
            ['Bebida de almendra', 'ml', 8000, 1000, ['Frutos secos']],
            ['Bebida de avena', 'ml', 8000, 1000, []],
            ['Bebida de coco', 'ml', 6000, 1000, []],
            ['Half & Half', 'ml', 5000, 800, ['Lácteos']],
            ['Crema para batir', 'ml', 5000, 800, ['Lácteos']],

            // Jarabes
            ['Jarabe de vainilla', 'ml', 3000, 400, []],
            ['Jarabe de vainilla sin azúcar', 'ml', 2000, 300, []],
            ['Jarabe de vainilla cremosa', 'ml', 3000, 400, []],
            ['Jarabe de caramelo', 'ml', 3000, 400, []],
            ['Jarabe de caramelo sin azúcar', 'ml', 2000, 300, []],
            ['Jarabe de chocolate', 'ml', 3000, 400, []],
            ['Jarabe de fresa', 'ml', 2000, 300, []],
            ['Jarabe de frambuesa', 'ml', 2000, 300, []],
            ['Jarabe de durazno', 'ml', 2000, 300, []],
            ['Jarabe de mango', 'ml', 2000, 300, []],
            ['Jarabe de maracuyá', 'ml', 2000, 300, []],
            ['Miel', 'ml', 3000, 400, []],
            ['Jarabe simple', 'ml', 3000, 400, []],

            // Bases y polvos
            ['Base cremosa', 'ml', 8000, 1000, ['Lácteos']],
            ['Base para granizado', 'g', 4000, 500, ['Lácteos']],
            ['Chocolate en polvo', 'g', 4000, 500, ['Lácteos', 'Soya']],
            ['Chocolate mexicano de mesa', 'g', 3000, 400, []],
            ['Concentrado de chai', 'ml', 6000, 800, []],
            ['Matcha en polvo', 'g', 1000, 150, []],
            ['Matcha sin endulzar', 'g', 800, 120, []],
            ['Piloncillo', 'g', 3000, 400, []],
            ['Canela en raja', 'g', 500, 80, []],
            ['Canela en polvo', 'g', 500, 80, []],
            ['Cacao en polvo', 'g', 500, 80, []],

            // Tés e infusiones
            ['Té verde en sobre', 'unidad', 200, 30, []],
            ['Té negro inglés en sobre', 'unidad', 200, 30, []],
            ['Manzanilla en sobre', 'unidad', 200, 30, []],
            ['Té chai en sobre', 'unidad', 200, 30, []],
            ['Jamaica en sobre', 'unidad', 200, 30, []],
            ['Concentrado de té negro', 'ml', 8000, 1000, []],

            // Concentrados y frutas
            ['Concentrado de frambuesa', 'ml', 4000, 500, []],
            ['Concentrado de durazno', 'ml', 4000, 500, []],
            ['Concentrado cítrico', 'ml', 4000, 500, []],
            ['Concentrado de jamaica', 'ml', 4000, 500, []],
            ['Concentrado cítrico azul', 'ml', 2000, 300, []],
            ['Jugo de limón', 'ml', 5000, 600, []],
            ['Pulpa de mango', 'ml', 4000, 500, []],
            ['Pulpa de maracuyá', 'ml', 3000, 400, []],
            ['Puré de fresa', 'ml', 4000, 500, []],
            ['Fresa natural', 'g', 3000, 400, []],

            // Toppings y salsas dulces
            ['Crema batida', 'g', 4000, 500, ['Lácteos']],
            ['Chispas de chocolate', 'g', 2000, 300, ['Lácteos', 'Soya']],
            ['Galleta de cacao triturada', 'g', 2000, 300, ['Gluten', 'Soya']],
            ['Trozos de brownie', 'g', 2000, 300, ['Gluten', 'Huevo', 'Lácteos']],
            ['Salsa de chocolate', 'ml', 3000, 400, ['Lácteos']],
            ['Salsa de caramelo', 'ml', 3000, 400, ['Lácteos']],

            // Endulzantes
            ['Azúcar blanca', 'g', 10000, 1000, []],
            ['Azúcar morena', 'g', 5000, 600, []],
            ['Stevia', 'g', 1000, 150, []],
            ['Sucralosa', 'g', 1000, 150, []],

            // Bebidas envasadas
            ['Bebida energética original', 'unidad', 48, 12, []],
            ['Bebida energética sin azúcar', 'unidad', 48, 12, []],
            ['Agua natural embotellada', 'unidad', 60, 12, []],

            // Panes (una unidad es el pan de un producto; el pan blanco e integral, dos rebanadas)
            ['Pan blanco (porción)', 'unidad', 40, 8, ['Gluten']],
            ['Pan integral (porción)', 'unidad', 40, 8, ['Gluten']],
            ['Pan brioche', 'unidad', 30, 6, ['Gluten', 'Huevo', 'Lácteos']],
            ['Pan ciabatta', 'unidad', 40, 8, ['Gluten']],
            ['Biscuit', 'unidad', 30, 6, ['Gluten', 'Lácteos']],
            ['Croissant de mantequilla', 'unidad', 30, 6, ['Gluten', 'Lácteos']],
            ['Bagel', 'unidad', 24, 6, ['Gluten']],

            // Proteínas
            ['Jamón', 'g', 3000, 400, []],
            ['Tocino', 'g', 3000, 400, []],
            ['Salchicha', 'g', 3000, 400, []],
            ['Huevo', 'unidad', 180, 30, ['Huevo']],
            ['Pechuga de pavo', 'g', 2500, 300, []],
            ['Pollo a la parrilla', 'g', 4000, 500, []],
            ['Pollo empanizado', 'g', 5000, 600, ['Gluten', 'Huevo']],
            ['Carne de res', 'g', 4000, 500, []],
            ['Pepperoni', 'g', 2000, 300, []],

            // Quesos
            ['Queso cheddar', 'g', 3000, 400, ['Lácteos']],
            ['Queso mozzarella', 'g', 3000, 400, ['Lácteos']],
            ['Queso manchego', 'g', 2000, 300, ['Lácteos']],
            ['Queso crema', 'g', 2000, 300, ['Lácteos']],

            // Vegetales y grasas
            ['Aguacate', 'g', 3000, 400, []],
            ['Lechuga', 'g', 2000, 300, []],
            ['Tomate', 'g', 3000, 400, []],
            ['Cebolla', 'g', 2000, 300, []],
            ['Cebolla caramelizada', 'g', 1500, 200, []],
            ['Espinaca', 'g', 1500, 200, []],
            ['Albahaca', 'g', 300, 50, []],
            ['Mantequilla', 'g', 3000, 400, ['Lácteos']],

            // Salsas y aderezos
            ['Mayonesa', 'g', 2000, 300, ['Huevo']],
            ['Mostaza', 'g', 2000, 300, ['Mostaza']],
            ['Salsa BBQ', 'g', 2000, 300, []],
            ['Salsa buffalo', 'g', 2000, 300, ['Lácteos']],
            ['Aderezo chipotle', 'g', 2000, 300, ['Huevo']],
            ['Salsa de tomate', 'g', 2000, 300, []],
            ['Pesto', 'g', 1500, 200, ['Lácteos', 'Frutos secos']],
            ['Aderezo de la casa', 'g', 2000, 300, ['Huevo', 'Lácteos']],
            ['Sal', 'g', 2000, 200, []],
            ['Pimienta', 'g', 500, 50, []],

            // Acompañamientos
            ['Papa hash brown', 'unidad', 60, 12, []],
            ['Papas gajo', 'g', 8000, 1000, []],

            // Piezas de panadería (horneadas, no se separan sus ingredientes)
            ['Dona glaseada tradicional', 'unidad', 24, 6, ['Gluten', 'Huevo', 'Lácteos']],
            ['Dona glaseada de miel', 'unidad', 24, 6, ['Gluten', 'Huevo', 'Lácteos']],
            ['Dona glaseada de maple', 'unidad', 24, 6, ['Gluten', 'Huevo', 'Lácteos']],
            ['Dona de vainilla con chispas', 'unidad', 24, 6, ['Gluten', 'Huevo', 'Lácteos', 'Soya']],
            ['Dona cubierta de chocolate', 'unidad', 24, 6, ['Gluten', 'Huevo', 'Lácteos', 'Soya']],
            ['Dona doble chocolate', 'unidad', 24, 6, ['Gluten', 'Huevo', 'Lácteos', 'Soya']],
            ['Dona estilo buñuelo', 'unidad', 24, 6, ['Gluten', 'Huevo', 'Lácteos']],
            ['Dona trenzada de canela', 'unidad', 24, 6, ['Gluten', 'Huevo', 'Lácteos']],
            ['Dona rellena de cajeta', 'unidad', 24, 6, ['Gluten', 'Huevo', 'Lácteos']],
            ['Bocado glaseado', 'unidad', 200, 40, ['Gluten', 'Huevo', 'Lácteos']],
            ['Bocado de chocolate', 'unidad', 200, 40, ['Gluten', 'Huevo', 'Lácteos', 'Soya']],
            ['Bocado de vainilla', 'unidad', 200, 40, ['Gluten', 'Huevo', 'Lácteos']],
            ['Bocado de canela', 'unidad', 200, 40, ['Gluten', 'Huevo', 'Lácteos']],
            ['Chocolatín', 'unidad', 24, 6, ['Gluten', 'Lácteos', 'Soya']],
            ['Muffin de chispas de chocolate', 'unidad', 24, 6, ['Gluten', 'Huevo', 'Lácteos', 'Soya']],
            ['Galleta de amaranto', 'unidad', 30, 6, ['Gluten']],
            ['Brownie de chocolate', 'unidad', 20, 5, ['Gluten', 'Huevo', 'Lácteos']],
            ['Mermelada de fresa', 'g', 1500, 200, []],
            ['Cajeta', 'g', 1500, 200, ['Lácteos']],

            // Empaque para llevar
            ['Vaso para llevar chico', 'unidad', 500, 100, []],
            ['Tapa para vaso', 'unidad', 500, 100, []],
            ['Agitador', 'unidad', 1000, 200, []],
            ['Contenedor térmico para 12 tazas', 'unidad', 20, 4, []],
            ['Bolsa para café', 'unidad', 30, 6, []],
        ];
    }
}
