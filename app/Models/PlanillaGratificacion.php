<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo PlanillaGratificacion (migrado de App\Modelos\Planillagratificaciones de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: planillagratificaciones
 */
class PlanillaGratificacion extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'planillagratificaciones';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
