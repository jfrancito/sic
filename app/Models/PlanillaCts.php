<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo PlanillaCts (migrado de App\Modelos\PlanillaCts de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: planillacts
 */
class PlanillaCts extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'planillacts';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
