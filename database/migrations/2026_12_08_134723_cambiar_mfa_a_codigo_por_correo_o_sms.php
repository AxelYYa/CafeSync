<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La verificación en dos pasos deja de usar una app de autenticación (secreto TOTP) y envía el código por correo
 * o por SMS (decisión del responsable, 2026-12-08). Se guarda el canal elegido; las cuentas que tenían MFA con app
 * quedan sin MFA y deben activarlo de nuevo con un canal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('mfa_canal', 10)->nullable()->after('mfa_recovery_codes');
        });

        DB::table('usuarios')->whereNotNull('mfa_confirmado_en')->update(['mfa_confirmado_en' => null, 'mfa_recovery_codes' => null]);

        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('mfa_secret');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->text('mfa_secret')->nullable()->after('respuesta_secreta_hash');
        });

        DB::table('usuarios')->whereNotNull('mfa_canal')->update(['mfa_confirmado_en' => null, 'mfa_recovery_codes' => null]);

        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('mfa_canal');
        });
    }
};
