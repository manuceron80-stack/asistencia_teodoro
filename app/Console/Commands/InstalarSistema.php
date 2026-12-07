<?php

namespace App\Console\Commands;

use App\Models\Usuario;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Instalación inicial no destructiva: crea las tablas solo si faltan, siembra catálogos y el primer administrador. */
class InstalarSistema extends Command
{
    protected $signature = 'app:instalar';

    protected $description = 'Crea tablas faltantes (database/sql), catálogos y el administrador inicial (ADMIN_USUARIO / ADMIN_PASSWORD). Nunca borra datos.';

    public function handle(): int
    {
        if (! Schema::hasTable('usuarios')) {
            $this->info('Creando tablas desde database/sql/asistencia_teodoro.sql ...');
            $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(database_path('sql/asistencia_teodoro.sql')));
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $sentencia) {
                if (preg_match('/^(CREATE DATABASE|USE)\b/i', $sentencia)) {
                    continue;
                }
                DB::unprepared($sentencia);
            }
        } else {
            $this->info('Las tablas ya existen; no se modifican.');
        }

        (new CatalogosSeeder)->run();

        // ADMIN_RESET=1 recrea/reactiva la cuenta ADMIN_USUARIO con ADMIN_PASSWORD (quitar la variable después).
        if (env('ADMIN_RESET') && env('ADMIN_USUARIO') && strlen((string) env('ADMIN_PASSWORD')) >= 8) {
            $admin = Usuario::firstOrNew(['Usuario' => env('ADMIN_USUARIO')]);
            $admin->fill(['Contrasena' => env('ADMIN_PASSWORD'), 'rol' => 'administrador', 'activo' => true])->save();
            $this->info("Administrador '{$admin->Usuario}' restablecido y activo.");

            return self::SUCCESS;
        }

        if (Usuario::where('rol', 'administrador')->doesntExist()) {
            $usuario = env('ADMIN_USUARIO');
            $password = env('ADMIN_PASSWORD');
            if (! $usuario || ! $password || strlen($password) < 8) {
                $this->warn('No hay administrador: defina ADMIN_USUARIO y ADMIN_PASSWORD (mín. 8 caracteres) y ejecute de nuevo.');

                return self::SUCCESS;
            }
            Usuario::create(['Usuario' => $usuario, 'Contrasena' => $password, 'rol' => 'administrador', 'activo' => true]);
            $this->info("Administrador '$usuario' creado.");
        }

        if (env('MUESTRA_PRODUCCION')) {
            (new \Database\Seeders\DemoSeeder)->run();
            $this->info('Datos de muestra cargados (idempotente).');
        }

        return self::SUCCESS;
    }
}
