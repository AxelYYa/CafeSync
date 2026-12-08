<?php

namespace App\Http\Controllers\Cuenta;

use App\Enums\CanalMfa;
use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Mfa\MfaService;
use App\Services\PinService;
use App\Services\Recuperacion\RecuperacionPorPregunta;
use App\Services\Sesiones\SesionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SeguridadController extends Controller
{
    public function __construct(
        private readonly SesionService $sesiones,
        private readonly MfaService $mfa,
        private readonly PinService $pines,
    ) {}

    public function index(Request $request): View
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();
        $activacion = $request->session()->get('mfa.activacion');
        $canalPendiente = is_array($activacion) && ($activacion['expira'] ?? 0) >= now()->timestamp ? CanalMfa::tryFrom($activacion['canal']) : null;

        return view('cuenta.seguridad', [
            'usuario' => $usuario,
            'sesiones' => $this->sesiones->listar($usuario, $request->session()->getId()),
            'sesionesDisponibles' => $this->sesiones->usaBaseDeDatos(),
            'codigosRestantes' => $this->mfa->codigosRecuperacionRestantes($usuario),
            'canalesMfa' => collect(CanalMfa::cases())->map(fn (CanalMfa $canal) => [
                'canal' => $canal,
                'motivo' => $this->mfa->motivoNoDisponible($usuario, $canal),
            ]),
            'canalPendiente' => $canalPendiente,
            'destinoPendiente' => $canalPendiente !== null ? $this->mfa->destinoVisible($usuario, $canalPendiente) : null,
            'destinoActivo' => $usuario->tieneMfaActivo() ? $this->mfa->destinoVisible($usuario, $usuario->mfa_canal) : null,
        ]);
    }

    public function actualizarPassword(Request $request): RedirectResponse
    {
        $datos = $request->validateWithBag('password', [
            'password_actual' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:password_actual', Password::defaults()],
        ]);

        $request->user()->forceFill(['password' => $datos['password']])->save();

        $cerradas = $this->sesiones->cerrarTodasExcepto($request->user(), $request->session()->getId());

        return back()->with('estado', "Contraseña actualizada. Se cerraron {$cerradas} sesión(es) en otros dispositivos.");
    }

    public function actualizarRecuperacion(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        $datos = $request->validateWithBag('recuperacion', [
            'password_actual' => ['required', 'current_password'],
            'telefono' => ['nullable', 'string', 'regex:/^\+[1-9]\d{7,14}$/'],
            'pregunta_secreta' => ['nullable', 'string', 'min:8', 'max:160', 'required_with:respuesta_secreta'],
            'respuesta_secreta' => ['nullable', 'string', 'min:3', 'max:120', 'required_with:pregunta_secreta'],
        ], [
            'telefono.regex' => 'Escribe el teléfono en formato internacional, por ejemplo +528711234567.',
        ]);

        if (blank($datos['telefono'] ?? null) && $usuario->tieneMfaActivo() && $usuario->mfa_canal === CanalMfa::Sms) {
            return back()->withErrors(['telefono' => 'Tu verificación en dos pasos usa este teléfono. Cámbiala a correo o desactívala antes de quitarlo.'], 'recuperacion');
        }

        $cambios = ['telefono' => $datos['telefono'] ?? null];

        if (filled($datos['pregunta_secreta'] ?? null)) {
            $cambios['pregunta_secreta'] = $datos['pregunta_secreta'];
            $cambios['respuesta_secreta_hash'] = Hash::make(RecuperacionPorPregunta::normalizar($datos['respuesta_secreta']));
        }

        $usuario->forceFill($cambios)->save();

        return back()->with('estado', 'Datos de recuperación actualizados.');
    }

    public function actualizarPin(Request $request): RedirectResponse
    {
        $datos = $request->validateWithBag('pin', [
            'password_actual' => ['required', 'current_password'],
            'pin' => ['required', 'digits_between:4,6', 'confirmed'],
        ]);

        if (! $this->pines->pinDisponible($datos['pin'], $request->user()->id_usuario)) {
            return back()->withErrors(['pin' => 'Ese PIN no está disponible. Elige otro.'], 'pin');
        }

        $this->pines->asignar($request->user(), $datos['pin']);

        return back()->with('estado', 'PIN actualizado.');
    }
}
