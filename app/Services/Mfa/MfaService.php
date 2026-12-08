<?php

namespace App\Services\Mfa;

use App\Enums\CanalMfa;
use App\Exceptions\ReglaNegocioException;
use App\Mail\CodigoVerificacionMail;
use App\Models\Usuario;
use App\Services\Recuperacion\ProveedorTelefonia;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Twilio\Exceptions\TwilioException;

/**
 * Verificación en dos pasos con un código de un solo uso que llega por correo (SMTP) o por SMS (Twilio Verify).
 *
 * - Por correo, CaféSync genera el código de 6 dígitos y guarda solo su hash en caché, con vigencia y límite de intentos.
 * - Por SMS, Twilio genera, entrega y valida el código; CaféSync no lo conoce.
 * - Los códigos de recuperación (8, de un solo uso, guardados como huella cifrada) sirven si el canal no está disponible.
 */
class MfaService
{
    public const MINUTOS_VIGENCIA = 10;

    private const MAX_INTENTOS = 5;

    private const CODIGOS_RECUPERACION = 8;

    public function __construct(private readonly ProveedorTelefonia $telefonia) {}

    /**
     * Canales con los que el usuario puede recibir el código ahora mismo.
     *
     * @return list<CanalMfa>
     */
    public function canalesDisponibles(Usuario $usuario): array
    {
        return array_values(array_filter(CanalMfa::cases(), fn (CanalMfa $canal) => $this->motivoNoDisponible($usuario, $canal) === null));
    }

    /**
     * Explica por qué un canal no se puede usar, o null si está disponible.
     */
    public function motivoNoDisponible(Usuario $usuario, CanalMfa $canal): ?string
    {
        return match ($canal) {
            CanalMfa::Correo => match (true) {
                blank($usuario->correo) => 'Tu cuenta no tiene correo.',
                ! $this->correoConfigurado() => 'El correo no está configurado en este servidor.',
                default => null,
            },
            CanalMfa::Sms => match (true) {
                blank($usuario->telefono) => 'Registra tu teléfono en «Datos de recuperación».',
                ! $this->telefonia->configurado() => 'Los SMS no están configurados en este servidor.',
                default => null,
            },
        };
    }

    /**
     * Envía un código por el canal indicado.
     *
     * @throws ReglaNegocioException si el canal no está disponible para el usuario.
     * @throws RuntimeException|TwilioException si el proveedor no pudo enviarlo.
     */
    public function enviarCodigo(Usuario $usuario, CanalMfa $canal): void
    {
        if ($motivo = $this->motivoNoDisponible($usuario, $canal)) {
            throw new ReglaNegocioException($motivo);
        }

        if ($canal === CanalMfa::Sms) {
            $this->telefonia->enviarCodigo($usuario->telefono, ProveedorTelefonia::CANAL_SMS);

            return;
        }

        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->claveCodigo($usuario), ['hash' => Hash::make($codigo), 'intentos' => 0], now()->addMinutes(self::MINUTOS_VIGENCIA));

        Mail::to($usuario->correo)->send(new CodigoVerificacionMail($usuario, $codigo, self::MINUTOS_VIGENCIA));
    }

    /**
     * Envía el código del inicio de sesión por el canal que el usuario activó.
     *
     * @throws ReglaNegocioException|RuntimeException|TwilioException
     */
    public function enviarDesafio(Usuario $usuario): void
    {
        if (! $usuario->tieneMfaActivo()) {
            throw new ReglaNegocioException('La verificación en dos pasos no está activa.');
        }

        $this->enviarCodigo($usuario, $usuario->mfa_canal);
    }

    /**
     * Activa la verificación en dos pasos si el código recibido por el canal es correcto.
     * Devuelve los códigos de recuperación en claro (se muestran una sola vez) o null si el código no es válido.
     *
     * @return list<string>|null
     *
     * @throws RuntimeException|TwilioException
     */
    public function confirmarActivacion(Usuario $usuario, CanalMfa $canal, string $codigo): ?array
    {
        if ($usuario->tieneMfaActivo() || ! $this->codigoCorrecto($usuario, $canal, $codigo)) {
            return null;
        }

        $codigos = $this->generarCodigosRecuperacion();

        $usuario->forceFill([
            'mfa_canal' => $canal,
            'mfa_confirmado_en' => now(),
            'mfa_recovery_codes' => array_map(fn (string $codigo) => $this->huella($codigo), $codigos),
        ])->save();

        return $codigos;
    }

    public function desactivar(Usuario $usuario): void
    {
        Cache::forget($this->claveCodigo($usuario));

        $usuario->forceFill([
            'mfa_canal' => null,
            'mfa_confirmado_en' => null,
            'mfa_recovery_codes' => null,
        ])->save();
    }

    /**
     * Valida el código recibido por el canal activo (6 dígitos) o un código de recuperación de un solo uso.
     *
     * @throws RuntimeException|TwilioException
     */
    public function verificarDesafio(Usuario $usuario, string $codigo): bool
    {
        if (! $usuario->tieneMfaActivo()) {
            return false;
        }

        $codigo = trim($codigo);

        if (preg_match('/^\d{3}\s?\d{3}$/', $codigo)) {
            return $this->codigoCorrecto($usuario, $usuario->mfa_canal, $codigo);
        }

        return $this->consumirCodigoRecuperacion($usuario, $codigo);
    }

    /**
     * @return list<string>
     */
    public function regenerarCodigosRecuperacion(Usuario $usuario): array
    {
        $codigos = $this->generarCodigosRecuperacion();

        $usuario->forceFill([
            'mfa_recovery_codes' => array_map(fn (string $codigo) => $this->huella($codigo), $codigos),
        ])->save();

        return $codigos;
    }

    public function codigosRecuperacionRestantes(Usuario $usuario): int
    {
        return count($usuario->mfa_recovery_codes ?? []);
    }

    /**
     * Destino del código para mostrarlo sin revelarlo completo: «g•••@cafesync.test» o «•••• 4567».
     */
    public function destinoVisible(Usuario $usuario, CanalMfa $canal): string
    {
        if ($canal === CanalMfa::Sms) {
            return '•••• '.Str::substr((string) $usuario->telefono, -4);
        }

        [$nombre, $dominio] = array_pad(explode('@', (string) $usuario->correo, 2), 2, '');

        return Str::substr($nombre, 0, 1).'•••@'.$dominio;
    }

    /**
     * @throws RuntimeException|TwilioException
     */
    private function codigoCorrecto(Usuario $usuario, CanalMfa $canal, string $codigo): bool
    {
        $codigo = preg_replace('/\s+/', '', $codigo) ?? '';

        if (preg_match('/^\d{6}$/', $codigo) !== 1) {
            return false;
        }

        if ($canal === CanalMfa::Sms) {
            return filled($usuario->telefono) && $this->telefonia->verificarCodigo($usuario->telefono, $codigo);
        }

        $clave = $this->claveCodigo($usuario);
        $pendiente = Cache::get($clave);

        if (! is_array($pendiente)) {
            return false;
        }

        if (Hash::check($codigo, $pendiente['hash'])) {
            Cache::forget($clave);

            return true;
        }

        $pendiente['intentos']++;
        $pendiente['intentos'] >= self::MAX_INTENTOS
            ? Cache::forget($clave)
            : Cache::put($clave, $pendiente, now()->addMinutes(self::MINUTOS_VIGENCIA));

        return false;
    }

    /**
     * Con MAIL_MAILER=log o array el código solo queda en el log: válido en desarrollo y pruebas, no en producción.
     */
    private function correoConfigurado(): bool
    {
        return ! in_array((string) config('mail.default'), ['log', 'array'], true) || app()->environment(['local', 'testing']);
    }

    private function claveCodigo(Usuario $usuario): string
    {
        return "mfa:codigo:{$usuario->id_usuario}";
    }

    private function consumirCodigoRecuperacion(Usuario $usuario, string $codigo): bool
    {
        $huella = $this->huella($codigo);
        $guardados = $usuario->mfa_recovery_codes ?? [];

        foreach ($guardados as $indice => $guardado) {
            if (hash_equals($guardado, $huella)) {
                unset($guardados[$indice]);
                $usuario->forceFill(['mfa_recovery_codes' => array_values($guardados)])->save();

                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function generarCodigosRecuperacion(): array
    {
        return array_map(
            fn () => Str::upper(Str::random(5)).'-'.Str::upper(Str::random(5)),
            range(1, self::CODIGOS_RECUPERACION)
        );
    }

    private function huella(string $codigo): string
    {
        return hash('sha256', Str::upper(trim($codigo)));
    }
}
