<?php

use App\Enums\CanalMfa;
use App\Exceptions\ReglaNegocioException;
use App\Mail\CodigoVerificacionMail;
use App\Models\Usuario;
use App\Services\Mfa\MfaService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->usuario = Usuario::factory()->create(['correo' => 'brenda@cafesync.test', 'telefono' => '+528711234567']);
    $this->mfa = app(MfaService::class);
});

it('activates by email only after the emailed code is confirmed', function () {
    $this->mfa->enviarCodigo($this->usuario, CanalMfa::Correo);
    $pendiente = $this->usuario->fresh()->tieneMfaActivo();

    $codigos = $this->mfa->confirmarActivacion($this->usuario, CanalMfa::Correo, codigoMfaEnviado());

    Mail::assertSent(CodigoVerificacionMail::class, fn (CodigoVerificacionMail $correo) => $correo->hasTo('brenda@cafesync.test'));
    expect($pendiente)->toBeFalse()
        ->and($codigos)->toHaveCount(8)
        ->and($this->usuario->fresh()->tieneMfaActivo())->toBeTrue()
        ->and($this->usuario->fresh()->mfa_canal)->toBe(CanalMfa::Correo);
});

it('does not store the emailed code or the recovery codes in plain text', function () {
    $this->mfa->enviarCodigo($this->usuario, CanalMfa::Correo);
    $codigo = codigoMfaEnviado();
    $guardado = Cache::get("mfa:codigo:{$this->usuario->id_usuario}");

    $codigos = $this->mfa->confirmarActivacion($this->usuario, CanalMfa::Correo, $codigo);
    $fila = DB::table('usuarios')->where('id_usuario', $this->usuario->id_usuario)->first();

    expect(json_encode($guardado))->not->toContain($codigo)
        ->and($fila->mfa_recovery_codes)->not->toContain($codigos[0]);
});

it('rejects a wrong code and accepts an emailed code only once', function () {
    $this->mfa->enviarCodigo($this->usuario, CanalMfa::Correo);
    $codigo = codigoMfaEnviado();

    expect($this->mfa->confirmarActivacion($this->usuario, CanalMfa::Correo, $codigo === '000000' ? '111111' : '000000'))->toBeNull()
        ->and($this->mfa->confirmarActivacion($this->usuario, CanalMfa::Correo, $codigo))->not->toBeNull();

    $this->mfa->enviarCodigo($this->usuario, CanalMfa::Correo);
    $desafio = codigoMfaEnviado();

    expect($this->mfa->verificarDesafio($this->usuario, $desafio))->toBeTrue()
        ->and($this->mfa->verificarDesafio($this->usuario, $desafio))->toBeFalse();
});

it('invalidates the emailed code after it expires or after five wrong attempts', function () {
    $this->mfa->enviarCodigo($this->usuario, CanalMfa::Correo);
    $vencido = codigoMfaEnviado();
    $this->travel(MfaService::MINUTOS_VIGENCIA + 1)->minutes();

    expect($this->mfa->confirmarActivacion($this->usuario, CanalMfa::Correo, $vencido))->toBeNull();

    $this->mfa->enviarCodigo($this->usuario, CanalMfa::Correo);
    $codigo = codigoMfaEnviado();
    $incorrecto = $codigo === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $intento) {
        $this->mfa->confirmarActivacion($this->usuario, CanalMfa::Correo, $incorrecto);
    }

    expect($this->mfa->confirmarActivacion($this->usuario, CanalMfa::Correo, $codigo))->toBeNull();
});

it('activates by SMS letting Twilio Verify send and check the code', function () {
    $twilio = twilioSimulado()
        ->responder('/Services/VAprueba/Verifications', 201, ['sid' => 'VE1', 'status' => 'pending', 'channel' => 'sms'])
        ->responder('/Services/VAprueba/VerificationCheck', 200, ['sid' => 'VE1', 'status' => 'approved', 'valid' => true]);
    $mfa = app(MfaService::class);

    $mfa->enviarCodigo($this->usuario, CanalMfa::Sms);
    $codigos = $mfa->confirmarActivacion($this->usuario, CanalMfa::Sms, '482 913');

    expect($codigos)->toHaveCount(8)
        ->and($this->usuario->fresh()->mfa_canal)->toBe(CanalMfa::Sms)
        ->and($twilio->peticiones[0]['data'])->toMatchArray(['To' => '+528711234567', 'Channel' => 'sms'])
        ->and($twilio->peticiones[1]['data'])->toMatchArray(['To' => '+528711234567', 'Code' => '482913']);
    Mail::assertNothingSent();
});

it('explains why a channel cannot be used', function () {
    config(['services.twilio.api_secret' => null]);
    $sinTelefono = Usuario::factory()->create(['telefono' => null]);

    expect($this->mfa->motivoNoDisponible($sinTelefono, CanalMfa::Sms))->toBe('Registra tu teléfono en «Datos de recuperación».')
        ->and($this->mfa->motivoNoDisponible($this->usuario, CanalMfa::Sms))->toBe('Los SMS no están configurados en este servidor.')
        ->and($this->mfa->canalesDisponibles($this->usuario))->toBe([CanalMfa::Correo]);

    expect(fn () => $this->mfa->enviarCodigo($sinTelefono, CanalMfa::Sms))->toThrow(ReglaNegocioException::class);
});

it('accepts each recovery code only once', function () {
    $this->mfa->enviarCodigo($this->usuario, CanalMfa::Correo);
    $codigos = $this->mfa->confirmarActivacion($this->usuario, CanalMfa::Correo, codigoMfaEnviado());

    $primero = $this->mfa->verificarDesafio($this->usuario, strtolower($codigos[0]));
    $segundo = $this->mfa->verificarDesafio($this->usuario->fresh(), $codigos[0]);

    expect($primero)->toBeTrue()->and($segundo)->toBeFalse()
        ->and($this->mfa->codigosRecuperacionRestantes($this->usuario->fresh()))->toBe(7);
});

it('shows the destination without revealing it', function () {
    expect($this->mfa->destinoVisible($this->usuario, CanalMfa::Correo))->toBe('b•••@cafesync.test')
        ->and($this->mfa->destinoVisible($this->usuario, CanalMfa::Sms))->toBe('•••• 4567');
});
