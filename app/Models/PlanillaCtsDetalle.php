<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo PlanillaCtsDetalle (migrado de App\Modelos\PlanillaCtsDetalle de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: planillactsdetalles
 */
class PlanillaCtsDetalle extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'planillactsdetalles';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
