<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo PeriodoPlanilla (migrado de App\Modelos\Periodo de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: periodos
 */
class PeriodoPlanilla extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'periodos';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
