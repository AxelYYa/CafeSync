<?php

namespace App\Services\Catalogo;

use App\Enums\TamanoBebida;
use App\Exceptions\ReglaNegocioException;
use App\Models\GrupoModificador;
use App\Models\Presentacion;
use App\Models\Producto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Administración del catálogo por el gerente (Sprint 5A, B-57): datos del producto, foto, presentaciones con su
 * precio y personalizaciones que admite. Las recetas por presentación se guardan con `RecetaService`.
 * Los productos no se borran (las ventas los referencian): se desactivan.
 */
class ProductoAdminService
{
    /**
     * @param  array<string, mixed>  $datos  Campos validados del formulario.
     * @param  list<array{id_presentacion?: ?int, nombre: string, tamano?: ?string, precio: string, piezas?: ?int, activa?: bool}>  $presentaciones
     * @param  array<int, array{id_opcion_predeterminada?: ?int}>  $grupos  id_grupo => opciones del grupo en este producto.
     *
     * @throws ReglaNegocioException
     */
    public function guardar(?Producto $producto, array $datos, array $presentaciones, array $grupos, ?UploadedFile $foto = null, bool $quitarFoto = false): Producto
    {
        $presentaciones = array_values(array_filter($presentaciones, fn (array $presentacion) => filled($presentacion['nombre'] ?? null)));

        if ($presentaciones === []) {
            throw new ReglaNegocioException('El producto necesita al menos una presentación con precio.');
        }

        if (count(array_unique(array_map(fn ($p) => Str::lower(trim($p['nombre'])), $presentaciones))) !== count($presentaciones)) {
            throw new ReglaNegocioException('Dos presentaciones no pueden llamarse igual.');
        }

        return DB::transaction(function () use ($producto, $datos, $presentaciones, $grupos, $foto, $quitarFoto): Producto {
            $producto ??= new Producto(['slug' => $this->slugDisponible($datos['nombre'])]);
            $producto->fill([...$datos, 'precio' => $presentaciones[0]['precio']])->save();

            $this->guardarFoto($producto, $foto, $quitarFoto);
            $this->guardarPresentaciones($producto, $presentaciones);
            $this->guardarGrupos($producto, $grupos);

            return $producto->fresh(['presentaciones', 'gruposModificadores']);
        });
    }

    /**
     * @param  list<array{id_presentacion?: ?int, nombre: string, tamano?: ?string, precio: string, piezas?: ?int, activa?: bool}>  $presentaciones
     */
    private function guardarPresentaciones(Producto $producto, array $presentaciones): void
    {
        foreach ($presentaciones as $orden => $datos) {
            $presentacion = isset($datos['id_presentacion'])
                ? Presentacion::query()->where('id_producto', $producto->id_producto)->findOrFail($datos['id_presentacion'])
                : new Presentacion(['id_producto' => $producto->id_producto]);

            $presentacion->fill([
                'nombre' => trim($datos['nombre']),
                'tamano' => isset($datos['tamano']) && $datos['tamano'] !== '' ? TamanoBebida::from($datos['tamano']) : null,
                'precio' => $datos['precio'],
                'piezas' => $datos['piezas'] ?? $presentacion->piezas,
                'predeterminada' => $orden === 0,
                'orden' => $orden,
                'activa' => (bool) ($datos['activa'] ?? true),
            ])->save();
        }
    }

    /**
     * @param  array<int, array{id_opcion_predeterminada?: ?int}>  $grupos
     *
     * @throws ReglaNegocioException
     */
    private function guardarGrupos(Producto $producto, array $grupos): void
    {
        $validos = GrupoModificador::query()->with('opciones')->whereIn('id_grupo', array_keys($grupos))->get()->keyBy('id_grupo');
        $actuales = $producto->gruposModificadores()->get()->keyBy('id_grupo');
        $asignacion = [];

        foreach ($grupos as $idGrupo => $datos) {
            $grupo = $validos[$idGrupo] ?? throw new ReglaNegocioException('Uno de los grupos de personalización no existe.');
            $predeterminada = isset($datos['id_opcion_predeterminada']) && $datos['id_opcion_predeterminada'] !== '' ? (int) $datos['id_opcion_predeterminada'] : null;

            if ($predeterminada !== null) {
                $opcion = $grupo->opciones->firstWhere('id_opcion', $predeterminada) ?? throw new ReglaNegocioException("La opción predeterminada no pertenece a {$grupo->nombre}.");

                if (bccomp((string) $opcion->precio, '0', 2) !== 0) {
                    throw new ReglaNegocioException("La opción predeterminada de {$grupo->nombre} debe costar $0: se aplica sola en cada venta.");
                }
            }

            $actual = $actuales->get($idGrupo)?->pivot;
            $asignacion[$idGrupo] = [
                'obligatorio' => (bool) ($actual?->obligatorio ?? false),
                'id_opcion_predeterminada' => $predeterminada,
                'max_por_opcion' => $actual?->max_por_opcion,
                'orden' => $grupo->orden,
            ];
        }

        $producto->gruposModificadores()->sync($asignacion);
    }

    private function guardarFoto(Producto $producto, ?UploadedFile $foto, bool $quitarFoto): void
    {
        if (($foto !== null || $quitarFoto) && $producto->imagen_ruta !== null) {
            Storage::disk('public')->delete($producto->imagen_ruta);
            $producto->imagen_ruta = null;
        }

        if ($foto !== null) {
            $producto->imagen_ruta = $foto->storeAs('productos', $producto->slug.'-'.Str::lower(Str::random(6)).'.'.$foto->extension(), 'public');
        }

        $producto->save();
    }

    private function slugDisponible(string $nombre): string
    {
        $base = Str::slug($nombre);
        $slug = $base;
        $intento = 2;

        while (Producto::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-".$intento++;
        }

        return $slug;
    }
}
