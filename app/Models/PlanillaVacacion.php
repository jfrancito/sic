<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo PlanillaVacacion (migrado de App\Modelos\Planillavacaciones de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: planillavacaciones
 */
class PlanillaVacacion extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'planillavacaciones';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
