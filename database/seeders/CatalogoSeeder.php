<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Estacion;
use Illuminate\Support\Facades\DB;

/**
 * Catálogo de demostración de CaféSync (Sprint 5A, B-53): estaciones, categorías, insumos, personalizaciones y
 * los productos con sus presentaciones, recetas por tamaño, combos, cajas y especialidades. Precios en pesos
 * mexicanos; se pueden cambiar después desde la administración del catálogo. No ejecutar en producción.
 */
class CatalogoSeeder extends SemillaCatalogo
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->registrarEstaciones();
            $this->registrarCategorias();

            $this->call([
                InsumosSeeder::class,
                ModificadoresSeeder::class,
                BebidasSeeder::class,
                AlimentosSeeder::class,
                PanaderiaSeeder::class,
            ]);
        });
    }

    private function registrarEstaciones(): void
    {
        $estaciones = [
            'Barra caliente' => 'Espresso, cafés de filtro, tés y bebidas calientes.',
            'Barra fría' => 'Cafés fríos, granizados, frappés, cold brew y refrescantes.',
            'Cocina' => 'Desayunos, sándwiches y acompañamientos.',
            'Mostrador y vitrina' => 'Panadería, cajas, bebidas envasadas y café en bolsa.',
        ];

        foreach ($estaciones as $nombre => $descripcion) {
            Estacion::updateOrCreate(['nombre' => $nombre], ['descripcion' => $descripcion, 'activa' => true]);
        }
    }

    private function registrarCategorias(): void
    {
        $categorias = [
            ['bebidas', 'Bebidas', null, 'Bebidas calientes, frías y envasadas.'],
            ['capuchinos', 'Capuchinos', 'bebidas', null],
            ['lattes', 'Lattes', 'bebidas', null],
            ['cafes-tradicionales', 'Cafés tradicionales y especiales', 'bebidas', null],
            ['espresso', 'Espresso', 'bebidas', null],
            ['calientes-especiales', 'Bebidas calientes especiales', 'bebidas', 'Chocolates, chai y matcha.'],
            ['tes-infusiones', 'Tés e infusiones', 'bebidas', null],
            ['cafes-frios', 'Cafés y bebidas frías', 'bebidas', null],
            ['granizados', 'Granizados CaféSync', 'bebidas', 'Bebidas licuadas que siempre llevan café.'],
            ['frappes', 'Frappés', 'bebidas', 'Bebidas licuadas de base cremosa sin café.'],
            ['cold-brew', 'Cold Brew', 'bebidas', null],
            ['refrescantes', 'Bebidas refrescantes', 'bebidas', null],
            ['energeticas-embotelladas', 'Energéticas y embotelladas', 'bebidas', null],
            ['alimentos', 'Alimentos', null, null],
            ['desayunos', 'Desayunos', 'alimentos', null],
            ['sandwiches', 'Sándwiches y alimentos', 'alimentos', null],
            ['acompanamientos', 'Acompañamientos', 'alimentos', null],
            ['panaderia-reposteria', 'Panadería y repostería', null, null],
            ['donas', 'Donas', 'panaderia-reposteria', null],
            ['donas-glaseadas', 'Donas glaseadas', 'donas', null],
            ['donas-clasicas', 'Donas clásicas', 'donas', null],
            ['donas-premium', 'Donas premium', 'donas', null],
            ['bocados', 'Bocados CaféSync', 'panaderia-reposteria', 'Bocaditos de dona por pieza o en caja.'],
            ['panaderia', 'Panadería', 'panaderia-reposteria', null],
            ['cajas-panaderia', 'Cajas y paquetes de panadería', 'panaderia-reposteria', null],
            ['para-llevar', 'Para llevar y consumo grupal', null, null],
            ['especialidades', 'Especialidades CaféSync', null, 'Productos de la casa, destacados en el menú.'],
        ];

        foreach ($categorias as $orden => [$slug, $nombre, $padre, $descripcion]) {
            Categoria::updateOrCreate(['slug' => $slug], [
                'nombre' => $nombre,
                'id_categoria_padre' => $padre !== null ? $this->categoria($padre)->id_categoria : null,
                'descripcion' => $descripcion,
                'orden' => $orden,
                'destacada' => $slug === 'especialidades',
                'activa' => true,
            ]);
        }
    }
}
