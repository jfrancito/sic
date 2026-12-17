<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$tables = DB::select("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME LIKE 'toast_%'");

echo "Iniciando limpieza automatica de todas las tablas Toast...\n";

foreach ($tables as $t) {
    $table = $t->TABLE_NAME;
    try {
        DB::table($table)->truncate();
        echo "[SUCCESS] Tabla $table truncada.\n";
    } catch (\Exception $e) {
        echo "[ERROR] No se pudo truncar $table: " . $e->getMessage() . "\n";
        echo "Intentando borrar datos con DELETE...\n";
        try {
            DB::table($table)->delete();
            echo "[SUCCESS] Datos de $table eliminados con DELETE.\n";
        } catch (\Exception $e2) {
            echo "[FATAL] Error en $table: " . $e2->getMessage() . "\n";
        }
    }
}

echo "Limpieza completada.\n";
