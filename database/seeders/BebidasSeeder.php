<?php

namespace Database\Seeders;

use App\Enums\CompatibilidadLeche;
use App\Enums\IlustracionProducto;
use App\Enums\TemperaturaProducto;
use App\Enums\TipoProducto;

/**
 * Bebidas calientes, frías, granizados, frappés, cold brew, refrescantes, envasadas y café para llevar.
 * Las cantidades de cada receta van en el orden chico (340 ml), mediano (454 ml) y grande (568 ml).
 */
class BebidasSeeder extends SemillaCatalogo
{
    private const CALIENTE_CON_CAFE = ['leche', 'tipo-cafe', 'shots-cafe', 'jarabes', 'toppings', 'endulzantes', 'temperatura', 'espuma', 'servicio', 'preparacion-bebida'];

    private const CALIENTE_SIN_CAFE = ['leche', 'shots-cafe', 'jarabes', 'toppings', 'endulzantes', 'temperatura', 'espuma', 'servicio', 'preparacion-bebida'];

    private const FILTRADO = ['leche-opcional', 'jarabes', 'endulzantes', 'temperatura', 'servicio', 'preparacion-bebida'];

    private const TE = ['jarabes', 'endulzantes', 'temperatura', 'servicio'];

    private const FRIO_CON_CAFE = ['leche', 'tipo-cafe', 'shots-cafe', 'jarabes', 'cold-foam', 'toppings', 'endulzantes', 'hielo', 'preparacion-bebida'];

    private const FRIO_SIN_CAFE = ['leche', 'shots-cafe', 'jarabes', 'cold-foam', 'toppings', 'endulzantes', 'hielo', 'preparacion-bebida'];

    private const LICUADO = ['leche', 'shots-cafe', 'jarabes', 'toppings', 'endulzantes', 'hielo', 'preparacion-bebida'];

    private const COLD_BREW = ['leche-opcional', 'jarabes', 'cold-foam', 'toppings', 'endulzantes', 'hielo', 'preparacion-bebida'];

    /** Jarabes que no combinan con bebidas refrescantes o energizantes. */
    private const JARABES_NO_FRUTALES = ['jarabes.vainilla', 'jarabes.vainilla-sin-azucar', 'jarabes.vainilla-cremosa', 'jarabes.caramelo', 'jarabes.caramelo-sin-azucar', 'jarabes.chocolate'];

    private const ESPRESSO = [18, 18, 27];

    private const HIELO_VASO = [150, 200, 250];

    private const HIELO_LICUADO = [180, 240, 300];

    private const JARABE_SABOR = [20, 30, 40];

    public function run(): void
    {
        foreach ([...$this->calientes(), ...$this->frias(), ...$this->licuados(), ...$this->refrescantesYEnvasadas(), ...$this->paraLlevar()] as $producto) {
            $this->registrarProducto($producto);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function calientes(): array
    {
        $capuchino = fn (string $nombre, array $precios, string $descripcion, array $extra = []) => [
            'nombre' => $nombre, 'categoria' => 'capuchinos', 'estacion' => 'Barra caliente', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Caliente, 'leche' => CompatibilidadLeche::Requerida, 'ilustracion' => IlustracionProducto::CafeCaliente,
            'preparacion' => 'capuchino', 'precios' => $precios, 'grupos' => self::CALIENTE_CON_CAFE,
            'receta' => [
                $this->linea('Café espresso en grano', self::ESPRESSO, 'tipo-cafe'),
                $this->linea('Leche entera', [180, 250, 320], 'leche'),
                ...$extra,
            ],
        ];

        $latte = fn (string $nombre, array $precios, string $descripcion, array $extra = [], array $leche = [240, 330, 420], array $tambienEn = []) => [
            'nombre' => $nombre, 'categoria' => 'lattes', 'estacion' => 'Barra caliente', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Caliente, 'leche' => CompatibilidadLeche::Requerida, 'ilustracion' => IlustracionProducto::CafeCaliente,
            'preparacion' => 'espresso-leche', 'precios' => $precios, 'grupos' => self::CALIENTE_CON_CAFE, 'tambien_en' => $tambienEn,
            'receta' => [
                $this->linea('Café espresso en grano', self::ESPRESSO, 'tipo-cafe'),
                $this->linea('Leche entera', $leche, 'leche'),
                ...$extra,
            ],
        ];

        $filtrado = fn (string $nombre, array $precios, string $cafe, string $descripcion) => [
            'nombre' => $nombre, 'categoria' => 'cafes-tradicionales', 'estacion' => 'Barra caliente', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Caliente, 'leche' => CompatibilidadLeche::Opcional, 'ilustracion' => IlustracionProducto::CafeCaliente,
            'preparacion' => 'filtrado', 'precios' => $precios, 'grupos' => self::FILTRADO,
            'receta' => [
                $this->linea($cafe, [15, 20, 25]),
                $this->linea('Agua purificada', [320, 430, 540]),
            ],
        ];

        $especial = fn (string $nombre, array $precios, string $descripcion, array $receta, array $grupos = self::CALIENTE_SIN_CAFE, array $excluir = []) => [
            'nombre' => $nombre, 'categoria' => 'calientes-especiales', 'estacion' => 'Barra caliente', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Caliente, 'leche' => CompatibilidadLeche::Requerida, 'ilustracion' => IlustracionProducto::CafeCaliente,
            'preparacion' => 'leche-sin-cafe', 'precios' => $precios, 'grupos' => $grupos, 'excluir' => $excluir, 'receta' => $receta,
        ];

        $te = fn (string $nombre, string $sobre, string $descripcion, bool $admiteLeche = false) => [
            'nombre' => $nombre, 'categoria' => 'tes-infusiones', 'estacion' => 'Barra caliente', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Caliente, 'leche' => $admiteLeche ? CompatibilidadLeche::Opcional : CompatibilidadLeche::NoAplica,
            'ilustracion' => IlustracionProducto::Te, 'preparacion' => 'te', 'precios' => [32, 37, 42],
            'grupos' => $admiteLeche ? ['leche-opcional', ...self::TE] : self::TE,
            'receta' => [
                $this->linea($sobre, [1, 1, 2]),
                $this->linea('Agua purificada', [330, 440, 550]),
            ],
        ];

        $chai = [$this->linea('Concentrado de chai', [120, 160, 200]), $this->linea('Leche entera', [200, 270, 340], 'leche')];
        $matcha = fn (string $polvo) => [$this->linea($polvo, [4, 6, 8]), $this->linea('Agua purificada', [40, 50, 60]), $this->linea('Leche entera', [260, 350, 440], 'leche')];

        return [
            $capuchino('Capuchino Clásico', [52, 60, 65], 'Espresso con leche vaporizada y una capa generosa de espuma.'),
            $capuchino('Capuchino Vainilla', [59, 67, 72], 'Capuchino clásico endulzado con jarabe de vainilla.', [$this->linea('Jarabe de vainilla', self::JARABE_SABOR)]),
            $capuchino('Capuchino Chocolate', [59, 67, 72], 'Capuchino con jarabe de chocolate.', [$this->linea('Jarabe de chocolate', self::JARABE_SABOR)]),
            $capuchino('Capuchino Caramelo', [59, 67, 72], 'Capuchino con jarabe de caramelo.', [$this->linea('Jarabe de caramelo', self::JARABE_SABOR)]),

            $latte('Latte Clásico', [52, 60, 65], 'Espresso con leche vaporizada y una capa fina de espuma.'),
            $latte('Latte Vainilla', [59, 67, 72], 'Latte con dos shots de vainilla en el tamaño chico.', [$this->linea('Jarabe de vainilla', self::JARABE_SABOR)]),
            $latte('Latte Chocolate', [59, 67, 72], 'Latte con jarabe de chocolate.', [$this->linea('Jarabe de chocolate', self::JARABE_SABOR)]),
            $latte('Latte Caramelo', [59, 67, 72], 'Latte con jarabe de caramelo.', [$this->linea('Jarabe de caramelo', self::JARABE_SABOR)]),
            $latte('Latte Vainilla Cremosa', [62, 67, 72], 'Latte con jarabe de vainilla cremosa.', [$this->linea('Jarabe de vainilla cremosa', self::JARABE_SABOR)]),
            $latte('Latte Ámbar CaféSync', [65, 75, 85], 'Especialidad de la casa: espresso con leche, miel, vainilla y un toque de canela.', [
                $this->linea('Miel', [15, 20, 25]),
                $this->linea('Jarabe de vainilla', [10, 15, 20]),
                $this->linea('Canela en polvo', [1, 1, 2], removible: true),
            ], [230, 320, 410], ['especialidades']),

            [
                'nombre' => 'Mocha', 'categoria' => 'cafes-tradicionales', 'estacion' => 'Barra caliente', 'descripcion' => 'Espresso con leche vaporizada y salsa de chocolate.',
                'temperatura' => TemperaturaProducto::Caliente, 'leche' => CompatibilidadLeche::Requerida, 'ilustracion' => IlustracionProducto::CafeCaliente,
                'preparacion' => 'espresso-leche', 'precios' => [57, 65, 72], 'grupos' => self::CALIENTE_CON_CAFE,
                'receta' => [
                    $this->linea('Café espresso en grano', self::ESPRESSO, 'tipo-cafe'),
                    $this->linea('Leche entera', [220, 300, 390], 'leche'),
                    $this->linea('Salsa de chocolate', [20, 30, 40]),
                ],
            ],
            [
                'nombre' => 'Macchiato de Caramelo', 'categoria' => 'cafes-tradicionales', 'estacion' => 'Barra caliente', 'descripcion' => 'Leche con vainilla, espresso marcado encima y salsa de caramelo.',
                'temperatura' => TemperaturaProducto::Caliente, 'leche' => CompatibilidadLeche::Requerida, 'ilustracion' => IlustracionProducto::CafeCaliente,
                'preparacion' => 'espresso-leche', 'precios' => [57, 65, 72], 'grupos' => self::CALIENTE_CON_CAFE,
                'receta' => [
                    $this->linea('Café espresso en grano', self::ESPRESSO, 'tipo-cafe'),
                    $this->linea('Leche entera', [220, 300, 390], 'leche'),
                    $this->linea('Jarabe de vainilla', [10, 15, 20]),
                    $this->linea('Salsa de caramelo', [15, 20, 25], removible: true),
                ],
            ],
            [
                'nombre' => 'Vainilla Cremosa', 'categoria' => 'cafes-tradicionales', 'estacion' => 'Barra caliente', 'descripcion' => 'Bebida caliente de leche con base cremosa y vainilla, sin café.',
                'temperatura' => TemperaturaProducto::Caliente, 'leche' => CompatibilidadLeche::Requerida, 'ilustracion' => IlustracionProducto::CafeCaliente,
                'preparacion' => 'leche-sin-cafe', 'precios' => [52, 60, 65], 'grupos' => self::CALIENTE_SIN_CAFE,
                'receta' => [
                    $this->linea('Leche entera', [260, 350, 440], 'leche'),
                    $this->linea('Base cremosa', [30, 40, 50]),
                    $this->linea('Jarabe de vainilla', self::JARABE_SABOR),
                ],
            ],
            $filtrado('Café de la Casa', [29, 34, 39], 'Café de la casa en grano', 'Café de filtro de tueste medio, preparado al momento.'),
            $filtrado('Café Tostado Intenso', [29, 34, 39], 'Café tostado intenso en grano', 'Café de filtro de tueste oscuro y cuerpo intenso.'),
            $filtrado('Café Descafeinado', [29, 34, 39], 'Café descafeinado en grano', 'Café de filtro descafeinado.'),
            $filtrado('Café de Origen Mexicano', [27, 32, 37], 'Café de origen mexicano en grano', 'Café de filtro de grano mexicano.'),
            [
                'nombre' => 'Café Americano', 'categoria' => 'cafes-tradicionales', 'estacion' => 'Barra caliente', 'descripcion' => 'Espresso alargado con agua caliente.',
                'temperatura' => TemperaturaProducto::Caliente, 'leche' => CompatibilidadLeche::Opcional, 'ilustracion' => IlustracionProducto::CafeCaliente,
                'preparacion' => 'americano', 'precios' => [37, 42, 47], 'grupos' => ['leche-opcional', 'tipo-cafe', 'shots-cafe', 'jarabes', 'endulzantes', 'temperatura', 'servicio', 'preparacion-bebida'],
                'receta' => [
                    $this->linea('Café espresso en grano', [18, 27, 27], 'tipo-cafe'),
                    $this->linea('Agua purificada', [300, 400, 500]),
                ],
            ],
            [
                'nombre' => 'Café de Olla', 'categoria' => 'cafes-tradicionales', 'estacion' => 'Barra caliente', 'descripcion' => 'Café mexicano hervido con piloncillo y canela.',
                'temperatura' => TemperaturaProducto::Caliente, 'leche' => CompatibilidadLeche::Opcional, 'ilustracion' => IlustracionProducto::CafeCaliente,
                'preparacion' => 'olla', 'precios' => [35, 42, 49], 'grupos' => self::FILTRADO,
                'receta' => [
                    $this->linea('Café de origen mexicano en grano', [15, 20, 25]),
                    $this->linea('Agua purificada', [320, 430, 540]),
                    $this->linea('Piloncillo', [15, 20, 25], removible: true),
                    $this->linea('Canela en raja', [2, 3, 4], removible: true),
                ],
            ],
            [
                'nombre' => 'Espresso', 'categoria' => 'espresso', 'estacion' => 'Barra caliente', 'descripcion' => 'Porción de espresso recién extraído; admite shots adicionales y grano descafeinado.',
                'temperatura' => TemperaturaProducto::Caliente, 'leche' => CompatibilidadLeche::Opcional, 'ilustracion' => IlustracionProducto::CafeCaliente,
                'preparacion' => 'espresso', 'precios' => ['Individual' => 30], 'grupos' => ['leche-opcional', 'tipo-cafe', 'shots-cafe', 'jarabes', 'endulzantes', 'servicio'],
                'receta' => [$this->linea('Café espresso en grano', 18, 'tipo-cafe')],
            ],

            $especial('Chocolate Caliente Clásico', [49, 59, 64], 'Leche vaporizada con chocolate.', [
                $this->linea('Leche entera', [280, 380, 480], 'leche'),
                $this->linea('Chocolate en polvo', [25, 35, 45]),
            ]),
            $especial('Chocolate Mexicano con Canela', [45, 50, 55], 'Chocolate de mesa con leche y canela.', [
                $this->linea('Leche entera', [280, 380, 480], 'leche'),
                $this->linea('Chocolate mexicano de mesa', [30, 40, 50]),
                $this->linea('Canela en polvo', [1, 1, 2], removible: true),
            ]),
            $especial('Chai Latte', [55, 62, 69], 'Concentrado de chai especiado con leche vaporizada.', $chai, [...self::CALIENTE_SIN_CAFE, 'porciones-extra'], ['porciones-extra.matcha', 'porciones-extra.matcha-sin-azucar']),
            $especial('Chai Latte Vainilla', [57, 65, 72], 'Chai latte con jarabe de vainilla.', [...$chai, $this->linea('Jarabe de vainilla', [10, 15, 20])], [...self::CALIENTE_SIN_CAFE, 'porciones-extra'], ['porciones-extra.matcha', 'porciones-extra.matcha-sin-azucar']),
            $especial('Matcha Latte', [57, 65, 72], 'Matcha batido con agua y leche vaporizada.', $matcha('Matcha en polvo'), [...self::CALIENTE_SIN_CAFE, 'porciones-extra'], ['porciones-extra.chai', 'porciones-extra.matcha-sin-azucar']),
            $especial('Matcha Latte Sin Azúcar Añadida', [57, 65, 72], 'Matcha sin endulzar con agua y leche vaporizada.', $matcha('Matcha sin endulzar'), [...self::CALIENTE_SIN_CAFE, 'porciones-extra'], ['porciones-extra.chai', 'porciones-extra.matcha']),

            $te('Té Verde', 'Té verde en sobre', 'Infusión de té verde.'),
            $te('Té Negro Inglés', 'Té negro inglés en sobre', 'Té negro de estilo inglés; admite leche.', true),
            $te('Té de Manzanilla', 'Manzanilla en sobre', 'Infusión de manzanilla sin cafeína.'),
            $te('Té Chai', 'Té chai en sobre', 'Infusión de té negro con especias; admite leche.', true),
            $te('Té de Jamaica', 'Jamaica en sobre', 'Infusión caliente de flor de jamaica.'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function frias(): array
    {
        $fria = fn (string $nombre, array $precios, string $descripcion, array $receta, array $grupos = self::FRIO_CON_CAFE, string $preparacion = 'frio-espresso', array $extra = []) => [
            'nombre' => $nombre, 'categoria' => 'cafes-frios', 'estacion' => 'Barra fría', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Fria, 'leche' => CompatibilidadLeche::Requerida, 'ilustracion' => IlustracionProducto::CafeFrio,
            'preparacion' => $preparacion, 'precios' => $precios, 'grupos' => $grupos,
            'receta' => [...$receta, $this->linea('Hielo', self::HIELO_VASO, 'hielo')],
            ...$extra,
        ];

        $espresso = $this->linea('Café espresso en grano', self::ESPRESSO, 'tipo-cafe');
        $matcha = fn (string $polvo) => [$this->linea($polvo, [4, 6, 8]), $this->linea('Agua purificada', [40, 50, 60]), $this->linea('Leche entera', [200, 270, 340], 'leche')];

        $coldBrew = fn (string $nombre, array $precios, string $descripcion, array $extra = [], array $grupos = self::COLD_BREW, array $tambienEn = []) => [
            'nombre' => $nombre, 'categoria' => 'cold-brew', 'estacion' => 'Barra fría', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Fria, 'leche' => CompatibilidadLeche::Opcional, 'ilustracion' => IlustracionProducto::CafeFrio,
            'preparacion' => 'cold-brew', 'precios' => $precios, 'grupos' => $grupos, 'tambien_en' => $tambienEn,
            'receta' => [
                $this->linea('Concentrado cold brew', [150, 200, 250]),
                $this->linea('Agua purificada', [60, 80, 100]),
                $this->linea('Hielo', self::HIELO_VASO, 'hielo'),
                ...$extra,
            ],
        ];

        return [
            $fria('Macchiato Helado de Caramelo', [56, 64, 75], 'Leche fría con vainilla, espresso encima y salsa de caramelo.', [
                $espresso,
                $this->linea('Leche entera', [180, 250, 320], 'leche'),
                $this->linea('Jarabe de vainilla', [10, 15, 20]),
                $this->linea('Salsa de caramelo', [15, 20, 25], removible: true),
            ]),
            $fria('Latte Helado Clásico', [52, 60, 65], 'Espresso con leche fría sobre hielo.', [$espresso, $this->linea('Leche entera', [200, 270, 340], 'leche')]),
            $fria('Vainilla Cremosa Helada', [52, 60, 65], 'Leche fría con base cremosa y vainilla, sin café.', [
                $this->linea('Leche entera', [200, 270, 340], 'leche'),
                $this->linea('Base cremosa', [30, 40, 50]),
                $this->linea('Jarabe de vainilla', self::JARABE_SABOR),
            ], self::FRIO_SIN_CAFE, 'frio-sin-cafe'),
            $fria('Latte Helado Vainilla Cremosa', [62, 67, 72], 'Latte helado con jarabe de vainilla cremosa.', [
                $espresso,
                $this->linea('Leche entera', [200, 270, 340], 'leche'),
                $this->linea('Jarabe de vainilla cremosa', self::JARABE_SABOR),
            ]),
            $fria('Café Helado Clásico', [29, 34, 39], 'Café de la casa servido sobre hielo.', [
                $this->linea('Café de la casa en grano', [20, 25, 30]),
                $this->linea('Agua purificada', [200, 270, 340]),
            ], ['leche-opcional', 'shots-cafe', 'jarabes', 'cold-foam', 'endulzantes', 'hielo', 'preparacion-bebida'], 'cafe-helado', ['leche' => CompatibilidadLeche::Opcional]),
            $fria('Americano Aireado', [49, 54, 64], 'Espresso con agua fría, batido para darle textura ligera.', [
                $this->linea('Café espresso en grano', [18, 27, 27], 'tipo-cafe'),
                $this->linea('Agua purificada', [200, 270, 340]),
            ], ['leche-opcional', 'tipo-cafe', 'shots-cafe', 'jarabes', 'cold-foam', 'endulzantes', 'hielo', 'preparacion-bebida'], 'cafe-helado', ['leche' => CompatibilidadLeche::Opcional]),
            $fria('Matcha Latte Helado', [59, 68, 72], 'Matcha con leche fría sobre hielo.', $matcha('Matcha en polvo'), [...self::FRIO_SIN_CAFE, 'porciones-extra'], 'frio-sin-cafe', ['excluir' => ['porciones-extra.chai', 'porciones-extra.matcha-sin-azucar']]),
            $fria('Matcha Helado Sin Azúcar Añadida', [59, 68, 72], 'Matcha sin endulzar con leche fría sobre hielo.', $matcha('Matcha sin endulzar'), [...self::FRIO_SIN_CAFE, 'porciones-extra'], 'frio-sin-cafe', ['excluir' => ['porciones-extra.chai', 'porciones-extra.matcha']]),
            $fria('Mocha Helado', [59, 67, 75], 'Espresso, leche fría y salsa de chocolate sobre hielo.', [
                $espresso,
                $this->linea('Leche entera', [180, 250, 320], 'leche'),
                $this->linea('Salsa de chocolate', [20, 30, 40]),
            ]),
            $fria('Latte Helado Ámbar CaféSync', [69, 79, 89], 'Versión fría del latte de la casa: miel, vainilla y canela.', [
                $espresso,
                $this->linea('Leche entera', [190, 260, 330], 'leche'),
                $this->linea('Miel', [15, 20, 25]),
                $this->linea('Jarabe de vainilla', [10, 15, 20]),
                $this->linea('Canela en polvo', [1, 1, 2], removible: true),
            ], extra: ['tambien_en' => ['especialidades']]),

            $coldBrew('Cold Brew Clásico', [49, 56, 66], 'Café de extracción en frío durante 18 horas, servido sobre hielo.'),
            $coldBrew('Cold Brew Vainilla', [56, 64, 75], 'Cold brew con jarabe de vainilla.', [$this->linea('Jarabe de vainilla', self::JARABE_SABOR)]),
            $coldBrew('Cold Brew Caramelo', [56, 64, 75], 'Cold brew con jarabe de caramelo.', [$this->linea('Jarabe de caramelo', self::JARABE_SABOR)]),
            $coldBrew('Cold Brew Vainilla Sin Azúcar Añadida', [56, 64, 75], 'Cold brew con jarabe de vainilla sin azúcar.', [$this->linea('Jarabe de vainilla sin azúcar', self::JARABE_SABOR)]),
            $coldBrew('Cold Brew Nube CaféSync', [69, 79, 89], 'Cold brew con vainilla, espuma fría de vainilla y cobertura de caramelo.', [
                $this->linea('Jarabe de vainilla', [20, 25, 30]),
                $this->linea('Crema para batir', [25, 30, 35], removible: true),
                $this->linea('Leche entera', [15, 20, 25], removible: true),
                $this->linea('Salsa de caramelo', [10, 15, 20], removible: true),
            ], ['leche-opcional', 'jarabes', 'toppings', 'endulzantes', 'hielo', 'preparacion-bebida'], ['especialidades']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function licuados(): array
    {
        $cremaBatida = $this->linea('Crema batida', [20, 25, 30], removible: true);

        $granizado = fn (string $nombre, array $precios, string $descripcion, array $extra = []) => [
            'nombre' => $nombre, 'categoria' => 'granizados', 'estacion' => 'Barra fría', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Fria, 'leche' => CompatibilidadLeche::Requerida, 'ilustracion' => IlustracionProducto::Frappe,
            'preparacion' => 'licuado', 'precios' => $precios, 'grupos' => ['tipo-cafe', ...self::LICUADO], 'excluir' => ['hielo.sin'],
            'receta' => [
                $this->linea('Café espresso en grano', [18, 27, 27], 'tipo-cafe'),
                $this->linea('Leche entera', [120, 160, 200], 'leche'),
                $this->linea('Base para granizado', [30, 40, 50]),
                $this->linea('Hielo', self::HIELO_LICUADO, 'hielo'),
                ...$extra,
            ],
        ];

        $frappe = fn (string $nombre, array $precios, string $descripcion, array $extra, array $grupos = self::LICUADO, array $excluir = [], array $tambienEn = []) => [
            'nombre' => $nombre, 'categoria' => 'frappes', 'estacion' => 'Barra fría', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Fria, 'leche' => CompatibilidadLeche::Requerida, 'ilustracion' => IlustracionProducto::Frappe,
            'preparacion' => 'licuado', 'precios' => $precios, 'grupos' => $grupos, 'excluir' => ['hielo.sin', ...$excluir], 'tambien_en' => $tambienEn,
            'receta' => [
                $this->linea('Leche entera', [120, 160, 200], 'leche'),
                $this->linea('Base cremosa', [40, 55, 70]),
                $this->linea('Hielo', self::HIELO_LICUADO, 'hielo'),
                ...$extra,
            ],
        ];

        return [
            $granizado('Granizado de Café Clásico', [57, 67, 75], 'Café licuado con leche y hielo; la línea de granizados siempre lleva café.'),
            $granizado('Granizado de Café Vainilla', [67, 74, 84], 'Granizado de café con vainilla y crema batida.', [$this->linea('Jarabe de vainilla', self::JARABE_SABOR), $cremaBatida]),
            $granizado('Granizado de Café con Galleta de Cacao', [67, 74, 84], 'Granizado de café con galleta de cacao triturada y crema batida.', [$this->linea('Galleta de cacao triturada', [15, 20, 25], removible: true), $cremaBatida]),
            $granizado('Granizado de Café Chocolate', [67, 74, 84], 'Granizado de café con chocolate, crema batida y salsa de chocolate.', [
                $this->linea('Jarabe de chocolate', self::JARABE_SABOR), $cremaBatida, $this->linea('Salsa de chocolate', [10, 15, 20], removible: true),
            ]),
            $granizado('Granizado de Café Caramelo', [67, 74, 84], 'Granizado de café con caramelo, crema batida y salsa de caramelo.', [
                $this->linea('Jarabe de caramelo', self::JARABE_SABOR), $cremaBatida, $this->linea('Salsa de caramelo', [10, 15, 20], removible: true),
            ]),
            $granizado('Granizado de Café Vainilla Cremosa', [67, 74, 84], 'Granizado de café con vainilla cremosa y crema batida.', [$this->linea('Jarabe de vainilla cremosa', self::JARABE_SABOR), $cremaBatida]),

            $frappe('Frappé Fresas con Crema', [62, 72, 77], 'Bebida cremosa sin café con fresa y crema batida.', [$this->linea('Puré de fresa', [40, 55, 70]), $cremaBatida]),
            $frappe('Frappé Galleta de Cacao', [62, 72, 77], 'Bebida cremosa sin café con galleta de cacao y crema batida.', [$this->linea('Galleta de cacao triturada', [20, 25, 30], removible: true), $cremaBatida]),
            $frappe('Frappé Chocolate', [62, 72, 77], 'Bebida cremosa sin café de chocolate.', [$this->linea('Jarabe de chocolate', [30, 40, 50])]),
            $frappe('Frappé Vainilla Chai', [62, 72, 77], 'Bebida cremosa sin café con chai y vainilla.', [
                $this->linea('Concentrado de chai', [40, 55, 70]), $this->linea('Jarabe de vainilla', [10, 15, 20]),
            ], [...self::LICUADO, 'porciones-extra'], ['porciones-extra.matcha', 'porciones-extra.matcha-sin-azucar']),
            $frappe('Frappé Vainilla', [62, 72, 77], 'Bebida cremosa sin café de vainilla.', [$this->linea('Jarabe de vainilla', [30, 40, 50])]),
            $frappe('Frappé Brownie CaféSync', [69, 79, 89], 'Bebida cremosa de chocolate con trozos de brownie y crema batida.', [
                $this->linea('Jarabe de chocolate', self::JARABE_SABOR), $this->linea('Trozos de brownie', [30, 40, 50], removible: true), $cremaBatida,
            ], tambienEn: ['especialidades']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function refrescantesYEnvasadas(): array
    {
        $refrescante = fn (string $nombre, array $precios, string $descripcion, array $receta, array $tambienEn = []) => [
            'nombre' => $nombre, 'categoria' => 'refrescantes', 'estacion' => 'Barra fría', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Fria, 'ilustracion' => IlustracionProducto::Refrescante,
            'preparacion' => 'refrescante', 'precios' => $precios, 'grupos' => ['jarabes', 'endulzantes', 'hielo'], 'excluir' => self::JARABES_NO_FRUTALES,
            'tambien_en' => $tambienEn,
            'receta' => [...$receta, $this->linea('Hielo', self::HIELO_VASO, 'hielo')],
        ];

        $envasado = fn (string $nombre, string $presentacion, int $precio, string $insumo, string $descripcion) => [
            'nombre' => $nombre, 'categoria' => 'energeticas-embotelladas', 'estacion' => 'Mostrador y vitrina', 'descripcion' => $descripcion,
            'tipo' => TipoProducto::Envasado, 'temperatura' => TemperaturaProducto::Fria, 'ilustracion' => IlustracionProducto::Embotellada,
            'preparacion' => 'envasado', 'precios' => [$presentacion => $precio], 'receta' => [$this->linea($insumo, 1)],
        ];

        $energizante = fn (string $nombre, string $descripcion, array $receta, array $grupos) => [
            'nombre' => $nombre, 'categoria' => 'energeticas-embotelladas', 'estacion' => 'Barra fría', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Fria, 'ilustracion' => IlustracionProducto::Refrescante,
            'preparacion' => 'energizante', 'precios' => ['Individual' => 99], 'grupos' => $grupos, 'excluir' => in_array('jarabes', $grupos, true) ? self::JARABES_NO_FRUTALES : [],
            'receta' => [...$receta, $this->linea('Hielo', 200, 'hielo')],
        ];

        $te = fn (string $concentrado) => [
            $this->linea('Concentrado de té negro', [120, 160, 200]),
            $this->linea($concentrado, [30, 40, 50]),
            $this->linea('Agua purificada', [150, 200, 250]),
        ];

        return [
            $refrescante('Té Helado Frambuesa', [32, 36, 42], 'Té negro frío con frambuesa.', $te('Concentrado de frambuesa')),
            $refrescante('Té Helado Durazno', [32, 36, 42], 'Té negro frío con durazno.', $te('Concentrado de durazno')),
            $refrescante('Refrescante Cítrico de Limón', [49, 59, 65], 'Bebida fría de limón y cítricos.', [
                $this->linea('Jugo de limón', [20, 30, 40]), $this->linea('Concentrado cítrico', [40, 55, 70]), $this->linea('Agua purificada', [180, 240, 300]),
            ]),
            $refrescante('Refrescante de Jamaica', [49, 59, 65], 'Bebida fría de flor de jamaica.', [
                $this->linea('Concentrado de jamaica', [60, 80, 100]), $this->linea('Agua purificada', [180, 240, 300]),
            ]),
            $refrescante('Limonada Mineral', [45, 55, 65], 'Limón recién exprimido con agua mineral.', [
                $this->linea('Jugo de limón', [40, 55, 70]), $this->linea('Agua mineral', [200, 270, 340]), $this->linea('Jarabe simple', [25, 35, 45], removible: true),
            ]),
            $refrescante('Aurora Tropical CaféSync', [59, 69, 79], 'Refrescante de mango, maracuyá y cítricos con agua mineral.', [
                $this->linea('Pulpa de mango', [50, 65, 80]), $this->linea('Pulpa de maracuyá', [30, 40, 50]), $this->linea('Jugo de limón', [15, 20, 25]), $this->linea('Agua mineral', [150, 200, 250]),
            ], ['especialidades']),

            $envasado('Bebida Energética Original', 'Lata', 69, 'Bebida energética original', 'Lata cerrada de bebida energética.'),
            $envasado('Bebida Energética Sin Azúcar', 'Lata', 69, 'Bebida energética sin azúcar', 'Lata cerrada de bebida energética sin azúcar.'),
            $energizante('Energizante Cítrico Azul', 'Bebida energética preparada con concentrado cítrico azul sobre hielo.', [
                $this->linea('Bebida energética original', 1), $this->linea('Concentrado cítrico azul', 30),
            ], ['jarabes', 'hielo']),
            $energizante('Energizante Fresa y Mango Sin Azúcar Añadida', 'Bebida energética sin azúcar con fresa natural y mango sobre hielo.', [
                $this->linea('Bebida energética sin azúcar', 1), $this->linea('Fresa natural', 40), $this->linea('Pulpa de mango', 40),
            ], ['hielo']),
            $envasado('Agua Natural Embotellada', 'Botella', 25, 'Agua natural embotellada', 'Botella cerrada de agua natural.'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function paraLlevar(): array
    {
        $caja = fn (string $nombre, int $precio, string $cafe, string $descripcion) => [
            'nombre' => $nombre, 'categoria' => 'para-llevar', 'estacion' => 'Barra caliente', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Caliente, 'ilustracion' => IlustracionProducto::CafeParaLlevar,
            'preparacion' => 'para-llevar-cafe', 'precios' => ['Caja para 12' => $precio],
            'receta' => [
                $this->linea($cafe, 150),
                $this->linea('Agua purificada', 2400),
                $this->linea('Contenedor térmico para 12 tazas', 1),
                $this->linea('Vaso para llevar chico', 12),
                $this->linea('Tapa para vaso', 12),
                $this->linea('Agitador', 12),
                $this->linea('Azúcar blanca', 60, removible: true),
                $this->linea('Leche entera', 300, removible: true),
            ],
        ];

        return [
            $caja('Caja de Café de la Casa para 12 Personas', 304, 'Café de la casa en grano', 'Contenedor térmico con 2.4 L de café de la casa, vasos, tapas, agitadores, azúcar y leche.'),
            $caja('Caja de Café Mexicano para 12 Personas', 288, 'Café de origen mexicano en grano', 'Contenedor térmico con 2.4 L de café mexicano, vasos, tapas, agitadores, azúcar y leche.'),
            [
                'nombre' => 'Bolsa de Café de la Casa', 'categoria' => 'para-llevar', 'estacion' => 'Mostrador y vitrina', 'descripcion' => 'Bolsa de 340 g de café de la casa, en grano o molido.',
                'temperatura' => TemperaturaProducto::Ambiente, 'ilustracion' => IlustracionProducto::CafeParaLlevar,
                'preparacion' => 'bolsa-cafe', 'precios' => ['Bolsa de 340 g' => 189], 'grupos' => ['molienda'],
                'receta' => [$this->linea('Café de la casa en grano', 340), $this->linea('Bolsa para café', 1)],
            ],
        ];
    }
}
