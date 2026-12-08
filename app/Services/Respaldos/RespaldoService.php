<?php

namespace App\Services\Respaldos;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Respaldo completo de la base de datos en un archivo SQL (estructura y datos), generado con la conexión de Laravel.
 * No depende de `mysqldump`, que en XAMPP no puede autenticarse contra MySQL 8. Funciona con MySQL y SQLite.
 */
class RespaldoService
{
    private const FILAS_POR_INSERT = 200;

    public function __construct(private readonly ?string $directorio = null) {}

    public function directorio(): string
    {
        return $this->directorio ?? storage_path('app/respaldos');
    }

    /**
     * Genera el respaldo y devuelve la ruta del archivo. Conserva solo los `$conservar` más recientes.
     */
    public function respaldar(int $conservar = 14): string
    {
        File::ensureDirectoryExists($this->directorio());
        $ruta = $this->directorio().DIRECTORY_SEPARATOR.$this->prefijo().now()->format('Ymd-His').'.sql';
        $esMysql = DB::connection()->getDriverName() === 'mysql';
        $pdo = DB::connection()->getPdo();
        $archivo = fopen($ruta, 'wb') ?: throw new RuntimeException("No se pudo crear {$ruta}.");

        fwrite($archivo, "-- Respaldo de CaféSync\n-- Fecha: ".now()->toDateTimeString()."\n-- Motor: ".DB::connection()->getDriverName()."\n\n");
        fwrite($archivo, $esMysql ? "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n" : "PRAGMA foreign_keys=OFF;\n\n");

        foreach ($this->tablas($esMysql) as $tabla) {
            $nombre = $esMysql ? "`{$tabla}`" : "\"{$tabla}\"";
            fwrite($archivo, "DROP TABLE IF EXISTS {$nombre};\n".$this->estructura($tabla, $esMysql).";\n");

            $filas = [];

            foreach (DB::table($tabla)->cursor() as $fila) {
                $valores = array_map(fn ($valor) => $valor === null ? 'NULL' : (is_int($valor) || is_float($valor) ? (string) $valor : $pdo->quote((string) $valor)), (array) $fila);
                $filas[] = '('.implode(',', $valores).')';

                if (count($filas) === self::FILAS_POR_INSERT) {
                    fwrite($archivo, $this->insert($nombre, (array) $fila, $filas, $esMysql));
                    $filas = [];
                }
            }

            if ($filas !== []) {
                fwrite($archivo, $this->insert($nombre, (array) $fila, $filas, $esMysql));
            }

            fwrite($archivo, "\n");
        }

        fwrite($archivo, $esMysql ? "SET FOREIGN_KEY_CHECKS=1;\n" : "PRAGMA foreign_keys=ON;\n");
        fclose($archivo);

        $this->depurar($conservar);

        return $ruta;
    }

    /**
     * Restaura un respaldo: reemplaza todas las tablas que contiene con su estructura y datos.
     */
    public function restaurar(string $ruta): void
    {
        if (! is_file($ruta)) {
            throw new RuntimeException("No existe el respaldo {$ruta}.");
        }

        DB::unprepared(file_get_contents($ruta));
    }

    /**
     * @return list<string> Rutas de los respaldos de la base actual, del más reciente al más antiguo.
     */
    public function lista(): array
    {
        $archivos = File::glob($this->directorio().DIRECTORY_SEPARATOR.$this->prefijo().'*.sql');
        rsort($archivos);

        return $archivos;
    }

    /**
     * Los archivos llevan el nombre de la base para no restaurar por error el respaldo de otra.
     */
    private function prefijo(): string
    {
        return 'respaldo-'.Str::slug(basename((string) DB::connection()->getDatabaseName())).'-';
    }

    /**
     * @return list<string>
     */
    private function tablas(bool $esMysql): array
    {
        return $esMysql
            ? array_map(fn ($fila) => array_values((array) $fila)[0], DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            : array_column(array_map(fn ($fila) => (array) $fila, DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")), 'name');
    }

    private function estructura(string $tabla, bool $esMysql): string
    {
        if ($esMysql) {
            return array_values((array) DB::selectOne("SHOW CREATE TABLE `{$tabla}`"))[1];
        }

        return DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$tabla])->sql;
    }

    /**
     * @param  array<string, mixed>  $muestra
     * @param  list<string>  $filas
     */
    private function insert(string $tabla, array $muestra, array $filas, bool $esMysql): string
    {
        $columnas = implode(',', array_map(fn (string $columna) => $esMysql ? "`{$columna}`" : "\"{$columna}\"", array_keys($muestra)));

        return "INSERT INTO {$tabla} ({$columnas}) VALUES\n".implode(",\n", $filas).";\n";
    }

    private function depurar(int $conservar): void
    {
        foreach (array_slice($this->lista(), max(1, $conservar)) as $antiguo) {
            File::delete($antiguo);
        }
    }
}
