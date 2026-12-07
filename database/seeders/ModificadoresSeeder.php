<?php

namespace Database\Seeders;

use App\Enums\TipoGrupoModificador;

/**
 * Grupos de personalización reutilizables con sus opciones, precios y consumos. Cada producto declara después qué
 * grupos admite. Los grupos de las cajas de panadería se registran en PanaderiaSeeder porque sus opciones son
 * productos del catálogo.
 *
 * Convenciones: una opción con `sustituto` reemplaza el insumo de la línea de receta ligada al grupo (leche, café,
 * pan, queso, salsa incluida); una con `factor` escala esa línea (hielo); una con `consumos` agrega insumos por cada
 * unidad elegida (shots, toppings, proteínas, cold foam).
 */
class ModificadoresSeeder extends SemillaCatalogo
{
    /** Mililitros de cada shot de jarabe. */
    private const ML_POR_SHOT = 10;

    /** Mililitros que se agregan a una bebida de leche opcional. */
    private const ML_LECHE_OPCIONAL = 60;

    public function run(): void
    {
        foreach ($this->grupos() as $grupo) {
            $this->registrarGrupo($grupo);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function grupos(): array
    {
        $leches = [
            ['entera', 'Entera', 0, 'Leche entera'],
            ['deslactosada', 'Deslactosada', 0, 'Leche deslactosada'],
            ['soya', 'Soya', 7, 'Bebida de soya'],
            ['almendra', 'Almendra', 7, 'Bebida de almendra'],
            ['avena', 'Avena', 10, 'Bebida de avena'],
            ['coco', 'Coco', 10, 'Bebida de coco'],
            ['half-half', 'Half & Half', 12, 'Half & Half'],
        ];

        $jarabes = [
            ['vainilla', 'Vainilla', 7, 'Jarabe de vainilla'],
            ['vainilla-sin-azucar', 'Vainilla sin azúcar', 7, 'Jarabe de vainilla sin azúcar'],
            ['vainilla-cremosa', 'Vainilla cremosa', 7, 'Jarabe de vainilla cremosa'],
            ['caramelo', 'Caramelo', 7, 'Jarabe de caramelo'],
            ['caramelo-sin-azucar', 'Caramelo sin azúcar', 7, 'Jarabe de caramelo sin azúcar'],
            ['chocolate', 'Chocolate', 7, 'Jarabe de chocolate'],
            ['fresa', 'Fresa', 8, 'Jarabe de fresa'],
            ['frambuesa', 'Frambuesa', 8, 'Jarabe de frambuesa'],
            ['durazno', 'Durazno', 8, 'Jarabe de durazno'],
            ['mango', 'Mango', 8, 'Jarabe de mango'],
            ['maracuya', 'Maracuyá', 10, 'Jarabe de maracuyá'],
            ['miel', 'Miel', 8, 'Miel'],
        ];

        $espumaFria = ['Crema para batir' => 30, 'Leche entera' => 20];

        return [
            // Bebidas
            [
                'clave' => 'leche', 'nombre' => 'Tipo de leche', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 1,
                'descripcion' => 'Sustituye la leche de la receta en la cantidad del tamaño elegido.',
                'opciones' => array_map(fn (array $leche) => ['clave' => $leche[0], 'nombre' => $leche[1], 'precio' => $leche[2], 'sustituto' => $leche[3]], $leches),
            ],
            [
                'clave' => 'leche-opcional', 'nombre' => 'Leche', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 2,
                'descripcion' => 'Agrega '.self::ML_LECHE_OPCIONAL.' ml de la leche elegida a una bebida que no la lleva.',
                'opciones' => [
                    ['clave' => 'sin-leche', 'nombre' => 'Sin leche'],
                    ...array_map(fn (array $leche) => ['clave' => $leche[0], 'nombre' => $leche[1], 'precio' => $leche[2], 'consumos' => [$leche[3] => self::ML_LECHE_OPCIONAL]], $leches),
                ],
            ],
            [
                'clave' => 'tipo-cafe', 'nombre' => 'Grano de café', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 3,
                'opciones' => [
                    ['clave' => 'regular', 'nombre' => 'Regular', 'sustituto' => 'Café espresso en grano'],
                    ['clave' => 'descafeinado', 'nombre' => 'Descafeinado', 'sustituto' => 'Café descafeinado en grano'],
                ],
            ],
            [
                'clave' => 'shots-cafe', 'nombre' => 'Shots de espresso', 'tipo' => TipoGrupoModificador::Cantidad, 'orden' => 4, 'max_por_opcion' => 3,
                'opciones' => [
                    ['clave' => 'espresso', 'nombre' => 'Shot de espresso', 'precio' => 12, 'consumos' => ['Café espresso en grano' => 9]],
                    ['clave' => 'descafeinado', 'nombre' => 'Shot de espresso descafeinado', 'precio' => 14, 'consumos' => ['Café descafeinado en grano' => 9]],
                    ['clave' => 'doble', 'nombre' => 'Doble shot de espresso', 'precio' => 22, 'consumos' => ['Café espresso en grano' => 18]],
                ],
            ],
            [
                'clave' => 'porciones-extra', 'nombre' => 'Porción adicional', 'tipo' => TipoGrupoModificador::Cantidad, 'orden' => 5, 'max_por_opcion' => 2,
                'opciones' => [
                    ['clave' => 'matcha', 'nombre' => 'Porción adicional de matcha', 'precio' => 15, 'consumos' => ['Matcha en polvo' => 3]],
                    ['clave' => 'matcha-sin-azucar', 'nombre' => 'Porción adicional de matcha sin endulzar', 'precio' => 15, 'consumos' => ['Matcha sin endulzar' => 3]],
                    ['clave' => 'chai', 'nombre' => 'Porción adicional de chai', 'precio' => 12, 'consumos' => ['Concentrado de chai' => 30]],
                ],
            ],
            [
                'clave' => 'jarabes', 'nombre' => 'Jarabes', 'tipo' => TipoGrupoModificador::Cantidad, 'orden' => 6, 'max_por_opcion' => 5,
                'descripcion' => 'De 1 a 5 shots adicionales por sabor ('.self::ML_POR_SHOT.' ml cada uno). Lo incluido en la receta no se cobra.',
                'opciones' => array_map(fn (array $jarabe) => ['clave' => $jarabe[0], 'nombre' => $jarabe[1], 'precio' => $jarabe[2], 'consumos' => [$jarabe[3] => self::ML_POR_SHOT]], $jarabes),
            ],
            [
                'clave' => 'cold-foam', 'nombre' => 'Cold Foam', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 7,
                'opciones' => [
                    ['clave' => 'sin-cold-foam', 'nombre' => 'Sin Cold Foam'],
                    ['clave' => 'clasico', 'nombre' => 'Cold Foam clásico', 'precio' => 12, 'consumos' => $espumaFria],
                    ['clave' => 'vainilla', 'nombre' => 'Cold Foam vainilla', 'precio' => 15, 'consumos' => [...$espumaFria, 'Jarabe de vainilla' => 10]],
                    ['clave' => 'caramelo', 'nombre' => 'Cold Foam caramelo', 'precio' => 15, 'consumos' => [...$espumaFria, 'Jarabe de caramelo' => 10]],
                    ['clave' => 'cafe-caramelo', 'nombre' => 'Cold Foam café y caramelo', 'precio' => 15, 'consumos' => [...$espumaFria, 'Jarabe de caramelo' => 10, 'Concentrado cold brew' => 10]],
                    ['clave' => 'chocolate', 'nombre' => 'Cold Foam chocolate', 'precio' => 15, 'consumos' => [...$espumaFria, 'Jarabe de chocolate' => 10]],
                ],
            ],
            [
                'clave' => 'toppings', 'nombre' => 'Toppings y complementos', 'tipo' => TipoGrupoModificador::Multiple, 'orden' => 8,
                'opciones' => [
                    ['clave' => 'crema-batida', 'nombre' => 'Crema batida', 'precio' => 7, 'consumos' => ['Crema batida' => 30]],
                    ['clave' => 'chispas-chocolate', 'nombre' => 'Chispas de chocolate', 'precio' => 8, 'consumos' => ['Chispas de chocolate' => 15]],
                    ['clave' => 'galleta-cacao', 'nombre' => 'Galleta de cacao triturada', 'precio' => 10, 'consumos' => ['Galleta de cacao triturada' => 15]],
                    ['clave' => 'brownie', 'nombre' => 'Trozos de brownie', 'precio' => 15, 'consumos' => ['Trozos de brownie' => 30]],
                    ['clave' => 'salsa-chocolate', 'nombre' => 'Salsa de chocolate', 'precio' => 7, 'consumos' => ['Salsa de chocolate' => 15]],
                    ['clave' => 'salsa-caramelo', 'nombre' => 'Salsa de caramelo', 'precio' => 7, 'consumos' => ['Salsa de caramelo' => 15]],
                    ['clave' => 'fresa-natural', 'nombre' => 'Fresa natural', 'precio' => 15, 'consumos' => ['Fresa natural' => 40]],
                    ['clave' => 'canela', 'nombre' => 'Canela en polvo', 'consumos' => ['Canela en polvo' => 1]],
                    ['clave' => 'cacao', 'nombre' => 'Cacao en polvo', 'consumos' => ['Cacao en polvo' => 1]],
                ],
            ],
            [
                'clave' => 'endulzantes', 'nombre' => 'Endulzantes', 'tipo' => TipoGrupoModificador::Cantidad, 'orden' => 9, 'max_por_opcion' => 4,
                'descripcion' => 'Sobres sin cargo.',
                'opciones' => [
                    ['clave' => 'azucar-blanca', 'nombre' => 'Azúcar blanca', 'consumos' => ['Azúcar blanca' => 5]],
                    ['clave' => 'azucar-morena', 'nombre' => 'Azúcar morena', 'consumos' => ['Azúcar morena' => 5]],
                    ['clave' => 'stevia', 'nombre' => 'Stevia', 'consumos' => ['Stevia' => 1]],
                    ['clave' => 'sucralosa', 'nombre' => 'Sucralosa', 'consumos' => ['Sucralosa' => 1]],
                ],
            ],
            [
                'clave' => 'hielo', 'nombre' => 'Cantidad de hielo', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 10,
                'descripcion' => 'Ajusta el hielo de la receta del tamaño elegido.',
                'opciones' => [
                    ['clave' => 'sin', 'nombre' => 'Sin hielo', 'factor' => 0],
                    ['clave' => 'poco', 'nombre' => 'Poco hielo', 'factor' => 0.5],
                    ['clave' => 'regular', 'nombre' => 'Hielo regular', 'factor' => 1],
                    ['clave' => 'extra', 'nombre' => 'Extra hielo', 'factor' => 1.5],
                ],
            ],
            [
                'clave' => 'temperatura', 'nombre' => 'Temperatura', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 11,
                'opciones' => [
                    ['clave' => 'tibia', 'nombre' => 'Tibia'],
                    ['clave' => 'regular', 'nombre' => 'Temperatura regular'],
                    ['clave' => 'extra-caliente', 'nombre' => 'Extra caliente'],
                ],
            ],
            [
                'clave' => 'espuma', 'nombre' => 'Espuma', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 12,
                'opciones' => [
                    ['clave' => 'sin', 'nombre' => 'Sin espuma'],
                    ['clave' => 'poca', 'nombre' => 'Poca espuma'],
                    ['clave' => 'regular', 'nombre' => 'Espuma regular'],
                    ['clave' => 'extra', 'nombre' => 'Extra espuma'],
                ],
            ],
            [
                'clave' => 'servicio', 'nombre' => 'Servir en', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 13,
                'opciones' => [
                    ['clave' => 'para-llevar', 'nombre' => 'Vaso para llevar'],
                    ['clave' => 'taza', 'nombre' => 'Taza'],
                ],
            ],
            [
                'clave' => 'preparacion-bebida', 'nombre' => 'Preparación', 'tipo' => TipoGrupoModificador::Multiple, 'orden' => 14,
                'opciones' => [
                    ['clave' => 'jarabe-aparte', 'nombre' => 'Jarabe aparte'],
                ],
            ],

            // Desayunos y sándwiches
            [
                'clave' => 'pan', 'nombre' => 'Tipo de pan', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 20,
                'descripcion' => 'Sustituye el pan del producto; algunos panes tienen cargo.',
                'opciones' => [
                    ['clave' => 'blanco', 'nombre' => 'Pan blanco', 'sustituto' => 'Pan blanco (porción)'],
                    ['clave' => 'integral', 'nombre' => 'Pan integral', 'sustituto' => 'Pan integral (porción)'],
                    ['clave' => 'brioche', 'nombre' => 'Pan brioche', 'precio' => 5, 'sustituto' => 'Pan brioche'],
                    ['clave' => 'ciabatta', 'nombre' => 'Ciabatta', 'precio' => 8, 'sustituto' => 'Pan ciabatta'],
                    ['clave' => 'biscuit', 'nombre' => 'Biscuit', 'precio' => 5, 'sustituto' => 'Biscuit'],
                    ['clave' => 'croissant', 'nombre' => 'Croissant de mantequilla', 'precio' => 10, 'sustituto' => 'Croissant de mantequilla'],
                    ['clave' => 'bagel', 'nombre' => 'Bagel', 'precio' => 8, 'sustituto' => 'Bagel'],
                ],
            ],
            [
                'clave' => 'queso', 'nombre' => 'Tipo de queso', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 21,
                'descripcion' => 'Sustituye el queso original por otro compatible.',
                'opciones' => [
                    ['clave' => 'cheddar', 'nombre' => 'Queso cheddar', 'sustituto' => 'Queso cheddar'],
                    ['clave' => 'mozzarella', 'nombre' => 'Queso mozzarella', 'sustituto' => 'Queso mozzarella'],
                    ['clave' => 'manchego', 'nombre' => 'Queso manchego', 'sustituto' => 'Queso manchego'],
                ],
            ],
            [
                'clave' => 'proteinas', 'nombre' => 'Proteínas adicionales', 'tipo' => TipoGrupoModificador::Multiple, 'orden' => 22,
                'opciones' => [
                    ['clave' => 'jamon', 'nombre' => 'Jamón', 'precio' => 12, 'consumos' => ['Jamón' => 40]],
                    ['clave' => 'tocino', 'nombre' => 'Tocino', 'precio' => 18, 'consumos' => ['Tocino' => 30]],
                    ['clave' => 'salchicha', 'nombre' => 'Salchicha', 'precio' => 15, 'consumos' => ['Salchicha' => 50]],
                    ['clave' => 'huevo', 'nombre' => 'Huevo', 'precio' => 12, 'consumos' => ['Huevo' => 1]],
                    ['clave' => 'pavo', 'nombre' => 'Pechuga de pavo', 'precio' => 18, 'consumos' => ['Pechuga de pavo' => 40]],
                    ['clave' => 'pollo-parrilla', 'nombre' => 'Pollo a la parrilla', 'precio' => 25, 'consumos' => ['Pollo a la parrilla' => 80]],
                    ['clave' => 'pollo-crujiente', 'nombre' => 'Pollo crujiente', 'precio' => 25, 'consumos' => ['Pollo empanizado' => 80]],
                    ['clave' => 'res', 'nombre' => 'Carne de res', 'precio' => 30, 'consumos' => ['Carne de res' => 80]],
                    ['clave' => 'pepperoni', 'nombre' => 'Pepperoni', 'precio' => 15, 'consumos' => ['Pepperoni' => 30]],
                ],
            ],
            [
                'clave' => 'quesos-extra', 'nombre' => 'Queso adicional', 'tipo' => TipoGrupoModificador::Multiple, 'orden' => 23,
                'opciones' => [
                    ['clave' => 'cheddar', 'nombre' => 'Queso cheddar', 'precio' => 10, 'consumos' => ['Queso cheddar' => 20]],
                    ['clave' => 'mozzarella', 'nombre' => 'Queso mozzarella', 'precio' => 12, 'consumos' => ['Queso mozzarella' => 25]],
                    ['clave' => 'manchego', 'nombre' => 'Queso manchego', 'precio' => 12, 'consumos' => ['Queso manchego' => 20]],
                    ['clave' => 'crema', 'nombre' => 'Queso crema', 'precio' => 12, 'consumos' => ['Queso crema' => 30]],
                ],
            ],
            [
                'clave' => 'vegetales', 'nombre' => 'Vegetales y complementos', 'tipo' => TipoGrupoModificador::Multiple, 'orden' => 24,
                'opciones' => [
                    ['clave' => 'aguacate', 'nombre' => 'Aguacate', 'precio' => 15, 'consumos' => ['Aguacate' => 40]],
                    ['clave' => 'lechuga', 'nombre' => 'Lechuga', 'precio' => 5, 'consumos' => ['Lechuga' => 15]],
                    ['clave' => 'tomate', 'nombre' => 'Tomate', 'precio' => 5, 'consumos' => ['Tomate' => 30]],
                    ['clave' => 'cebolla', 'nombre' => 'Cebolla', 'precio' => 5, 'consumos' => ['Cebolla' => 15]],
                    ['clave' => 'cebolla-caramelizada', 'nombre' => 'Cebolla caramelizada', 'precio' => 10, 'consumos' => ['Cebolla caramelizada' => 25]],
                    ['clave' => 'espinaca', 'nombre' => 'Espinaca', 'precio' => 8, 'consumos' => ['Espinaca' => 15]],
                    ['clave' => 'mantequilla', 'nombre' => 'Mantequilla', 'precio' => 5, 'consumos' => ['Mantequilla' => 5]],
                ],
            ],
            [
                'clave' => 'salsa-incluida', 'nombre' => 'Salsa incluida', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 25,
                'opciones' => [
                    ['clave' => 'chipotle', 'nombre' => 'Chipotle', 'sustituto' => 'Aderezo chipotle'],
                    ['clave' => 'buffalo', 'nombre' => 'Buffalo', 'sustituto' => 'Salsa buffalo'],
                    ['clave' => 'bbq', 'nombre' => 'BBQ', 'sustituto' => 'Salsa BBQ'],
                ],
            ],
            [
                'clave' => 'salsas', 'nombre' => 'Salsa o aderezo adicional', 'tipo' => TipoGrupoModificador::Multiple, 'orden' => 26,
                'descripcion' => 'Porción adicional; la salsa de la receta no se cobra de nuevo.',
                'opciones' => [
                    ['clave' => 'mayonesa', 'nombre' => 'Mayonesa', 'precio' => 10, 'consumos' => ['Mayonesa' => 15]],
                    ['clave' => 'mostaza', 'nombre' => 'Mostaza', 'precio' => 10, 'consumos' => ['Mostaza' => 15]],
                    ['clave' => 'bbq', 'nombre' => 'Salsa BBQ', 'precio' => 10, 'consumos' => ['Salsa BBQ' => 20]],
                    ['clave' => 'buffalo', 'nombre' => 'Salsa buffalo', 'precio' => 10, 'consumos' => ['Salsa buffalo' => 20]],
                    ['clave' => 'chipotle', 'nombre' => 'Aderezo chipotle', 'precio' => 10, 'consumos' => ['Aderezo chipotle' => 20]],
                    ['clave' => 'tomate', 'nombre' => 'Salsa de tomate', 'precio' => 10, 'consumos' => ['Salsa de tomate' => 20]],
                    ['clave' => 'pesto', 'nombre' => 'Pesto', 'precio' => 15, 'consumos' => ['Pesto' => 15]],
                ],
            ],
            [
                'clave' => 'tiras-adicionales', 'nombre' => 'Tiras adicionales', 'tipo' => TipoGrupoModificador::Cantidad, 'orden' => 27, 'max_por_opcion' => 3,
                'opciones' => [
                    ['clave' => 'tira-pollo', 'nombre' => 'Tira de pollo adicional', 'precio' => 25, 'consumos' => ['Pollo empanizado' => 60]],
                ],
            ],
            [
                'clave' => 'tostado', 'nombre' => 'Tostado del pan', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 28,
                'opciones' => [
                    ['clave' => 'sin-tostar', 'nombre' => 'Pan sin tostar'],
                    ['clave' => 'ligero', 'nombre' => 'Pan ligeramente tostado'],
                    ['clave' => 'regular', 'nombre' => 'Pan tostado regular'],
                    ['clave' => 'bien-tostado', 'nombre' => 'Pan bien tostado'],
                ],
            ],
            [
                'clave' => 'huevo', 'nombre' => 'Preparación del huevo', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 29,
                'opciones' => [
                    ['clave' => 'estilo-casa', 'nombre' => 'Huevo estilo de la casa'],
                    ['clave' => 'revuelto', 'nombre' => 'Huevo revuelto'],
                    ['clave' => 'cocido', 'nombre' => 'Huevo completamente cocido'],
                ],
            ],
            [
                'clave' => 'preparacion-alimento', 'nombre' => 'Preparación', 'tipo' => TipoGrupoModificador::Multiple, 'orden' => 30,
                'opciones' => [
                    ['clave' => 'aderezo-aparte', 'nombre' => 'Aderezo o salsa aparte'],
                    ['clave' => 'cortado', 'nombre' => 'Cortado a la mitad'],
                ],
            ],

            // Panadería y para llevar
            [
                'clave' => 'calentado', 'nombre' => 'Calentado', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 40,
                'opciones' => [
                    ['clave' => 'sin-calentar', 'nombre' => 'Sin calentar'],
                    ['clave' => 'calentado', 'nombre' => 'Calentado'],
                ],
            ],
            [
                'clave' => 'complementos-panaderia', 'nombre' => 'Complementos', 'tipo' => TipoGrupoModificador::Multiple, 'orden' => 41,
                'opciones' => [
                    ['clave' => 'mantequilla', 'nombre' => 'Mantequilla', 'precio' => 5, 'consumos' => ['Mantequilla' => 10]],
                    ['clave' => 'mermelada', 'nombre' => 'Mermelada de fresa', 'precio' => 8, 'consumos' => ['Mermelada de fresa' => 20]],
                    ['clave' => 'queso-crema', 'nombre' => 'Queso crema', 'precio' => 12, 'consumos' => ['Queso crema' => 30]],
                    ['clave' => 'cajeta', 'nombre' => 'Cajeta', 'precio' => 8, 'consumos' => ['Cajeta' => 20]],
                    ['clave' => 'salsa-chocolate', 'nombre' => 'Salsa de chocolate', 'precio' => 7, 'consumos' => ['Salsa de chocolate' => 15]],
                    ['clave' => 'crema-batida', 'nombre' => 'Crema batida', 'precio' => 7, 'consumos' => ['Crema batida' => 30]],
                ],
            ],
            [
                'clave' => 'sabor-bocado', 'nombre' => 'Sabores', 'tipo' => TipoGrupoModificador::Reparto, 'orden' => 42,
                'descripcion' => 'La suma de piezas debe igualar la capacidad elegida.',
                'opciones' => [
                    ['clave' => 'glaseado', 'nombre' => 'Glaseado', 'consumos' => ['Bocado glaseado' => 1]],
                    ['clave' => 'chocolate', 'nombre' => 'Chocolate', 'consumos' => ['Bocado de chocolate' => 1]],
                    ['clave' => 'vainilla', 'nombre' => 'Vainilla', 'consumos' => ['Bocado de vainilla' => 1]],
                    ['clave' => 'canela', 'nombre' => 'Canela', 'consumos' => ['Bocado de canela' => 1]],
                ],
            ],
            [
                'clave' => 'molienda', 'nombre' => 'Molienda', 'tipo' => TipoGrupoModificador::Unica, 'orden' => 46,
                'opciones' => [
                    ['clave' => 'grano', 'nombre' => 'En grano'],
                    ['clave' => 'molido', 'nombre' => 'Molido'],
                ],
            ],
        ];
    }
}
