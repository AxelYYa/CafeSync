<?php

namespace Database\Seeders;

use App\Enums\IlustracionProducto;
use App\Enums\TemperaturaProducto;
use App\Enums\TipoGrupoModificador;
use App\Enums\TipoProducto;
use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Donas (glaseadas, clásicas y premium), Bocados CaféSync, panadería y cajas. Las piezas horneadas no permiten
 * quitar ingredientes. Las cajas no tienen receta propia: cada pieza elegida descuenta la receta de su producto.
 */
class PanaderiaSeeder extends SemillaCatalogo
{
    public function run(): void
    {
        $donas = collect($this->donas())->map(fn (array $dona) => $this->registrarProducto($dona));

        foreach ($this->panaderia() as $producto) {
            $this->registrarProducto($producto);
        }

        $this->registrarCajas($donas->keyBy('slug'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function donas(): array
    {
        $dona = fn (string $nombre, int $precio, string $tipo, string $descripcion) => [
            'nombre' => $nombre, 'categoria' => "donas-{$tipo}", 'estacion' => 'Mostrador y vitrina', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Ambiente, 'ilustracion' => IlustracionProducto::Dona,
            'preparacion' => 'vitrina', 'precios' => ['Pieza' => $precio],
            'receta' => [$this->linea(Str::ucfirst(Str::lower($nombre)), 1)],
        ];

        return [
            $dona('Dona Glaseada Tradicional', 24, 'glaseadas', 'Dona esponjosa con glaseado de azúcar.'),
            $dona('Dona Glaseada de Miel', 24, 'glaseadas', 'Dona con glaseado de miel.'),
            $dona('Dona Glaseada de Maple', 27, 'glaseadas', 'Dona con glaseado sabor maple.'),
            $dona('Dona de Vainilla con Chispas', 27, 'clasicas', 'Dona con cobertura de vainilla y chispas de colores.'),
            $dona('Dona Cubierta de Chocolate', 27, 'clasicas', 'Dona con cobertura de chocolate.'),
            $dona('Dona Doble Chocolate', 29, 'clasicas', 'Dona de masa de chocolate con cobertura de chocolate.'),
            $dona('Dona Estilo Buñuelo', 29, 'premium', 'Dona crujiente espolvoreada con azúcar y canela, al estilo del buñuelo.'),
            $dona('Dona Trenzada de Canela', 29, 'premium', 'Masa trenzada con canela y glaseado ligero.'),
            $dona('Dona Rellena de Cajeta', 35, 'premium', 'Dona rellena de cajeta.'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function panaderia(): array
    {
        $pieza = fn (string $nombre, int $precio, string $insumo, string $descripcion, bool $calentable = true, array $tambienEn = []) => [
            'nombre' => $nombre, 'categoria' => 'panaderia', 'estacion' => 'Mostrador y vitrina', 'descripcion' => $descripcion,
            'temperatura' => TemperaturaProducto::Ambiente, 'calentable' => $calentable, 'ilustracion' => IlustracionProducto::Panaderia,
            'preparacion' => 'vitrina', 'precios' => ['Pieza' => $precio], 'tambien_en' => $tambienEn,
            'grupos' => $calentable ? ['calentado', 'complementos-panaderia'] : ['complementos-panaderia'],
            'receta' => [$this->linea($insumo, 1)],
        ];

        return [
            [
                'nombre' => 'Bocados CaféSync', 'categoria' => 'bocados', 'estacion' => 'Mostrador y vitrina',
                'descripcion' => 'Bocaditos de dona en sabores glaseado, chocolate, vainilla y canela; por pieza o en caja.',
                'tipo' => TipoProducto::Caja, 'temperatura' => TemperaturaProducto::Ambiente, 'ilustracion' => IlustracionProducto::Dona,
                'preparacion' => 'caja', 'precios' => ['1 pieza' => 8, 'Caja de 10' => 69, 'Caja de 20' => 119],
                'piezas' => ['1 pieza' => 1, 'Caja de 10' => 10, 'Caja de 20' => 20], 'grupos' => ['sabor-bocado'],
            ],
            $pieza('Chocolatín', 35, 'Chocolatín', 'Pan hojaldrado relleno de chocolate.'),
            $pieza('Muffin de Chispas de Chocolate', 32, 'Muffin de chispas de chocolate', 'Muffin esponjoso con chispas de chocolate.'),
            $pieza('Galleta de Amaranto', 30, 'Galleta de amaranto', 'Galleta crujiente de amaranto.', false),
            $pieza('Brownie de Chocolate CaféSync', 45, 'Brownie de chocolate', 'Brownie de chocolate de consistencia suave.', tambienEn: ['especialidades']),
        ];
    }

    /**
     * Cada caja es un producto con presentaciones de 6 y 12 piezas; sus opciones son las piezas que admite.
     *
     * @param  Collection<string, Producto>  $donas
     */
    private function registrarCajas(Collection $donas): void
    {
        $premium = Producto::query()->whereIn('slug', ['chocolatin', 'muffin-de-chispas-de-chocolate'])->get();

        $cajas = [
            ['caja-donas-glaseadas', 'Donas glaseadas', 'Caja de Donas Glaseadas', [102, 189], $donas->filter(fn (Producto $dona) => $dona->categoria->slug === 'donas-glaseadas')],
            ['caja-donas-clasicas', 'Donas clásicas', 'Caja de Donas Clásicas', [115, 214], $donas->filter(fn (Producto $dona) => $dona->categoria->slug === 'donas-clasicas')],
            ['caja-panaderia-premium', 'Piezas premium', 'Caja de Panadería Premium', [145, 249], $donas->filter(fn (Producto $dona) => $dona->categoria->slug === 'donas-premium')->merge($premium)],
        ];

        foreach ($cajas as $orden => [$clave, $nombreGrupo, $nombreCaja, [$precio6, $precio12], $piezas]) {
            $this->registrarGrupo([
                'clave' => $clave, 'nombre' => $nombreGrupo, 'tipo' => TipoGrupoModificador::Reparto, 'orden' => 43 + $orden,
                'descripcion' => 'Elige las piezas de la caja; la suma debe igualar su capacidad.',
                'opciones' => $piezas->values()->map(fn (Producto $producto) => ['clave' => $producto->slug, 'nombre' => $producto->nombre, 'producto' => $producto])->all(),
            ]);

            $this->registrarProducto([
                'nombre' => $nombreCaja, 'categoria' => 'cajas-panaderia', 'estacion' => 'Mostrador y vitrina',
                'descripcion' => "Caja de 6 o 12 piezas a elegir entre: {$piezas->pluck('nombre')->join(', ', ' y ')}.",
                'tipo' => TipoProducto::Caja, 'temperatura' => TemperaturaProducto::Ambiente, 'ilustracion' => IlustracionProducto::CajaPanaderia,
                'preparacion' => 'caja', 'precios' => ['Caja de 6' => $precio6, 'Caja de 12' => $precio12],
                'piezas' => ['Caja de 6' => 6, 'Caja de 12' => 12], 'grupos' => [$clave],
            ]);
        }
    }
}
