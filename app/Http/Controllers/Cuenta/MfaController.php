<?php

namespace App\Http\Controllers\Cuenta;

use App\Enums\CanalMfa;
use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Services\Mfa\MfaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Activación de la verificación en dos pasos desde «Seguridad de la cuenta»: el usuario elige correo o SMS,
 * recibe un código y lo escribe para comprobar que el canal funciona antes de activarlo.
 */
class MfaController extends Controller
{
    private const MINUTOS_ACTIVACION = 10;

    public function __construct(private readonly MfaService $mfa) {}

    public function iniciar(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario->tieneMfaActivo()) {
            return back()->withErrors(['mfa' => 'La verificación en dos pasos ya está activa.']);
        }

        $datos = $request->validateWithBag('mfa', ['canal' => ['required', Rule::enum(CanalMfa::class)]]);
        $canal = CanalMfa::from($datos['canal']);

        try {
            $this->mfa->enviarCodigo($usuario, $canal);
        } catch (ReglaNegocioException $error) {
            throw ValidationException::withMessages(['canal' => $error->getMessage()])->errorBag('mfa');
        } catch (Throwable $error) {
            Log::error('No se pudo enviar el código para activar la verificación en dos pasos.', [
                'canal' => $canal->value, 'id_usuario' => $usuario->id_usuario, 'error' => $error->getMessage(),
            ]);

            throw ValidationException::withMessages(['canal' => "No pudimos enviar el código por {$canal->etiqueta()}. Intenta más tarde o elige otro medio."])->errorBag('mfa');
        }

        $request->session()->put('mfa.activacion', ['canal' => $canal->value, 'expira' => now()->addMinutes(self::MINUTOS_ACTIVACION)->timestamp]);

        return redirect()->route('cuenta.seguridad')->withFragment('mfa')
            ->with('estado', "Te enviamos un código a {$this->mfa->destinoVisible($usuario, $canal)}.");
    }

    public function confirmar(Request $request): RedirectResponse
    {
        $datos = $request->validateWithBag('mfa', ['codigo' => ['required', 'string', 'max:10']]);
        $activacion = $request->session()->get('mfa.activacion');

        if (! is_array($activacion) || ($activacion['expira'] ?? 0) < now()->timestamp) {
            $request->session()->forget('mfa.activacion');

            return redirect()->route('cuenta.seguridad')->withFragment('mfa')
                ->withErrors(['canal' => 'El código venció. Pide uno nuevo.'], 'mfa');
        }

        $clave = 'mfa-activar|'.$request->user()->id_usuario;

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            throw ValidationException::withMessages(['codigo' => 'Demasiados intentos. Espera unos minutos.'])->errorBag('mfa');
        }

        try {
            $codigos = $this->mfa->confirmarActivacion($request->user(), CanalMfa::from($activacion['canal']), $datos['codigo']);
        } catch (Throwable $error) {
            Log::error('No se pudo comprobar el código para activar la verificación en dos pasos.', ['id_usuario' => $request->user()->id_usuario, 'error' => $error->getMessage()]);

            throw ValidationException::withMessages(['codigo' => 'No pudimos comprobar el código. Intenta de nuevo.'])->errorBag('mfa');
        }

        if ($codigos === null) {
            RateLimiter::hit($clave, 300);

            throw ValidationException::withMessages(['codigo' => 'El código no es válido o ya venció.'])->errorBag('mfa');
        }

        RateLimiter::clear($clave);
        $request->session()->forget('mfa.activacion');

        return redirect()->route('cuenta.seguridad')
            ->with('estado', 'Verificación en dos pasos activada. Guarda tus códigos de recuperación.')
            ->with('codigos_recuperacion', $codigos);
    }

    public function cancelar(Request $request): RedirectResponse
    {
        $request->session()->forget('mfa.activacion');

        return redirect()->route('cuenta.seguridad')->withFragment('mfa');
    }

    public function regenerarCodigos(Request $request): RedirectResponse
    {
        $request->validateWithBag('mfa', ['password_actual' => ['required', 'current_password']]);

        if (! $request->user()->tieneMfaActivo()) {
            return back()->withErrors(['mfa' => 'Activa primero la verificación en dos pasos.']);
        }

        return redirect()->route('cuenta.seguridad')
            ->with('estado', 'Se generaron nuevos códigos de recuperación; los anteriores ya no sirven.')
            ->with('codigos_recuperacion', $this->mfa->regenerarCodigosRecuperacion($request->user()));
    }

    public function desactivar(Request $request): RedirectResponse
    {
        $request->validateWithBag('mfa', ['password_actual' => ['required', 'current_password']]);

        $this->mfa->desactivar($request->user());

        return redirect()->route('cuenta.seguridad')->with('estado', 'Verificación en dos pasos desactivada.');
    }
}
