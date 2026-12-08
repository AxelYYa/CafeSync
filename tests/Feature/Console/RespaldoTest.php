<?php

use App\Models\Usuario;
use App\Services\Respaldos\RespaldoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->directorio = storage_path('framework/testing/respaldos-'.uniqid());
    $this->prefijo = 'respaldo-'.Str::slug(basename((string) DB::connection()->getDatabaseName())).'-';
    app()->instance(RespaldoService::class, new RespaldoService($this->directorio));
});

afterEach(function () {
    File::deleteDirectory($this->directorio);
});

it('saves a full SQL backup and restores the data from it', function () {
    $usuario = Usuario::factory()->create(['nombre' => "Brenda O'Connor; prueba"]);

    $this->artisan('cafesync:respaldar')->assertSuccessful();

    $archivo = app(RespaldoService::class)->lista()[0];
    expect(basename($archivo))->toStartWith($this->prefijo)
        ->and(file_get_contents($archivo))->toContain('CREATE TABLE')->toContain('INSERT INTO "usuarios"');

    $usuario->delete();
    $this->artisan('cafesync:restaurar', ['--force' => true])->assertSuccessful();

    expect(Usuario::find($usuario->id_usuario)?->nombre)->toBe("Brenda O'Connor; prueba");
})->skip(fn () => DB::connection()->getDriverName() !== 'sqlite', 'En MySQL, DROP TABLE confirma la transacción que aísla la prueba; la restauración en MySQL se verificó en cafesync_pruebas (SEGUIMIENTO §4.7).');

it('keeps only the most recent backups of the current database', function () {
    File::ensureDirectoryExists($this->directorio);

    foreach (['20261201-233000', '20261202-233000', '20261203-233000'] as $fecha) {
        File::put("{$this->directorio}/{$this->prefijo}{$fecha}.sql", '-- viejo');
    }

    File::put("{$this->directorio}/respaldo-otra-base-20261230-233000.sql", '-- de otra base');

    $this->artisan('cafesync:respaldar', ['--conservar' => 2])->assertSuccessful();

    expect(app(RespaldoService::class)->lista())->toHaveCount(2)
        ->and(basename(app(RespaldoService::class)->lista()[1]))->toBe("{$this->prefijo}20261203-233000.sql")
        ->and(File::exists("{$this->directorio}/respaldo-otra-base-20261230-233000.sql"))->toBeTrue();
});

it('asks for confirmation before restoring and is scheduled every night', function () {
    $this->artisan('cafesync:respaldar')->assertSuccessful();
    $base = config('database.connections.'.config('database.default').'.database');

    $this->artisan('cafesync:restaurar')->expectsConfirmation(
        "Se reemplazarán TODOS los datos de «{$base}» con ".app(RespaldoService::class)->lista()[0].'. ¿Continuar?', 'no'
    )->assertFailed();

    $this->artisan('schedule:list')->expectsOutputToContain('cafesync:respaldar');
});
