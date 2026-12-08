<?php

namespace App\Enums;

enum TipoEventoSeguridad: string
{
    case InicioSesion = 'inicio_sesion';
    case CierreSesion = 'cierre_sesion';
    case AccesoFallido = 'acceso_fallido';
    case Bloqueo = 'bloqueo';
    case MfaFallido = 'mfa_fallido';
    case RecuperacionSolicitada = 'recuperacion_solicitada';
    case ContrasenaRestablecida = 'contrasena_restablecida';
    case AccesoDenegado = 'acceso_denegado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::InicioSesion => 'Inicio de sesión',
            self::CierreSesion => 'Cierre de sesión',
            self::AccesoFallido => 'Acceso fallido',
            self::Bloqueo => 'Bloqueo por intentos',
            self::MfaFallido => 'Código de verificación incorrecto',
            self::RecuperacionSolicitada => 'Recuperación solicitada',
            self::ContrasenaRestablecida => 'Contraseña restablecida',
            self::AccesoDenegado => 'Acceso denegado (403)',
        };
    }

    /**
     * Eventos que conviene revisar: posibles intentos de intrusión o de uso indebido.
     */
    public function esAlerta(): bool
    {
        return in_array($this, [self::AccesoFallido, self::Bloqueo, self::MfaFallido, self::AccesoDenegado], true);
    }
}
