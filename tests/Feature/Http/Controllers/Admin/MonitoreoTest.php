<?php

use App\Enums\TipoEventoSeguridad;
use App\Models\EventoSeguridad;
use App\Models\Usuario;
use Illuminate\Support\Facades\Log;

/*
| Bitácora de seguridad y monitoreo (rúbrica: monitoreo y logging).
*/

beforeEach(function () {
    $this->usuario = Usuario::factory()->create(['username' => 'brenda', 'correo' => 'brenda@cafesync.test']);
});

function tiposRegistrados(): array
{
    return EventoSeguridad::orderBy('id_evento')->get()->map(fn ($evento) => $evento->tipo)->all();
}

it('records successful and failed sign-ins, lockouts and sign-outs without storing passwords', function () {
    $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'incorrecta-123']);
    $this->post(route('login.store'), ['login' => 'nadie@cafesync.test', 'password' => 'x']);
    $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'password'])->assertRedirect(route('dashboard'));
    $this->post(route('logout'));

    foreach (range(1, 6) as $intento) {
        $this->post(route('login.store'), ['login' => 'intruso', 'password' => 'x']);
    }

    $eventos = EventoSeguridad::orderBy('id_evento')->get();
    expect(tiposRegistrados())->toContain(TipoEventoSeguridad::AccesoFallido, TipoEventoSeguridad::InicioSesion, TipoEventoSeguridad::CierreSesion, TipoEventoSeguridad::Bloqueo)
        ->and($eventos->first()->identificador)->toBe('brenda')
        ->and($eventos->first()->detalle)->toBe(['motivo' => 'contraseña incorrecta'])
        ->and($eventos->firstWhere('tipo', TipoEventoSeguridad::InicioSesion)->id_usuario)->toBe($this->usuario->id_usuario)
        ->and($eventos->firstWhere('tipo', TipoEventoSeguridad::Bloqueo)->identificador)->toBe('intruso')
        ->and($eventos->toJson())->not->toContain('incorrecta-123');
});

it('records forbidden access attempts and password recovery', function () {
    $this->actingAs($this->usuario)->get(route('admin.usuarios.index'))->assertForbidden();
    auth()->logout();

    $this->post(route('recuperacion.enviar'), ['identificador' => 'brenda', 'canal' => 'correo']);

    $denegado = EventoSeguridad::where('tipo', TipoEventoSeguridad::AccesoDenegado->value)->sole();
    // MySQL reordena las claves de las columnas JSON: se compara sin importar el orden.
    expect($denegado->detalle)->toEqual(['metodo' => 'GET', 'ruta' => '/admin/usuarios'])
        ->and(EventoSeguridad::where('tipo', TipoEventoSeguridad::RecuperacionSolicitada->value)->sole()->detalle)->toEqual(['canal' => 'correo', 'aplica' => true]);
});

it('also writes the events to the security log channel', function () {
    Log::shouldReceive('channel')->with('seguridad')->andReturnSelf();
    Log::shouldReceive('log')->once()->withArgs(fn ($nivel, $mensaje, $contexto) => $nivel === 'warning' && $mensaje === 'Acceso fallido' && $contexto['identificador'] === 'brenda');

    $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'mala']);
});

it('shows the manager the health of the system, security alerts and today operation', function () {
    $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'mala']);
    $gerente = Usuario::factory()->gerente()->create();

    $this->actingAs($gerente)->get(route('admin.monitoreo'))->assertOk()
        ->assertSee('CaféSync '.config('app.version'))
        ->assertSee('Base de datos')->assertSee('Conectada')
        ->assertSee('Último respaldo')
        ->assertSee('Errores registrados hoy')
        ->assertSee('Alertas de seguridad (24 h)')
        ->assertSee('Acceso fallido')
        ->assertSee('Operación de hoy')
        ->assertSee(url('/up'));

    $this->actingAs($this->usuario)->get(route('admin.monitoreo'))->assertForbidden();
    $this->get('/up')->assertOk();
});

it('prunes security events older than 180 days', function () {
    EventoSeguridad::create(['tipo' => TipoEventoSeguridad::InicioSesion])->forceFill(['created_at' => now()->subDays(181)])->save();
    EventoSeguridad::create(['tipo' => TipoEventoSeguridad::InicioSesion]);

    $this->artisan('model:prune', ['--model' => [EventoSeguridad::class]])->assertSuccessful();

    expect(EventoSeguridad::count())->toBe(1);
});
