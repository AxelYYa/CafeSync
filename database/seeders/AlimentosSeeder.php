<?php

namespace Database\Seeders;

use App\Enums\IlustracionProducto;
use App\Enums\TemperaturaProducto;
use App\Models\ComponenteCombo;
use App\Models\PlantillaCombo;

/**
 * Acompañamientos, plantillas de combo, desayunos y sándwiches. Cada ingrediente que puede separarse es removible
 * y el pan y el queso se pueden sustituir por los compatibles. Se ejecuta después de BebidasSeeder porque los combos
 * incluyen una bebida.
 */
class AlimentosSeeder extends SemillaCatalogo
{
    private const DESAYUNO = ['pan', 'queso', 'proteinas', 'quesos-extra', 'vegetales', 'salsas', 'tostado', 'huevo', 'preparacion-alimento'];

    private const SANDWICH = ['pan', 'queso', 'proteinas', 'quesos-extra', 'vegetales', 'salsas', 'tostado', 'preparacion-alimento'];

    private const PANES_DESAYUNO = ['biscuit', 'croissant', 'bagel', 'integral', 'blanco'];

    private const PANES_SANDWICH = ['ciabatta', 'brioche', 'integral', 'blanco'];

    public function run(): void
    {
        foreach ($this->acompanamientos() as $producto) {
            $this->registrarProducto($producto);
        }

        $this->registrarCombos();

        foreach ([...$this->desayunos(), ...$this->sandwiches()] as $producto) {
            $this->registrarProducto($producto);
        }
    }

    private function registrarCombos(): void
    {
        $combos = [
            'Combo de desayuno' => [
                'descripcion' => 'Desayuno con una papa hash brown y un Café de la Casa chico.',
                'componentes' => [
                    ['Acompañamiento', 'Papa Hash Brown', 'Pieza', 'acompanamientos'],
                    ['Bebida', 'Café de la Casa', 'Chico', 'bebidas'],
                ],
            ],
            'Combo de alimentos' => [
                'descripcion' => 'Alimento con una porción de papas gajo y un té helado chico.',
                'componentes' => [
                    ['Acompañamiento', 'Papas Gajo', 'Porción', 'acompanamientos'],
                    ['Bebida', 'Té Helado Frambuesa', 'Chico', 'bebidas'],
                ],
            ],
        ];

        foreach ($combos as $nombre => $datos) {
            $plantilla = PlantillaCombo::updateOrCreate(['nombre' => $nombre], ['descripcion' => $datos['descripcion']]);

            foreach ($datos['componentes'] as $orden => [$componente, $producto, $presentacion, $categoria]) {
                ComponenteCombo::updateOrCreate(
                    ['id_plantilla_combo' => $plantilla->id_plantilla_combo, 'nombre' => $componente],
                    [
                        'id_presentacion_predeterminada' => $this->presentacion($producto, $presentacion)->id_presentacion,
                        'id_categoria_sustitucion' => $this->categoria($categoria)->id_categoria,
                        'orden' => $orden + 1,
                    ]
                );
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function acompanamientos(): array
    {
        return [
            [
                'nombre' => 'Papa Hash Brown', 'categoria' => 'acompanamientos', 'estacion' => 'Cocina', 'descripcion' => 'Papa rallada dorada y crujiente.',
                'temperatura' => TemperaturaProducto::Caliente, 'ilustracion' => IlustracionProducto::Acompanamiento,
                'preparacion' => 'freidora', 'precios' => ['Pieza' => 25], 'grupos' => ['salsas', 'preparacion-alimento'],
                'receta' => [$this->linea('Papa hash brown', 1)],
            ],
            [
                'nombre' => 'Papas Gajo', 'categoria' => 'acompanamientos', 'estacion' => 'Cocina', 'descripcion' => 'Porción de papas en gajo sazonadas.',
                'temperatura' => TemperaturaProducto::Caliente, 'ilustracion' => IlustracionProducto::Acompanamiento,
                'preparacion' => 'freidora', 'precios' => ['Porción' => 35], 'grupos' => ['salsas', 'preparacion-alimento'],
                'receta' => [$this->linea('Papas gajo', 150), $this->linea('Sal', 1, removible: true)],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function desayunos(): array
    {
        $desayuno = fn (string $nombre, array $precios, string $descripcion, string $pan, array $ingredientes, array $grupos = self::DESAYUNO, array $panes = self::PANES_DESAYUNO, string $ilustracion = 'desayuno', array $tambienEn = []) => [
            'nombre' => $nombre, 'categoria' => 'desayunos', 'estacion' => 'Cocina', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Caliente, 'ilustracion' => IlustracionProducto::from($ilustracion),
            'preparacion' => $ilustracion === 'sandwich' ? 'sandwich' : 'desayuno', 'precios' => $precios, 'combo' => 'Combo de desayuno',
            'grupos' => $grupos, 'panes' => $panes, 'tambien_en' => $tambienEn,
            'receta' => [$this->linea($pan, 1, 'pan'), ...$ingredientes],
        ];

        $conHuevoYQueso = fn (string $proteina, int|float $cantidad) => [
            $this->linea($proteina, $cantidad, removible: true),
            $this->linea('Huevo', 1, removible: true),
            $this->linea('Queso cheddar', 20, 'queso', true),
            $this->linea('Mantequilla', 5, removible: true),
        ];

        return [
            $desayuno('Biscuit de Tocino, Huevo y Queso', ['Individual' => 54, 'Combo' => 79], 'Biscuit horneado con tocino, huevo y queso cheddar.', 'Biscuit', $conHuevoYQueso('Tocino', 30)),
            $desayuno('Biscuit de Salchicha, Huevo y Queso', ['Individual' => 54, 'Combo' => 79], 'Biscuit horneado con salchicha, huevo y queso cheddar.', 'Biscuit', $conHuevoYQueso('Salchicha', 50)),
            $desayuno('Biscuit de Jamón, Huevo y Queso', ['Individual' => 54, 'Combo' => 79], 'Biscuit horneado con jamón, huevo y queso cheddar.', 'Biscuit', $conHuevoYQueso('Jamón', 40)),
            $desayuno('Croissant de Jamón, Huevo y Queso', ['Individual' => 59, 'Combo' => 84], 'Croissant de mantequilla con jamón, huevo y queso cheddar.', 'Croissant de mantequilla', $conHuevoYQueso('Jamón', 40)),
            $desayuno('Croissant de Salchicha, Huevo y Queso', ['Individual' => 59, 'Combo' => 84], 'Croissant de mantequilla con salchicha, huevo y queso cheddar.', 'Croissant de mantequilla', $conHuevoYQueso('Salchicha', 50)),
            $desayuno('Croissant de Tocino, Huevo y Queso', ['Individual' => 59, 'Combo' => 84], 'Croissant de mantequilla con tocino, huevo y queso cheddar.', 'Croissant de mantequilla', $conHuevoYQueso('Tocino', 30)),
            $desayuno('Sándwich de Queso Fundido', ['Individual' => 72, 'Combo' => 99], 'Pan blanco tostado con cheddar y mozzarella fundidos.', 'Pan blanco (porción)', [
                $this->linea('Queso cheddar', 30, removible: true),
                $this->linea('Queso mozzarella', 30, removible: true),
                $this->linea('Mantequilla', 10, removible: true),
            ], ['pan', 'proteinas', 'quesos-extra', 'vegetales', 'salsas', 'tostado', 'preparacion-alimento'], ['blanco', 'integral', 'brioche'], 'sandwich', ['sandwiches']),
            $desayuno('Croissant de Pavo y Aguacate', ['Individual' => 69, 'Combo' => 94], 'Croissant con pechuga de pavo, aguacate, queso manchego y espinaca.', 'Croissant de mantequilla', [
                $this->linea('Pechuga de pavo', 50, removible: true),
                $this->linea('Aguacate', 40, removible: true),
                $this->linea('Queso manchego', 20, 'queso', true),
                $this->linea('Espinaca', 15, removible: true),
            ], ['pan', 'queso', 'proteinas', 'quesos-extra', 'vegetales', 'salsas', 'tostado', 'preparacion-alimento']),
            $desayuno('Bagel de Tocino y Huevo', ['Individual' => 69, 'Combo' => 94], 'Bagel tostado con tocino, huevo y queso cheddar.', 'Bagel', [
                $this->linea('Tocino', 30, removible: true),
                $this->linea('Huevo', 1, removible: true),
                $this->linea('Queso cheddar', 20, 'queso', true),
            ]),
            $desayuno('Tostada de Aguacate y Huevo', ['Individual' => 79, 'Combo' => 104], 'Pan integral con aguacate, huevo, limón, sal y pimienta.', 'Pan integral (porción)', [
                $this->linea('Aguacate', 60, removible: true),
                $this->linea('Huevo', 1, removible: true),
                $this->linea('Jugo de limón', 5, removible: true),
                $this->linea('Sal', 1, removible: true),
                $this->linea('Pimienta', 0.5, removible: true),
            ], ['pan', 'proteinas', 'quesos-extra', 'vegetales', 'salsas', 'tostado', 'huevo', 'preparacion-alimento'], ['integral', 'blanco']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sandwiches(): array
    {
        $sandwich = fn (string $nombre, array $precios, string $descripcion, array $ingredientes, string $pan = 'Pan ciabatta', array $tambienEn = []) => [
            'nombre' => $nombre, 'categoria' => 'sandwiches', 'estacion' => 'Cocina', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Caliente, 'ilustracion' => IlustracionProducto::Sandwich,
            'preparacion' => 'sandwich', 'precios' => $precios, 'combo' => 'Combo de alimentos',
            'grupos' => collect($ingredientes)->contains('grupo', 'queso') ? self::SANDWICH : array_values(array_diff(self::SANDWICH, ['queso'])),
            'panes' => self::PANES_SANDWICH, 'tambien_en' => $tambienEn,
            'receta' => [$this->linea($pan, 1, 'pan'), ...$ingredientes],
        ];

        return [
            $sandwich('Sándwich de Res y Queso', ['Individual' => 109, 'Combo' => 139], 'Ciabatta con carne de res, cheddar, lechuga y aderezo de la casa.', [
                $this->linea('Carne de res', 100, removible: true),
                $this->linea('Queso cheddar', 25, 'queso', true),
                $this->linea('Lechuga', 15, removible: true),
                $this->linea('Aderezo de la casa', 15, removible: true),
            ]),
            $sandwich('Panini de Pollo Mediterráneo', ['Individual' => 109, 'Combo' => 139], 'Ciabatta prensada con pollo, mozzarella, tomate, espinaca y pesto.', [
                $this->linea('Pollo a la parrilla', 100, removible: true),
                $this->linea('Queso mozzarella', 30, 'queso', true),
                $this->linea('Tomate', 30, removible: true),
                $this->linea('Espinaca', 15, removible: true),
                $this->linea('Pesto', 15, removible: true),
            ]),
            $sandwich('Sándwich de Res BBQ y Aguacate', ['Individual' => 119, 'Combo' => 144], 'Ciabatta con res, aguacate, cebolla y salsa BBQ.', [
                $this->linea('Carne de res', 100, removible: true),
                $this->linea('Aguacate', 40, removible: true),
                $this->linea('Cebolla', 15, removible: true),
                $this->linea('Salsa BBQ', 20, removible: true),
            ]),
            $sandwich('Panini Estilo Pizza', ['Individual' => 79, 'Combo' => 107], 'Ciabatta prensada con pepperoni, mozzarella y salsa de tomate.', [
                $this->linea('Pepperoni', 40, removible: true),
                $this->linea('Queso mozzarella', 40, 'queso', true),
                $this->linea('Salsa de tomate', 25, removible: true),
            ]),
            $sandwich('Sándwich de Pollo Crujiente', ['Individual' => 109, 'Combo' => 139], 'Pan brioche con pollo empanizado, lechuga, tomate y mayonesa.', [
                $this->linea('Pollo empanizado', 120, removible: true),
                $this->linea('Lechuga', 15, removible: true),
                $this->linea('Tomate', 30, removible: true),
                $this->linea('Mayonesa', 15, removible: true),
            ], 'Pan brioche'),
            [
                'nombre' => 'Tiras de Pollo Crujiente', 'categoria' => 'sandwiches', 'estacion' => 'Cocina', 'descripcion' => 'Tiras de pollo empanizado con la salsa que elijas: chipotle, buffalo o BBQ.',
                'temperatura' => TemperaturaProducto::Caliente, 'ilustracion' => IlustracionProducto::Acompanamiento,
                'preparacion' => 'tiras', 'precios' => ['Individual' => 109, 'Combo' => 139], 'combo' => 'Combo de alimentos',
                'grupos' => ['salsa-incluida', 'salsas', 'tiras-adicionales', 'preparacion-alimento'],
                'receta' => [
                    $this->linea('Pollo empanizado', 180),
                    $this->linea('Aderezo chipotle', 30, 'salsa-incluida', true),
                ],
            ],
            $sandwich('Panini Caprese', ['Individual' => 89, 'Combo' => 119], 'Ciabatta prensada con mozzarella, tomate, albahaca y pesto.', [
                $this->linea('Queso mozzarella', 50, 'queso', true),
                $this->linea('Tomate', 40, removible: true),
                $this->linea('Albahaca', 5, removible: true),
                $this->linea('Pesto', 15, removible: true),
            ]),
            $sandwich('Panini Fusión CaféSync', ['Individual' => 119, 'Combo' => 149], 'Panini de pollo, mozzarella, aguacate, cebolla caramelizada y chipotle.', [
                $this->linea('Pollo a la parrilla', 100, removible: true),
                $this->linea('Queso mozzarella', 30, 'queso', true),
                $this->linea('Aguacate', 40, removible: true),
                $this->linea('Cebolla caramelizada', 25, removible: true),
                $this->linea('Aderezo chipotle', 15, removible: true),
            ], tambienEn: ['especialidades']),
        ];
    }
}
