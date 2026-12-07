<?php

namespace Database\Seeders;

use App\Enums\CompatibilidadLeche;
use App\Enums\IlustracionProducto;
use App\Enums\TamanoBebida;
use App\Enums\TemperaturaProducto;
use App\Enums\TipoGrupoModificador;
use App\Enums\TipoProducto;
use App\Models\Categoria;
use App\Models\DetalleReceta;
use App\Models\Estacion;
use App\Models\GrupoModificador;
use App\Models\Ingrediente;
use App\Models\OpcionIngrediente;
use App\Models\OpcionModificador;
use App\Models\PlantillaCombo;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Base de las semillas del catálogo: registra productos con sus presentaciones, recetas por tamaño, grupos de
 * personalización y exclusiones a partir de definiciones de datos. Todas las operaciones son idempotentes:
 * volver a ejecutar la semilla actualiza los registros sin duplicarlos y conserva las existencias de inventario.
 *
 * @phpstan-type Linea array{insumo: string, cantidad: int|float|list<int|float>, grupo: ?string, removible: bool}
 * @phpstan-type DefinicionProducto array{
 *     nombre: string,
 *     categoria: string,
 *     estacion: string,
 *     descripcion: string,
 *     temperatura: TemperaturaProducto,
 *     ilustracion: IlustracionProducto,
 *     preparacion: string,
 *     precios: list<int|float>|array<string, int|float>,
 *     receta?: list<Linea>,
 *     tipo?: TipoProducto,
 *     leche?: CompatibilidadLeche,
 *     calentable?: bool,
 *     grupos?: list<string>,
 *     excluir?: list<string>,
 *     panes?: list<string>,
 *     max?: array<string, int>,
 *     piezas?: array<string, int>,
 *     combo?: string,
 *     tambien_en?: list<string>
 * }
 * @phpstan-type DefinicionGrupo array{
 *     clave: string,
 *     nombre: string,
 *     tipo: TipoGrupoModificador,
 *     orden: int,
 *     descripcion?: string,
 *     max_por_opcion?: int,
 *     max_seleccion?: int,
 *     opciones: list<array{clave: string, nombre: string, precio?: int|float, factor?: float, sustituto?: string, producto?: Producto, consumos?: array<string, int|float>}>
 * }
 */
abstract class SemillaCatalogo extends Seeder
{
    /**
     * Opción que se aplica cuando el cajero no elige nada en un grupo de opción única. Todas cuestan $0.
     *
     * @var array<string, string>
     */
    protected const PREDETERMINADAS = [
        'leche' => 'entera',
        'leche-opcional' => 'sin-leche',
        'tipo-cafe' => 'regular',
        'cold-foam' => 'sin-cold-foam',
        'hielo' => 'regular',
        'temperatura' => 'regular',
        'espuma' => 'regular',
        'servicio' => 'para-llevar',
        'tostado' => 'regular',
        'huevo' => 'estilo-casa',
        'calentado' => 'sin-calentar',
        'molienda' => 'grano',
        'salsa-incluida' => 'chipotle',
    ];

    /**
     * Grupos en los que el producto siempre lleva una opción.
     *
     * @var list<string>
     */
    protected const OBLIGATORIOS = ['leche'];

    /**
     * Pasos de preparación por tipo de producto; se muestran en el Help Mode del KDS junto con las cantidades.
     *
     * @var array<string, list<string>>
     */
    protected const PASOS = [
        'capuchino' => [
            'Extraer el espresso en la taza o vaso.',
            'Agregar el jarabe de la receta y los jarabes adicionales.',
            'Vaporizar la leche elegida a 60–65 °C incorporando bastante aire.',
            'Verter la leche y terminar con una capa gruesa de espuma y los toppings.',
        ],
        'espresso-leche' => [
            'Extraer el espresso en la taza o vaso.',
            'Agregar los jarabes o salsas de la receta y los adicionales.',
            'Vaporizar la leche elegida a 60–65 °C con la espuma indicada.',
            'Verter la leche sobre el espresso y terminar con los toppings.',
        ],
        'leche-sin-cafe' => [
            'Mezclar la base de la bebida con los jarabes de la receta.',
            'Vaporizar la leche elegida a 60–65 °C.',
            'Integrar la leche con la base y terminar con los toppings.',
        ],
        'filtrado' => [
            'Moler el café al punto de filtrado.',
            'Preparar con agua a 92–96 °C.',
            'Servir y agregar la leche, los jarabes o los endulzantes solicitados.',
        ],
        'americano' => [
            'Servir el agua caliente en el vaso.',
            'Extraer el espresso sobre el agua.',
            'Agregar la leche o los jarabes solicitados.',
        ],
        'olla' => [
            'Hervir el agua con el piloncillo y la canela.',
            'Agregar el café molido, apagar y dejar reposar 4 minutos.',
            'Colar y servir.',
        ],
        'espresso' => [
            'Moler y dosificar el café en el portafiltro.',
            'Compactar de forma pareja.',
            'Extraer durante 25 a 30 segundos y servir de inmediato.',
        ],
        'te' => [
            'Calentar el agua (80 °C para té verde; 95 °C para las demás variedades).',
            'Infusionar el sobre de 3 a 5 minutos y retirarlo.',
            'Agregar la leche o los endulzantes solicitados.',
        ],
        'frio-espresso' => [
            'Llenar el vaso con el hielo indicado.',
            'Agregar la leche elegida y los jarabes.',
            'Extraer el espresso y verterlo encima.',
            'Terminar con cold foam o toppings si se pidieron.',
        ],
        'frio-sin-cafe' => [
            'Mezclar la base de la bebida con los jarabes.',
            'Agregar la leche elegida y mezclar.',
            'Servir sobre el hielo indicado y terminar con cold foam o toppings.',
        ],
        'cafe-helado' => [
            'Llenar el vaso con el hielo indicado.',
            'Agregar el café o el espresso y el agua.',
            'Agregar leche, jarabes o cold foam si se pidieron.',
        ],
        'licuado' => [
            'Colocar en la licuadora la leche, la base, los jarabes y el café si la receta lo lleva.',
            'Agregar el hielo indicado y licuar hasta obtener una textura uniforme.',
            'Servir y terminar con crema batida y coberturas.',
        ],
        'cold-brew' => [
            'Llenar el vaso con el hielo indicado.',
            'Agregar el concentrado cold brew, el agua y los jarabes.',
            'Terminar con leche, cold foam o coberturas según la receta.',
        ],
        'refrescante' => [
            'Llenar el vaso con el hielo indicado.',
            'Agregar los concentrados, el jugo y los jarabes.',
            'Completar con agua o agua mineral y mezclar suavemente.',
        ],
        'energizante' => [
            'Llenar el vaso con el hielo indicado.',
            'Agregar el concentrado o la fruta.',
            'Abrir la bebida energética frente al cliente y verterla.',
        ],
        'envasado' => [
            'Tomar la pieza del refrigerador.',
            'Entregarla cerrada al cliente.',
        ],
        'desayuno' => [
            'Hornear o tostar el pan al punto indicado.',
            'Cocinar el huevo al estilo pedido y calentar la proteína en la plancha.',
            'Armar con los ingredientes que no se quitaron y agregar los adicionales.',
            'Revisar el comentario del renglón antes de entregar.',
        ],
        'sandwich' => [
            'Abrir y tostar el pan al punto indicado.',
            'Calentar la proteína en la plancha.',
            'Armar con los ingredientes que no se quitaron y los adicionales; prensar si es panini.',
            'Cortar a la mitad o servir la salsa aparte si se pidió.',
        ],
        'tiras' => [
            'Freír las tiras de pollo a 175 °C durante 4 a 5 minutos.',
            'Escurrir y servir con la salsa elegida (aparte si se pidió).',
        ],
        'freidora' => [
            'Freír a 175 °C hasta dorar (hash brown 3 minutos; papas gajo 5 minutos).',
            'Escurrir, sazonar y servir.',
        ],
        'vitrina' => [
            'Tomar la pieza de la vitrina con pinzas.',
            'Calentar 20 segundos si el cliente lo pidió.',
            'Servir con los complementos solicitados.',
        ],
        'caja' => [
            'Armar la caja con las piezas y sabores seleccionados.',
            'Verificar que el número de piezas coincida con la caja.',
            'Cerrar la caja y entregarla.',
        ],
        'para-llevar-cafe' => [
            'Preparar 2.4 L de café en la cafetera de filtro.',
            'Vaciar el café en el contenedor térmico.',
            'Incluir 12 vasos, 12 tapas, 12 agitadores, azúcar y leche.',
        ],
        'bolsa-cafe' => [
            'Pesar 340 g de café de la casa.',
            'Moler al punto pedido o dejarlo en grano.',
            'Empacar en la bolsa y sellarla.',
        ],
    ];

    /**
     * @var array<string, Ingrediente>
     */
    private array $insumos = [];

    /**
     * @var array<string, GrupoModificador>
     */
    private array $grupos = [];

    /**
     * @var array<string, Categoria>
     */
    private array $categorias = [];

    /**
     * @var array<string, Estacion>
     */
    private array $estaciones = [];

    private ?int $idGerente = null;

    /**
     * Línea de receta. La cantidad es un número o una lista con la cantidad de chico, mediano y grande.
     *
     * @param  int|float|list<int|float>  $cantidad
     * @return Linea
     */
    protected function linea(string $insumo, int|float|array $cantidad, ?string $grupo = null, bool $removible = false): array
    {
        return ['insumo' => $insumo, 'cantidad' => $cantidad, 'grupo' => $grupo, 'removible' => $removible];
    }

    /**
     * @param  DefinicionProducto  $datos
     */
    protected function registrarProducto(array $datos): Producto
    {
        $presentaciones = $this->presentacionesDe($datos);
        $tipo = $datos['tipo'] ?? TipoProducto::Preparado;

        $producto = Producto::updateOrCreate(
            ['slug' => Str::slug($datos['nombre'])],
            [
                'nombre' => $datos['nombre'],
                'id_estacion' => $this->estacion($datos['estacion'])->id_estacion,
                'id_categoria' => $this->categoria($datos['categoria'])->id_categoria,
                'descripcion' => $datos['descripcion'],
                'tipo' => $tipo,
                'compatibilidad_leche' => $datos['leche'] ?? CompatibilidadLeche::NoAplica,
                'temperatura' => $datos['temperatura'],
                'calentable' => $datos['calentable'] ?? false,
                'ilustracion' => $datos['ilustracion'],
                'precio' => $presentaciones[0]['precio'],
                'activo' => true,
            ]
        );

        foreach ($presentaciones as $orden => $datosPresentacion) {
            $presentacion = Presentacion::updateOrCreate(
                ['id_producto' => $producto->id_producto, 'nombre' => $datosPresentacion['nombre']],
                [
                    'tamano' => $datosPresentacion['tamano'],
                    'precio' => $datosPresentacion['precio'],
                    'es_combo' => $datosPresentacion['plantilla'] !== null,
                    'id_plantilla_combo' => $datosPresentacion['plantilla'],
                    'piezas' => $datosPresentacion['piezas'],
                    'predeterminada' => $orden === 0,
                    'orden' => $orden,
                    'activa' => true,
                ]
            );

            if (! $presentacion->es_combo && $tipo !== TipoProducto::Caja) {
                $this->registrarReceta($presentacion, $datos['receta'] ?? [], $datosPresentacion['indice'], $datos['preparacion']);
            }
        }

        $producto->categorias()->sync(collect($datos['tambien_en'] ?? [])
            ->mapWithKeys(fn (string $slug, int $orden) => [$this->categoria($slug)->id_categoria => ['orden' => $orden]])
            ->all());

        $this->asignarGrupos($producto, $datos);

        return $producto;
    }

    /**
     * @param  DefinicionGrupo  $datos
     */
    protected function registrarGrupo(array $datos): GrupoModificador
    {
        $grupo = GrupoModificador::updateOrCreate(
            ['clave' => $datos['clave']],
            [
                'nombre' => $datos['nombre'],
                'tipo' => $datos['tipo'],
                'descripcion' => $datos['descripcion'] ?? null,
                'min_seleccion' => 0,
                'max_seleccion' => $datos['max_seleccion'] ?? null,
                'max_por_opcion' => $datos['max_por_opcion'] ?? 1,
                'orden' => $datos['orden'],
                'activo' => true,
            ]
        );

        foreach ($datos['opciones'] as $orden => $datosOpcion) {
            $opcion = OpcionModificador::updateOrCreate(
                ['id_grupo' => $grupo->id_grupo, 'clave' => $datosOpcion['clave']],
                [
                    'nombre' => $datosOpcion['nombre'],
                    'precio' => $datosOpcion['precio'] ?? 0,
                    'factor' => $datosOpcion['factor'] ?? null,
                    'id_ingrediente_sustituto' => isset($datosOpcion['sustituto']) ? $this->insumo($datosOpcion['sustituto'])->id_ingrediente : null,
                    'id_producto' => ($datosOpcion['producto'] ?? null)?->id_producto,
                    'orden' => $orden,
                    'activa' => true,
                ]
            );

            $consumos = collect($datosOpcion['consumos'] ?? [])->mapWithKeys(fn (int|float $cantidad, string $insumo) => [$this->insumo($insumo)->id_ingrediente => $cantidad]);

            foreach ($consumos as $idIngrediente => $cantidad) {
                OpcionIngrediente::updateOrCreate(
                    ['id_opcion' => $opcion->id_opcion, 'id_ingrediente' => $idIngrediente],
                    ['cantidad' => $this->cantidad($cantidad)]
                );
            }

            $opcion->consumos()->whereNotIn('id_ingrediente', $consumos->keys())->delete();
        }

        unset($this->grupos[$grupo->clave]);

        return $grupo;
    }

    protected function insumo(string $nombre): Ingrediente
    {
        return $this->insumos[$nombre] ??= Ingrediente::query()->where('nombre', $nombre)->first()
            ?? throw new RuntimeException("El insumo «{$nombre}» no existe; agrégalo en InsumosSeeder.");
    }

    protected function grupo(string $clave): GrupoModificador
    {
        return $this->grupos[$clave] ??= GrupoModificador::query()->with('opciones')->where('clave', $clave)->first()
            ?? throw new RuntimeException("El grupo de personalización «{$clave}» no existe; agrégalo en ModificadoresSeeder.");
    }

    protected function opcion(string $grupo, string $clave): OpcionModificador
    {
        return $this->grupo($grupo)->opciones->firstWhere('clave', $clave)
            ?? throw new RuntimeException("La opción «{$clave}» no existe en el grupo «{$grupo}».");
    }

    protected function categoria(string $slug): Categoria
    {
        return $this->categorias[$slug] ??= Categoria::query()->where('slug', $slug)->first()
            ?? throw new RuntimeException("La categoría «{$slug}» no existe; agrégala en CatalogoSeeder.");
    }

    protected function estacion(string $nombre): Estacion
    {
        return $this->estaciones[$nombre] ??= Estacion::query()->where('nombre', $nombre)->first()
            ?? throw new RuntimeException("La estación «{$nombre}» no existe; agrégala en CatalogoSeeder.");
    }

    protected function presentacion(string $producto, string $nombre): Presentacion
    {
        return Presentacion::query()
            ->whereHas('producto', fn ($productos) => $productos->where('slug', Str::slug($producto)))
            ->where('nombre', $nombre)
            ->firstOrFail();
    }

    /**
     * @param  DefinicionProducto  $datos
     * @return list<array{nombre: string, tamano: ?TamanoBebida, precio: string, indice: int, piezas: ?int, plantilla: ?int}>
     */
    private function presentacionesDe(array $datos): array
    {
        $precios = $datos['precios'];

        if (array_is_list($precios)) {
            if (count($precios) !== count(TamanoBebida::cases())) {
                throw new RuntimeException("{$datos['nombre']}: indica un precio por cada tamaño (chico, mediano y grande).");
            }

            return array_map(fn (TamanoBebida $tamano, int $indice) => [
                'nombre' => $tamano->etiqueta(),
                'tamano' => $tamano,
                'precio' => $this->precio($precios[$indice]),
                'indice' => $indice,
                'piezas' => null,
                'plantilla' => null,
            ], TamanoBebida::cases(), array_keys(TamanoBebida::cases()));
        }

        $presentaciones = [];

        foreach ($precios as $nombre => $precio) {
            $esCombo = $nombre === 'Combo';

            if ($esCombo && ! isset($datos['combo'])) {
                throw new RuntimeException("{$datos['nombre']}: la presentación Combo necesita una plantilla de combo.");
            }

            $presentaciones[] = [
                'nombre' => $nombre,
                'tamano' => null,
                'precio' => $this->precio($precio),
                'indice' => 0,
                'piezas' => $datos['piezas'][$nombre] ?? null,
                'plantilla' => $esCombo ? $this->plantillaCombo($datos['combo']) : null,
            ];
        }

        return $presentaciones;
    }

    private function plantillaCombo(string $nombre): int
    {
        return PlantillaCombo::query()->where('nombre', $nombre)->value('id_plantilla_combo')
            ?? throw new RuntimeException("La plantilla de combo «{$nombre}» no existe.");
    }

    /**
     * @param  list<Linea>  $lineas
     */
    private function registrarReceta(Presentacion $presentacion, array $lineas, int $indice, string $preparacion): void
    {
        if ($lineas === []) {
            throw new RuntimeException("{$presentacion->producto->nombre} necesita una receta.");
        }

        $receta = Receta::updateOrCreate(
            ['id_producto' => $presentacion->id_producto, 'id_presentacion' => $presentacion->id_presentacion, 'version' => 1],
            [
                'instrucciones' => implode("\n", self::PASOS[$preparacion] ?? throw new RuntimeException("No hay pasos para «{$preparacion}».")),
                'activa' => true,
                'id_usuario_creador' => $this->idGerente ??= Usuario::query()->where('username', 'gerente')->value('id_usuario'),
            ]
        );

        $ingredientes = [];

        foreach ($lineas as $orden => $linea) {
            $cantidad = is_array($linea['cantidad']) ? $linea['cantidad'][$indice] : $linea['cantidad'];
            $idIngrediente = $this->insumo($linea['insumo'])->id_ingrediente;
            $ingredientes[] = $idIngrediente;

            DetalleReceta::updateOrCreate(
                ['id_receta' => $receta->id_receta, 'id_ingrediente' => $idIngrediente],
                [
                    'cantidad' => $this->cantidad($cantidad),
                    'removible' => $linea['removible'],
                    'id_grupo_sustitucion' => $linea['grupo'] !== null ? $this->grupo($linea['grupo'])->id_grupo : null,
                    'orden' => $orden,
                ]
            );
        }

        $receta->detalles()->whereNotIn('id_ingrediente', $ingredientes)->delete();
    }

    /**
     * Asigna los grupos de personalización del producto y excluye las opciones que no le corresponden: las de
     * `excluir` («grupo.opción»), los panes fuera de `panes` y la opción que repetiría el pan o el queso de su receta.
     *
     * @param  DefinicionProducto  $datos
     */
    private function asignarGrupos(Producto $producto, array $datos): void
    {
        $asignados = [];
        $excluidas = [];

        foreach ($datos['grupos'] ?? [] as $clave) {
            $grupo = $this->grupo($clave);
            $asignados[$grupo->id_grupo] = [
                'obligatorio' => in_array($clave, self::OBLIGATORIOS, true),
                'id_opcion_predeterminada' => isset(self::PREDETERMINADAS[$clave]) ? $this->opcion($clave, self::PREDETERMINADAS[$clave])->id_opcion : null,
                'max_por_opcion' => $datos['max'][$clave] ?? null,
                'orden' => $grupo->orden,
            ];
        }

        foreach ($datos['excluir'] ?? [] as $referencia) {
            [$grupo, $clave] = explode('.', $referencia, 2);
            $excluidas[] = $this->opcion($grupo, $clave)->id_opcion;
        }

        if (isset($datos['panes'])) {
            foreach ($this->grupo('pan')->opciones as $opcion) {
                if (! in_array($opcion->clave, $datos['panes'], true)) {
                    $excluidas[] = $opcion->id_opcion;
                }
            }
        }

        foreach ($datos['receta'] ?? [] as $linea) {
            if (in_array($linea['grupo'], ['pan', 'queso'], true)) {
                $propia = $this->grupo($linea['grupo'])->opciones->firstWhere('id_ingrediente_sustituto', $this->insumo($linea['insumo'])->id_ingrediente);
                $excluidas[] = $propia?->id_opcion;
            }
        }

        $producto->gruposModificadores()->sync($asignados);
        $producto->opcionesExcluidas()->sync(array_values(array_unique(array_filter($excluidas))));
    }

    private function precio(int|float $precio): string
    {
        return number_format($precio, 2, '.', '');
    }

    private function cantidad(int|float $cantidad): string
    {
        return number_format($cantidad, 3, '.', '');
    }
}
