<?php

namespace App\Console\Commands;

use App\Services\Respaldos\RespaldoService;
use Illuminate\Console\Command;

class RestaurarRespaldo extends Command
{
    protected $signature = 'cafesync:restaurar {archivo? : Ruta del respaldo; sin ella se usa el más reciente} {--force : No pedir confirmación}';

    protected $description = 'Restaura la base de datos desde un respaldo de cafesync:respaldar (reemplaza los datos actuales)';

    public function handle(RespaldoService $respaldos): int
    {
        $archivo = $this->argument('archivo') ?? ($respaldos->lista()[0] ?? null);

        if ($archivo === null) {
            $this->error('No hay respaldos en '.$respaldos->directorio().'.');

            return self::FAILURE;
        }

        $base = config('database.connections.'.config('database.default').'.database');

        if (! $this->option('force') && ! $this->confirm("Se reemplazarán TODOS los datos de «{$base}» con {$archivo}. ¿Continuar?")) {
            $this->warn('Restauración cancelada.');

            return self::FAILURE;
        }

        $respaldos->restaurar($archivo);
        $this->info("Base «{$base}» restaurada desde {$archivo}.");

        return self::SUCCESS;
    }
}
