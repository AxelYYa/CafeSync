<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoTarea;
use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Models\AsignacionTarea;
use App\Models\Estacion;
use App\Models\PlantillaTarea;
use App\Models\Turno;
use App\Models\Usuario;
use App\Services\Tareas\TareaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Asignación y revisión de tareas por el gerente: a un turno, a una zona o a una persona, con fecha límite opcional
 * y repetición diaria (una asignación por día). El gerente ve quién completó cada tarea y puede reabrirla.
 */
class AsignacionTareaController extends Controller
{
    /** Máximo de días que puede repetirse una asignación de una sola vez. */
    public const MAX_DIAS_REPETICION = 14;

    public function __construct(private readonly TareaService $tareas) {}

    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'estado' => ['nullable', Rule::enum(EstadoTarea::class)],
            'fecha' => ['nullable', 'date'],
        ]);

        return view('admin.asignaciones.index', [
            'asignaciones' => AsignacionTarea::query()
                ->with(['plantilla:id_plantilla,titulo', 'turno:id_turno,nombre', 'estacion:id_estacion,nombre', 'responsable:id_usuario,nombre', 'completadaPor:id_usuario,nombre'])
                ->when($filtros['estado'] ?? null, fn ($consulta, $estado) => $consulta->where('estado', $estado))
                ->when($filtros['fecha'] ?? null, fn ($consulta, $fecha) => $consulta->whereDate('fecha_limite', $fecha))
                ->orderByRaw('fecha_limite is null')
                ->orderBy('fecha_limite')
                ->orderByDesc('id_asignacion')
                ->paginate(30)
                ->withQueryString(),
            'estados' => EstadoTarea::cases(),
            'filtros' => $filtros,
        ]);
    }

    public function create(): View
    {
        return view('admin.asignaciones.create', [
            'plantillas' => PlantillaTarea::query()->where('activa', true)->orderBy('titulo')->get(),
            'turnos' => Turno::query()->where('activo', true)->orderBy('hora_inicio')->get(),
            'estaciones' => Estacion::query()->where('activa', true)->orderBy('nombre')->get(),
            'empleados' => Usuario::query()->where('activo', true)->orderBy('nombre')->get(['id_usuario', 'nombre']),
            'maxDias' => self::MAX_DIAS_REPETICION,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'id_plantilla' => ['required', 'integer', Rule::exists('plantillas_tareas', 'id_plantilla')],
            'id_turno' => ['nullable', 'integer', Rule::exists('turnos', 'id_turno')],
            'id_estacion' => ['nullable', 'integer', Rule::exists('estaciones', 'id_estacion')],
            'id_usuario_asignado' => ['nullable', 'integer', Rule::exists('usuarios', 'id_usuario')->where('activo', true)],
            'fecha_limite' => ['nullable', 'required_unless:repetir_dias,1', 'date'],
            'repetir_dias' => ['required', 'integer', 'min:1', 'max:'.self::MAX_DIAS_REPETICION],
        ]);

        $plantilla = PlantillaTarea::findOrFail($datos['id_plantilla']);
        $primeraFecha = isset($datos['fecha_limite']) ? CarbonImmutable::parse($datos['fecha_limite']) : null;

        try {
            $creadas = DB::transaction(function () use ($datos, $plantilla, $primeraFecha, $request): int {
                foreach (range(0, (int) $datos['repetir_dias'] - 1) as $dia) {
                    $this->tareas->asignar(
                        $request->user(),
                        $plantilla,
                        $datos['id_turno'] ?? null,
                        $datos['id_estacion'] ?? null,
                        $datos['id_usuario_asignado'] ?? null,
                        $primeraFecha?->addDays($dia),
                    );
                }

                return (int) $datos['repetir_dias'];
            });
        } catch (ReglaNegocioException $error) {
            return back()->withInput()->withErrors(['asignacion' => $error->getMessage()]);
        }

        return redirect()->route('admin.asignaciones.index')
            ->with('estado', $creadas === 1 ? "Tarea «{$plantilla->titulo}» asignada." : "Tarea «{$plantilla->titulo}» asignada para {$creadas} días.");
    }

    public function reabrir(Request $request, AsignacionTarea $asignacion): RedirectResponse
    {
        $this->tareas->reabrir($asignacion, $request->user());

        return back()->with('estado', "Tarea «{$asignacion->plantilla->titulo}» reabierta.");
    }
}
