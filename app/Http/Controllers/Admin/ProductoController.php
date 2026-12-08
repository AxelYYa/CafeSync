<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompatibilidadLeche;
use App\Enums\IlustracionProducto;
use App\Enums\TamanoBebida;
use App\Enums\TemperaturaProducto;
use App\Enums\TipoProducto;
use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Estacion;
use App\Models\GrupoModificador;
use App\Models\Producto;
use App\Services\Catalogo\ProductoAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Administración de productos (solo gerente): datos, foto, presentaciones con precio y personalizaciones que admite.
 */
class ProductoController extends Controller
{
    public function __construct(private readonly ProductoAdminService $productos) {}

    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'],
            'categoria' => ['nullable', 'integer'],
            'estado' => ['nullable', Rule::in(['activos', 'inactivos'])],
        ]);

        return view('admin.productos.index', [
            'productos' => Producto::query()
                ->with(['categoria', 'estacion', 'presentaciones'])
                ->when($filtros['buscar'] ?? null, fn ($consulta, $texto) => $consulta->where('nombre', 'like', "%{$texto}%"))
                ->when($filtros['categoria'] ?? null, fn ($consulta, $id) => $consulta->where(fn ($q) => $q->where('id_categoria', $id)->orWhereHas('categoria', fn ($c) => $c->where('id_categoria_padre', $id))))
                ->when(($filtros['estado'] ?? null) === 'activos', fn ($consulta) => $consulta->where('activo', true))
                ->when(($filtros['estado'] ?? null) === 'inactivos', fn ($consulta) => $consulta->where('activo', false))
                ->orderBy('nombre')
                ->paginate(25)
                ->withQueryString(),
            'categorias' => Categoria::query()->whereNull('id_categoria_padre')->orderBy('orden')->get(),
            'filtros' => $filtros,
        ]);
    }

    public function create(): View
    {
        return view('admin.productos.create', $this->opcionesFormulario(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $producto = $this->guardar($request, null);

        return redirect()->route('admin.productos.edit', $producto)->with('estado', "Producto {$producto->nombre} creado. Ahora captura su receta por presentación.");
    }

    public function edit(Producto $producto): View
    {
        return view('admin.productos.edit', $this->opcionesFormulario($producto->load(['presentaciones', 'gruposModificadores'])));
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $producto = $this->guardar($request, $producto);

        return redirect()->route('admin.productos.edit', $producto)->with('estado', 'Producto actualizado.');
    }

    private function guardar(Request $request, ?Producto $producto): Producto
    {
        $request->merge(['nombre' => trim((string) $request->input('nombre')), 'activo' => $request->boolean('activo'), 'calentable' => $request->boolean('calentable')]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:120', Rule::unique('productos', 'nombre')->ignore($producto?->id_producto, 'id_producto')],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'id_categoria' => ['required', 'integer', 'exists:categorias,id_categoria'],
            'id_estacion' => ['required', 'integer', 'exists:estaciones,id_estacion'],
            'tipo' => ['required', Rule::enum(TipoProducto::class)],
            'compatibilidad_leche' => ['required', Rule::enum(CompatibilidadLeche::class)],
            'temperatura' => ['required', Rule::enum(TemperaturaProducto::class)],
            'ilustracion' => ['nullable', Rule::enum(IlustracionProducto::class)],
            'calentable' => ['boolean'],
            'activo' => ['boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'quitar_foto' => ['nullable', 'boolean'],
            'presentaciones' => ['required', 'array', 'min:1', 'max:10'],
            'presentaciones.*.id_presentacion' => ['nullable', 'integer'],
            'presentaciones.*.nombre' => ['nullable', 'string', 'max:40'],
            'presentaciones.*.tamano' => ['nullable', Rule::enum(TamanoBebida::class)],
            'presentaciones.*.precio' => ['nullable', 'required_with:presentaciones.*.nombre', 'numeric', 'min:0', 'max:10000'],
            'presentaciones.*.piezas' => ['nullable', 'integer', 'min:1', 'max:50'],
            'presentaciones.*.activa' => ['nullable', 'boolean'],
            'grupos' => ['nullable', 'array'],
            'grupos.*.incluir' => ['nullable', 'boolean'],
            'grupos.*.id_opcion_predeterminada' => ['nullable', 'integer'],
        ], [
            'foto.max' => 'La foto debe pesar 2 MB como máximo.',
            'foto.mimes' => 'La foto debe ser JPG, PNG o WebP.',
            'presentaciones.*.precio.required_with' => 'Cada presentación necesita su precio.',
        ]);

        $grupos = collect($datos['grupos'] ?? [])->filter(fn (array $grupo) => (bool) ($grupo['incluir'] ?? false))->all();
        $generales = collect($datos)->only(['nombre', 'descripcion', 'id_categoria', 'id_estacion', 'tipo', 'compatibilidad_leche', 'temperatura', 'ilustracion', 'calentable', 'activo'])->all();

        try {
            return $this->productos->guardar($producto, $generales, $datos['presentaciones'], $grupos, $request->file('foto'), $request->boolean('quitar_foto'));
        } catch (ReglaNegocioException $error) {
            throw ValidationException::withMessages(['producto' => $error->getMessage()]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function opcionesFormulario(?Producto $producto): array
    {
        return [
            'producto' => $producto,
            'categorias' => Categoria::query()->with('padre')->orderBy('orden')->get(),
            'estaciones' => Estacion::query()->orderBy('nombre')->get(),
            'grupos' => GrupoModificador::query()->with('opciones')->where('activo', true)->orderBy('orden')->get(),
        ];
    }
}
