<?php

use App\Enums\CanalMfa;
use App\Mail\CodigoVerificacionMail;
use App\Models\Usuario;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->usuario = Usuario::factory()->create(['username' => 'brenda', 'correo' => 'brenda@cafesync.test']);
});

describe('login', function () {
    it('signs in with the username or the email', function (string $identificador) {
        $response = $this->post(route('login.store'), ['login' => $identificador, 'password' => 'password']);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->usuario);
    })->with(['usuario' => 'brenda', 'correo' => 'BRENDA@cafesync.test']);

    it('rejects a wrong password with a generic message', function () {
        $response = $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'incorrecta']);

        $response->assertSessionHasErrors(['login' => 'Usuario o contraseña incorrectos.']);
        $this->assertGuest();
    });

    it('gives the same message for an account that does not exist', function () {
        $this->post(route('login.store'), ['login' => 'nadie', 'password' => 'password'])
            ->assertSessionHasErrors(['login' => 'Usuario o contraseña incorrectos.']);

        $this->assertGuest();
    });

    it('locks the account after five failed attempts even with the right password', function () {
        foreach (range(1, 5) as $intento) {
            $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'incorrecta']);
        }

        $response = $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'password']);

        expect(session('errors')->first('login'))->toStartWith('Demasiados intentos.');
        $this->assertGuest();
    });

    it('rejects an inactive account', function () {
        $this->usuario->update(['activo' => false]);

        $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'password'])
            ->assertSessionHasErrors(['login' => 'Tu cuenta está desactivada. Contacta al gerente.']);

        $this->assertGuest();
    });

    it('requires both fields', function () {
        $this->post(route('login.store'), [])->assertSessionHasErrors(['login', 'password']);
    });
});

describe('mfa', function () {
    beforeEach(function () {
        Mail::fake();
        $this->usuario->forceFill(['telefono' => '+528711234567', 'mfa_canal' => CanalMfa::Correo, 'mfa_confirmado_en' => now(), 'mfa_recovery_codes' => []])->save();
    });

    it('emails a code and asks for it before opening the session', function () {
        $response = $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'password']);

        $response->assertRedirect(route('mfa.desafio'));
        $this->assertGuest();
        Mail::assertSent(CodigoVerificacionMail::class, fn (CodigoVerificacionMail $correo) => $correo->hasTo('brenda@cafesync.test'));
        $this->get(route('mfa.desafio'))->assertOk()->assertSee('b•••@cafesync.test');
    });

    it('opens the session with the emailed code', function () {
        $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'password']);

        $response = $this->post(route('mfa.verificar'), ['codigo' => codigoMfaEnviado()]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->usuario);
    });

    it('rejects a wrong code', function () {
        $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'password']);
        $incorrecto = codigoMfaEnviado() === '000000' ? '111111' : '000000';

        $this->post(route('mfa.verificar'), ['codigo' => $incorrecto])
            ->assertSessionHasErrors(['codigo' => 'El código no es válido o ya fue utilizado.']);

        $this->assertGuest();
    });

    it('sends a new code on request and only the newest one works', function () {
        $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'password']);
        $anterior = codigoMfaEnviado();

        $this->post(route('mfa.reenviar'))->assertRedirect(route('mfa.desafio'))->assertSessionHas('estado', 'Te enviamos un código nuevo.');
        $nuevo = codigoMfaEnviado();

        Mail::assertSentCount(2);

        if ($anterior !== $nuevo) {
            $this->post(route('mfa.verificar'), ['codigo' => $anterior])->assertSessionHasErrors('codigo');
        }

        $this->post(route('mfa.verificar'), ['codigo' => $nuevo])->assertRedirect(route('dashboard'));
    });

    it('signs in by SMS with the code approved by Twilio Verify', function () {
        $this->usuario->forceFill(['mfa_canal' => CanalMfa::Sms])->save();
        $twilio = twilioSimulado()
            ->responder('/Services/VAprueba/Verifications', 201, ['sid' => 'VE1', 'status' => 'pending', 'channel' => 'sms'])
            ->responder('/Services/VAprueba/VerificationCheck', 200, ['sid' => 'VE1', 'status' => 'approved', 'valid' => true]);

        $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'password'])->assertRedirect(route('mfa.desafio'));
        $this->post(route('mfa.verificar'), ['codigo' => '482913'])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->usuario);
        expect($twilio->peticiones[0]['data'])->toMatchArray(['To' => '+528711234567', 'Channel' => 'sms']);
        Mail::assertNothingSent();
    });

    it('explains a failed SMS delivery and still accepts a recovery code', function () {
        $this->usuario->forceFill(['mfa_canal' => CanalMfa::Sms, 'mfa_recovery_codes' => [hash('sha256', 'ABCDE-FGHIJ')]])->save();
        twilioSimulado()->responder('/Services/VAprueba/Verifications', 500, ['code' => 20500, 'message' => 'Internal Server Error', 'status' => 500]);

        $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'password'])
            ->assertRedirect(route('mfa.desafio'))
            ->assertSessionHasErrors(['codigo' => 'No pudimos enviar el código. Intenta reenviarlo o usa uno de tus códigos de recuperación.']);
        $this->assertGuest();

        $this->post(route('mfa.verificar'), ['codigo' => 'abcde-fghij'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->usuario);
    });

    it('sends the user back to the login when the challenge expired', function () {
        $this->post(route('login.store'), ['login' => 'brenda', 'password' => 'password']);
        $codigo = codigoMfaEnviado();
        $this->travel(11)->minutes();

        $this->post(route('mfa.verificar'), ['codigo' => $codigo])->assertRedirect(route('login'));

        $this->assertGuest();
    });

    it('does not accept a code without a password step first', function () {
        $this->post(route('mfa.verificar'), ['codigo' => '123456'])->assertRedirect(route('login'));
        $this->post(route('mfa.reenviar'))->assertRedirect(route('login'));

        $this->assertGuest();
        Mail::assertNothingSent();
    });
});

it('signs out and invalidates the session', function () {
    $this->actingAs($this->usuario);

    $response = $this->post(route('logout'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});

it('renders the login form', function () {
    $this->get(route('login'))->assertOk()->assertSee('Usuario o correo');
});
