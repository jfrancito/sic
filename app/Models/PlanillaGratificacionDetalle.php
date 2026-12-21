<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo PlanillaGratificacionDetalle (migrado de App\Modelos\Planillagratificacionesdetalle de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: planillagratificacionesdetalles
 */
class PlanillaGratificacionDetalle extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'planillagratificacionesdetalles';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
