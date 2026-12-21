<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo CargoPlanilla (migrado de App\Modelos\Cargo de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: cargos
 */
class CargoPlanilla extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'cargos';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
