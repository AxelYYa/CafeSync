<?php

use App\Enums\CanalOrigen;
use App\Enums\EstadoOrden;
use App\Mail\CodigoVerificacionMail;
use App\Models\DetalleReceta;
use App\Models\Estacion;
use App\Models\GrupoModificador;
use App\Models\Ingrediente;
use App\Models\OpcionModificador;
use App\Models\Orden;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\Usuario;
use App\Services\Ventas\OrdenService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\ClienteHttpTwilioSimulado;
use Tests\TestCase;
use Twilio\Http\Client as ClienteHttpTwilio;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| Ayudantes para construir el catálogo mínimo de una venta de prueba.
|
*/

/**
 * Producto vendible con una receta activa.
 *
 * @param  array<int, array{0: Ingrediente, 1: string}>  $componentes  Pares [ingrediente, cantidad en su unidad base].
 */
function productoConReceta(array $componentes, string $precio = '50.00', ?Estacion $estacion = null): Producto
{
    $producto = Producto::factory()->create([
        'precio' => $precio,
        'id_estacion' => ($estacion ?? Estacion::factory()->create())->id_estacion,
    ]);

    $receta = Receta::factory()->create(['id_producto' => $producto->id_producto]);

    foreach ($componentes as [$ingrediente, $cantidad]) {
        DetalleReceta::factory()->create([
            'id_receta' => $receta->id_receta,
            'id_ingrediente' => $ingrediente->id_ingrediente,
            'cantidad' => $cantidad,
        ]);
    }

    return $producto;
}

/**
 * Crea una orden por el flujo real del POS y la deja lista para cerrarse.
 *
 * @param  array<int, array{0: Producto, 1: int}>  $lineas  Pares [producto, cantidad].
 */
function ordenLista(array $lineas, ?Usuario $cajero = null): Orden
{
    $orden = app(OrdenService::class)->crear(
        $cajero ?? Usuario::factory()->create(),
        CanalOrigen::Mostrador,
        array_map(fn (array $linea) => ['id_producto' => $linea[0]->id_producto, 'cantidad' => $linea[1]], $lineas),
    );

    $orden->forceFill(['estado' => EstadoOrden::Lista])->save();

    return $orden;
}

/**
 * Configura credenciales ficticias y sustituye la conexión HTTP del SDK de Twilio: nada sale a la red.
 */
function twilioSimulado(): ClienteHttpTwilioSimulado
{
    config(['services.twilio' => [
        'account_sid' => 'ACprueba', 'api_key' => 'SKprueba', 'api_secret' => 'secreto-de-prueba',
        'verify_service_sid' => 'VAprueba', 'locale' => 'es',
    ]]);

    $simulado = new ClienteHttpTwilioSimulado;
    app()->instance(ClienteHttpTwilio::class, $simulado);

    return $simulado;
}

/**
 * Presentación del catálogo sembrado por CatalogoSeeder, por nombre de producto y de presentación.
 */
function presentacionSemilla(string $producto, string $presentacion): Presentacion
{
    return Presentacion::query()
        ->whereHas('producto', fn ($productos) => $productos->where('nombre', $producto))
        ->where('nombre', $presentacion)
        ->firstOrFail();
}

/**
 * Opción de personalización del catálogo sembrado, por clave de grupo y de opción.
 */
function opcionSemilla(string $grupo, string $clave): OpcionModificador
{
    return OpcionModificador::query()
        ->whereHas('grupo', fn ($grupos) => $grupos->where('clave', $grupo))
        ->where('clave', $clave)
        ->firstOrFail();
}

/**
 * Campos del panel de personalización del POS para la bebida del ejemplo de la especificación ($125).
 * Requiere el catálogo de CatalogoSeeder.
 *
 * @return array<string, mixed>
 */
function latteHeladoPersonalizado(int $cantidad = 1): array
{
    return [
        'id_presentacion' => presentacionSemilla('Latte Helado Vainilla Cremosa', 'Mediano')->id_presentacion,
        'cantidad' => $cantidad,
        'unica' => [
            GrupoModificador::where('clave', 'leche')->value('id_grupo') => opcionSemilla('leche', 'avena')->id_opcion,
            GrupoModificador::where('clave', 'hielo')->value('id_grupo') => opcionSemilla('hielo', 'poco')->id_opcion,
            GrupoModificador::where('clave', 'cold-foam')->value('id_grupo') => opcionSemilla('cold-foam', 'vainilla')->id_opcion,
        ],
        'opciones' => [
            opcionSemilla('shots-cafe', 'espresso')->id_opcion => 1,
            opcionSemilla('jarabes', 'vainilla')->id_opcion => 2,
            opcionSemilla('jarabes', 'caramelo')->id_opcion => 1,
        ],
        'comentario' => 'Servir el caramelo aparte',
    ];
}

/**
 * Abre una orden por el POS con la sesión actual de la prueba.
 */
function abrirOrden(string $canal = 'drive_thru'): Orden
{
    test()->postJson(route('pos.orden.abrir'), ['canal_origen' => $canal])->assertOk();

    return Orden::latest('id_orden')->firstOrFail();
}

/**
 * Código de verificación en dos pasos del último correo enviado (requiere Mail::fake()).
 */
function codigoMfaEnviado(): string
{
    return Mail::sent(CodigoVerificacionMail::class)->last()->codigo;
}
