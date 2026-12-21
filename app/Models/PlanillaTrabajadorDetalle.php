<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo PlanillaTrabajadorDetalle (migrado de App\Modelos\Planillatrabajadordetalle de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: planillatrabajadordetalle
 */
class PlanillaTrabajadorDetalle extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'planillatrabajadordetalle';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
