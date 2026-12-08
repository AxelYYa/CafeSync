<?php

namespace App\Console\Commands;

use App\Services\Respaldos\RespaldoService;
use Illuminate\Console\Command;

class RespaldarBaseDatos extends Command
{
    protected $signature = 'cafesync:respaldar {--conservar=14 : Cuántos respaldos recientes conservar}';

    protected $description = 'Guarda un respaldo completo de la base de datos en storage/app/respaldos';

    public function handle(RespaldoService $respaldos): int
    {
        $ruta = $respaldos->respaldar((int) $this->option('conservar'));

        $this->info("Respaldo guardado en {$ruta} (".number_format(filesize($ruta) / 1024, 1).' KB).');

        return self::SUCCESS;
    }
}
