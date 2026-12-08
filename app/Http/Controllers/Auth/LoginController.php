<?php

namespace App\Http\Controllers\Auth;

use App\Enums\TipoEventoSeguridad;
use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Mfa\MfaService;
use App\Services\Monitoreo\BitacoraSeguridad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class LoginController extends Controller
{
    private const MAX_INTENTOS = 5;

    private const SEGUNDOS_BLOQUEO = 300;

    /** Igual a la vigencia del código enviado (MfaService::MINUTOS_VIGENCIA). */
    private const MINUTOS_DESAFIO_MFA = 10;

    public function __construct(
        private readonly MfaService $mfa,
        private readonly BitacoraSeguridad $bitacora,
    ) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'login' => ['required', 'string', 'max:180'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $clave = $this->claveLimite($datos['login'], $request);
        $this->asegurarSinBloqueo($clave, identificador: $datos['login']);

        $usuario = Usuario::query()
            ->where(fn ($consulta) => $consulta
                ->where('username', trim($datos['login']))
                ->orWhere('correo', Str::lower(trim($datos['login']))))
            ->first();

        $contrasenaValida = $usuario !== null
            ? Hash::check($datos['password'], $usuario->password)
            : $this->falsearComprobacion($datos['password']);

        if (! $contrasenaValida) {
            RateLimiter::hit($clave, self::SEGUNDOS_BLOQUEO);
            $this->bitacora->registrar(TipoEventoSeguridad::AccesoFallido, $usuario, $datos['login'], ['motivo' => $usuario === null ? 'usuario inexistente' : 'contraseña incorrecta']);

            throw ValidationException::withMessages(['login' => 'Usuario o contraseña incorrectos.']);
        }

        RateLimiter::clear($clave);

        if (! $usuario->activo) {
            $this->bitacora->registrar(TipoEventoSeguridad::AccesoFallido, $usuario, $datos['login'], ['motivo' => 'cuenta desactivada']);

            throw ValidationException::withMessages(['login' => 'Tu cuenta está desactivada. Contacta al gerente.']);
        }

        if ($usuario->tieneMfaActivo()) {
            $request->session()->put('mfa.pendiente', [
                'id' => $usuario->id_usuario,
                'expira' => now()->addMinutes(self::MINUTOS_DESAFIO_MFA)->timestamp,
            ]);

            return $this->enviarCodigoMfa($usuario);
        }

        return $this->iniciarSesion($request, $usuario);
    }

    public function desafioMfa(Request $request): View|RedirectResponse
    {
        $usuario = $this->usuarioPendienteMfa($request);

        if ($usuario === null) {
            return redirect()->route('login');
        }

        return view('auth.mfa-desafio', [
            'canal' => $usuario->mfa_canal,
            'destino' => $this->mfa->destinoVisible($usuario, $usuario->mfa_canal),
        ]);
    }

    public function reenviarMfa(Request $request): RedirectResponse
    {
        $usuario = $this->usuarioPendienteMfa($request);

        if ($usuario === null) {
            return redirect()->route('login')->withErrors(['login' => 'La verificación expiró. Inicia sesión de nuevo.']);
        }

        return $this->enviarCodigoMfa($usuario, reenvio: true);
    }

    public function verificarMfa(Request $request): RedirectResponse
    {
        $datos = $request->validate(['codigo' => ['required', 'string', 'max:20']]);

        $usuario = $this->usuarioPendienteMfa($request);

        if ($usuario === null) {
            return redirect()->route('login')->withErrors(['login' => 'La verificación expiró. Inicia sesión de nuevo.']);
        }

        $clave = 'mfa|'.$usuario->id_usuario.'|'.$request->ip();
        $this->asegurarSinBloqueo($clave, 'codigo', $usuario->username);

        try {
            $valido = $this->mfa->verificarDesafio($usuario, $datos['codigo']);
        } catch (Throwable $error) {
            Log::error('No se pudo comprobar el código de verificación en dos pasos.', ['id_usuario' => $usuario->id_usuario, 'error' => $error->getMessage()]);

            throw ValidationException::withMessages(['codigo' => 'No pudimos comprobar el código. Intenta de nuevo o usa un código de recuperación.']);
        }

        if (! $valido) {
            RateLimiter::hit($clave, self::SEGUNDOS_BLOQUEO);
            $this->bitacora->registrar(TipoEventoSeguridad::MfaFallido, $usuario, $usuario->username);

            throw ValidationException::withMessages(['codigo' => 'El código no es válido o ya fue utilizado.']);
        }

        RateLimiter::clear($clave);
        $request->session()->forget('mfa.pendiente');

        return $this->iniciarSesion($request, $usuario);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->bitacora->registrar(TipoEventoSeguridad::CierreSesion, $request->user(), $request->user()?->username);
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('estado', 'Sesión cerrada correctamente.');
    }

    /**
     * Envía el código por el canal activo. Si el proveedor falla, la pantalla del código lo explica y ofrece
     * usar un código de recuperación; la sesión sigue sin abrirse.
     */
    private function enviarCodigoMfa(Usuario $usuario, bool $reenvio = false): RedirectResponse
    {
        $destino = redirect()->route('mfa.desafio');

        try {
            $this->mfa->enviarDesafio($usuario);
        } catch (Throwable $error) {
            Log::error('No se pudo enviar el código de verificación en dos pasos.', [
                'canal' => $usuario->mfa_canal?->value,
                'id_usuario' => $usuario->id_usuario,
                'error' => $error->getMessage(),
            ]);

            return $destino->withErrors(['codigo' => 'No pudimos enviar el código. Intenta reenviarlo o usa uno de tus códigos de recuperación.']);
        }

        return $reenvio ? $destino->with('estado', 'Te enviamos un código nuevo.') : $destino;
    }

    private function iniciarSesion(Request $request, Usuario $usuario): RedirectResponse
    {
        Auth::guard('web')->login($usuario);
        $request->session()->regenerate();
        $this->bitacora->registrar(TipoEventoSeguridad::InicioSesion, $usuario, $usuario->username, ['mfa' => $usuario->tieneMfaActivo()]);

        return redirect()->intended(route('dashboard'));
    }

    private function usuarioPendienteMfa(Request $request): ?Usuario
    {
        $pendiente = $request->session()->get('mfa.pendiente');

        if (! is_array($pendiente) || ($pendiente['expira'] ?? 0) < now()->timestamp) {
            $request->session()->forget('mfa.pendiente');

            return null;
        }

        return Usuario::query()->where('activo', true)->find($pendiente['id']);
    }

    private function claveLimite(string $login, Request $request): string
    {
        return 'login|'.Str::lower(trim($login)).'|'.$request->ip();
    }

    private function asegurarSinBloqueo(string $clave, string $campo = 'login', ?string $identificador = null): void
    {
        if (RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            $segundos = RateLimiter::availableIn($clave);
            $this->bitacora->registrar(TipoEventoSeguridad::Bloqueo, null, $identificador, ['paso' => $campo === 'codigo' ? 'verificación en dos pasos' : 'contraseña', 'segundos' => $segundos]);

            throw ValidationException::withMessages([
                $campo => 'Demasiados intentos. Vuelve a intentar en '.ceil($segundos / 60).' minuto(s).',
            ]);
        }
    }

    private function falsearComprobacion(string $contrasena): bool
    {
        Hash::make($contrasena);

        return false;
    }
}
